@extends('layouts.main')

@section('content')

<!-- ============================= HERO ============================= -->
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -left-40 top-10 h-96 w-96 rounded-full bg-lime-soft/60 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-32 bottom-0 h-[420px] w-[420px] rounded-full bg-lime/10 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl px-6 pb-6 pt-2 md:pt-3 lg:px-8">
        <div class="grid items-center gap-10 lg:grid-cols-[1.02fr_0.98fr] lg:gap-12">
            <!-- Copy -->
            <div class="fade-up">
                <span class="inline-flex items-center gap-2 rounded-full border border-lime/60 bg-white/70 px-4 py-1.5 text-xs font-bold text-forest">
                    <span class="h-1.5 w-1.5 rounded-full bg-lime"></span>
                    Bioskop Medan · E-Ticket Instan
                </span>

                <h1 class="mt-5 text-[2.25rem] font-extrabold leading-[1.05] tracking-tight text-charcoal sm:text-5xl md:text-6xl">
                    Pesan Tiket Bioskop
                    <span class="block text-green-text">Medan Tanpa Antre</span>
                </h1>

                <p class="mt-5 max-w-lg text-sm leading-relaxed text-gray-600 md:text-base">
                    Pilih film favoritmu, intip kursi yang masih kosong, lalu kunci tiketnya dalam hitungan detik.
                    E-ticket langsung masuk ke ponselmu — cukup tunjukkan di pintu studio.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#now-showing" class="btn-lime">
                        Pesan Sekarang
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h13M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                    <a href="#jadwal" class="group inline-flex items-center gap-3 text-sm font-bold text-forest">
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-forest text-lime transition group-hover:scale-105">
                            <svg viewBox="0 0 24 24" class="ml-0.5 h-4 w-4" fill="currentColor" aria-hidden="true">
                                <path d="M8 5.5v13l11-6.5-11-6.5Z"/>
                            </svg>
                        </span>
                        Lihat Jadwal
                    </a>
                    <a href="{{ url('anime') }}" class="inline-flex items-center gap-2 rounded-full border border-forest/20 bg-white/90 px-4 py-2.5 text-sm font-bold text-forest shadow-sm transition hover:border-forest hover:bg-lime-soft/50">
                        <svg viewBox="0 0 24 24" class="h-4 w-4 text-green-text" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="3"/>
                            <path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none"/>
                        </svg>
                        Nonton Anime
                        <span class="rounded-full bg-lime px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-forest">Free</span>
                    </a>
                    <a href="{{ url('soundtracks') }}" class="inline-flex items-center gap-2 rounded-full border border-teal/25 bg-forest px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-teal">
                        <svg viewBox="0 0 24 24" class="h-4 w-4 text-lime" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M9 18V5l12-2v13" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="6" cy="18" r="3"/>
                            <circle cx="18" cy="16" r="3"/>
                        </svg>
                        Soundtrack Bioskop
                    </a>
                </div>

                <div class="mt-8 h-px w-full max-w-md bg-gradient-to-r from-gray-300/80 to-transparent"></div>

                <div class="mt-5 flex max-w-md flex-wrap gap-2">
                    @php
                        $heroTags = [
                            ['label' => 'Medan Timur', 'kind' => 'kecamatan', 'value' => 'Medan Timur'],
                            ['label' => 'Medan Selayang', 'kind' => 'kecamatan', 'value' => 'Medan Selayang'],
                            ['label' => 'Regular 2D', 'kind' => 'studio_type', 'value' => 'Regular 2D'],
                            ['label' => 'The Premiere', 'kind' => 'studio_type', 'value' => 'The Premiere'],
                            ['label' => 'SU / R13+', 'kind' => 'age_rating', 'value' => 'R13+'],
                        ];
                    @endphp
                    @foreach ($heroTags as $tag)
                        <button type="button" class="chip" data-hero-filter="{{ $tag['kind'] }}" data-value="{{ $tag['value'] }}">
                            {{ $tag['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Visual -->
            <div class="fade-up relative mx-auto h-[390px] w-full max-w-[490px] sm:h-[430px]">
                <div class="pointer-events-none absolute inset-0 grid place-items-center">
                    <div class="aspect-square h-[96%] rounded-full border border-lime-300/40"></div>
                    <div class="absolute aspect-square h-[78%] rounded-full border border-lime-300/50"></div>
                    <div class="absolute aspect-square h-[58%] rounded-full border border-lime-300/60"></div>
                    <div class="absolute aspect-square h-[74%] rounded-full bg-lime/5"></div>
                </div>

                <!-- Occupancy card -->
                <div class="absolute left-0 top-1 z-30 w-[8.5rem] rounded-2xl bg-white/95 p-3 shadow-card ring-1 ring-black/5 backdrop-blur">
                    <p class="text-[9px] font-extrabold uppercase tracking-[0.14em] text-charcoal/45">Occupancy</p>
                    <div id="hero-occupancy" class="mt-2 flex h-12 items-end gap-1" aria-hidden="true"></div>
                    <p id="hero-occupancy-label" class="mt-2 text-[10px] font-semibold text-charcoal/45">memuat data…</p>
                </div>

                <!-- Ticket cards -->
                <div class="absolute inset-0 grid place-items-center">
                    <div class="relative w-[84%] max-w-[360px]">
                        <div class="relative z-10 -rotate-6 rounded-3xl bg-lime p-5 pb-12 shadow-[0_30px_60px_-30px_rgba(19,78,42,0.55)] ring-1 ring-white/50">
                            <div class="flex items-start justify-between">
                                <p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-forest/70">E-Ticket Pass</p>
                                <svg viewBox="0 0 24 24" class="h-6 w-6 text-forest/80" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path d="M4 9.5A1.5 1.5 0 0 1 5.5 8h13A1.5 1.5 0 0 1 20 9.5v1.3a2.2 2.2 0 0 0 0 4.4v1.3a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-1.3a2.2 2.2 0 0 0 0-4.4V9.5Z"/>
                                    <path d="M12 9v1.5M12 13.5V15" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <p id="hero-movie-title" class="mt-3 line-clamp-2 text-xl font-extrabold leading-tight tracking-tight text-forest">Dune: Part Two</p>
                            <div class="mt-4 flex items-end justify-between gap-3">
                                <div>
                                    <p class="text-[9px] font-bold uppercase tracking-wider text-forest/55">Studio</p>
                                    <p id="hero-studio" class="text-sm font-bold text-forest">CP-Premiere 1</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[9px] font-bold uppercase tracking-wider text-forest/55">Jam</p>
                                    <p id="hero-time" class="text-sm font-bold text-forest">16:00 · Hari ini</p>
                                </div>
                            </div>
                            <div class="mt-4 flex items-center gap-3">
                                <div class="barcode h-8 flex-1 opacity-70"></div>
                                <p class="text-[9px] font-extrabold tracking-[0.2em] text-forest/50">NY·3801</p>
                            </div>
                        </div>

                        <div class="relative z-20 -mt-10 ml-auto w-[90%] rotate-[4deg] rounded-3xl bg-forest p-5 text-white shadow-[0_30px_60px_-30px_rgba(19,78,42,0.7)]">
                            <div class="flex items-center justify-between">
                                <p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-lime/80">Seat Summary</p>
                                <span class="rounded-full bg-white/10 px-2 py-0.5 text-[9px] font-bold text-lime">PAID</span>
                            </div>
                            <div id="hero-seats" class="mt-3 flex flex-wrap gap-1.5">
                                <span class="rounded-lg bg-lime px-2 py-1 text-[11px] font-extrabold text-forest">B3</span>
                                <span class="rounded-lg bg-lime px-2 py-1 text-[11px] font-extrabold text-forest">B4</span>
                            </div>
                            <div class="mt-4 flex items-end justify-between gap-3">
                                <div>
                                    <p class="text-[9px] font-bold uppercase tracking-wider text-white/45">Kode booking</p>
                                    <p id="hero-code" class="font-mono text-xs font-bold tracking-wider text-lime">TIX-••••••-•••••</p>
                                </div>
                                <div class="text-right">
                                    <p id="hero-total-label" class="text-[9px] font-bold uppercase tracking-wider text-white/45">Total</p>
                                    <p id="hero-total" class="text-base font-extrabold text-white">Rp90.000</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="absolute bottom-[10%] right-1 z-30 grid h-14 w-14 place-items-center rounded-full bg-lime shadow-soft ring-4 ring-white/60" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-6 w-6 text-forest" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M4 9.5A1.5 1.5 0 0 1 5.5 8h13A1.5 1.5 0 0 1 20 9.5v1.3a2.2 2.2 0 0 0 0 4.4v1.3a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-1.3a2.2 2.2 0 0 0 0-4.4V9.5Z"/>
                        <path d="M12 9v1.5M12 13.5V15" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========================== PARTNERS ========================== -->
<section class="pb-6 pt-4">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <p class="text-center text-[11px] font-bold uppercase tracking-[0.22em] text-charcoal/35">Jaringan Bioskop Mitra</p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-3" role="group" aria-label="Filter jadwal per bioskop mitra">
            <button type="button" data-partner="cinema" data-value="Cinema XXI" aria-pressed="false" class="partner-btn text-xl font-extrabold tracking-tight sm:text-2xl">Cinema XXI</button>
            <button type="button" data-partner="cinema" data-value="CGV" aria-pressed="false" class="partner-btn text-xl font-black italic tracking-tighter sm:text-2xl">CGV</button>
            <button type="button" data-partner="cinema" data-value="Cinepolis" aria-pressed="false" class="partner-btn text-xl font-semibold tracking-wide sm:text-2xl">Cinépolis</button>
            <button type="button" data-partner="studio_type" data-value="The Premiere" aria-pressed="false" class="partner-btn text-lg font-serif font-bold uppercase tracking-[0.2em] sm:text-xl">The Premiere</button>
            <button type="button" data-partner="studio_type" data-value="Macro XE" aria-pressed="false" class="partner-btn text-xl font-black tracking-tighter sm:text-2xl">Macro XE</button>
        </div>
        <p class="mt-3 text-center text-[11px] text-charcoal/40">Klik logo untuk melihat jadwal di bioskop tersebut</p>
    </div>
</section>

<!-- ========================= NOW SHOWING ========================= -->
<section id="now-showing" class="scroll-mt-28 py-16 md:py-24">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="fade-up">
                <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Now Showing</span>
                <h2 class="mt-4 max-w-xl text-3xl font-bold leading-tight tracking-tight text-charcoal md:text-4xl">
                    Film pilihan <span class="text-green-text">minggu ini</span> di Medan
                </h2>
            </div>
            <p class="fade-up max-w-xs text-sm leading-relaxed text-gray-500">
                Empat studio, satu kota. Pilih jam tayang yang pas, sisa kursi selalu diperbarui.
            </p>
        </div>

        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-charcoal/35" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4" stroke-linecap="round"/>
                </svg>
                <input id="movie-search" type="search" class="input-pill pl-11" placeholder="Cari judul film, misal Dune atau Agak Laen…" aria-label="Cari film">
            </div>
            <div class="flex gap-3">
                <select id="age-filter" class="input-pill sm:w-44" aria-label="Filter rating usia">
                    <option value="">Semua rating</option>
                    <option value="SU">SU — Semua umur</option>
                    <option value="R13+">R13+ — 13 tahun</option>
                    <option value="D17+">D17+ — 17 tahun</option>
                    <option value="D21+">D21+ — 21 tahun</option>
                </select>
                <button type="button" id="reset-movies" class="btn-outline shrink-0 px-5" aria-label="Atur ulang filter film">Reset</button>
            </div>
        </div>

        <div id="movie-grid" class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4"></div>

        <div class="mt-10 flex justify-center">
            <button type="button" id="load-more" class="btn-lime px-7">
                Lihat Semua Film
            </button>
        </div>
    </div>
</section>

<!-- ========================== BENEFITS ========================== -->
<section class="pb-16 md:pb-24">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="fade-up">
                <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Kenapa NontonYuk</span>
                <h2 class="mt-4 max-w-2xl text-3xl font-bold leading-tight tracking-tight text-charcoal md:text-4xl">
                    Semua yang kamu butuh untuk <span class="text-teal">nonton tanpa ribet</span>
                </h2>
            </div>
            <p class="fade-up max-w-xs text-sm text-gray-500">Tiga langkah, nol antrean. Sesederhana itu.</p>
        </div>

        <div class="mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <!-- Card 1: Pesan dalam 3 langkah -->
            <article class="fade-up relative flex flex-col justify-between overflow-hidden rounded-3xl bg-lime-soft p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="badge-forest">Paling sering dipakai</span>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-forest/10 text-forest">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M13 2L4 14h7l-1 8 10-12h-7l0-8Z" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>

                <div class="relative my-6 h-32">
                    <div class="absolute left-1 top-3 h-24 w-36 rotate-[-6deg] rounded-2xl bg-white p-3 shadow-card ring-1 ring-forest/10">
                        <div class="flex h-full flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="h-2 w-14 rounded-full bg-lime"></span>
                                <span class="rounded bg-lime-soft px-1.5 py-0.5 text-[9px] font-extrabold text-forest">B3·B4</span>
                            </div>
                            <div class="h-2 w-20 rounded-full bg-gray-200"></div>
                            <div class="barcode h-5 w-full opacity-65"></div>
                        </div>
                    </div>
                    <div class="absolute bottom-1 right-1 grid h-16 w-16 place-items-center rounded-2xl bg-forest text-lime shadow-card">
                        <svg viewBox="0 0 24 24" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M4 9.5A1.5 1.5 0 0 1 5.5 8h13A1.5 1.5 0 0 1 20 9.5v1.3a2.2 2.2 0 0 0 0 4.4v1.3a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-1.3a2.2 2.2 0 0 0 0-4.4V9.5Z"/>
                            <path d="m9.5 12.5 1.8 1.8 3.5-3.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <span class="absolute right-3 top-1 h-2.5 w-2.5 rounded-full bg-lime"></span>
                </div>

                <div>
                    <h3 class="text-lg font-extrabold tracking-tight text-forest">Pesan dalam 3 langkah</h3>
                    <p class="mt-2 text-sm leading-relaxed text-forest/75">Pilih film, pilih kursi, terima e-ticket. Tanpa daftar panjang, tanpa antre loket.</p>
                </div>
            </article>

            <!-- Card 2: Denah Kursi Real-Time -->
            <article class="fade-up relative flex flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-lime-300 via-lime-400 to-green-500 p-6 text-forest">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center rounded-full bg-forest/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-forest">Anti Double-Book</span>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-forest text-lime shadow-sm">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M6 10V7a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3" stroke-linecap="round"/>
                            <rect x="4.5" y="10" width="15" height="5.5" rx="1.8"/>
                            <path d="M6.5 15.5V19M17.5 15.5V19" stroke-linecap="round"/>
                        </svg>
                    </span>
                </div>

                <div class="my-6 flex h-32 flex-col justify-center rounded-2xl bg-white/85 p-3.5 shadow-card ring-1 ring-forest/10 backdrop-blur-sm">
                    <div class="mx-auto h-1.5 w-24 rounded-full bg-forest/25"></div>
                    <p class="mt-1 text-center text-[9px] font-extrabold uppercase tracking-[0.2em] text-forest/55">Layar Studio</p>
                    <div class="mt-3 grid grid-cols-4 gap-2">
                        <span class="grid h-9 place-items-center rounded-lg bg-gray-200 text-[11px] font-bold text-gray-400">A1</span>
                        <span class="grid h-9 place-items-center rounded-lg bg-forest text-[11px] font-extrabold text-lime shadow-sm">A2</span>
                        <span class="grid h-9 place-items-center rounded-lg bg-forest text-[11px] font-extrabold text-lime shadow-sm">A3</span>
                        <span class="grid h-9 place-items-center rounded-lg border border-forest/20 bg-white text-[11px] font-bold text-forest">A4</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-lg font-extrabold leading-snug tracking-tight text-forest">Denah Kursi Real-Time</h3>
                    <p class="mt-2 text-sm leading-relaxed text-forest/80">Kursi yang sudah dipesan langsung dikunci. Tidak ada kejutan di loket.</p>
                </div>
            </article>

            <!-- Card 3: E-Ticket Instan -->
            <article class="fade-up relative flex flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-lime-400 via-green-500 to-green-600 p-6 text-white">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center rounded-full bg-white/20 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-white">Tanpa Cetak</span>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-white/20 text-white ring-1 ring-white/30">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="4" y="4" width="6" height="6" rx="1.2"/><rect x="14" y="4" width="6" height="6" rx="1.2"/><rect x="4" y="14" width="6" height="6" rx="1.2"/>
                            <path d="M14 14h3v3m3-3v6h-6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>

                <div class="my-6 flex h-32 flex-col justify-between rounded-2xl bg-forest/85 p-3.5 text-white shadow-card ring-1 ring-white/15">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-[11px] font-bold tracking-wider text-lime">TIX-MEDAN-01</span>
                        <span class="rounded-full bg-lime px-2 py-0.5 text-[9px] font-extrabold text-forest">PAID</span>
                    </div>
                    <p class="text-[11px] font-semibold text-white/75">CP-Premiere 1 · Kursi B3, B4</p>
                    <div class="barcode-light h-6 w-full rounded opacity-85"></div>
                </div>

                <div>
                    <h3 class="text-lg font-extrabold leading-snug tracking-tight">E-Ticket Instan</h3>
                    <p class="mt-2 text-sm leading-relaxed text-white/85">Kode booking dan barcode muncul begitu pembayaran dikonfirmasi.</p>
                </div>
            </article>

            <!-- Card 4: Jadwal Lengkap Se-Medan -->
            <article class="fade-up relative flex flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-green-500 via-green-600 to-forest p-6 text-white">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center rounded-full bg-lime/20 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-lime">4 Studio Aktif</span>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-lime text-forest shadow-sm">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <circle cx="12" cy="12" r="8.5"/>
                            <path d="M12 7.5v4.8l3.2 1.9" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>

                <div class="my-6 flex h-32 flex-col justify-center gap-2 rounded-2xl bg-black/20 p-3.5 ring-1 ring-white/15 backdrop-blur-sm">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-white/90">Cinema XXI</span>
                        <span class="rounded-full bg-lime px-2.5 py-0.5 text-[10px] font-extrabold text-forest">14:30 WIB</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-white/90">CGV Focal Point</span>
                        <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold text-lime">19:00 WIB</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-white/90">Cinépolis Sun</span>
                        <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold text-lime">21:15 WIB</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-lg font-extrabold leading-snug tracking-tight">Jadwal Lengkap Se-Medan</h3>
                    <p class="mt-2 text-sm leading-relaxed text-white/85">XXI, CGV, Cinépolis, sampai Premiere — semuanya dalam satu halaman.</p>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- ======================== LIME BANNER ======================== -->
<section class="relative overflow-hidden bg-lime-bright py-16 md:py-20">
    <p aria-hidden="true" class="watermark absolute inset-x-0 -bottom-6 text-center whitespace-nowrap text-[13vw] text-forest/10 md:text-[7rem] lg:text-[9rem]">NONTONYUK</p>

    <div class="relative mx-auto max-w-7xl px-6 lg:px-8">
        <div class="grid items-center gap-10 lg:grid-cols-[0.95fr_1.05fr]">
            <!-- Live e-ticket preview -->
            <div class="fade-up rounded-[1.75rem] bg-charcoal p-6 text-white shadow-[0_40px_80px_-40px_rgba(26,29,31,0.8)] sm:p-7">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold text-white/80">
                        <span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Tiket terakhir
                    </span>
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/35">Live</span>
                </div>

                <p id="banner-movie" class="mt-6 text-2xl font-extrabold leading-tight tracking-tight">Dune: Part Two</p>
                <p id="banner-meta" class="mt-1 text-sm text-white/50">CP-Premiere 1 · 16:00 · 1 Des 2026</p>

                <div class="mt-6 grid grid-cols-3 gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/35">Kursi</p>
                        <p id="banner-seats" class="mt-1 text-sm font-bold text-lime">B3, B4</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/35">Studio</p>
                        <p id="banner-studio" class="mt-1 text-sm font-bold">Premiere</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/35">Total</p>
                        <p id="banner-total" class="mt-1 text-sm font-bold text-lime">Rp200.000</p>
                    </div>
                </div>

                <div class="mt-6 flex items-center gap-3">
                    <div class="barcode-light h-10 flex-1 rounded opacity-80"></div>
                    <span class="rounded-lg bg-lime px-2 py-1 text-[10px] font-extrabold text-forest">E-TIX</span>
                </div>

                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="#now-showing" class="btn-lime w-full sm:w-auto">Pesan sekarang
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h13M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Steps -->
            <div class="fade-up">
                <span class="badge-forest bg-forest/90">Cara pesan</span>
                <h2 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-charcoal md:text-4xl">
                    Pesan Tiket dalam <span class="text-forest">3 Langkah Mudah</span>
                </h2>
                <p class="mt-3 max-w-md text-sm leading-relaxed text-charcoal/70">
                    Dari pilih film sampai e-ticket masuk ke ponsel, semuanya bisa selesai sebelum popcornmu siap.
                </p>

                <ol class="mt-8 space-y-6">
                    @php
                        $steps = [
                            ['title' => 'Pilih Film & Jadwal', 'desc' => 'Saring bioskop sesuai kecamatan dan tipe studio, lalu pilih jam tayang.', 'icon' => 'film'],
                            ['title' => 'Pilih Kursi', 'desc' => 'Denah kursi asli studio tampil langsung. Maksimal 6 kursi per transaksi.', 'icon' => 'seat'],
                            ['title' => 'Bayar & Terima E-Ticket', 'desc' => 'Kode booking dan barcode muncul seketika, siap ditunjukkan di pintu studio.', 'icon' => 'check'],
                        ];
                    @endphp
                    @foreach ($steps as $index => $step)
                        <li class="flex items-start gap-4">
                            <span class="mt-0.5 grid h-11 w-11 shrink-0 place-items-center rounded-full bg-forest text-lime">
                                @if ($step['icon'] === 'film')
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5"/><path d="M8 5v14M16 5v14M3.5 9.5h4M3.5 14.5h4M16.5 9.5h4M16.5 14.5h4"/></svg>
                                @elseif ($step['icon'] === 'seat')
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 10V7a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/><path d="M5 10h14v5H5z"/><path d="M6 15v3M18 15v3"/></svg>
                                @else
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                @endif
                            </span>
                            <div>
                                <p class="text-sm font-extrabold uppercase tracking-[0.14em] text-forest/50">Langkah {{ $index + 1 }}</p>
                                <h3 class="mt-1 text-lg font-extrabold tracking-tight text-charcoal">{{ $step['title'] }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-charcoal/70">{{ $step['desc'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- ========================== JADWAL ========================== -->
<section id="jadwal" class="scroll-mt-28 py-16 md:py-24">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="fade-up">
                <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Jadwal</span>
                <h2 class="mt-4 text-3xl font-bold leading-tight tracking-tight text-charcoal md:text-4xl">
                    Jadwal Bioskop <span class="text-green-text">hari ini &amp; besok</span>
                </h2>
            </div>
            <p class="fade-up max-w-xs text-sm text-gray-500">Jam tayang yang sudah lewat otomatis dinonaktifkan.</p>
        </div>

        <div id="schedule-active-filter" class="mt-4 hidden flex-wrap items-center gap-2"></div>
        <div id="schedule-dates" class="mt-6 flex gap-2 overflow-x-auto pb-1 no-scrollbar"></div>
        <div id="schedule-list" class="mt-6 space-y-4"></div>
    </div>
</section>

<!-- =========================== PROMO =========================== -->
<section id="promo" class="scroll-mt-28 pb-16 md:pb-24">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="fade-up">
                <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Studio</span>
                <h2 class="mt-4 text-3xl font-bold leading-tight tracking-tight text-charcoal md:text-4xl">
                    Pilih kelas <span class="text-teal">menontonmu</span>
                </h2>
            </div>
            <p class="fade-up max-w-xs text-sm text-gray-500">Harga mulai dari — sudah termasuk pajak, tanpa biaya tersembunyi.</p>
        </div>

        <div id="studio-grid" class="mt-8 grid gap-4 md:grid-cols-3"></div>
    </div>
</section>

@endsection

@section('scripts')
<script src="{{ url('assets/js/home.js') }}"></script>
@endsection
