<?php

use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebController::class, 'index']);
Route::get('/booking/{movieId}', [WebController::class, 'booking'])->whereNumber('movieId');
Route::get('/my-tickets', [WebController::class, 'myTickets']);
Route::get('/admin', [WebController::class, 'admin']);
