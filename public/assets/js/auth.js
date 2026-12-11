/**
 * Authentication UI: modal, tabs, session validation and the navbar state.
 */
(function () {
    'use strict';

    var modal = document.getElementById('auth-modal');
    var mode = 'login';
    var afterAuth = null;

    function $(selector, root) {
        return (root || document).querySelector(selector);
    }

    function $$(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    // ------------------------------------------------------------------
    // Navbar
    // ------------------------------------------------------------------
    function userBadge(user) {
        return '<span class="hidden items-center gap-2 rounded-full bg-bg px-3 py-1.5 text-sm font-bold text-forest sm:inline-flex">' +
            '<span class="grid h-6 w-6 place-items-center rounded-full bg-lime text-[11px] font-extrabold text-forest">' +
                window.NyUI.escapeHtml((user.full_name || '?').charAt(0).toUpperCase()) +
            '</span>' +
            window.NyUI.escapeHtml(String(user.full_name || '').split(' ')[0]) +
        '</span>';
    }

    function renderNav() {
        var user = window.NyApi.user();
        var desktop = document.getElementById('nav-auth');
        var mobile = document.getElementById('nav-auth-mobile');

        if (!desktop) { return; }

        if (!user) {
            desktop.innerHTML =
                '<button type="button" data-auth-open="login" class="rounded-full px-4 py-2 text-sm font-semibold text-forest transition hover:bg-lime-soft/60">Masuk</button>' +
                '<button type="button" data-auth-open="register" class="rounded-full border border-lime bg-white px-4 py-2 text-sm font-bold text-forest transition hover:bg-lime/10">Daftar</button>';

            if (mobile) {
                mobile.innerHTML =
                    '<button type="button" data-auth-open="login" class="btn-outline flex-1">Masuk</button>' +
                    '<button type="button" data-auth-open="register" class="btn-lime flex-1">Daftar</button>';
            }

            return;
        }

        desktop.innerHTML = userBadge(user) +
            (user.role === 'admin'
                ? '<a href="' + window.NyApi.BASE + 'admin" class="rounded-full px-3 py-2 text-sm font-semibold text-forest transition hover:bg-lime-soft/60">Dashboard Admin</a>'
                : '') +
            '<button type="button" data-auth-logout class="rounded-full border border-gray-200 px-4 py-2 text-sm font-semibold text-charcoal/60 transition hover:border-red-200 hover:text-red-500">Keluar</button>';

        if (mobile) {
            mobile.innerHTML =
                '<span class="flex-1 text-sm font-bold text-forest">' + window.NyUI.escapeHtml(user.full_name) + '</span>' +
                (user.role === 'admin' ? '<a href="' + window.NyApi.BASE + 'admin" class="btn-outline px-4 py-2 text-xs">Admin</a>' : '') +
                '<button type="button" data-auth-logout class="btn-outline px-4 py-2 text-xs">Keluar</button>';
        }
    }

    // ------------------------------------------------------------------
    // Modal
    // ------------------------------------------------------------------
    function setMode(next) {
        mode = next === 'register' ? 'register' : 'login';

        var loginForm = document.getElementById('login-form');
        var registerForm = document.getElementById('register-form');
        var tabs = $$('[data-auth-tab]');

        if (loginForm) { loginForm.classList.toggle('hidden', mode !== 'login'); }
        if (registerForm) { registerForm.classList.toggle('hidden', mode !== 'register'); }

        tabs.forEach(function (tab) {
            var isActive = tab.dataset.authTab === mode;
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
            tab.className = 'rounded-full px-4 py-2 text-sm font-bold transition ' +
                (isActive ? 'bg-white text-forest shadow-sm' : 'text-charcoal/50 hover:text-forest');
        });

        var title = document.getElementById('auth-title');
        var subtitle = document.getElementById('auth-subtitle');

        if (title) { title.textContent = mode === 'login' ? 'Masuk ke akunmu' : 'Buat akun baru'; }
        if (subtitle) { subtitle.textContent = mode === 'login' ? 'Lanjutkan pesanan dan lihat semua tiketmu.' : 'Cukup 30 detik, langsung bisa pesan tiket.'; }
    }

    function open(nextMode, options) {
        if (!modal) { return; }
        setMode(nextMode || 'login');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        if (options && options.message) {
            window.NyUI.toast(options.message, 'info');
        }

        var firstInput = mode === 'login' ? document.getElementById('login-email') : document.getElementById('reg-name');
        if (firstInput) { window.setTimeout(function () { firstInput.focus(); }, 60); }
    }

    function close() {
        if (!modal) { return; }
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function handleUnauthorized() {
        renderNav();
        open('login', { message: 'Sesi kamu berakhir. Silakan masuk lagi.' });
    }

    // ------------------------------------------------------------------
    // Forms
    // ------------------------------------------------------------------
    function clearErrors(form) {
        $$('[data-field-error]', form).forEach(function (el) { el.textContent = ''; });
        $$('[data-field]', form).forEach(function (el) { el.removeAttribute('aria-invalid'); });

        var banner = form.querySelector('p[id$="-form-error"]');
        if (banner) { banner.classList.add('hidden'); banner.textContent = ''; }
    }

    function showErrors(form, errors) {
        Object.keys(errors || {}).forEach(function (key) {
            var message = errors[key];
            var field = form.querySelector('[data-field-error="' + key + '"]');
            var input = form.querySelector('[data-field="' + key + '"]');

            if (field) { field.textContent = message; }
            if (input) { input.setAttribute('aria-invalid', 'true'); }
        });
    }

    function showBanner(form, message) {
        var banner = form.querySelector('p[id$="-form-error"]');
        if (!banner) { return; }
        banner.textContent = message;
        banner.classList.remove('hidden');
    }

    function setLoading(form, loading) {
        var button = form.querySelector('button[type="submit"]');
        if (!button) { return; }
        var label = button.querySelector('[data-submit-label]');
        var spinner = button.querySelector('[data-submit-spinner]');

        button.disabled = loading;
        if (label) { label.classList.toggle('hidden', loading); }
        if (spinner) { spinner.classList.toggle('hidden', !loading); }
    }

    function isEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(value || '').trim());
    }

    async function submitLogin(event) {
        event.preventDefault();

        var form = event.currentTarget;
        var email = (form.querySelector('[data-field="email"]').value || '').trim();
        var password = form.querySelector('[data-field="password"]').value || '';
        var errors = {};

        clearErrors(form);

        if (!isEmail(email)) { errors.email = 'Format email tidak valid.'; }
        if (!password) { errors.password = 'Kata sandi wajib diisi.'; }

        if (Object.keys(errors).length > 0) {
            showErrors(form, errors);
            return;
        }

        setLoading(form, true);

        try {
            var data = await window.NyApi.post('api/login', { email: email, password: password }, { auth: false, quietAuth: true });
            window.NyApi.setSession(data.token, data.user);
            renderNav();
            close();
            window.NyUI.toast('Halo ' + data.user.full_name.split(' ')[0] + '! Kamu sudah masuk.', 'success');
            emitAuth();
        } catch (error) {
            if (error.errors && Object.keys(error.errors).length > 0) {
                showErrors(form, error.errors);
            } else {
                showBanner(form, error.message);
            }
        } finally {
            setLoading(form, false);
        }
    }

    async function submitRegister(event) {
        event.preventDefault();

        var form = event.currentTarget;
        var payload = {
            full_name: (form.querySelector('[data-field="full_name"]').value || '').trim(),
            email: (form.querySelector('[data-field="email"]').value || '').trim(),
            phone: (form.querySelector('[data-field="phone"]').value || '').trim(),
            password: form.querySelector('[data-field="password"]').value || ''
        };
        var errors = {};

        clearErrors(form);

        if (payload.full_name.length < 3) { errors.full_name = 'Nama lengkap minimal 3 karakter.'; }
        if (!isEmail(payload.email)) { errors.email = 'Format email tidak valid.'; }
        if (payload.phone && payload.phone.length < 8) { errors.phone = 'Nomor HP minimal 8 digit.'; }
        if (payload.password.length < 8) { errors.password = 'Kata sandi minimal 8 karakter.'; }

        if (Object.keys(errors).length > 0) {
            showErrors(form, errors);
            return;
        }

        setLoading(form, true);

        try {
            var data = await window.NyApi.post('api/register', payload, { auth: false, quietAuth: true });
            window.NyApi.setSession(data.token, data.user);
            renderNav();
            close();
            window.NyUI.toast('Akun dibuat. Selamat datang, ' + data.user.full_name.split(' ')[0] + '!', 'success');
            emitAuth();
        } catch (error) {
            if (error.errors && Object.keys(error.errors).length > 0) {
                showErrors(form, error.errors);
            } else {
                showBanner(form, error.message);
            }
        } finally {
            setLoading(form, false);
        }
    }

    function emitAuth() {
        var user = window.NyApi.user();

        document.dispatchEvent(new CustomEvent('ny:auth', { detail: { user: user } }));

        if (typeof afterAuth === 'function') {
            var callback = afterAuth;
            afterAuth = null;
            callback(user);
        }
    }

    async function logout() {
        try {
            await window.NyApi.post('api/logout', {});
        } catch (error) {
            // Token may already be invalid; the local session is cleared anyway.
        }

        window.NyApi.clearSession();
        renderNav();
        document.dispatchEvent(new CustomEvent('ny:auth', { detail: { user: null } }));
        window.NyUI.toast('Kamu sudah keluar.', 'info');

        if (window.NY_REQUIRE_AUTH === true) {
            window.location.href = window.NyApi.BASE;
        }
    }

    // ------------------------------------------------------------------
    // Delegated events
    // ------------------------------------------------------------------
    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-auth-open]');
        if (opener) {
            event.preventDefault();
            open(opener.dataset.authOpen);
            return;
        }

        if (event.target.closest('[data-auth-close]')) {
            close();
            return;
        }

        var tab = event.target.closest('[data-auth-tab]');
        if (tab) {
            setMode(tab.dataset.authTab);
            return;
        }

        var toggle = event.target.closest('[data-toggle-password]');
        if (toggle) {
            var input = document.getElementById(toggle.dataset.togglePassword);
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
                toggle.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            }
            return;
        }

        if (event.target.closest('[data-auth-logout]')) {
            event.preventDefault();
            logout();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            close();
        }
    });

    var mobileToggle = document.getElementById('nav-toggle');
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function () {
            var panel = document.getElementById('nav-mobile');
            if (!panel) { return; }
            var hidden = panel.classList.toggle('hidden');
            mobileToggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderNav();

        var loginForm = document.getElementById('login-form');
        var registerForm = document.getElementById('register-form');

        if (loginForm) { loginForm.addEventListener('submit', submitLogin); }
        if (registerForm) { registerForm.addEventListener('submit', submitRegister); }

        setMode('login');

        // Pages that need a session redirect here and ask for the modal once.
        if (window.sessionStorage.getItem('ny_open_login') === '1') {
            window.sessionStorage.removeItem('ny_open_login');
            open('login', { message: 'Masuk dulu untuk melanjutkan.' });
        }

        if (window.NyApi.token()) {
            window.NyApi.get('api/me', { quietAuth: true })
                .then(function (data) {
                    window.NyApi.setSession(window.NyApi.token(), data.user);
                    renderNav();
                    document.dispatchEvent(new CustomEvent('ny:auth', { detail: { user: data.user } }));
                })
                .catch(function () {
                    window.NyApi.clearSession();
                    renderNav();
                });
        }
    });

    window.NyAuth = {
        open: open,
        close: close,
        setMode: setMode,
        renderNav: renderNav,
        handleUnauthorized: handleUnauthorized,
        logout: logout,
        afterNextAuth: function (callback) { afterAuth = callback; },
        isLoggedIn: function () { return Boolean(window.NyApi.token()); }
    };
})();
