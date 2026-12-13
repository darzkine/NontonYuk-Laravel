<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? 'NontonYuk' }}</title>
    <meta name="description" content="NontonYuk — pesan tiket bioskop di Medan tanpa antre. Pilih film, pilih kursi, langsung dapat e-ticket.">
    <meta name="theme-color" content="#134E2A">
    <link rel="icon" type="image/svg+xml" href="{{ url('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" sizes="16x16 32x32 48x48" href="{{ url('favicon.ico') }}?v=2">
    <link rel="preload" href="{{ url('assets/fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Derived from the current origin so the app also works on 127.0.0.1,
        // a LAN IP, or a sub-directory without editing .env.
        window.NY_BASE = window.location.origin + '{{ rtrim(parse_url(url('/'), PHP_URL_PATH) ?: '/', '/') }}/';

        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        bg: '#F6F7F5',
                        surface: '#FFFFFF',
                        lime: { DEFAULT: '#9EE82A', hover: '#8CD61C', bright: '#B6F31E', soft: '#E3F9B5' },
                        forest: '#134E2A',
                        teal: '#0F6B54',
                        'green-text': '#2E8B22',
                        charcoal: '#1A1D1F'
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    },
                    boxShadow: {
                        soft: '0 20px 60px -20px rgba(19,78,42,0.25)',
                        card: '0 18px 40px -26px rgba(19,78,42,0.45)'
                    }
                }
            }
        };
    </script>
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('{{ url('assets/fonts/plus-jakarta-sans-latin.woff2') }}') format('woff2');
            font-weight: 200 800;
            font-style: normal;
            font-display: swap;
        }

        :root {
            --bg: #F6F7F5;
            --surface: #FFFFFF;
            --lime: #9EE82A;
            --lime-hover: #8CD61C;
            --lime-bright: #B6F31E;
            --lime-soft: #E3F9B5;
            --forest: #134E2A;
            --teal: #0F6B54;
            --green-text: #2E8B22;
            --charcoal: #1A1D1F;
        }

        html { background: var(--bg); }

        body {
            background: var(--bg);
            color: var(--charcoal);
            -webkit-font-smoothing: antialiased;
        }

        ::selection { background: var(--lime-soft); color: var(--forest); }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Skeleton shimmer for async movie / showtime cards */
        .skeleton {
            background: linear-gradient(100deg, #E7EAE3 20%, #F3F5F0 40%, #E7EAE3 60%);
            background-size: 220% 100%;
            animation: ny-shimmer 1.4s linear infinite;
            border-radius: 1rem;
        }

        @keyframes ny-shimmer {
            0% { background-position: 160% 0; }
            100% { background-position: -40% 0; }
        }

        /* Fade-up on scroll */
        .fade-up {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity .6s ease, transform .6s cubic-bezier(.2, .7, .2, 1);
            will-change: opacity, transform;
        }

        .fade-up.is-visible { opacity: 1; transform: none; }

        @media (prefers-reduced-motion: reduce) {
            .fade-up { opacity: 1; transform: none; transition: none; }
            html { scroll-behavior: auto; }
        }

        /* Giant decorative wordmarks */
        .watermark {
            font-weight: 800;
            letter-spacing: -.04em;
            line-height: .8;
            user-select: none;
            pointer-events: none;
        }

        /* Seat map */
        .seat {
            transition: transform .15s ease, background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
        }

        .seat:not(:disabled):hover { transform: translateY(-2px); border-color: #9EE82A; }

        .seat:focus-visible { outline: none; box-shadow: 0 0 0 2px #fff, 0 0 0 4px #9EE82A; }

        .seat[aria-pressed="true"] { transform: translateY(-2px) scale(1.04); }

        .screen-glow {
            background: radial-gradient(60% 120% at 50% 0%, rgba(158, 232, 42, .45) 0%, rgba(158, 232, 42, 0) 70%);
        }

        /* Auth modal inputs */
        .field-error { min-height: 1rem; }

        /* ---------------------------------------------
           Components shared by every page
           --------------------------------------------- */
        .btn-lime {
            display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
            border-radius: 9999px; background: var(--lime); color: var(--forest);
            font-weight: 700; font-size: .925rem; padding: .85rem 1.6rem;
            transition: background .2s ease, transform .2s ease, box-shadow .2s ease;
            box-shadow: 0 12px 30px -18px rgba(19, 78, 42, .55);
        }
        .btn-lime:hover { background: var(--lime-hover); transform: translateY(-2px); }
        .btn-lime:disabled { opacity: .6; cursor: not-allowed; transform: none; box-shadow: none; }

        .btn-outline {
            display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
            border-radius: 9999px; border: 1px solid #D9DED3; background: transparent;
            color: var(--forest); font-weight: 600; font-size: .925rem; padding: .8rem 1.5rem;
            transition: border-color .2s ease, background .2s ease, transform .2s ease;
        }
        .btn-outline:hover { border-color: var(--lime); background: rgba(158, 232, 42, .12); transform: translateY(-1px); }

        .badge-forest {
            display: inline-flex; align-items: center; gap: .45rem; border-radius: 9999px;
            background: var(--forest); color: #fff; font-size: .72rem; font-weight: 700;
            letter-spacing: .08em; text-transform: uppercase; padding: .4rem .85rem;
        }
        .badge-lime {
            display: inline-flex; align-items: center; gap: .45rem; border-radius: 9999px;
            background: var(--lime-soft); color: var(--forest); font-size: .72rem; font-weight: 700;
            letter-spacing: .06em; text-transform: uppercase; padding: .4rem .8rem;
        }

        .chip {
            display: inline-flex; align-items: center; gap: .35rem; border-radius: 9999px;
            border: 1px solid #DCE0D7; background: transparent; color: #4B5563;
            font-size: .78rem; font-weight: 600; padding: .4rem .85rem;
            transition: all .18s ease; cursor: pointer; white-space: nowrap;
        }
        .chip:hover { border-color: var(--lime); color: var(--forest); }
        .chip[aria-pressed="true"], .chip.is-active {
            background: var(--lime); border-color: var(--lime); color: var(--forest);
        }

        .card-soft {
            border-radius: 1.75rem; background: var(--surface);
            box-shadow: 0 20px 60px -20px rgba(19, 78, 42, .25);
        }

        .input-pill {
            width: 100%; border-radius: 9999px; border: 1px solid #E1E5DC; background: #fff;
            padding: .8rem 1.15rem; font-size: .9rem; color: var(--charcoal);
            outline: none; transition: border-color .15s ease, box-shadow .15s ease;
        }
        .input-pill::placeholder { color: #9AA3A0; }
        .input-pill:focus { border-color: var(--lime); box-shadow: 0 0 0 4px rgba(158, 232, 42, .3); }
        .input-pill[aria-invalid="true"] { border-color: #E4877B; box-shadow: 0 0 0 4px rgba(228, 135, 123, .18); }

        select.input-pill {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23134E2A' stroke-width='2'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 1rem center; background-size: 1rem;
            padding-right: 2.6rem;
        }

        .poster-zoom img { transition: transform .5s cubic-bezier(.2, .7, .2, 1); }

        /* Partner cinema logos (clickable filters) */
        .partner-btn {
            border-radius: 9999px; padding: .5rem 1.1rem; color: #1A1D1F;
            opacity: .55; filter: grayscale(1); cursor: pointer;
            transition: opacity .2s ease, filter .2s ease, background .2s ease, transform .2s ease;
        }
        .partner-btn:hover { opacity: 1; filter: none; color: var(--forest); transform: translateY(-2px); }
        .partner-btn:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(158, 232, 42, .55); }
        .partner-btn[aria-pressed="true"] { opacity: 1; filter: none; color: var(--forest); background: var(--lime-soft); box-shadow: inset 0 0 0 1.5px var(--lime); }
        .poster-zoom:hover img { transform: scale(1.06); }

        .ticket-tear {
            background-image: linear-gradient(to bottom, #DCE0D7 55%, transparent 0);
            background-size: 1px 10px; background-repeat: repeat-y;
        }

        .barcode {
            background-image: repeating-linear-gradient(90deg, #1A1D1F 0 2px, transparent 2px 4px, #1A1D1F 4px 5px, transparent 5px 9px, #1A1D1F 9px 12px, transparent 12px 14px);
        }

        .barcode-light {
            background-image: repeating-linear-gradient(90deg, rgba(255, 255, 255, .8) 0 2px, transparent 2px 4px, rgba(255, 255, 255, .8) 4px 5px, transparent 5px 9px, rgba(255, 255, 255, .8) 9px 12px, transparent 12px 14px);
        }

        /* Print: only the e-ticket survives */
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .print-area { box-shadow: none !important; border: 1px solid #D8DDD3 !important; }
            .ticket-card { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="font-sans text-charcoal">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-forest focus:px-5 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">Lewati ke konten</a>

    @include('layouts.navbar')

    <main id="main">
        @yield('content')
    </main>

    @include('layouts.footer')
    @include('layouts.auth_modal')

    <div id="toast-stack" aria-live="polite" aria-atomic="true"
         class="fixed right-3 top-24 z-[95] flex w-[min(92vw,23rem)] flex-col gap-2 sm:right-6"></div>

    <script src="{{ url('assets/js/api.js') }}"></script>
    <script src="{{ url('assets/js/ui.js') }}"></script>
    <script src="{{ url('assets/js/auth.js') }}"></script>
    @yield('scripts')
</body>
</html>
