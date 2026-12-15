<?php

namespace App\Services;

use App\Exceptions\TicketException;
use App\Models\Ticket;
use Illuminate\Pagination\LengthAwarePaginator;

class TicketService
{
    public const TRANSITIONS = [
        'open'        => ['in_progress'],
        'in_progress' => ['open', 'completed'],
        'completed'   => ['in_progress'],
    ];

    public function __construct(private TicketAnalyzer $analyzer) {}

    /** Newest first; optional status filter and case-insensitive title/description search. */
    public function list(?string $status, ?string $q, int $perPage): LengthAwarePaginator
    {
        $query = Ticket::with('assignee')->latest('id');

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($q !== null && trim($q) !== '') {
            // Escape LIKE wildcards so "50%" or "a_b" match literally. '!' is the escape
            // character: unlike backslash it is portable across MySQL and SQLite.
            $term = '%' . preg_replace('/[!%_]/', '!$0', mb_strtolower(trim($q))) . '%';
            $query->where(function ($w) use ($term) {
                $w->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$term])
                  ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$term]);
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function delete(Ticket $ticket): void
    {
        $ticket->delete();
    }

    /** Creation always succeeds: the analyzer never throws and falls back to rules. */
    public function create(array $data): Ticket
    {
        $title = trim((string) ($data['title'] ?? ''));
        $ai    = $this->analyzer->analyze($data['description'], $title ?: null);

        $ticket = Ticket::create([
            'title'       => $title !== '' ? $title : $ai['title'],
            'description' => $data['description'],
            'status'      => 'open',
            'assigned_to' => $data['assigned_to'] ?? null,
            'category'    => $ai['category'],
            'priority'    => $ai['priority'],
            'ai_summary'  => $ai['summary'],
            'ai_source'   => $ai['ai_source'],
        ]);

        return $this->load($ticket);
    }

    /** Re-run the analyzer on an existing ticket (title is left unchanged). */
    public function analyze(Ticket $ticket): Ticket
    {
        $ai = $this->analyzer->analyze($ticket->description, $ticket->title);

        $ticket->update([
            'category'   => $ai['category'],
            'priority'   => $ai['priority'],
            'ai_summary' => $ai['summary'],
            'ai_source'  => $ai['ai_source'],
        ]);

        return $this->load($ticket);
    }

    public function changeStatus(Ticket $ticket, string $to): Ticket
    {
        $from = $ticket->status;

        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw TicketException::invalidTransition($from, $to);
        }

        // Conditional update: fails if someone else changed the status meanwhile.
        $updated = Ticket::where('id', $ticket->id)->where('status', $from)->update(['status' => $to]);
        if ($updated === 0) {
            throw TicketException::invalidTransition($ticket->fresh()->status, $to);
        }

        return $this->load($ticket->fresh());
    }

    public function assign(Ticket $ticket, int $userId): Ticket
    {
        $updated = Ticket::where('id', $ticket->id)
            ->whereNull('assigned_to')
            ->update(['assigned_to' => $userId]);

        if ($updated === 0) {
            throw TicketException::alreadyAssigned();
        }

        return $this->load($ticket->fresh());
    }

    public function load(Ticket $ticket): Ticket
    {
        return $ticket->load('assignee');
    }
}
