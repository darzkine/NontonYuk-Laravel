@extends('layouts.main')

@section('content')
<script>
    window.NY_BOOKING = {
        movieId: {{ (int) $movieId }},
        initialShowtime: {{ (int) ($initialShowtime ?? 0) }}
    };
</script>

<section class="relative overflow-hidden pb-10">
    <!-- Blurred poster header -->
    <div class="absolute inset-0 -z-10">
        <img id="movie-backdrop" alt="" aria-hidden="true" class="h-full w-full scale-110 object-cover opacity-25 blur-2xl">
        <div class="absolute inset-0 bg-gradient-to-b from-bg/40 via-bg/85 to-bg"></div>
    </div>

    <div class="mx-auto max-w-7xl px-6 pt-8 lg:px-8">
        <a href="{{ url('/') }}#now-showing" class="inline-flex items-center gap-2 text-sm font-semibold text-charcoal/60 transition hover:text-forest">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H6M11 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Kembali ke daftar film
        </a>

        <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-end">
            <div id="movie-poster" class="w-28 shrink-0 sm:w-36">
                <div class="skeleton aspect-[2/3] w-full rounded-2xl"></div>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Pilih kursi</span>
                    <span id="movie-age" class="badge-lime">R13+</span>
                </div>
                <h1 id="movie-title" class="mt-3 text-3xl font-extrabold leading-tight tracking-tight text-charcoal md:text-4xl">Memuat film…</h1>
                <p id="movie-meta" class="mt-2 text-sm font-medium text-gray-500">—</p>
                <p id="movie-overview" class="mt-3 max-w-2xl text-sm leading-relaxed text-gray-600"></p>
            </div>
        </div>
    </div>
</section>

<!-- Filters -->
<section class="pb-8">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="card-soft p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-charcoal/40">Pilih tanggal</p>
                <p class="text-[11px] font-semibold text-lime-700">Semua jam WIB</p>
            </div>

            <div id="date-strip" class="mt-3 flex gap-2 overflow-x-auto pb-1 no-scrollbar" role="tablist" aria-label="Pilih tanggal tayang"></div>

            <div class="mt-4 grid gap-2.5 sm:grid-cols-3">
                <select id="filter-kecamatan" class="input-pill" aria-label="Filter kecamatan">
                    <option value="">Semua kecamatan</option>
                </select>
                <select id="filter-cinema" class="input-pill" aria-label="Filter bioskop">
                    <option value="">Semua bioskop</option>
                </select>
                <select id="filter-type" class="input-pill" aria-label="Filter tipe studio">
                    <option value="">Semua tipe studio</option>
                </select>
            </div>
        </div>
    </div>
</section>

<!-- Showtimes -->
<section class="pb-10">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-charcoal">Jadwal tayang</h2>
                <p class="mt-1 text-sm text-gray-500">Pilih jam, lalu tentukan kursimu di bawah.</p>
            </div>
            <button type="button" id="reload-showtimes" class="btn-outline px-4 py-2 text-xs">Muat ulang</button>
        </div>

        <div id="showtime-list" class="mt-5 space-y-3"></div>
    </div>
</section>

<!-- Seat map + summary -->
<section id="seat-section" class="scroll-mt-28 pb-28 lg:pb-16">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-[1.55fr_1fr]">
            <div class="card-soft p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-charcoal">Denah kursi</h2>
                        <p id="seat-caption" class="mt-1 text-sm text-gray-500">Pilih jam tayang untuk melihat kursi yang tersedia.</p>
                    </div>
                    <span id="seat-counter" class="badge-lime">0 / 6 kursi</span>
                </div>

                <div id="seat-empty" class="mt-6 rounded-2xl border border-dashed border-gray-300 bg-bg/60 px-5 py-14 text-center">
                    <p class="text-sm font-semibold text-charcoal/60">Belum ada jadwal dipilih</p>
                    <p class="mt-1 text-xs text-gray-400">Jam tayang yang kamu pilih akan menampilkan denah kursi studio.</p>
                </div>

                <div id="seat-loading" class="mt-6 hidden">
                    <div class="skeleton mx-auto h-4 w-2/3"></div>
                    <div class="mx-auto mt-6 grid max-w-md grid-cols-5 gap-2">
                        @for ($i = 0; $i < 20; $i++)
                            <div class="skeleton aspect-square w-full rounded-lg"></div>
                        @endfor
                    </div>
                </div>

                <div id="seat-map" class="mt-6 hidden">
                    <div class="relative mx-auto max-w-lg">
                        <div class="screen-glow pointer-events-none absolute -inset-x-6 -top-4 h-24"></div>
                        <svg viewBox="0 0 400 36" class="relative w-full" aria-hidden="true">
                            <path d="M4 34 Q200 -6 396 34" fill="none" stroke="#9EE82A" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                        <p class="mt-1 text-center text-[10px] font-bold uppercase tracking-[0.3em] text-gray-400">Layar</p>
                    </div>

                    <div id="seat-rows" class="mt-8 space-y-2"></div>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-4 text-[11px] font-semibold text-gray-500">
                        <span class="inline-flex items-center gap-2"><span class="h-4 w-4 rounded-md border border-gray-300 bg-white"></span> Tersedia</span>
                        <span class="inline-flex items-center gap-2"><span class="h-4 w-4 rounded-md bg-lime"></span> Dipilih</span>
                        <span class="inline-flex items-center gap-2"><span class="h-4 w-4 rounded-md bg-gray-400"></span> Terisi</span>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="rounded-3xl bg-charcoal p-6 text-white shadow-[0_30px_60px_-30px_rgba(26,29,31,0.8)]">
                    <div class="flex items-center justify-between">
                        <span class="badge-lime">Ringkasan</span>
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30">WIB</span>
                    </div>

                    <h3 id="sum-movie" class="mt-4 text-lg font-extrabold leading-tight tracking-tight">—</h3>
                    <p id="sum-studio" class="mt-1 text-sm text-white/50">Pilih jadwal dulu</p>
                    <p id="sum-time" class="mt-0.5 text-sm font-semibold text-lime">—</p>

                    <div class="mt-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/35">Kursi dipilih</p>
                        <div id="sum-seats" class="mt-2 flex flex-wrap gap-1.5">
                            <span class="text-sm text-white/35">Belum ada kursi</span>
                        </div>
                    </div>

                    <div class="mt-5 space-y-2 border-t border-white/10 pt-4 text-sm">
                        <div class="flex items-center justify-between text-white/60">
                            <span>Harga per kursi</span>
                            <span id="sum-unit">Rp0</span>
                        </div>
                        <div class="flex items-center justify-between text-white/60">
                            <span>Jumlah kursi</span>
                            <span id="sum-count">0</span>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-sm font-semibold text-white/80">Total bayar</span>
                            <span id="sum-total" class="text-xl font-extrabold text-lime">Rp0</span>
                        </div>
                    </div>

                    <button type="button" id="btn-book" class="btn-lime mt-5 w-full" disabled>
                        <span data-submit-label>Konfirmasi &amp; Bayar Tiket</span>
                        <span data-submit-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-forest/30 border-t-forest"></span>
                    </button>

                    <p class="mt-3 text-center text-[11px] leading-relaxed text-white/30">
                        Pembayaran disimulasikan. E-ticket langsung terbit setelah konfirmasi.
                    </p>
                </div>

                <p class="mt-3 px-2 text-center text-[11px] text-gray-400">Maksimal 6 kursi per transaksi.</p>
            </aside>
        </div>
    </div>
</section>

<!-- Mobile checkout bar -->
<div id="mobile-bar" class="fixed inset-x-0 bottom-0 z-40 hidden border-t border-gray-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
    <div class="flex items-center gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Total</p>
            <p id="mobile-total" class="text-lg font-extrabold text-charcoal">Rp0</p>
        </div>
        <button type="button" id="mobile-book" class="btn-lime flex-1">Pilih kursi</button>
    </div>
</div>

<!-- E-ticket modal -->
<div id="eticket-modal" class="fixed inset-0 z-[85] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="eticket-title">
    <div class="absolute inset-0 bg-charcoal/60 backdrop-blur-sm" data-eticket-close></div>
    <div class="relative mx-auto mt-16 w-[92%] max-w-md">
        <div class="overflow-hidden rounded-3xl bg-white shadow-soft">
            <div class="bg-forest px-6 py-5 text-white">
                <div class="flex items-center justify-between">
                    <span class="badge-lime">E-Ticket</span>
                    <button type="button" data-eticket-close class="rounded-full p-1 text-white/50 transition hover:text-white" aria-label="Tutup">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
                    </button>
                </div>
                <h2 id="eticket-title" class="mt-3 text-xl font-extrabold leading-tight">Tiket kamu sudah terbit!</h2>
                <p class="mt-1 text-sm text-white/60">Tunjukkan kode ini di pintu studio.</p>
            </div>

            <div class="px-6 py-5">
                <p id="et-movie" class="text-lg font-extrabold tracking-tight text-charcoal">—</p>
                <p id="et-meta" class="mt-1 text-sm text-gray-500">—</p>

                <div class="mt-4 grid grid-cols-2 gap-3 rounded-2xl bg-bg p-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kode booking</p>
                        <p id="et-code" class="mt-0.5 font-mono text-sm font-bold text-forest">—</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Total</p>
                        <p id="et-total" class="mt-0.5 text-sm font-extrabold text-charcoal">—</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kursi</p>
                        <p id="et-seats" class="mt-0.5 text-sm font-bold text-charcoal">—</p>
                    </div>
                </div>

                <div class="barcode mt-4 h-12 w-full rounded opacity-80" aria-hidden="true"></div>

                <div class="mt-5 flex gap-2">
                    <a href="{{ url('my-tickets') }}" class="btn-lime flex-1">Lihat Tiket Saya</a>
                    <button type="button" data-eticket-close class="btn-outline px-5">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="{{ url('assets/js/booking.js') }}"></script>
@endsection
