<?php

namespace App\Services\Ai;

use App\Enums\TicketCategory;

/**
 * The AI module's contract. The rest of the app only knows this interface,
 * so the rule-based version can be swapped for a real LLM call later
 * (change one line in AppServiceProvider).
 */
interface TicketClassifier
{
    /** @throws \Throwable when classification fails */
    public function classify(string $title, string $description): TicketCategory;
}
