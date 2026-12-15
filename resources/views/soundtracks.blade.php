@extends('layouts.main')

@section('content')
<section class="relative overflow-hidden pb-24">
    <div class="pointer-events-none absolute -left-36 top-4 h-80 w-80 rounded-full bg-lime-soft/70 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-28 top-12 h-80 w-80 rounded-full bg-teal/15 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl px-6 pb-8 pt-4 lg:px-8">
        <div class="flex flex-col gap-6 rounded-[2rem] border border-white/80 bg-white/85 p-6 shadow-card backdrop-blur md:flex-row md:items-center md:justify-between md:p-8">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-teal/25 bg-lime-soft/50 px-3.5 py-1 text-xs font-extrabold text-forest">
                    <span class="h-1.5 w-1.5 rounded-full bg-teal"></span>
                    Integrasi Soundtrack Catalog API · Bioskop &amp; Anime
                </div>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-charcoal sm:text-4xl">
                    Soundtrack <span class="text-green-text">Bioskop &amp; Layar</span>
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-gray-600">
                    Dengarkan katalog OST film bioskop dan anime lengkap dengan info komposer, adegan kemunculan, serta pemutar audio terproteksi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div id="st-auth-bar" class="flex items-center gap-2"></div>
                <a href="{{ url('anime') }}" class="inline-flex items-center gap-2 rounded-full border border-forest/20 bg-white px-4 py-2.5 text-sm font-bold text-forest transition hover:bg-lime-soft/40">
                    Nonton Anime Free
                </a>
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-charcoal transition hover:border-forest hover:text-forest">
                    ← Bioskop
                </a>
            </div>
        </div>

        <!-- Tabs & Filters -->
        <div class="mt-6 flex flex-col gap-4 rounded-3xl border border-white/80 bg-white p-4 shadow-card sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2" id="st-media-tabs">
                    <button type="button" data-media="FILM" class="chip is-active">Film Bioskop</button>
                    <button type="button" data-media="ANIME" class="chip">Anime</button>
                    <button type="button" data-media="" class="chip">Semua Karya</button>
                </div>
                <p id="st-total-label" class="text-xs font-semibold text-gray-500">Memuat katalog soundtrack…</p>
            </div>

            <form id="st-filter-form" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <input type="search" id="st-q" placeholder="Cari judul lagu, film bioskop, atau artis…"
                           class="w-full rounded-2xl border border-gray-200 bg-bg/60 px-4 py-2.5 text-sm font-medium text-charcoal outline-none transition focus:border-forest focus:bg-white">
                </div>
                <div>
                    <select id="st-usage" class="w-full rounded-2xl border border-gray-200 bg-bg/60 px-3.5 py-2.5 text-sm font-medium text-charcoal outline-none transition focus:border-forest focus:bg-white">
                        <option value="">Semua Jenis Lagu</option>
                        <option value="THEME_SONG">Theme Song</option>
                        <option value="BGM">BGM / Score</option>
                        <option value="SCORE_COMPOSER">Score Composer</option>
                        <option value="OST_ALBUM">OST Album</option>
                        <option value="OST_TRACK">OST Track</option>
                        <option value="OPENING">Opening</option>
                        <option value="ENDING">Ending</option>
                        <option value="INSERT_SONG">Insert Song</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 rounded-2xl border border-gray-200 bg-bg/60 px-3.5 py-2.5">
                    <input type="checkbox" id="st-has-audio" class="h-4 w-4 accent-forest">
                    <label for="st-has-audio" class="text-xs font-bold text-charcoal">Hanya yang ada audio</label>
                </div>
                <div>
                    <button type="submit" class="btn-lime w-full justify-center !py-2.5 text-sm">Cari Soundtrack</button>
                </div>
            </form>
        </div>

        <!-- Grid -->
        <div id="st-grid" class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3"></div>

        <!-- Pagination -->
        <div id="st-pagination" class="mt-8 flex flex-wrap items-center justify-center gap-2"></div>
    </div>
</section>

<!-- Sticky Audio Player -->
<div id="st-player-bar" class="fixed inset-x-0 bottom-0 z-40 hidden border-t border-gray-200 bg-white/95 px-4 py-3 shadow-[0_-10px_40px_-15px_rgba(19,78,42,0.2)] backdrop-blur">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 sm:flex-row">
        <div class="flex items-center gap-3">
            <img id="st-player-cover" src="" alt="" class="h-12 w-12 rounded-xl bg-bg object-cover">
            <div>
                <p id="st-player-title" class="text-sm font-extrabold text-charcoal">-</p>
                <p id="st-player-meta" class="text-xs font-semibold text-gray-500">-</p>
            </div>
        </div>
        <div class="flex w-full items-center gap-3 sm:w-auto sm:min-w-[340px]">
            <audio id="st-audio-el" controls class="h-10 w-full"></audio>
            <button type="button" id="st-player-close" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-bg text-xs font-bold text-charcoal hover:bg-gray-200" aria-label="Tutup pemutar">✕</button>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="st-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-[2rem] bg-white p-6 shadow-soft sm:p-8">
        <button type="button" id="st-detail-close" class="absolute right-5 top-5 grid h-9 w-9 place-items-center rounded-full bg-bg text-charcoal transition hover:bg-lime-soft" aria-label="Tutup">✕</button>
        <div id="st-detail-body"></div>
    </div>
</div>

<!-- Soundtrack Auth Modal -->
<div id="st-auth-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div class="relative w-full max-w-md rounded-[2rem] bg-white p-6 shadow-soft sm:p-8">
        <button type="button" id="st-auth-close" class="absolute right-5 top-5 grid h-9 w-9 place-items-center rounded-full bg-bg text-charcoal transition hover:bg-lime-soft" aria-label="Tutup">✕</button>
        <p class="text-xs font-extrabold uppercase tracking-wider text-green-text">Gated Audio Player</p>
        <h2 id="st-auth-title" class="mt-1 text-2xl font-extrabold text-charcoal">Masuk Akun Soundtrack</h2>
        <p class="mt-1 text-xs text-gray-500">Server Soundtrack memerlukan login untuk memutar file audio penuh.</p>

        <div class="mt-4 flex gap-2 rounded-2xl bg-bg p-1">
            <button type="button" id="st-tab-login" class="flex-1 rounded-xl bg-white py-2 text-xs font-extrabold text-forest shadow-sm">Masuk</button>
            <button type="button" id="st-tab-register" class="flex-1 rounded-xl py-2 text-xs font-bold text-gray-500">Daftar Baru</button>
        </div>

        <form id="st-auth-form" class="mt-4 space-y-3">
            <div id="st-reg-fields" class="hidden space-y-3">
                <input type="text" id="st-auth-username" placeholder="Username (min. 3 karakter)" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-forest">
                <input type="email" id="st-auth-email" placeholder="Email aktif" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-forest">
                <input type="text" id="st-auth-fullname" placeholder="Nama lengkap (opsional)" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-forest">
            </div>
            <div id="st-login-fields">
                <input type="text" id="st-auth-identifier" placeholder="Email atau username" class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-forest">
            </div>
            <input type="password" id="st-auth-password" placeholder="Kata sandi (min. 8 karakter)" required class="w-full rounded-2xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-forest">
            <p id="st-auth-error" class="hidden text-xs font-bold text-red-600"></p>
            <button type="submit" id="st-auth-submit" class="btn-lime w-full justify-center !py-3 text-sm">Masuk &amp; Putar Audio</button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/soundtracks.js') }}" defer></script>
@endsection
