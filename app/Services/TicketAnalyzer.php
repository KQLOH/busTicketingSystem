<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TicketAnalyzer
{
    private const CATEGORIES = [
        'billing'   => ['refund', 'charge', 'invoice', 'payment', 'billing'],
        'account'   => ['login', 'password', 'account', 'sign in', 'locked'],
        'technical' => ['error', 'bug', 'crash', 'slow', 'not working', 'broken'],
    ];

    private const URGENT = ['urgent', 'asap', 'immediately', 'data loss', 'down'];
    private const HIGH   = ['error', 'crash', 'broken', 'failed', 'cannot'];

    private const ALLOWED_CATEGORIES = ['billing', 'technical', 'account', 'other'];
    private const ALLOWED_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public function analyze(string $title, string $description): array
    {
        $ai = $this->viaLlm($title, $description);

        if ($ai !== null) {
            return $ai + ['ai_source' => 'llm'];
        }

        return $this->rules($title, $description) + ['ai_source' => 'rules'];
    }

    private function viaLlm(string $title, string $description): ?array
    {
        $cfg = config('services.llm');

        if (! $cfg['enabled'] || ! $cfg['key']) {
            return null;
        }

        try {
            $res = Http::withToken($cfg['key'])
                ->timeout(20)
                ->post($cfg['url'], [
                    'model'    => $cfg['model'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Classify the support ticket. Reply with JSON only: {"category":"billing|technical|account|other","priority":"low|medium|high|urgent","summary":"one short sentence"}'],
                        ['role' => 'user', 'content' => "Title: $title\n\n$description"],
                    ],
                ])
                ->throw();

            $text  = (string) $res->json('choices.0.message.content');
            $start = strpos($text, '{');
            $end   = strrpos($text, '}');
            $ai    = ($start !== false && $end !== false)
                ? json_decode(substr($text, $start, $end - $start + 1), true)
                : null;

            // 检查 AI 的回答，不合格就当作失败，改用规则版
            if (is_array($ai)
                && in_array($ai['category'] ?? null, self::ALLOWED_CATEGORIES, true)
                && in_array($ai['priority'] ?? null, self::ALLOWED_PRIORITIES, true)
                && is_string($ai['summary'] ?? null)) {
                return [
                    'category' => $ai['category'],
                    'priority' => $ai['priority'],
                    'summary'  => Str::limit($ai['summary'], 200),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('LLM failed, using rules: ' . $e->getMessage());
        }

        return null;
    }

    private function rules(string $title, string $description): array
    {
        $text = Str::lower($title . ' ' . $description);

        return [
            'category' => $this->category($text),
            'priority' => $this->priority($text),
            'summary'  => Str::limit(trim($title) . ': ' . trim($description), 120),
        ];
    }

    private function category(string $text): string
    {
        foreach (self::CATEGORIES as $name => $words) {
            if ($this->hasAny($text, $words)) {
                return $name;
            }
        }
        return 'other';
    }

    private function priority(string $text): string
    {
        if ($this->hasAny($text, self::URGENT)) return 'urgent';
        if ($this->hasAny($text, self::HIGH))   return 'high';
        return 'medium';
    }

    private function hasAny(string $text, array $words): bool
    {
        foreach ($words as $w) {
            if (str_contains($text, $w)) return true;
        }
        return false;
    }
}
