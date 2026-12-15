<?php

namespace Tests\Unit;

use App\Services\BookingAnalyzer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tests for the AI module (BookingAnalyzer).
 *
 * The LLM is never really called: Http::fake() pretends to be the LLM,
 * so these tests run offline and always give the same result.
 */
class BookingAnalyzerTest extends TestCase
{
    private function analyzer(): BookingAnalyzer
    {
        return app(BookingAnalyzer::class);
    }

    private function turnLlmOn(): void
    {
        config(['services.llm' => [
            'enabled' => true,
            'key'     => 'test-key',
            'url'     => 'https://llm.test/v1/chat/completions',
            'model'   => 'test-model',
        ]]);
    }

    private function turnLlmOff(): void
    {
        config(['services.llm.enabled' => false]);
    }

    /** What a real LLM reply looks like (OpenAI-style chat response). */
    private function llmReply(string $content): array
    {
        return ['choices' => [['message' => ['content' => $content]]]];
    }

    // ---------- Keyword rules (LLM off) ----------

    public function test_refund_keyword_gives_refund(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('Please refund my ticket, I cannot travel');

        $this->assertSame('refund', $result['category']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_reschedule_gives_booking_change(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('I want to reschedule to the evening bus');

        $this->assertSame('booking_change', $result['category']);
    }

    public function test_question_gives_question(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('What time does the bus reach Penang?');

        $this->assertSame('question', $result['category']);
    }

    public function test_no_keyword_gives_other(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('Thanks for the great service');

        $this->assertSame('other', $result['category']);
    }

    public function test_first_match_wins_so_cancel_question_is_refund(): void
    {
        // Documents current behaviour: refund words are checked before question words.
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('Can I cancel my booking?');

        $this->assertSame('refund', $result['category']);
    }

    public function test_rules_summary_is_shortened(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze(str_repeat('very long note ', 30));

        $this->assertLessThanOrEqual(123, mb_strlen($result['summary'])); // 120 chars + "..."
    }

    // ---------- LLM works ----------

    public function test_valid_llm_reply_is_used(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply(
            '{"category":"booking_change","summary":"Customer wants a later bus."}'
        ))]);

        $result = $this->analyzer()->analyze('Move me to a later bus please');

        $this->assertSame('booking_change', $result['category']);
        $this->assertSame('Customer wants a later bus.', $result['summary']);
        $this->assertSame('llm', $result['ai_source']);
    }

    // ---------- LLM fails -> falls back to rules ----------

    public function test_llm_server_error_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response('Server error', 500)]);

        $result = $this->analyzer()->analyze('Please refund my ticket');

        $this->assertSame('refund', $result['category']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_llm_timeout_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(fn () => throw new ConnectionException('Timed out'));

        $result = $this->analyzer()->analyze('Please refund my ticket');

        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_llm_invalid_category_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply(
            '{"category":"complaint","summary":"Angry customer."}'
        ))]);

        $result = $this->analyzer()->analyze('Please refund my ticket');

        $this->assertSame('refund', $result['category']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_llm_reply_that_is_not_json_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply('Sorry, I cannot help with that.'))]);

        $result = $this->analyzer()->analyze('What time is the last bus?');

        $this->assertSame('question', $result['category']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_llm_not_called_when_switched_off(): void
    {
        $this->turnLlmOff();
        Http::fake();

        $this->analyzer()->analyze('Please refund my ticket');

        Http::assertNothingSent();
    }
}
