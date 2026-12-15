(function () {
    'use strict';

    var BASE = (window.NY_BASE || '/');
    if (BASE.slice(-1) !== '/') { BASE += '/'; }

    var state = {
        mode: 'catalog',
        q: '',
        type_id: '',
        genre_id: '',
        sort: 'score',
        page: 1,
        per_page: 12
    };

    var gridEl = document.getElementById('anime-grid');
    var pagerEl = document.getElementById('anime-pagination');
    var totalEl = document.getElementById('anime-total-label');
    var filterForm = document.getElementById('anime-filter-form');
    var qInput = document.getElementById('anime-q');
    var typeSelect = document.getElementById('anime-type');
    var genreSelect = document.getElementById('anime-genre');
    var sortSelect = document.getElementById('anime-sort');
    var modalEl = document.getElementById('anime-modal');
    var modalBody = document.getElementById('anime-modal-body');
    var modalClose = document.getElementById('anime-modal-close');

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function apiGet(path) {
        var res = await fetch(BASE + path.replace(/^\//, ''), {
            headers: { 'Accept': 'application/json' }
        });
        var json = await res.json().catch(function () { return null; });
        if (!res.ok || !json) {
            throw new Error((json && json.message) || 'Gagal memuat data anime dari AniCine.');
        }
        return json;
    }

    function renderSkeleton() {
        var html = '';
        for (var i = 0; i < 8; i++) {
            html += '<div class="overflow-hidden rounded-3xl bg-white p-3 shadow-card">' +
                '<div class="skeleton aspect-[3/4] w-full rounded-2xl"></div>' +
                '<div class="skeleton mt-3 h-4 w-3/4 rounded-full"></div>' +
                '<div class="skeleton mt-2 h-3 w-1/2 rounded-full"></div>' +
                '</div>';
        }
        gridEl.innerHTML = html;
    }

    function renderError(message) {
        gridEl.innerHTML = '<div class="col-span-full rounded-3xl border border-red-200 bg-red-50 p-6 text-center">' +
            '<p class="font-bold text-red-700">' + esc(message) + '</p>' +
            '<button type="button" id="anime-retry-btn" class="mt-3 rounded-full bg-forest px-5 py-2 text-xs font-bold text-white">Coba Lagi</button>' +
            '</div>';
        var btn = document.getElementById('anime-retry-btn');
        if (btn) { btn.addEventListener('click', loadAnime); }
    }

    function renderCards(items) {
        if (!items || !items.length) {
            gridEl.innerHTML = '<div class="col-span-full rounded-3xl bg-white p-10 text-center shadow-card">' +
                '<p class="text-base font-bold text-charcoal">Tidak ada anime yang cocok.</p>' +
                '<p class="mt-1 text-sm text-gray-500">Coba ubah kata kunci pencarian atau filter.</p>' +
                '</div>';
            return;
        }

        gridEl.innerHTML = items.map(function (item) {
            var score = item.score ? Number(item.score).toFixed(2) : '-';
            var eps = item.episodes ? item.episodes + ' Eps' : 'Movie/TBA';
            var typeName = item.type_name || 'Anime';
            var poster = item.image_url || (BASE + 'favicon.svg');
            var theatricalBadge = item.is_theatrical
                ? '<span class="rounded-full bg-lime px-2.5 py-0.5 text-[10px] font-extrabold text-forest">Bioskop Medan</span>'
                : '';

            return '<article class="group flex flex-col overflow-hidden rounded-3xl border border-white/80 bg-white p-3 shadow-card transition hover:-translate-y-1">' +
                '<div class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-bg">' +
                '<img src="' + esc(poster) + '" alt="' + esc(item.title) + '" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">' +
                '<div class="absolute left-2.5 top-2.5 flex flex-wrap gap-1.5">' +
                '<span class="rounded-full bg-forest/90 px-2.5 py-0.5 text-[11px] font-extrabold text-lime backdrop-blur">★ ' + esc(score) + '</span>' +
                theatricalBadge +
                '</div>' +
                '</div>' +
                '<div class="flex flex-1 flex-col justify-between p-2 pt-3">' +
                '<div>' +
                '<p class="text-[11px] font-bold uppercase tracking-wider text-green-text">' + esc(typeName) + ' · ' + esc(eps) + '</p>' +
                '<h2 class="mt-1 line-clamp-2 text-base font-extrabold leading-snug text-charcoal">' + esc(item.title) + '</h2>' +
                '</div>' +
                '<div class="mt-4 flex items-center gap-2">' +
                '<button type="button" data-anime-detail="' + esc(item.anime_id) + '" class="btn-lime flex-1 justify-center !px-3 !py-2 text-xs">Nonton Free / Detail</button>' +
                (item.cinema_movie_id
                    ? '<a href="' + BASE + 'booking/' + esc(item.cinema_movie_id) + '" class="rounded-full bg-forest px-3 py-2 text-xs font-bold text-white transition hover:bg-teal">Tiket</a>'
                    : '') +
                '</div>' +
                '</div>' +
                '</article>';
        }).join('');

        gridEl.querySelectorAll('[data-anime-detail]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openDetail(btn.getAttribute('data-anime-detail'));
            });
        });
    }

    function renderPagination(pager) {
        if (!pager || pager.total_pages <= 1) {
            pagerEl.innerHTML = '';
            return;
        }
        var curr = Number(pager.current_page || 1);
        var total = Number(pager.total_pages || 1);
        var html = '';

        html += '<button type="button" data-page="' + (curr - 1) + '" ' + (curr <= 1 ? 'disabled' : '') +
            ' class="rounded-full border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-charcoal disabled:opacity-40">← Sebelumnya</button>';
        html += '<span class="px-3 text-xs font-bold text-gray-600">Halaman ' + curr + ' dari ' + total + '</span>';
        html += '<button type="button" data-page="' + (curr + 1) + '" ' + (curr >= total ? 'disabled' : '') +
            ' class="rounded-full border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-charcoal disabled:opacity-40">Berikutnya →</button>';

        pagerEl.innerHTML = html;
        pagerEl.querySelectorAll('[data-page]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = Number(btn.getAttribute('data-page'));
                if (next >= 1 && next <= total) {
                    state.page = next;
                    loadAnime();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });
    }

    async function loadMeta() {
        try {
            var json = await apiGet('api/partner/anime/meta');
            var data = json.data || {};
            if (data.media_types && typeSelect) {
                data.media_types.forEach(function (t) {
                    var opt = document.createElement('option');
                    opt.value = t.type_id;
                    opt.textContent = t.type_name;
                    typeSelect.appendChild(opt);
                });
            }
            if (data.genres && genreSelect) {
                data.genres.forEach(function (g) {
                    var opt = document.createElement('option');
                    opt.value = g.genre_id;
                    opt.textContent = g.genre_name;
                    genreSelect.appendChild(opt);
                });
            }
        } catch (e) {
            // Filter dropdowns remain usable with defaults if meta fails
        }
    }

    async function loadAnime() {
        renderSkeleton();
        pagerEl.innerHTML = '';

        try {
            var json;
            if (state.mode === 'trending') {
                json = await apiGet('api/partner/anime/trending?limit=16');
                totalEl.textContent = 'Menampilkan ' + (json.data ? json.data.length : 0) + ' anime trending';
                renderCards(json.data || []);
                return;
            }
            if (state.mode === 'theatrical') {
                json = await apiGet('api/partner/anime/theatrical');
                totalEl.textContent = 'Menampilkan ' + (json.data ? json.data.length : 0) + ' anime bioskop Medan';
                renderCards(json.data || []);
                return;
            }

            var params = new URLSearchParams();
            params.set('page', String(state.page));
            params.set('per_page', String(state.per_page));
            params.set('sort', state.sort);
            if (state.q) { params.set('q', state.q); }
            if (state.type_id) { params.set('type_id', state.type_id); }
            if (state.genre_id) { params.set('genre_id', state.genre_id); }

            json = await apiGet('api/partner/anime?' + params.toString());
            var pager = json.pager || {};
            totalEl.textContent = 'Total ' + (pager.total_data || 0) + ' anime tersedia';
            renderCards(json.data || []);
            renderPagination(pager);
        } catch (err) {
            totalEl.textContent = 'Gagal memuat data';
            renderError(err.message || 'Terjadi kesalahan saat menghubungi AniCine.');
        }
    }

    async function openDetail(id) {
        modalEl.classList.remove('hidden');
        modalEl.classList.add('flex');
        modalBody.innerHTML = '<div class="py-12 text-center text-sm font-semibold text-gray-500">Memuat detail anime &amp; tautan nonton…</div>';

        try {
            var json = await apiGet('api/partner/anime/' + encodeURIComponent(id));
            var a = json.data || {};
            var links = a.streaming_links || [];
            var fallbacks = a.fallback_watch_searches || [];

            var linksHtml = '';
            if (links.length) {
                linksHtml = '<div class="mt-3 grid gap-2 sm:grid-cols-2">' + links.map(function (l) {
                    var badgeColor = l.access_type === 'FREE' ? 'bg-lime text-forest' : 'bg-gray-100 text-charcoal';
                    return '<a href="' + esc(l.watch_url) + '" target="_blank" rel="noopener noreferrer" ' +
                        'class="flex items-center justify-between rounded-2xl border border-gray-200 bg-bg/50 px-4 py-3 text-sm font-bold text-charcoal transition hover:border-forest hover:bg-lime-soft/40">' +
                        '<span>' + esc(l.platform_name) + '</span>' +
                        '<span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ' + badgeColor + '">' + esc(l.access_type || 'LINK') + '</span>' +
                        '</a>';
                }).join('') + '</div>';
            } else if (fallbacks.length) {
                linksHtml = '<p class="mt-2 text-xs text-gray-500">Belum ada tautan langsung, cari di platform resmi berikut:</p>' +
                    '<div class="mt-2 flex flex-wrap gap-2">' + fallbacks.map(function (f) {
                        var url = f.search_url || f.url || '#';
                        var name = f.platform || f.platform_name || 'Platform Resmi';
                        return '<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer" class="chip hover:border-forest">' + esc(name) + ' ↗</a>';
                    }).join('') + '</div>';
            } else {
                linksHtml = '<p class="mt-2 text-xs text-gray-500">Tautan streaming resmi belum tersedia untuk judul ini.</p>';
            }

            var bookingBtn = a.cinema_movie_id
                ? '<a href="' + BASE + 'booking/' + esc(a.cinema_movie_id) + '" class="btn-lime mt-4 inline-flex">Pesan Tiket Bioskop Medan →</a>'
                : '';

            modalBody.innerHTML =
                '<div class="flex flex-col gap-5 sm:flex-row">' +
                '<img src="' + esc(a.image_url || '') + '" alt="' + esc(a.title) + '" class="h-56 w-40 shrink-0 rounded-2xl object-cover shadow-card">' +
                '<div>' +
                '<div class="flex flex-wrap items-center gap-2">' +
                '<span class="rounded-full bg-forest px-2.5 py-0.5 text-xs font-extrabold text-lime">★ ' + esc(a.score || '-') + '</span>' +
                '<span class="rounded-full bg-bg px-2.5 py-0.5 text-xs font-bold text-charcoal">' + esc(a.type_name || 'Anime') + '</span>' +
                (a.episodes ? '<span class="rounded-full bg-bg px-2.5 py-0.5 text-xs font-bold text-charcoal">' + esc(a.episodes) + ' Episode</span>' : '') +
                '</div>' +
                '<h2 class="mt-2 text-2xl font-extrabold text-charcoal">' + esc(a.title) + '</h2>' +
                (a.title_english ? '<p class="text-xs font-semibold text-gray-500">' + esc(a.title_english) + '</p>' : '') +
                '<p class="mt-3 text-sm leading-relaxed text-gray-600">' + esc(a.synopsis || 'Sinopsis belum tersedia.') + '</p>' +
                bookingBtn +
                '</div>' +
                '</div>' +
                '<div class="mt-6 border-t border-gray-100 pt-5">' +
                '<h3 class="text-sm font-extrabold uppercase tracking-wider text-forest">Tautan Nonton Legal &amp; Free</h3>' +
                linksHtml +
                '</div>';
        } catch (err) {
            modalBody.innerHTML = '<div class="py-8 text-center text-sm font-bold text-red-600">' + esc(err.message) + '</div>';
        }
    }

    function closeModal() {
        modalEl.classList.add('hidden');
        modalEl.classList.remove('flex');
    }

    document.querySelectorAll('#anime-mode-tabs [data-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#anime-mode-tabs [data-mode]').forEach(function (b) {
                b.classList.remove('is-active');
            });
            btn.classList.add('is-active');
            state.mode = btn.getAttribute('data-mode');
            state.page = 1;
            var isCatalog = state.mode === 'catalog';
            filterForm.classList.toggle('hidden', !isCatalog);
            loadAnime();
        });
    });

    filterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        state.q = qInput.value.trim();
        state.type_id = typeSelect.value;
        state.genre_id = genreSelect.value;
        state.sort = sortSelect.value;
        state.page = 1;
        loadAnime();
    });

    modalClose.addEventListener('click', closeModal);
    modalEl.addEventListener('click', function (e) {
        if (e.target === modalEl) { closeModal(); }
    });

    loadMeta();
    loadAnime();
})();
