<?php

use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['status' => 'ok']);

Route::get('/tickets', [TicketController::class, 'index']);
Route::post('/tickets', [TicketController::class, 'store']);
Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
Route::patch('/tickets/{ticket}', [TicketController::class, 'update']);
Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy']);
Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign']);
Route::post('/tickets/{ticket}/ai-analyze', [TicketController::class, 'aiAnalyze']);

Route::get('/users', [UserController::class, 'index']);
Route::get('/stats', StatsController::class);
