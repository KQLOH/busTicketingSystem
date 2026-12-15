<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'title', 'description', 'status', 'priority',
        'category', 'user_id', 'assigned_to', 'ai_summary', 'ai_source',
    ];
}
