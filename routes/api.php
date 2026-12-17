<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BioskopController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PartnerApiController;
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
Route::get('bookings/{bookingCode}', [BookingController::class, 'show'])->where('bookingCode', '[A-Za-z0-9\-]+')->middleware('apiauth');
Route::post('bookings/{bookingId}/pay', [BookingController::class, 'pay'])->whereNumber('bookingId')->middleware('apiauth');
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

// Partner APIs (AniCine & Soundtrack Catalog)
Route::prefix('partner')->group(function () {
    Route::get('anime', [PartnerApiController::class, 'animeList']);
    Route::get('anime/meta', [PartnerApiController::class, 'animeMeta']);
    Route::get('anime/trending', [PartnerApiController::class, 'animeTrending']);
    Route::get('anime/theatrical', [PartnerApiController::class, 'animeTheatrical']);
    Route::get('anime/{id}', [PartnerApiController::class, 'animeDetail'])->whereNumber('id');

    Route::get('soundtracks', [PartnerApiController::class, 'soundtracks']);
    Route::get('soundtracks/{slugOrId}', [PartnerApiController::class, 'soundtrackDetail']);
    Route::get('soundtracks/{slugOrId}/audio', [PartnerApiController::class, 'soundtrackAudio']);
    Route::get('works', [PartnerApiController::class, 'soundtrackWorks']);

    Route::post('soundtracks/auth/login', [PartnerApiController::class, 'soundtrackLogin']);
    Route::post('soundtracks/auth/register', [PartnerApiController::class, 'soundtrackRegister']);
    Route::post('soundtracks/auth/refresh', [PartnerApiController::class, 'soundtrackRefresh']);
});
