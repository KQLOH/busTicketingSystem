<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingSeat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public const TRANSITIONS = [
        'open'        => ['in_progress'],
        'in_progress' => ['open', 'completed'],
        'completed'   => ['in_progress'],
    ];

    public function __construct(private BookingAnalyzer $analyzer) {}

    /** @return string[] seat labels already taken for a trip */
    public function takenSeats(int $tripId): array
    {
        return BookingSeat::where('trip_id', $tripId)
            ->orderBy('seat_label')
            ->pluck('seat_label')
            ->sort(SORT_NATURAL)
            ->values()
            ->all();
    }

    /**
     * Create a booking and its seats atomically. The UNIQUE(trip_id, seat_label)
     * index is the source of truth, so concurrent requests cannot double-book.
     */
    public function create(array $data): Booking
    {
        $booking = DB::transaction(function () use ($data) {
            $booking = Booking::create([
                'trip_id'   => $data['trip_id'],
                'customer_name' => $data['customer_name'],
                'notes'         => $data['notes'] ?? null,
                'status'        => 'open',
            ]);

            foreach ($data['seats'] as $label) {
                try {
                    $booking->seats()->create([
                        'trip_id' => $data['trip_id'],
                        'seat_label'  => $label,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    throw BookingException::seatTaken($label); // rolls the transaction back
                }
            }

            return $booking;
        });

        // AI runs after commit so a slow LLM call never holds the seats' transaction open.
        $this->analyze($booking);

        return $this->load($booking);
    }

    /** Run the analyzer on the booking's notes. Empty notes: skipped, returns false. */
    public function analyze(Booking $booking): bool
    {
        $notes = trim((string) $booking->notes);
        if ($notes === '') {
            return false;
        }

        $ai = $this->analyzer->analyze($notes);

        $booking->update([
            'ai_summary'  => $ai['summary'],
            'ai_category' => $ai['category'],
            'ai_source'   => $ai['ai_source'],
        ]);

        return true;
    }

    public function changeStatus(Booking $booking, string $to): Booking
    {
        $from = $booking->status;

        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw BookingException::invalidTransition($from, $to);
        }

        // Conditional update: fails if someone else changed the status meanwhile.
        $updated = Booking::where('id', $booking->id)->where('status', $from)->update(['status' => $to]);
        if ($updated === 0) {
            throw BookingException::invalidTransition($booking->fresh()->status, $to);
        }

        return $this->load($booking->fresh());
    }

    public function assign(Booking $booking, int $userId): Booking
    {
        $updated = Booking::where('id', $booking->id)
            ->whereNull('assigned_to')
            ->update(['assigned_to' => $userId]);

        if ($updated === 0) {
            throw BookingException::alreadyAssigned();
        }

        return $this->load($booking->fresh());
    }

    public function load(Booking $booking): Booking
    {
        return $booking->load(['trip.route', 'seats', 'assignee']);
    }
}
