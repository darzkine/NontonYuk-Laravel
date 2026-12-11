@extends('layouts.main')

@section('content')
<section class="relative overflow-hidden pt-10">
    <div class="pointer-events-none absolute -right-24 -top-10 h-72 w-72 rounded-full bg-lime/15 blur-3xl"></div>

    <div class="mx-auto max-w-5xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="fade-up">
                <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> E-Ticket</span>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-charcoal md:text-4xl">
                    Tiket Saya <span class="text-green-text">siap ditunjukkan</span>
                </h1>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-gray-600">
                    Semua tiket yang pernah kamu pesan ada di sini. Tunjukkan kode booking dan barcode-nya di pintu studio.
                </p>
            </div>

            <div class="fade-up flex items-center gap-2 no-print">
                <button type="button" id="print-tickets" class="btn-outline px-5 py-2.5 text-sm">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M7 9V4h10v5"/><rect x="4" y="9" width="16" height="7" rx="2"/><path d="M7 16h10v4H7z"/>
                    </svg>
                    Cetak
                </button>
                <a href="{{ url('/') }}#now-showing" class="btn-lime px-5 py-2.5 text-sm">Pesan lagi</a>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap items-center gap-3 no-print">
            <div class="relative flex-1 min-w-[12rem]">
                <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-charcoal/35" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4" stroke-linecap="round"/>
                </svg>
                <input id="ticket-search" type="search" class="input-pill pl-11" placeholder="Cari kode booking atau judul film…" aria-label="Cari tiket">
            </div>
            <span id="ticket-count" class="text-xs font-semibold text-gray-400"></span>
        </div>

        <div id="tickets-list" class="mt-6 space-y-4 pb-16"></div>
    </div>
</section>

@endsection

@section('scripts')
<script>
    window.NY_REQUIRE_AUTH = true;
</script>
<script src="{{ url('assets/js/tickets.js') }}"></script>
@endsection
