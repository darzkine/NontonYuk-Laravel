@php $active = $activePage ?? ''; @endphp
<header class="sticky top-0 z-40 pt-2.5 no-print">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <nav class="flex items-center justify-between gap-3 rounded-full border border-white/70 bg-white/85 px-3 py-2.5 shadow-[0_18px_40px_-26px_rgba(19,78,42,0.45)] backdrop-blur-xl sm:px-5" aria-label="Navigasi utama">
            <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2 pl-1">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-forest">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                        <path d="M4 9.5A1.5 1.5 0 0 1 5.5 8h13A1.5 1.5 0 0 1 20 9.5v1.3a2.2 2.2 0 0 0 0 4.4v1.3a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-1.3a2.2 2.2 0 0 0 0-4.4V9.5Z" stroke="#9EE82A" stroke-width="1.6"/>
                        <path d="M12 9v1.5M12 13.5V15" stroke="#9EE82A" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="text-lg font-extrabold tracking-tight">
                    <span class="text-forest">Nonton</span><span class="text-lime">Yuk</span>
                </span>
            </a>

            <div class="hidden items-center gap-1 lg:flex">
                @php
                    $links = [
                        ['label' => 'Sedang Tayang', 'href' => url('/') . '#now-showing', 'key' => 'now'],
                        ['label' => 'Jadwal Bioskop', 'href' => url('/') . '#jadwal', 'key' => 'jadwal'],
                        ['label' => 'Anime Free', 'href' => url('anime'), 'key' => 'anime'],
                        ['label' => 'Soundtrack', 'href' => url('soundtracks'), 'key' => 'soundtracks'],
                        ['label' => 'Tiket Saya', 'href' => url('my-tickets'), 'key' => 'tickets'],
                    ];
                @endphp
                @foreach ($links as $link)
                    <a href="{{ $link['href'] }}" data-nav-link="{{ $link['key'] }}"
                       @if ($active === $link['key']) aria-current="page" @endif
                       class="relative rounded-full px-3.5 py-2 text-sm font-semibold transition hover:text-forest {{ $active === $link['key'] ? 'text-forest' : 'text-charcoal/70' }}">
                        {{ $link['label'] }}
                        <span data-nav-underline class="absolute inset-x-3.5 -bottom-0.5 h-[2px] rounded-full bg-lime transition-opacity duration-200 {{ $active === $link['key'] ? 'opacity-100' : 'opacity-0' }}"></span>
                    </a>
                @endforeach
            </div>

            <div id="nav-auth" class="hidden items-center gap-2 lg:flex">
                <button type="button" data-auth-open="login" class="rounded-full px-4 py-2 text-sm font-semibold text-forest transition hover:bg-lime-soft/60">Masuk</button>
                <button type="button" data-auth-open="register" class="rounded-full border border-lime bg-white px-4 py-2 text-sm font-bold text-forest transition hover:bg-lime/10">Daftar</button>
            </div>

            <button type="button" id="nav-toggle" class="grid h-10 w-10 place-items-center rounded-full border border-gray-200 text-forest lg:hidden"
                    aria-label="Buka menu" aria-expanded="false" aria-controls="nav-mobile">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/>
                </svg>
            </button>
        </nav>

        <div id="nav-mobile" class="mt-2 hidden rounded-3xl border border-white/70 bg-white p-4 shadow-soft lg:hidden">
            <div class="flex flex-col gap-1">
                <a href="{{ url('/') }}#now-showing" class="rounded-2xl px-4 py-3 text-sm font-semibold text-charcoal/80 hover:bg-bg">Sedang Tayang</a>
                <a href="{{ url('/') }}#jadwal" class="rounded-2xl px-4 py-3 text-sm font-semibold text-charcoal/80 hover:bg-bg">Jadwal Bioskop</a>
                <a href="{{ url('anime') }}" class="rounded-2xl px-4 py-3 text-sm font-semibold text-charcoal/80 hover:bg-bg">Anime Free</a>
                <a href="{{ url('soundtracks') }}" class="rounded-2xl px-4 py-3 text-sm font-semibold text-charcoal/80 hover:bg-bg">Soundtrack Bioskop</a>
                <a href="{{ url('my-tickets') }}" class="rounded-2xl px-4 py-3 text-sm font-semibold text-charcoal/80 hover:bg-bg">Tiket Saya</a>
            </div>
            <div id="nav-auth-mobile" class="mt-3 flex items-center gap-2 border-t border-gray-100 pt-3"></div>
        </div>
    </div>
</header>
