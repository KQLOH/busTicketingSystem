<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignTicketRequest;
use App\Http\Requests\ListTicketsRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketService;

class TicketController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    public function index(ListTicketsRequest $request)
    {
        return TicketResource::collection($this->tickets->list(
            $request->input('status'),
            $request->input('q'),
            $request->integer('per_page', 20),
        ));
    }

    public function store(StoreTicketRequest $request)
    {
        $ticket = $this->tickets->create($request->validated());

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }

    public function show(Ticket $ticket)
    {
        return new TicketResource($this->tickets->load($ticket));
    }

    public function update(UpdateTicketStatusRequest $request, Ticket $ticket)
    {
        return new TicketResource($this->tickets->changeStatus($ticket, $request->validated('status')));
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket)
    {
        return new TicketResource($this->tickets->assign($ticket, $request->validated('assigned_to')));
    }

    public function destroy(Ticket $ticket)
    {
        $this->tickets->delete($ticket);

        return response()->noContent();
    }

    public function aiAnalyze(Ticket $ticket)
    {
        return new TicketResource($this->tickets->analyze($ticket));
    }
}
