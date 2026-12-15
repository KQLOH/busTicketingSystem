<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSeat extends Model
{
    public $timestamps = false;

    protected $fillable = ['booking_id', 'trip_id', 'seat_label'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
