<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;

class StatsController extends Controller
{
    /** Booking counts per status. */
    public function __invoke()
    {
        $counts = Booking::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [];
        foreach (['open', 'in_progress', 'completed'] as $status) {
            $stats[$status] = (int) ($counts[$status] ?? 0);
        }

        return response()->json(['data' => $stats + ['total' => array_sum($stats)]]);
    }
}
