<?php

namespace Tests\Unit;

use App\Services\TicketAnalyzer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tests for the AI module (TicketAnalyzer): category, priority, title and fallback.
 *
 * The LLM is never really called: Http::fake() pretends to be it,
 * so these tests run offline, need no API key and always give the same result.
 */
class TicketAnalyzerTest extends TestCase
{
    private function analyzer(): TicketAnalyzer
    {
        return app(TicketAnalyzer::class);
    }

    private function turnLlmOn(): void
    {
        config(['services.llm' => [
            'enabled' => true,
            'key'     => 'test-key',
            'url'     => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
            'model'   => 'gemini-test',
        ]]);
    }

    private function turnLlmOff(): void
    {
        config(['services.llm.enabled' => false]);
    }

    /** What an LLM reply looks like through the OpenAI-compatible endpoint. */
    private function llmReply(string $content): array
    {
        return ['choices' => [['message' => ['content' => $content]]]];
    }

    // ---------- Category + title rules (LLM off) ----------

    public function test_crash_is_a_bug(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('The app crashes when I upload a photo.');

        $this->assertSame('bug', $result['category']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_feature_request_is_a_feature(): void
    {
        $this->turnLlmOff();

        $this->assertSame('feature', $this->analyzer()->analyze('It would be nice to add a dark mode.')['category']);
    }

    public function test_question_is_a_question(): void
    {
        $this->turnLlmOff();

        $this->assertSame('question', $this->analyzer()->analyze('How do I export reports to CSV?')['category']);
    }

    public function test_title_is_made_from_first_sentence(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('Invoice PDF will not open. It shows a blank page every time.');

        $this->assertSame('Invoice PDF will not open', $result['title']);
    }

    // ---------- Priority rules (LLM off) ----------

    public function test_system_down_for_all_users_is_urgent(): void
    {
        $this->turnLlmOff();

        $this->assertSame('urgent', $this->analyzer()->analyze('Production server is down and all users cannot log in.')['priority']);
    }

    public function test_urgent_word_in_title_counts(): void
    {
        $this->turnLlmOff();

        $result = $this->analyzer()->analyze('Customers see a blank page at checkout.', 'URGENT: checkout page');

        $this->assertSame('urgent', $result['priority']);
    }

    public function test_crash_is_high(): void
    {
        $this->turnLlmOff();

        $this->assertSame('high', $this->analyzer()->analyze('The app crashes when I upload a photo.')['priority']);
    }

    public function test_payment_problem_is_high(): void
    {
        $this->turnLlmOff();

        $this->assertSame('high', $this->analyzer()->analyze('I was charged twice for my plan this month.')['priority']);
    }

    public function test_question_is_normal(): void
    {
        $this->turnLlmOff();

        $this->assertSame('normal', $this->analyzer()->analyze('How do I export reports to CSV?')['priority']);
    }

    public function test_download_is_not_mistaken_for_down(): void
    {
        $this->turnLlmOff();

        $this->assertSame('normal', $this->analyzer()->analyze('Where can I download the mobile app?')['priority']);
    }

    // ---------- LLM works ----------

    public function test_valid_llm_reply_is_used(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply(
            '{"category":"bug","priority":"urgent","summary":"Checkout is failing for every customer.","title":"Checkout failing for all customers"}'
        ))]);

        $result = $this->analyzer()->analyze('Nobody has been able to pay since this morning, the page just spins.');

        $this->assertSame('bug', $result['category']);
        $this->assertSame('urgent', $result['priority']);
        $this->assertSame('Checkout failing for all customers', $result['title']);
        $this->assertSame('llm', $result['ai_source']);
    }

    public function test_invalid_llm_priority_is_replaced_by_rules_priority(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply(
            '{"category":"bug","priority":"super urgent","summary":"App crashes on upload.","title":"App crashes on upload"}'
        ))]);

        $result = $this->analyzer()->analyze('The app crashes when I upload a photo.');

        $this->assertSame('bug', $result['category']);   // from the LLM
        $this->assertSame('high', $result['priority']);  // from the rules ("crash")
        $this->assertSame('llm', $result['ai_source']);
    }

    public function test_missing_llm_priority_is_replaced_by_rules_priority(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply(
            '{"category":"question","summary":"Asks how to export.","title":"Export reports"}'
        ))]);

        $this->assertSame('normal', $this->analyzer()->analyze('How do I export reports to CSV?')['priority']);
    }

    // ---------- LLM fails -> falls back to rules ----------

    public function test_llm_server_error_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response('Server error', 500)]);

        $result = $this->analyzer()->analyze('The app crashes when I upload a photo.');

        $this->assertSame('bug', $result['category']);
        $this->assertSame('high', $result['priority']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_llm_rate_limit_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response(['error' => 'RESOURCE_EXHAUSTED'], 429)]);

        $this->assertSame('rules', $this->analyzer()->analyze('How do I export reports to CSV?')['ai_source']);
    }

    public function test_llm_timeout_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(fn () => throw new ConnectionException('Timed out'));

        $this->assertSame('rules', $this->analyzer()->analyze('How do I export reports to CSV?')['ai_source']);
    }

    public function test_llm_invalid_category_falls_back_to_rules(): void
    {
        $this->turnLlmOn();
        Http::fake(['*' => Http::response($this->llmReply(
            '{"category":"complaint","priority":"high","summary":"Angry user.","title":"Angry user"}'
        ))]);

        $result = $this->analyzer()->analyze('The app crashes when I upload a photo.');

        $this->assertSame('bug', $result['category']);
        $this->assertSame('rules', $result['ai_source']);
    }

    public function test_llm_not_called_when_switched_off(): void
    {
        $this->turnLlmOff();
        Http::fake();

        $this->analyzer()->analyze('The app crashes when I upload a photo.');

        Http::assertNothingSent();
    }
}
