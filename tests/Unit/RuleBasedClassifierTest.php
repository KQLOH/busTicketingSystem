<?php

namespace Tests\Unit;

use App\Enums\TicketCategory;
use App\Services\Ai\RuleBasedClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Plain PHPUnit: no database or Laravel app needed, so it runs fast. */
class RuleBasedClassifierTest extends TestCase
{
    public static function busTickets(): array
    {
        return [
            'bus left early' => ['Missed my bus', 'Bus to Ipoh left 20 minutes early', TicketCategory::Bug],
            'refund' => ['Refund issue', 'Refund not received for cancelled trip', TicketCategory::Bug],
            'double charged' => ['Payment', 'I was charged twice for one ticket', TicketCategory::Bug],
            'lost bag' => ['Lost bag', 'Left my bag on bus JHR-102', TicketCategory::Bug],
            'new route' => ['Night route', 'Please add a new route from Kuantan to JB', TicketCategory::Feature],
            'e-wallet' => ['Payment option', 'Would like e-wallet payment at the counter', TicketCategory::Feature],
            'change date' => ['Booking', 'Can I change my departure date?', TicketCategory::Question],
            'what time' => ['Schedule', 'What time is the last bus to Melaka?', TicketCategory::Question],
            'question about a problem' => ['Refund', 'Why was my refund not received?', TicketCategory::Bug],
            'no keywords' => ['Hello', 'Kuala Lumpur Penang', TicketCategory::Question],
        ];
    }

    #[DataProvider('busTickets')]
    public function test_classifies_bus_tickets(string $title, string $description, TicketCategory $expected): void
    {
        $this->assertSame($expected, (new RuleBasedClassifier)->classify($title, $description));
    }

    public function test_whole_words_only(): void
    {
        // "translate" must not count as "late"
        $scores = (new RuleBasedClassifier)->score('please translate the page');
        $this->assertSame(0, $scores['bug']);
    }

    public function test_empty_text_throws(): void
    {
        $this->expectException(RuntimeException::class);
        (new RuleBasedClassifier)->classify('', '   ');
    }

    public function test_force_fail_switch_throws(): void
    {
        $this->expectException(RuntimeException::class);
        (new RuleBasedClassifier(forceFail: true))->classify('Bus late', 'Bus was late');
    }
}
