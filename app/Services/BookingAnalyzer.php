<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BookingAnalyzer
{
    private const ALLOWED_CATEGORIES = ['booking_change', 'refund', 'question', 'other'];

    // Checked in order; first match wins.
    private const KEYWORDS = [
        'refund'         => ['refund', 'money back', 'reimburse', 'charged twice', 'cancel'],
        'booking_change' => ['change', 'reschedule', 'move', 'switch', 'different seat', 'another seat', 'different time', 'another trip', 'another bus', 'add seat', 'swap'],
        'question'       => ['?', 'how ', 'what ', 'when ', 'where ', 'which ', 'is there', 'can i', 'do you', 'wondering'],
    ];

    /** @return array{summary:string,category:string,ai_source:string} */
    public function analyze(string $notes): array
    {
        $ai = $this->viaLlm($notes);

        return $ai !== null
            ? $ai + ['ai_source' => 'llm']
            : $this->rules($notes) + ['ai_source' => 'rules'];
    }

    private function viaLlm(string $notes): ?array
    {
        $cfg = config('services.llm');

        if (! ($cfg['enabled'] ?? false) || ! $cfg['key'] || ! $cfg['url']) {
            return null;
        }

        try {
            $res = Http::withToken($cfg['key'])
                ->timeout(20)
                ->post($cfg['url'], [
                    'model'    => $cfg['model'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'You triage notes on a bus ticket booking. Reply with JSON only: {"category":"booking_change|refund|question|other","summary":"one short sentence"}'],
                        ['role' => 'user', 'content' => $notes],
                    ],
                ])
                ->throw();

            $text  = (string) $res->json('choices.0.message.content');
            $start = strpos($text, '{');
            $end   = strrpos($text, '}');
            $ai    = ($start !== false && $end !== false)
                ? json_decode(substr($text, $start, $end - $start + 1), true)
                : null;

            // Reject anything malformed; the caller then falls back to rules.
            if (is_array($ai)
                && in_array($ai['category'] ?? null, self::ALLOWED_CATEGORIES, true)
                && is_string($ai['summary'] ?? null)
                && trim($ai['summary']) !== '') {
                return [
                    'category' => $ai['category'],
                    'summary'  => Str::limit(trim($ai['summary']), 200),
                ];
            }

            Log::warning('LLM returned invalid booking analysis, using rules');
        } catch (\Throwable $e) {
            Log::warning('LLM failed, using rules: ' . $e->getMessage());
        }

        return null;
    }

    private function rules(string $notes): array
    {
        $text     = Str::lower($notes);
        $category = 'other';

        foreach (self::KEYWORDS as $name => $words) {
            foreach ($words as $w) {
                if (str_contains($text, $w)) {
                    $category = $name;
                    break 2;
                }
            }
        }

        return [
            'category' => $category,
            'summary'  => Str::limit(trim($notes), 120),
        ];
    }
}
