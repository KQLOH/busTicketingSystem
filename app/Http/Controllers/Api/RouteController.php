<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RouteResource;
use App\Http\Resources\TripResource;
use App\Models\Route;
use App\Models\Trip;
use App\Services\BookingService;

class RouteController extends Controller
{
    public function index()
    {
        return RouteResource::collection(Route::orderBy('origin')->orderBy('destination')->paginate(20));
    }

    public function trips(Route $route)
    {
        return TripResource::collection($route->trips()->orderBy('departs_at')->paginate(20));
    }

    public function seats(Trip $trip, BookingService $bookings)
    {
        return response()->json(['data' => $bookings->takenSeats($trip->id)]);
    }
}
