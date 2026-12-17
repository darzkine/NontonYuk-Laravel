<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Renders the HTML shells; the page JS fetches data from /api/*.
 */
class WebController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'pageTitle' => 'NontonYuk — Pesan Tiket Bioskop Medan Tanpa Antre',
            'activePage' => 'now',
        ]);
    }

    public function booking(Request $request, int $movieId): View
    {
        return view('booking', [
            'pageTitle' => 'Pilih Kursi — NontonYuk',
            'activePage' => 'booking',
            'movieId' => $movieId,
            'initialShowtime' => (int) $request->query('showtime', 0),
        ]);
    }

    public function payment(string $bookingCode): View
    {
        return view('payment', [
            'pageTitle' => 'Pembayaran Tiket — NontonYuk',
            'activePage' => 'booking',
            'bookingCode' => strtoupper($bookingCode),
        ]);
    }

    public function myTickets(): View
    {
        return view('my_tickets', [
            'pageTitle' => 'Tiket Saya — NontonYuk',
            'activePage' => 'tickets',
        ]);
    }

    public function admin(): View
    {
        return view('admin.dashboard', [
            'pageTitle' => 'Admin Dashboard — NontonYuk',
            'activePage' => 'admin',
        ]);
    }

    public function anime(): View
    {
        return view('anime', [
            'pageTitle' => 'Nonton Anime Free — NontonYuk x AniCine',
            'activePage' => 'anime',
        ]);
    }

    public function soundtracks(): View
    {
        return view('soundtracks', [
            'pageTitle' => 'Soundtrack Bioskop & Anime — NontonYuk',
            'activePage' => 'soundtracks',
        ]);
    }
}
