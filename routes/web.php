<?php

use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebController::class, 'index']);
Route::get('/booking/{movieId}', [WebController::class, 'booking'])->whereNumber('movieId');
Route::get('/payment/{bookingCode}', [WebController::class, 'payment'])->where('bookingCode', '[A-Za-z0-9\-]+');
Route::get('/my-tickets', [WebController::class, 'myTickets']);
Route::get('/admin', [WebController::class, 'admin']);
Route::get('/anime', [WebController::class, 'anime']);
Route::get('/soundtracks', [WebController::class, 'soundtracks']);
