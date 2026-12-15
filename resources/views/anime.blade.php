@extends('layouts.main')

@section('content')
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -left-36 top-4 h-80 w-80 rounded-full bg-lime-soft/70 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-28 top-12 h-80 w-80 rounded-full bg-lime/15 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl px-6 pb-8 pt-4 lg:px-8">
        <div class="flex flex-col gap-6 rounded-[2rem] border border-white/80 bg-white/85 p-6 shadow-card backdrop-blur md:flex-row md:items-center md:justify-between md:p-8">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-lime/60 bg-lime-soft/50 px-3.5 py-1 text-xs font-extrabold text-forest">
                    <span class="h-1.5 w-1.5 rounded-full bg-green-text"></span>
                    Integrasi AniCine v2.1 · Nonton Anime Legal &amp; Free
                </div>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-charcoal sm:text-4xl">
                    Nonton Anime <span class="text-green-text">Free &amp; Legal</span>
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-gray-600">
                    Jelajahi katalog anime dari partner AniCine lengkap dengan tautan streaming resmi gratis (Muse Indonesia, Bstation, Crunchyroll),
                    serta jadwal tayang anime di bioskop Medan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ url('soundtracks') }}" class="inline-flex items-center gap-2 rounded-full bg-forest px-4 py-2.5 text-sm font-bold text-white transition hover:bg-teal">
                    <svg viewBox="0 0 24 24" class="h-4 w-4 text-lime" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 18V5l12-2v13" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="6" cy="18" r="3"/>
                        <circle cx="18" cy="16" r="3"/>
                    </svg>
                    Soundtrack Bioskop
                </a>
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-charcoal transition hover:border-forest hover:text-forest">
                    ← Kembali ke Bioskop
                </a>
            </div>
        </div>

        <!-- Tabs & Filters -->
        <div class="mt-6 flex flex-col gap-4 rounded-3xl border border-white/80 bg-white p-4 shadow-card sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2" id="anime-mode-tabs">
                    <button type="button" data-mode="catalog" class="chip is-active">Semua Katalog</button>
                    <button type="button" data-mode="trending" class="chip">Trending</button>
                    <button type="button" data-mode="theatrical" class="chip">Tayang Bioskop Medan</button>
                </div>
                <p id="anime-total-label" class="text-xs font-semibold text-gray-500">Memuat katalog…</p>
            </div>

            <form id="anime-filter-form" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <input type="search" id="anime-q" placeholder="Cari judul anime (Romaji / Inggris / Jepang)…"
                           class="w-full rounded-2xl border border-gray-200 bg-bg/60 px-4 py-2.5 text-sm font-medium text-charcoal outline-none transition focus:border-forest focus:bg-white">
                </div>
                <div>
                    <select id="anime-type" class="w-full rounded-2xl border border-gray-200 bg-bg/60 px-3.5 py-2.5 text-sm font-medium text-charcoal outline-none transition focus:border-forest focus:bg-white">
                        <option value="">Semua Tipe</option>
                    </select>
                </div>
                <div>
                    <select id="anime-genre" class="w-full rounded-2xl border border-gray-200 bg-bg/60 px-3.5 py-2.5 text-sm font-medium text-charcoal outline-none transition focus:border-forest focus:bg-white">
                        <option value="">Semua Genre</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <select id="anime-sort" class="w-full rounded-2xl border border-gray-200 bg-bg/60 px-3.5 py-2.5 text-sm font-medium text-charcoal outline-none transition focus:border-forest focus:bg-white">
                        <option value="score">Skor Tertinggi</option>
                        <option value="popularity">Terpopuler</option>
                        <option value="newest">Terbaru</option>
                        <option value="title">Judul A-Z</option>
                    </select>
                    <button type="submit" class="btn-lime shrink-0 !px-5 !py-2.5 text-sm">Cari</button>
                </div>
            </form>
        </div>

        <!-- Grid -->
        <div id="anime-grid" class="mt-6 grid gap-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"></div>

        <!-- Pagination -->
        <div id="anime-pagination" class="mt-8 flex flex-wrap items-center justify-center gap-2"></div>
    </div>
</section>

<!-- Detail & Streaming Modal -->
<div id="anime-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-[2rem] bg-white p-6 shadow-soft sm:p-8">
        <button type="button" id="anime-modal-close" class="absolute right-5 top-5 grid h-9 w-9 place-items-center rounded-full bg-bg text-charcoal transition hover:bg-lime-soft" aria-label="Tutup">
            ✕
        </button>
        <div id="anime-modal-body"></div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/anime.js') }}" defer></script>
@endsection
