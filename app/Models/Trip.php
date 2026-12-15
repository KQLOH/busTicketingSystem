<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $fillable = ['route_id', 'departs_at', 'bus_number', 'price'];

    protected $casts = ['departs_at' => 'datetime', 'price' => 'decimal:2'];

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }
}
