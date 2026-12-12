<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BioskopController;
use App\Http\Controllers\Api\BookingController;
use Illuminate\Support\Facades\Route;

// Auth
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->middleware('apiauth');
Route::get('me', [AuthController::class, 'me'])->middleware('apiauth');

// Public catalogue
Route::get('movies/recommendations', [BioskopController::class, 'recommendations']);
Route::get('movies', [BioskopController::class, 'movies']);
Route::get('showtimes', [BioskopController::class, 'showtimes']);
Route::get('showtimes/{showtimeId}/seats', [BioskopController::class, 'seats'])->whereNumber('showtimeId');
Route::get('studios', [BioskopController::class, 'studios']);

// Customer bookings
Route::post('bookings', [BookingController::class, 'create'])->middleware('apiauth');
Route::post('bookings/{bookingId}/cancel', [BookingController::class, 'cancel'])->whereNumber('bookingId')->middleware('apiauth');
Route::get('my-bookings', [BookingController::class, 'index'])->middleware('apiauth');

// Admin area
Route::prefix('admin')->middleware('apiauth:admin')->group(function () {
    Route::get('dashboard', [AdminController::class, 'dashboard']);

    Route::get('movies', [AdminController::class, 'movies']);
    Route::post('movies', [AdminController::class, 'createMovie']);
    Route::put('movies/{id}', [AdminController::class, 'updateMovie'])->whereNumber('id');
    Route::delete('movies/{id}', [AdminController::class, 'deleteMovie'])->whereNumber('id');

    Route::get('showtimes', [AdminController::class, 'showtimes']);
    Route::post('showtimes', [AdminController::class, 'createShowtime']);
    Route::put('showtimes/{id}', [AdminController::class, 'updateShowtime'])->whereNumber('id');
    Route::delete('showtimes/{id}', [AdminController::class, 'deleteShowtime'])->whereNumber('id');

    Route::get('bookings', [AdminController::class, 'bookings']);
    Route::post('bookings/{id}/cancel', [AdminController::class, 'cancelBooking'])->whereNumber('id');
});
