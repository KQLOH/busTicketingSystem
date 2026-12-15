<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Domain error that maps to an HTTP status and the standard {"message","errors"?} body. */
class BookingException extends RuntimeException
{
    public function __construct(string $message, private int $status, private array $errors = [])
    {
        parent::__construct($message);
    }

    public static function seatTaken(string $seat): self
    {
        return new self("Seat {$seat} is already booked", 409);
    }

    public static function invalidTransition(string $from, string $to): self
    {
        $msg = "Cannot change status from {$from} to {$to}";

        return new self($msg, 400, ['status' => [$msg]]);
    }

    public static function alreadyAssigned(): self
    {
        return new self('Booking already assigned', 409);
    }

    public function render(): JsonResponse
    {
        $body = ['message' => $this->getMessage()];
        if ($this->errors) {
            $body['errors'] = $this->errors;
        }

        return response()->json($body, $this->status);
    }
}
