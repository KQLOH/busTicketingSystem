<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketSearchDeleteTest extends TestCase
{
    use RefreshDatabase; // runs only on ticket_api_test (guarded in TestCase)

    private function make(string $title, string $description, string $status = 'open'): Ticket
    {
        return Ticket::create([
            'title' => $title, 'description' => $description, 'status' => $status,
            'category' => 'question', 'priority' => 'normal', 'ai_summary' => 's', 'ai_source' => 'rules',
        ]);
    }

    public function test_search_matches_title_or_description_case_insensitively(): void
    {
        $this->make('Printer jam', 'Paper stuck in tray');
        $this->make('Login issue', 'Cannot reach the PRINTER portal');
        $this->make('Other', 'Nothing relevant here');

        $res = $this->getJson('/api/tickets?q=printer')->assertOk();
        $res->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(['Printer jam', 'Login issue'], array_column($res->json('data'), 'title'));
    }

    public function test_search_escapes_like_wildcards(): void
    {
        $this->make('Discount 50% off', 'promo text here');
        $this->make('Discount 500 off', 'promo text here');
        $this->make('snake_case name', 'underscore text');
        $this->make('snakeXcase name', 'underscore text');

        $this->getJson('/api/tickets?q=' . urlencode('50%'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?q=' . urlencode('e_c'))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_search_combines_with_status_and_pagination(): void
    {
        $this->make('Network down A', 'desc one aaa', 'open');
        $this->make('Network down B', 'desc two bbb', 'open');
        $this->make('Network down C', 'desc three ccc', 'completed');
        $this->make('Unrelated', 'desc four ddd', 'open');

        $this->getJson('/api/tickets?q=network&status=open')->assertOk()->assertJsonCount(2, 'data');

        $page = $this->getJson('/api/tickets?q=network&per_page=2&page=2')->assertOk();
        $page->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 3);
        $this->assertStringContainsString('q=network', $page->json('links.first'));
    }

    public function test_priority_is_returned_by_list_create_detail_and_analyze(): void
    {
        $created = $this->postJson('/api/tickets', ['description' => 'The production server is down, urgent!'])
            ->assertCreated()->assertJsonPath('data.priority', 'urgent');
        $id = $created->json('data.id');

        $this->getJson("/api/tickets/$id")->assertOk()->assertJsonPath('data.priority', 'urgent');
        $this->getJson('/api/tickets?q=production')->assertOk()->assertJsonPath('data.0.priority', 'urgent');
        $this->postJson("/api/tickets/$id/ai-analyze")->assertOk()->assertJsonPath('data.priority', 'urgent');
    }

    public function test_q_longer_than_100_chars_is_rejected(): void
    {
        $this->getJson('/api/tickets?q=' . str_repeat('a', 101))->assertStatus(422)->assertJsonValidationErrors('q');
        $this->getJson('/api/tickets?q=' . str_repeat('a', 100))->assertOk();
    }

    public function test_delete_returns_204_and_removes_ticket(): void
    {
        $t = $this->make('To delete', 'Some description');

        $this->deleteJson("/api/tickets/{$t->id}")->assertNoContent();

        $this->assertDatabaseMissing('tickets', ['id' => $t->id]);
        $this->getJson("/api/tickets/{$t->id}")->assertNotFound();
    }

    public function test_delete_unknown_ticket_returns_404_json(): void
    {
        $this->deleteJson('/api/tickets/99999')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_delete_twice_returns_404_the_second_time(): void
    {
        $t = $this->make('Once only', 'Some description');

        $this->deleteJson("/api/tickets/{$t->id}")->assertNoContent();
        $this->deleteJson("/api/tickets/{$t->id}")->assertNotFound();
    }
}
