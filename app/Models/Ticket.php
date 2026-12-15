<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'title', 'description', 'status', 'assigned_to',
        'category', 'priority', 'ai_summary', 'ai_source',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->select(['id', 'name']);
    }
}
