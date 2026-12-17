@extends('layouts.main')

@section('content')
<script>
    window.NY_PAYMENT = {
        bookingCode: @json($bookingCode)
    };
</script>

<section class="relative overflow-hidden pb-16 pt-8">
    <div class="pointer-events-none absolute -right-24 -top-10 h-72 w-72 rounded-full bg-lime/15 blur-3xl"></div>

    <div class="mx-auto max-w-6xl px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3 no-print">
            <a href="{{ url('my-tickets') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-charcoal/60 transition hover:text-forest">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H6M11 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Ke Tiket Saya
            </a>

            <div id="countdown-pill" class="hidden items-center gap-2 rounded-full bg-amber-100 px-4 py-1.5 text-xs font-extrabold text-amber-800">
                <span class="h-2 w-2 animate-pulse rounded-full bg-amber-500"></span>
                <span>Sisa waktu bayar:</span>
                <span id="countdown-text" class="font-mono text-sm">10:00</span>
            </div>
        </div>

        <div class="mt-5 no-print">
            <span class="badge-forest"><span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Simulasi Pembayaran</span>
            <h1 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight text-charcoal md:text-4xl">
                Selesaikan Pembayaran
            </h1>
            <p class="mt-2 text-sm text-gray-500">
                Kode Booking: <span id="pay-booking-code" class="font-mono font-bold text-forest">{{ $bookingCode }}</span>
            </p>
        </div>

        <!-- Loading -->
        <div id="pay-loading" class="mt-8 grid gap-6 lg:grid-cols-[1.45fr_1fr]">
            <div class="space-y-4">
                <div class="skeleton h-44 w-full"></div>
                <div class="skeleton h-64 w-full"></div>
            </div>
            <div class="skeleton h-80 w-full rounded-3xl"></div>
        </div>

        <!-- Error / Not Found -->
        <div id="pay-error" class="mt-8 hidden"></div>

        <!-- Pending Payment Workspace -->
        <div id="pay-workspace" class="mt-8 hidden grid gap-6 lg:grid-cols-[1.45fr_1fr]">
            <div class="space-y-6">
                <!-- Method Picker -->
                <div class="card-soft p-5 sm:p-6">
                    <h2 class="text-lg font-extrabold tracking-tight text-charcoal">1. Pilih Metode Pembayaran</h2>
                    <p class="mt-1 text-xs text-gray-500">Pilih kanal pembayaran simulasi yang ingin kamu gunakan.</p>

                    <div class="mt-5 space-y-5">
                        <!-- QRIS -->
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-charcoal/45">QRIS (Instan)</p>
                            <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
                                <button type="button" data-method="QRIS" class="pay-method-btn flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <div>
                                        <p class="text-sm font-extrabold text-charcoal">QRIS NontonYuk</p>
                                        <p class="text-[11px] text-gray-400">Scan via semua e-wallet &amp; m-banking</p>
                                    </div>
                                    <span class="badge-lime">Instan</span>
                                </button>
                            </div>
                        </div>

                        <!-- Virtual Account -->
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-charcoal/45">Virtual Account</p>
                            <div class="mt-2 grid gap-2.5 sm:grid-cols-3">
                                <button type="button" data-method="VA_BCA" class="pay-method-btn rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <p class="text-sm font-extrabold text-charcoal">BCA VA</p>
                                    <p class="mt-0.5 text-[11px] text-gray-400">Otomatis terverifikasi</p>
                                </button>
                                <button type="button" data-method="VA_MANDIRI" class="pay-method-btn rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <p class="text-sm font-extrabold text-charcoal">Mandiri VA</p>
                                    <p class="mt-0.5 text-[11px] text-gray-400">Otomatis terverifikasi</p>
                                </button>
                                <button type="button" data-method="VA_BNI" class="pay-method-btn rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <p class="text-sm font-extrabold text-charcoal">BNI VA</p>
                                    <p class="mt-0.5 text-[11px] text-gray-400">Otomatis terverifikasi</p>
                                </button>
                            </div>
                        </div>

                        <!-- E-Wallet -->
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-charcoal/45">E-Wallet</p>
                            <div class="mt-2 grid gap-2.5 sm:grid-cols-3">
                                <button type="button" data-method="EWALLET_GOPAY" class="pay-method-btn rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <p class="text-sm font-extrabold text-charcoal">GoPay</p>
                                    <p class="mt-0.5 text-[11px] text-gray-400">Bayar via aplikasi Gojek</p>
                                </button>
                                <button type="button" data-method="EWALLET_OVO" class="pay-method-btn rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <p class="text-sm font-extrabold text-charcoal">OVO</p>
                                    <p class="mt-0.5 text-[11px] text-gray-400">Bayar via aplikasi OVO</p>
                                </button>
                                <button type="button" data-method="EWALLET_DANA" class="pay-method-btn rounded-2xl border border-gray-200 bg-white p-3.5 text-left transition hover:border-lime">
                                    <p class="text-sm font-extrabold text-charcoal">DANA</p>
                                    <p class="mt-0.5 text-[11px] text-gray-400">Bayar via aplikasi DANA</p>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Instruction -->
                <div class="card-soft p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-extrabold tracking-tight text-charcoal">2. Instruksi Pembayaran</h2>
                        <span id="instr-method-badge" class="badge-forest">QRIS</span>
                    </div>

                    <div id="instr-body" class="mt-4"></div>

                    <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
                        <button type="button" id="btn-confirm-pay" class="btn-lime flex-1">
                            <span data-pay-label>Saya Sudah Bayar — Terbitkan E-Ticket</span>
                            <span data-pay-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-forest/30 border-t-forest"></span>
                        </button>
                        <button type="button" id="btn-cancel-order" class="btn-outline border-red-200 px-5 text-red-600 hover:border-red-300 hover:bg-red-50 hover:text-red-700">
                            Batalkan Pesanan
                        </button>
                    </div>
                    <p class="mt-3 text-[11px] text-gray-400">
                        Ini adalah simulasi pembayaran. Klik tombol konfirmasi di atas untuk menyelesaikan transaksi dan menerbitkan E-Ticket.
                    </p>
                </div>
            </div>

            <!-- Order Summary -->
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="rounded-3xl bg-charcoal p-6 text-white shadow-[0_30px_60px_-30px_rgba(26,29,31,0.8)]">
                    <div class="flex items-center justify-between">
                        <span class="badge-lime">Ringkasan Pesanan</span>
                        <span class="rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-300">PENDING</span>
                    </div>

                    <div class="mt-4 flex gap-3.5">
                        <div id="sum-poster" class="w-16 shrink-0"></div>
                        <div class="min-w-0">
                            <h3 id="sum-movie" class="text-base font-extrabold leading-snug text-white">—</h3>
                            <p id="sum-studio" class="mt-1 text-xs text-white/60">—</p>
                            <p id="sum-time" class="mt-0.5 text-xs font-semibold text-lime">—</p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/40">Kursi dikunci</p>
                        <div id="sum-seats" class="mt-2 flex flex-wrap gap-1.5"></div>
                    </div>

                    <div class="mt-5 space-y-2 border-t border-white/10 pt-4 text-sm">
                        <div class="flex items-center justify-between text-white/60">
                            <span>Jumlah kursi</span>
                            <span id="sum-count">0</span>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-sm font-semibold text-white/80">Total tagihan</span>
                            <span id="sum-total" class="text-xl font-extrabold text-lime">Rp0</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <!-- Paid / E-Ticket State -->
        <div id="pay-success" class="mt-8 hidden">
            <div class="mx-auto max-w-xl overflow-hidden rounded-3xl bg-white shadow-soft ring-1 ring-black/5">
                <div class="bg-forest px-6 py-6 text-white">
                    <div class="flex items-center justify-between">
                        <span class="badge-lime">LUNAS · E-Ticket</span>
                        <span id="paid-method-label" class="text-xs font-bold text-white/75">—</span>
                    </div>
                    <h2 class="mt-3 text-2xl font-extrabold leading-tight">Pembayaran Berhasil!</h2>
                    <p class="mt-1 text-sm text-white/70">Tunjukkan kode booking dan barcode ini di pintu studio.</p>
                </div>

                <div class="p-6">
                    <h3 id="et-movie" class="text-xl font-extrabold tracking-tight text-charcoal">—</h3>
                    <p id="et-meta" class="mt-1 text-sm text-gray-500">—</p>

                    <div class="mt-5 grid grid-cols-2 gap-3 rounded-2xl bg-bg p-4">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kode booking</p>
                            <p id="et-code" class="mt-0.5 font-mono text-sm font-bold text-forest">—</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Total dibayar</p>
                            <p id="et-total" class="mt-0.5 text-sm font-extrabold text-charcoal">—</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kursi</p>
                            <p id="et-seats" class="mt-0.5 text-sm font-bold text-charcoal">—</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Ref. Pembayaran</p>
                            <p id="et-pay-code" class="mt-0.5 font-mono text-xs font-bold text-charcoal/80">—</p>
                        </div>
                    </div>

                    <div class="barcode mt-5 h-12 w-full rounded opacity-80" aria-hidden="true"></div>

                    <div class="mt-6 flex flex-wrap gap-2.5 no-print">
                        <a href="{{ url('my-tickets') }}" class="btn-lime flex-1">Lihat Tiket Saya</a>
                        <button type="button" id="btn-print-eticket" class="btn-outline px-5">Cetak E-Ticket</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cancelled / Expired State -->
        <div id="pay-cancelled" class="mt-8 hidden">
            <div class="mx-auto max-w-lg rounded-3xl bg-white p-8 text-center shadow-card ring-1 ring-black/5">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h2 id="cancelled-title" class="mt-4 text-xl font-extrabold text-charcoal">Transaksi Dibatalkan / Kedaluwarsa</h2>
                <p id="cancelled-desc" class="mt-2 text-sm text-gray-500">
                    Batas waktu pembayaran telah berakhir atau pesanan dibatalkan. Kursi yang sempat dipilih telah dilepas kembali ke studio.
                </p>
                <div class="mt-6 flex justify-center gap-2.5">
                    <a id="btn-rebook" href="{{ url('/') }}#now-showing" class="btn-lime">Pesan Tiket Lagi</a>
                    <a href="{{ url('my-tickets') }}" class="btn-outline">Tiket Saya</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    window.NY_REQUIRE_AUTH = true;
</script>
<script src="{{ url('assets/js/payment.js') }}"></script>
@endsection
