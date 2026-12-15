<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\TicketAnalyzer;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status'   => ['nullable', 'in:open,in_progress,resolved,closed'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Ticket::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query->latest()->paginate($request->integer('per_page', 20));
    }

    public function store(StoreTicketRequest $request, TicketAnalyzer $analyzer)
    {
        $data = $request->validated();
        $ai = $analyzer->analyze($data['title'], $data['description']);

        $ticket = Ticket::create([
            ...$data,
            'category'   => $data['category'] ?? $ai['category'],
            'priority'   => $data['priority'] ?? $ai['priority'],
            'ai_summary' => $ai['summary'],
            'ai_source'  => $ai['ai_source'],
        ]);

        return response()->json(['data' => $ticket->refresh()], 201);
    }

    public function show(Ticket $ticket)
    {
        return response()->json(['data' => $ticket]);
    }

        private const TRANSITIONS = [
        'open'        => ['in_progress', 'closed'],
        'in_progress' => ['open', 'resolved'],
        'resolved'    => ['in_progress', 'closed'],
        'closed'      => [],
    ];

    public function update(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status'   => ['sometimes', Rule::in(array_keys(self::TRANSITIONS))],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);

        if (isset($data['status'])
            && $data['status'] !== $ticket->status
            && ! in_array($data['status'], self::TRANSITIONS[$ticket->status])) {
            $msg = "Cannot change status from {$ticket->status} to {$data['status']}";
            return response()->json([
                'message' => $msg,
                'errors'  => ['status' => [$msg]],
            ], 422);
        }

        $ticket->update($data);

        return response()->json(['data' => $ticket]);
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);

        // 只有还没被指派的单才会被更新；影响 0 行代表已被别人接走
        $updated = Ticket::where('id', $ticket->id)
            ->whereNull('assigned_to')
            ->update([
                'assigned_to' => $data['assigned_to'],
                'status'      => 'in_progress',
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Ticket already assigned'], 409);
        }

        return response()->json(['data' => $ticket->fresh()]);
    }

    /** Re-run the AI classifier (LLM, or rules fallback) on an existing ticket. */
    public function aiAnalyze(Ticket $ticket, TicketAnalyzer $analyzer)
    {
        $ai = $analyzer->analyze($ticket->title, $ticket->description);

        $ticket->update([
            'category'   => $ai['category'],
            'priority'   => $ai['priority'],
            'ai_summary' => $ai['summary'],
            'ai_source'  => $ai['ai_source'],
        ]);

        return response()->json(['data' => $ticket->fresh()]);
    }

    public function destroy(Ticket $ticket)
    {
        $ticket->delete();

        return response()->noContent();
    }
}