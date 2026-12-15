(function () {
    'use strict';

    var BASE = (window.NY_BASE || '/');
    if (BASE.slice(-1) !== '/') { BASE += '/'; }

    var ACCESS_KEY = 'ny_st_access_token';
    var REFRESH_KEY = 'ny_st_refresh_token';
    var USER_KEY = 'ny_st_user';

    var state = {
        media_type: 'FILM',
        q: '',
        usage_type: '',
        has_audio: false,
        page: 1,
        limit: 12,
        authMode: 'login',
        pendingPlayTrack: null
    };

    var gridEl = document.getElementById('st-grid');
    var pagerEl = document.getElementById('st-pagination');
    var totalEl = document.getElementById('st-total-label');
    var authBar = document.getElementById('st-auth-bar');
    var filterForm = document.getElementById('st-filter-form');
    var qInput = document.getElementById('st-q');
    var usageSelect = document.getElementById('st-usage');
    var hasAudioCheck = document.getElementById('st-has-audio');

    var playerBar = document.getElementById('st-player-bar');
    var playerCover = document.getElementById('st-player-cover');
    var playerTitle = document.getElementById('st-player-title');
    var playerMeta = document.getElementById('st-player-meta');
    var audioEl = document.getElementById('st-audio-el');
    var playerClose = document.getElementById('st-player-close');

    var detailModal = document.getElementById('st-detail-modal');
    var detailBody = document.getElementById('st-detail-body');
    var detailClose = document.getElementById('st-detail-close');

    var authModal = document.getElementById('st-auth-modal');
    var authClose = document.getElementById('st-auth-close');
    var authForm = document.getElementById('st-auth-form');
    var authError = document.getElementById('st-auth-error');
    var authTitle = document.getElementById('st-auth-title');
    var authSubmit = document.getElementById('st-auth-submit');
    var tabLogin = document.getElementById('st-tab-login');
    var tabRegister = document.getElementById('st-tab-register');
    var regFields = document.getElementById('st-reg-fields');
    var loginFields = document.getElementById('st-login-fields');

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getAccessToken() { return window.localStorage.getItem(ACCESS_KEY); }
    function getRefreshToken() { return window.localStorage.getItem(REFRESH_KEY); }
    function getUser() {
        try { return JSON.parse(window.localStorage.getItem(USER_KEY) || 'null'); } catch (e) { return null; }
    }

    function saveSession(access, refresh, user) {
        if (access) { window.localStorage.setItem(ACCESS_KEY, access); }
        if (refresh) { window.localStorage.setItem(REFRESH_KEY, refresh); }
        if (user) { window.localStorage.setItem(USER_KEY, JSON.stringify(user)); }
        renderAuthBar();
    }

    function clearSession() {
        window.localStorage.removeItem(ACCESS_KEY);
        window.localStorage.removeItem(REFRESH_KEY);
        window.localStorage.removeItem(USER_KEY);
        renderAuthBar();
    }

    function renderAuthBar() {
        var user = getUser();
        if (user && getAccessToken()) {
            authBar.innerHTML =
                '<span class="rounded-full bg-lime-soft px-3.5 py-2 text-xs font-extrabold text-forest">' + esc(user.username || user.full_name || 'Member') + '</span>' +
                '<button type="button" id="st-logout-btn" class="rounded-full border border-gray-200 bg-white px-3.5 py-2 text-xs font-bold text-gray-600 hover:border-red-300 hover:text-red-600">Keluar</button>';
            var outBtn = document.getElementById('st-logout-btn');
            if (outBtn) { outBtn.addEventListener('click', clearSession); }
        } else {
            authBar.innerHTML =
                '<button type="button" id="st-open-auth-btn" class="rounded-full bg-lime px-4 py-2.5 text-xs font-extrabold text-forest transition hover:bg-lime-hover">Masuk Akun Audio</button>';
            var inBtn = document.getElementById('st-open-auth-btn');
            if (inBtn) {
                inBtn.addEventListener('click', function () {
                    state.pendingPlayTrack = null;
                    openAuthModal('login');
                });
            }
        }
    }

    async function apiFetch(path, options) {
        try {
            var res = await fetch(BASE + path.replace(/^\//, ''), options || { headers: { 'Accept': 'application/json' } });
            var json = await res.json().catch(function () { return null; });
            return { ok: res.ok, status: res.status, json: json };
        } catch (err) {
            return { ok: false, status: 0, json: { message: 'Tidak dapat terhubung ke server. Coba lagi.' } };
        }
    }

    function formatDuration(ms) {
        if (!ms) { return '-'; }
        var totalSec = Math.floor(Number(ms) / 1000);
        var min = Math.floor(totalSec / 60);
        var sec = totalSec % 60;
        return min + ':' + (sec < 10 ? '0' : '') + sec;
    }

    function renderSkeleton() {
        var html = '';
        for (var i = 0; i < 6; i++) {
            html += '<div class="rounded-3xl bg-white p-4 shadow-card">' +
                '<div class="flex gap-4">' +
                '<div class="skeleton h-24 w-24 shrink-0 rounded-2xl"></div>' +
                '<div class="flex-1 space-y-2 py-1">' +
                '<div class="skeleton h-4 w-3/4 rounded-full"></div>' +
                '<div class="skeleton h-3 w-1/2 rounded-full"></div>' +
                '<div class="skeleton h-8 w-28 rounded-full"></div>' +
                '</div></div></div>';
        }
        gridEl.innerHTML = html;
    }

    function renderError(message) {
        gridEl.innerHTML = '<div class="col-span-full rounded-3xl border border-amber-200 bg-amber-50 p-6 text-center">' +
            '<p class="font-bold text-amber-800">' + esc(message) + '</p>' +
            '<button type="button" id="st-retry-btn" class="mt-3 rounded-full bg-forest px-5 py-2 text-xs font-bold text-white">Muat Ulang</button>' +
            '</div>';
        var btn = document.getElementById('st-retry-btn');
        if (btn) { btn.addEventListener('click', loadSoundtracks); }
    }

    function renderCards(items) {
        if (!items || !items.length) {
            gridEl.innerHTML = '<div class="col-span-full rounded-3xl bg-white p-10 text-center shadow-card">' +
                '<p class="text-base font-bold text-charcoal">Soundtrack tidak ditemukan.</p>' +
                '<p class="mt-1 text-sm text-gray-500">Coba kata kunci atau kategori media lain.</p>' +
                '</div>';
            return;
        }

        gridEl.innerHTML = items.map(function (t) {
            var cover = t.cover_image_url || t.poster_url || (BASE + 'favicon.svg');
            var trackId = t.track_id || t.slug;
            return '<article class="flex flex-col justify-between rounded-3xl border border-white/80 bg-white p-4 shadow-card transition hover:-translate-y-0.5">' +
                '<div class="flex gap-4">' +
                '<img src="' + esc(cover) + '" alt="' + esc(t.track_title) + '" loading="lazy" class="h-24 w-24 shrink-0 rounded-2xl bg-bg object-cover">' +
                '<div class="min-w-0 flex-1">' +
                '<div class="flex flex-wrap items-center gap-1.5">' +
                '<span class="rounded-full bg-lime-soft px-2.5 py-0.5 text-[10px] font-extrabold text-forest">' + esc(t.media_type || 'FILM') + '</span>' +
                '<span class="rounded-full bg-bg px-2.5 py-0.5 text-[10px] font-bold text-charcoal">' + esc(t.usage_type || 'OST') + '</span>' +
                '</div>' +
                '<h2 class="mt-1.5 line-clamp-2 text-base font-extrabold leading-snug text-charcoal">' + esc(t.track_title) + '</h2>' +
                '<p class="mt-0.5 truncate text-xs font-semibold text-green-text">' + esc(t.media_title || '-') + (t.release_year ? ' (' + esc(t.release_year) + ')' : '') + '</p>' +
                '<p class="mt-0.5 truncate text-xs text-gray-500">' + esc(t.artists_credits || 'Komposer / Artis') + ' · ' + formatDuration(t.duration_ms) + '</p>' +
                '</div>' +
                '</div>' +
                '<div class="mt-4 flex items-center gap-2 border-t border-gray-100 pt-3">' +
                (t.has_full_audio || t.playback_provider || t.is_audio_gated
                    ? '<button type="button" data-play-track="' + esc(trackId) + '" data-track-title="' + esc(t.track_title) + '" data-track-meta="' + esc(t.media_title || '') + '" data-track-cover="' + esc(cover) + '" class="btn-lime flex-1 justify-center !px-3 !py-2 text-xs">▶ Putar Audio</button>'
                    : '<span class="flex-1 text-center text-xs font-semibold text-gray-400">Audio tidak tersedia</span>') +
                '<button type="button" data-st-detail="' + esc(t.slug || t.track_id) + '" class="rounded-full border border-gray-200 px-3.5 py-2 text-xs font-bold text-charcoal transition hover:border-forest hover:text-forest">Detail</button>' +
                '</div>' +
                '</article>';
        }).join('');

        gridEl.querySelectorAll('[data-play-track]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                playTrack({
                    id: btn.getAttribute('data-play-track'),
                    title: btn.getAttribute('data-track-title'),
                    meta: btn.getAttribute('data-track-meta'),
                    cover: btn.getAttribute('data-track-cover')
                });
            });
        });

        gridEl.querySelectorAll('[data-st-detail]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openDetail(btn.getAttribute('data-st-detail'));
            });
        });
    }

    function renderPagination(pag) {
        if (!pag || pag.total_pages <= 1) {
            pagerEl.innerHTML = '';
            return;
        }
        var curr = Number(pag.page || 1);
        var total = Number(pag.total_pages || 1);
        pagerEl.innerHTML =
            '<button type="button" data-page="' + (curr - 1) + '" ' + (curr <= 1 ? 'disabled' : '') + ' class="rounded-full border border-gray-200 bg-white px-4 py-2 text-xs font-bold disabled:opacity-40">← Sebelumnya</button>' +
            '<span class="px-3 text-xs font-bold text-gray-600">Halaman ' + curr + ' dari ' + total + '</span>' +
            '<button type="button" data-page="' + (curr + 1) + '" ' + (curr >= total ? 'disabled' : '') + ' class="rounded-full border border-gray-200 bg-white px-4 py-2 text-xs font-bold disabled:opacity-40">Berikutnya →</button>';

        pagerEl.querySelectorAll('[data-page]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = Number(btn.getAttribute('data-page'));
                if (next >= 1 && next <= total) {
                    state.page = next;
                    loadSoundtracks();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });
    }

    async function loadSoundtracks() {
        renderSkeleton();
        pagerEl.innerHTML = '';

        var params = new URLSearchParams();
        params.set('page', String(state.page));
        params.set('limit', String(state.limit));
        if (state.media_type) { params.set('media_type', state.media_type); }
        if (state.q) { params.set('q', state.q); }
        if (state.usage_type) { params.set('usage_type', state.usage_type); }
        if (state.has_audio) { params.set('has_audio', '1'); }

        var res = await apiFetch('api/partner/soundtracks?' + params.toString());
        if (!res.ok || !res.json) {
            totalEl.textContent = 'Gagal memuat data';
            renderError((res.json && res.json.message) || 'Server Soundtrack sedang tidak tersedia.');
            return;
        }

        var pag = res.json.pagination || {};
        totalEl.textContent = 'Total ' + (pag.total || 0) + ' soundtrack ditemukan';
        renderCards(res.json.data || []);
        renderPagination(pag);
    }

    async function playTrack(track, isRetry) {
        var token = getAccessToken();
        if (!token) {
            state.pendingPlayTrack = track;
            openAuthModal('login');
            return;
        }

        var res = await apiFetch('api/partner/soundtracks/' + encodeURIComponent(track.id) + '/audio', {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + token
            }
        });

        if (res.status === 401 && !isRetry && getRefreshToken()) {
            var ref = await apiFetch('api/partner/soundtracks/auth/refresh', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ refresh_token: getRefreshToken() })
            });
            var refData = (ref.json && ref.json.data) || ref.json || {};
            if (ref.ok && refData.access_token) {
                saveSession(refData.access_token, refData.refresh_token || getRefreshToken(), refData.user || getUser());
                return playTrack(track, true);
            }
            clearSession();
            state.pendingPlayTrack = track;
            openAuthModal('login');
            return;
        }

        if (res.status === 401) {
            clearSession();
            state.pendingPlayTrack = track;
            openAuthModal('login');
            return;
        }

        var audioData = (res.json && res.json.data) || res.json || {};
        if (!res.ok || !audioData.audio_url) {
            var msg = (res.json && res.json.message) || 'Audio belum tersedia untuk lagu ini.';
            if (window.NyUi && window.NyUi.toast) {
                window.NyUi.toast(msg, 'error');
            } else {
                window.alert(msg);
            }
            return;
        }

        playerCover.src = track.cover || '';
        playerTitle.textContent = audioData.track_title || track.title;
        playerMeta.textContent = track.meta || 'Soundtrack Catalog';
        audioEl.src = audioData.audio_url;
        playerBar.classList.remove('hidden');
        audioEl.play().catch(function () {});
    }

    async function openDetail(slugOrId) {
        detailModal.classList.remove('hidden');
        detailModal.classList.add('flex');
        detailBody.innerHTML = '<div class="py-12 text-center text-sm font-semibold text-gray-500">Memuat detail soundtrack…</div>';

        var res = await apiFetch('api/partner/soundtracks/' + encodeURIComponent(slugOrId));
        if (!res.ok || !res.json || !res.json.data) {
            detailBody.innerHTML = '<div class="py-8 text-center text-sm font-bold text-red-600">' + esc((res.json && res.json.message) || 'Detail tidak ditemukan.') + '</div>';
            return;
        }

        var d = res.json.data;
        var work = d.media_work || {};
        var artists = d.artists_json || [];
        var scenes = d.scene_appearances || [];

        detailBody.innerHTML =
            '<div class="flex flex-col gap-4 sm:flex-row">' +
            '<img src="' + esc(d.cover_image_url || work.poster_url || '') + '" alt="' + esc(d.track_title) + '" class="h-36 w-36 shrink-0 rounded-2xl bg-bg object-cover shadow-card">' +
            '<div>' +
            '<span class="rounded-full bg-lime-soft px-3 py-0.5 text-xs font-extrabold text-forest">' + esc(d.usage_type || 'OST') + '</span>' +
            '<h2 class="mt-2 text-2xl font-extrabold text-charcoal">' + esc(d.track_title) + '</h2>' +
            '<p class="text-sm font-bold text-green-text">' + esc(work.title || d.media_title || '-') + (work.studio_or_prod ? ' · ' + esc(work.studio_or_prod) : '') + '</p>' +
            (d.scene_context ? '<p class="mt-2 text-sm text-gray-600">' + esc(d.scene_context) + '</p>' : '') +
            '</div></div>' +
            (artists.length ? '<div class="mt-5 border-t border-gray-100 pt-4"><h3 class="text-xs font-extrabold uppercase tracking-wider text-forest">Artis &amp; Komposer</h3><div class="mt-2 space-y-2">' +
                artists.map(function (a) {
                    return '<div class="flex items-center gap-3 rounded-2xl bg-bg p-3">' +
                        (a.photo_url ? '<img src="' + esc(a.photo_url) + '" class="h-10 w-10 rounded-full object-cover">' : '') +
                        '<div><p class="text-sm font-bold text-charcoal">' + esc(a.name) + ' <span class="text-xs font-normal text-gray-500">(' + esc(a.role || '') + ')</span></p>' +
                        (a.short_description ? '<p class="text-xs text-gray-500">' + esc(a.short_description) + '</p>' : '') +
                        '</div></div>';
                }).join('') + '</div></div>' : '') +
            (scenes.length ? '<div class="mt-5 border-t border-gray-100 pt-4"><h3 class="text-xs font-extrabold uppercase tracking-wider text-forest">Kemunculan Adegan</h3><ul class="mt-2 space-y-1.5 text-xs text-gray-600">' +
                scenes.map(function (s) {
                    return '<li class="rounded-xl bg-bg px-3 py-2">' + esc(s.scene_description || ('Episode ' + s.episode_number)) + '</li>';
                }).join('') + '</ul></div>' : '');
    }

    function openAuthModal(mode) {
        state.authMode = mode || 'login';
        var isReg = state.authMode === 'register';
        regFields.classList.toggle('hidden', !isReg);
        loginFields.classList.toggle('hidden', isReg);
        authTitle.textContent = isReg ? 'Daftar Akun Soundtrack' : 'Masuk Akun Soundtrack';
        authSubmit.textContent = isReg ? 'Daftar & Putar Audio' : 'Masuk & Putar Audio';
        tabLogin.className = isReg ? 'flex-1 rounded-xl py-2 text-xs font-bold text-gray-500' : 'flex-1 rounded-xl bg-white py-2 text-xs font-extrabold text-forest shadow-sm';
        tabRegister.className = isReg ? 'flex-1 rounded-xl bg-white py-2 text-xs font-extrabold text-forest shadow-sm' : 'flex-1 rounded-xl py-2 text-xs font-bold text-gray-500';
        authError.classList.add('hidden');
        authModal.classList.remove('hidden');
        authModal.classList.add('flex');
    }

    function closeAuthModal() {
        authModal.classList.add('hidden');
        authModal.classList.remove('flex');
    }

    tabLogin.addEventListener('click', function () { openAuthModal('login'); });
    tabRegister.addEventListener('click', function () { openAuthModal('register'); });
    authClose.addEventListener('click', closeAuthModal);
    detailClose.addEventListener('click', function () { detailModal.classList.add('hidden'); detailModal.classList.remove('flex'); });
    playerClose.addEventListener('click', function () { audioEl.pause(); playerBar.classList.add('hidden'); });

    authForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        authError.classList.add('hidden');
        var isReg = state.authMode === 'register';
        var endpoint = isReg ? 'api/partner/soundtracks/auth/register' : 'api/partner/soundtracks/auth/login';
        var body = isReg
            ? {
                username: document.getElementById('st-auth-username').value.trim(),
                email: document.getElementById('st-auth-email').value.trim(),
                full_name: document.getElementById('st-auth-fullname').value.trim(),
                password: document.getElementById('st-auth-password').value
            }
            : {
                identifier: document.getElementById('st-auth-identifier').value.trim(),
                password: document.getElementById('st-auth-password').value
            };

        var res = await apiFetch(endpoint, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });

        var authData = (res.json && res.json.data) || res.json || {};
        if (!res.ok || !authData.access_token) {
            authError.textContent = (res.json && res.json.message) || 'Autentikasi gagal. Periksa data Anda.';
            authError.classList.remove('hidden');
            return;
        }

        saveSession(authData.access_token, authData.refresh_token, authData.user);
        closeAuthModal();
        if (state.pendingPlayTrack) {
            var t = state.pendingPlayTrack;
            state.pendingPlayTrack = null;
            playTrack(t);
        }
    });

    document.querySelectorAll('#st-media-tabs [data-media]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#st-media-tabs [data-media]').forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            state.media_type = btn.getAttribute('data-media');
            state.page = 1;
            loadSoundtracks();
        });
    });

    filterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        state.q = qInput.value.trim();
        state.usage_type = usageSelect.value;
        state.has_audio = hasAudioCheck.checked;
        state.page = 1;
        loadSoundtracks();
    });

    renderAuthBar();
    loadSoundtracks();
})();
