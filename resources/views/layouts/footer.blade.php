<footer class="mt-20 bg-charcoal pt-16 pb-10 text-white/70 no-print">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="grid gap-10 md:grid-cols-[1.2fr_1fr_1fr_1fr]">
            <div>
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-lime">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                            <path d="M4 9.5A1.5 1.5 0 0 1 5.5 8h13A1.5 1.5 0 0 1 20 9.5v1.3a2.2 2.2 0 0 0 0 4.4v1.3a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-1.3a2.2 2.2 0 0 0 0-4.4V9.5Z" stroke="#134E2A" stroke-width="1.6"/>
                            <path d="M12 9v1.5M12 13.5V15" stroke="#134E2A" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight"><span class="text-white">Nonton</span><span class="text-lime">Yuk</span></span>
                </a>
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/60">
                    Tiket bioskop Medan dalam tiga langkah: pilih film, pilih kursi, terima e-ticket. Tanpa antre, tanpa cetak.
                </p>
                <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 text-xs font-semibold text-lime">
                    <span class="h-1.5 w-1.5 rounded-full bg-lime"></span> Semua jam dalam WIB
                </p>
            </div>

            <div>
                <h3 class="text-sm font-bold text-white">Jelajahi</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ url('/') }}#now-showing" class="transition hover:text-lime">Sedang Tayang</a></li>
                    <li><a href="{{ url('/') }}#jadwal" class="transition hover:text-lime">Jadwal Bioskop</a></li>
                    <li><a href="{{ url('/') }}#promo" class="transition hover:text-lime">Promo &amp; Studio</a></li>
                    <li><a href="{{ url('my-tickets') }}" class="transition hover:text-lime">Tiket Saya</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-bold text-white">Bioskop Mitra</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>Cinema XXI Centre Point</li>
                    <li>CGV Focal Point</li>
                    <li>Cinépolis Sun Plaza</li>
                    <li class="text-white/50">The Premiere &amp; Macro XE</li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-bold text-white">Hubungi Kami</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="mailto:halo@nontonyuk.id" class="transition hover:text-lime">halo@nontonyuk.id</a></li>
                    <li><a href="tel:+6261000111" class="transition hover:text-lime">+62 61 000 111</a></li>
                    <li>Jl. Jawa No. 8, Medan Timur<br>Sumatera Utara 20231</li>
                </ul>
            </div>
        </div>

        <div class="mt-12 flex flex-col gap-3 border-t border-white/10 pt-6 text-xs text-white/45 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} NontonYuk. Dibuat untuk pencinta film di Medan.</p>
            <p class="flex items-center gap-4">
                <span>Harga sudah termasuk pajak</span>
                <span class="hidden sm:inline">Pembayaran disimulasikan</span>
            </p>
        </div>
    </div>
</footer>
