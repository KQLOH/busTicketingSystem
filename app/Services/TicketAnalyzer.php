<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TicketAnalyzer
{
    private const ALLOWED_CATEGORIES = ['bug', 'feature', 'question'];
    private const ALLOWED_PRIORITIES = ['urgent', 'high', 'normal'];

    // Checked in order; first match wins. Default category is 'question'.
    private const KEYWORDS = [
        'bug'     => ['bug', 'error', 'crash', 'broken', 'fail', 'exception', 'not working', "doesn't work", 'does not work', 'cannot', "can't", 'wrong', 'stuck', 'freez'],
        'feature' => ['feature', 'add ', 'support for', 'would be nice', 'enhancement', 'implement', 'request', 'wish', 'please allow', 'ability to', 'improve'],
        'question' => ['?', 'how ', 'what ', 'why ', 'when ', 'where ', 'which ', 'can i', 'is there', 'do you'],
    ];

    // Checked in order; first match wins. Default priority is 'normal'.
    private const PRIORITY_KEYWORDS = [
        'urgent' => ['urgent', 'asap', 'immediately', 'emergency', 'outage', 'is down', 'went down', 'server down',
                     'data loss', 'lost all', 'security', 'breach', 'hacked', 'production', 'all users', 'nobody can',
                     'segera', 'kecemasan'],
        'high'   => ['error', 'crash', 'broken', 'fail', 'exception', 'not working', "doesn't work", 'does not work',
                     'cannot', "can't", 'stuck', 'freez', 'payment', 'charged', 'invoice', 'blocked'],
    ];

    /**
     * Never throws. Returns category, priority, summary, title (generated; the caller decides
     * whether to use it) and ai_source = llm|rules.
     *
     * @return array{category:string,priority:string,summary:string,title:string,ai_source:string}
     */
    public function analyze(string $description, ?string $title = null): array
    {
        try {
            $ai = $this->viaLlm($description, $title);
            if ($ai !== null) {
                return $ai + ['ai_source' => 'llm'];
            }
        } catch (\Throwable $e) {
            Log::warning('Ticket AI failed, using rules: ' . $e->getMessage());
        }

        return $this->rules($description, $title) + ['ai_source' => 'rules'];
    }

    private function viaLlm(string $description, ?string $title): ?array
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
                        ['role' => 'system', 'content' => 'You triage service desk tickets. Reply with JSON only: '
                            . '{"category":"bug|feature|question","priority":"urgent|high|normal","summary":"one short sentence","title":"short title, max 80 chars"}. '
                            . 'priority: urgent = system down, data loss, security issue or many users blocked; '
                            . 'high = something is broken for this user or money is involved; '
                            . 'normal = questions, feature requests and small issues.'],
                        ['role' => 'user', 'content' => ($title ? "Title: $title\n\n" : '') . $description],
                    ],
                ])
                ->throw();

            $text  = (string) $res->json('choices.0.message.content');
            $start = strpos($text, '{');
            $end   = strrpos($text, '}');
            $ai    = ($start !== false && $end !== false)
                ? json_decode(substr($text, $start, $end - $start + 1), true)
                : null;

            // Validate; anything malformed means failure and the caller falls back to rules.
            if (is_array($ai)
                && in_array($ai['category'] ?? null, self::ALLOWED_CATEGORIES, true)
                && is_string($ai['summary'] ?? null) && trim($ai['summary']) !== '') {
                $aiTitle = is_string($ai['title'] ?? null) ? trim($ai['title']) : '';

                // Like the title: an invalid or missing priority is replaced by the rules' priority.
                $priority = in_array($ai['priority'] ?? null, self::ALLOWED_PRIORITIES, true)
                    ? $ai['priority']
                    : $this->priorityFrom($description, $title);

                return [
                    'category' => $ai['category'],
                    'priority' => $priority,
                    'summary'  => Str::limit(trim($ai['summary']), 200),
                    'title'    => mb_strlen($aiTitle) >= 5 ? Str::limit($aiTitle, 150, '') : $this->titleFrom($description),
                ];
            }

            Log::warning('LLM returned invalid ticket analysis, using rules');
        } catch (\Throwable $e) {
            Log::warning('LLM failed, using rules: ' . $e->getMessage());
        }

        return null;
    }

    private function rules(string $description, ?string $title = null): array
    {
        $text     = Str::lower($description);
        $category = 'question';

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
            'priority' => $this->priorityFrom($description, $title),
            'summary'  => Str::limit($this->firstSentence($description), 120),
            'title'    => $this->titleFrom($description),
        ];
    }

    /** Keyword rules for priority. Looks at the title too, e.g. "URGENT: checkout is down". */
    private function priorityFrom(string $description, ?string $title = null): string
    {
        $text = Str::lower(($title ? $title . ' ' : '') . $description);

        foreach (self::PRIORITY_KEYWORDS as $name => $words) {
            foreach ($words as $w) {
                if (str_contains($text, $w)) {
                    return $name;
                }
            }
        }

        return 'normal';
    }

    private function firstSentence(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        $parts = preg_split('/(?<=[.!?])\s/', $text, 2);

        return $parts[0] ?? $text;
    }

    private function titleFrom(string $description): string
    {
        $title = rtrim(Str::limit($this->firstSentence($description), 80, ''), " .,;:!?");

        return mb_strlen($title) >= 5 ? $title : 'Untitled ticket';
    }
}
