<?php

namespace App\Services\Ai;

use App\Enums\TicketCategory;
use RuntimeException;

/**
 * Rule-based classifier for a bus company support desk.
 *
 * How it works:
 *  1. Lower-case the title + description.
 *  2. For each category, add up the keywords found.
 *     A phrase ("left early") scores 2, a single word ("late") scores 1,
 *     because a phrase is stronger evidence than one word.
 *  3. Highest score wins. Ties go to the earlier category (Bug > Feature > Question).
 *  4. No keyword at all -> Question (safest default: staff will read it).
 */
class RuleBasedClassifier implements TicketClassifier
{
    public const KEYWORDS = [
        'bug' => [
            // something went wrong with a trip, payment or the app
            'late', 'delay', 'delayed', 'cancelled', 'canceled', 'early', 'left early', 'missed',
            'breakdown', 'broke down', 'refund', 'refund not received', 'double charged',
            'charged twice', 'error', 'crash', 'not working', "can't", 'cannot', 'failed',
            'wrong', 'lost', 'stranded', 'rude', 'complaint', 'no show', 'did not come',
        ],
        'feature' => [
            // a request for something new or better
            'add', 'please add', 'would like', 'should', 'suggest', 'suggestion', 'request',
            'new route', 'more trips', 'improve', 'e-wallet', 'option', 'wish', 'hope you',
        ],
        'question' => [
            // asking for information
            'how', 'how do i', 'how to', 'can i', 'what', 'what time', 'when', 'where',
            'which', 'is it possible', 'do you', 'does', 'enquiry', 'inquiry',
        ],
    ];

    public function __construct(private readonly bool $forceFail = false) {}

    public function classify(string $title, string $description): TicketCategory
    {
        if ($this->forceFail) {
            throw new RuntimeException('AI classifier is switched off (AI_FORCE_FAIL=true).');
        }

        $text = mb_strtolower(trim($title.' '.$description));

        if ($text === '') {
            throw new RuntimeException('Nothing to classify: title and description are empty.');
        }

        $scores = $this->score($text);

        arsort($scores);   // stable since PHP 8, so ties keep Bug > Feature > Question
        $best = array_key_first($scores);

        return $scores[$best] === 0
            ? TicketCategory::Question
            : TicketCategory::from($best);
    }

    /** @return array<string,int> score per category, public so it can be shown/tested */
    public function score(string $text): array
    {
        $text = mb_strtolower($text);
        $scores = [];

        foreach (self::KEYWORDS as $category => $keywords) {
            $scores[$category] = 0;

            foreach ($keywords as $keyword) {
                // \b = whole words only, so "late" does not match "translate"
                $pattern = '/\b'.preg_quote($keyword, '/').'\b/u';
                $hits = preg_match_all($pattern, $text);
                $scores[$category] += $hits * (str_contains($keyword, ' ') ? 2 : 1);
            }
        }

        // A question mark is a strong sign of a question
        $scores['question'] += substr_count($text, '?');

        return $scores;
    }
}
