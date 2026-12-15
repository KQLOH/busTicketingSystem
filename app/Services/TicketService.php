<?php

namespace App\Services;

use App\Exceptions\TicketException;
use App\Models\Ticket;

class TicketService
{
    public const TRANSITIONS = [
        'open'        => ['in_progress'],
        'in_progress' => ['open', 'completed'],
        'completed'   => ['in_progress'],
    ];

    public function __construct(private TicketAnalyzer $analyzer) {}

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
