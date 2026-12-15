<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignBookingRequest;
use App\Http\Requests\ListBookingsRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingStatusRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(ListBookingsRequest $request)
    {
        $query = Booking::with(['trip.route', 'seats', 'assignee'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return BookingResource::collection($query->paginate($request->integer('per_page', 20)));
    }

    public function store(StoreBookingRequest $request)
    {
        $booking = $this->bookings->create($request->validated());

        return (new BookingResource($booking))->response()->setStatusCode(201);
    }

    public function show(Booking $booking)
    {
        return new BookingResource($this->bookings->load($booking));
    }

    public function update(UpdateBookingStatusRequest $request, Booking $booking)
    {
        return new BookingResource($this->bookings->changeStatus($booking, $request->validated('status')));
    }

    public function assign(AssignBookingRequest $request, Booking $booking)
    {
        return new BookingResource($this->bookings->assign($booking, $request->validated('assigned_to')));
    }

    public function aiAnalyze(Booking $booking)
    {
        $ran = $this->bookings->analyze($booking);

        $resource = new BookingResource($this->bookings->load($booking->fresh()));

        return $ran
            ? $resource
            : $resource->additional(['message' => 'Booking has no notes; AI analysis skipped']);
    }
}
