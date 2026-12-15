<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\RouteController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['status' => 'ok']);

Route::get('/routes', [RouteController::class, 'index']);
Route::get('/routes/{route}/trips', [RouteController::class, 'trips']);
Route::get('/trips/{trip}/seats', [RouteController::class, 'seats']);

Route::get('/bookings', [BookingController::class, 'index']);
Route::post('/bookings', [BookingController::class, 'store']);
Route::get('/bookings/{booking}', [BookingController::class, 'show']);
Route::patch('/bookings/{booking}', [BookingController::class, 'update']);
Route::post('/bookings/{booking}/assign', [BookingController::class, 'assign']);
Route::post('/bookings/{booking}/ai-analyze', [BookingController::class, 'aiAnalyze']);

Route::get('/users', [UserController::class, 'index']);
Route::get('/stats', StatsController::class);
