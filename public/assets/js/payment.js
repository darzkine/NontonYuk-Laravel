/**
 * Payment simulation page: method picker (QRIS / VA / E-Wallet),
 * live countdown timer, payment confirmation -> PAID -> E-Ticket.
 */
(function () {
    'use strict';

    var cfg = window.NY_PAYMENT || {};

    var METHODS = {
        QRIS: { label: 'QRIS NontonYuk', badge: 'QRIS', kind: 'qris' },
        VA_BCA: { label: 'BCA Virtual Account', badge: 'BCA VA', kind: 'va', prefix: '880108' },
        VA_MANDIRI: { label: 'Mandiri Virtual Account', badge: 'Mandiri VA', kind: 'va', prefix: '890108' },
        VA_BNI: { label: 'BNI Virtual Account', badge: 'BNI VA', kind: 'va', prefix: '870108' },
        EWALLET_GOPAY: { label: 'GoPay', badge: 'GoPay', kind: 'ewallet', prefix: 'GP' },
        EWALLET_OVO: { label: 'OVO', badge: 'OVO', kind: 'ewallet', prefix: 'OVO' },
        EWALLET_DANA: { label: 'DANA', badge: 'DANA', kind: 'ewallet', prefix: 'DANA' }
    };

    var state = {
        booking: null,
        method: 'QRIS',
        clockOffsetMs: 0,
        timerId: null,
        busy: false
    };

    function $(id) {
        return document.getElementById(id);
    }

    function setText(id, value) {
        var el = $(id);
        if (el) { el.textContent = value; }
    }

    function hide(id) {
        var el = $(id);
        if (el) { el.classList.add('hidden'); }
    }

    function show(id, displayClass) {
        var el = $(id);
        if (el) {
            el.classList.remove('hidden');
            if (displayClass) { el.classList.add(displayClass); }
        }
    }

    function stopTimer() {
        if (state.timerId) {
            clearInterval(state.timerId);
            state.timerId = null;
        }
    }

    function simulatedAccountNumber(prefix) {
        var id = state.booking ? Number(state.booking.booking_id || 1) : 1;
        var suffix = String(10000000 + ((id * 7919) % 89999999)).padStart(8, '0');
        return prefix + suffix;
    }

    function qrSvgMarkup() {
        // Deterministic decorative QR matrix for simulation UI
        var cells = '';
        var pattern = [
            1,1,1,1,1,0,1,0,1,1,1,1,1,
            1,0,0,0,1,0,0,1,1,0,0,0,1,
            1,0,1,0,1,0,1,0,1,0,1,0,1,
            1,0,0,0,1,0,1,1,1,0,0,0,1,
            1,1,1,1,1,0,1,0,1,1,1,1,1,
            0,0,0,0,0,0,1,1,0,0,0,0,0,
            1,0,1,1,0,1,0,1,1,0,1,0,1,
            0,0,0,0,0,0,1,0,0,1,0,1,0,
            1,1,1,1,1,0,0,1,1,0,1,1,1,
            1,0,0,0,1,0,1,0,0,1,0,0,1,
            1,0,1,0,1,0,1,1,1,0,1,0,1,
            1,0,0,0,1,0,0,1,0,1,1,0,0,
            1,1,1,1,1,0,1,0,1,0,1,1,1
        ];
        for (var r = 0; r < 13; r++) {
            for (var c = 0; c < 13; c++) {
                if (pattern[r * 13 + c]) {
                    cells += '<rect x="' + (c * 10 + 10) + '" y="' + (r * 10 + 10) + '" width="8" height="8" rx="1.5" fill="#134E2A"/>';
                }
            }
        }
        return '<svg viewBox="0 0 150 150" class="h-36 w-36 rounded-2xl border border-gray-200 bg-white p-2 shadow-sm" aria-hidden="true">' + cells + '</svg>';
    }

    function renderMethodButtons() {
        var buttons = document.querySelectorAll('.pay-method-btn');
        buttons.forEach(function (btn) {
            var active = btn.dataset.method === state.method;
            btn.classList.toggle('border-lime', active);
            btn.classList.toggle('bg-lime/10', active);
            btn.classList.toggle('ring-2', active);
            btn.classList.toggle('ring-lime/50', active);
            btn.classList.toggle('border-gray-200', !active);
            btn.classList.toggle('bg-white', !active);
        });
    }

    function renderInstructions() {
        var meta = METHODS[state.method] || METHODS.QRIS;
        var booking = state.booking;
        if (!booking) { return; }

        setText('instr-method-badge', meta.badge);

        var body = $('instr-body');
        if (!body) { return; }

        var totalText = window.NyUI.rupiah(booking.total_price);

        if (meta.kind === 'qris') {
            body.innerHTML =
                '<div class="flex flex-col items-center gap-4 rounded-2xl bg-bg p-5 sm:flex-row">' +
                    qrSvgMarkup() +
                    '<div class="min-w-0 flex-1 text-center sm:text-left">' +
                        '<p class="text-xs font-bold uppercase tracking-wider text-gray-400">Scan QRIS NontonYuk</p>' +
                        '<p class="mt-1 text-lg font-extrabold text-charcoal">' + window.NyUI.escapeHtml(totalText) + '</p>' +
                        '<p class="mt-1 font-mono text-xs font-semibold text-forest">NMID: QRIS-' + window.NyUI.escapeHtml(booking.booking_code) + '</p>' +
                        '<ol class="mt-3 space-y-1 text-xs text-gray-600">' +
                            '<li>1. Buka aplikasi e-wallet atau mobile banking kamu.</li>' +
                            '<li>2. Pilih menu Scan QRIS dan arahkan ke kode di samping.</li>' +
                            '<li>3. Setelah selesai, klik tombol konfirmasi di bawah.</li>' +
                        '</ol>' +
                    '</div>' +
                '</div>';
            return;
        }

        if (meta.kind === 'va') {
            var vaNumber = simulatedAccountNumber(meta.prefix);
            body.innerHTML =
                '<div class="rounded-2xl bg-bg p-5">' +
                    '<div class="flex flex-wrap items-center justify-between gap-3">' +
                        '<div>' +
                            '<p class="text-xs font-bold uppercase tracking-wider text-gray-400">Nomor ' + window.NyUI.escapeHtml(meta.label) + '</p>' +
                            '<p class="mt-1 font-mono text-xl font-extrabold tracking-wide text-forest">' + window.NyUI.escapeHtml(vaNumber) + '</p>' +
                        '</div>' +
                        '<button type="button" data-copy-text="' + window.NyUI.escapeHtml(vaNumber) + '" class="btn-outline px-4 py-2 text-xs">Salin Nomor</button>' +
                    '</div>' +
                    '<div class="mt-3 flex items-center justify-between border-t border-gray-200 pt-3 text-xs">' +
                        '<span class="text-gray-500">Total transfer</span>' +
                        '<span class="font-extrabold text-charcoal">' + window.NyUI.escapeHtml(totalText) + '</span>' +
                    '</div>' +
                    '<ol class="mt-3 space-y-1 text-xs text-gray-600">' +
                        '<li>1. Masuk ke menu Transfer &gt; Virtual Account di m-banking.</li>' +
                        '<li>2. Masukkan nomor VA di atas dan pastikan nominal sesuai.</li>' +
                        '<li>3. Selesaikan transaksi, lalu klik konfirmasi di bawah.</li>' +
                    '</ol>' +
                '</div>';
            return;
        }

        var refCode = meta.prefix + '-' + booking.booking_code;
        body.innerHTML =
            '<div class="rounded-2xl bg-bg p-5">' +
                '<div class="flex flex-wrap items-center justify-between gap-3">' +
                    '<div>' +
                        '<p class="text-xs font-bold uppercase tracking-wider text-gray-400">Kode Pembayaran ' + window.NyUI.escapeHtml(meta.label) + '</p>' +
                        '<p class="mt-1 font-mono text-lg font-extrabold text-forest">' + window.NyUI.escapeHtml(refCode) + '</p>' +
                    '</div>' +
                    '<span class="badge-lime">' + window.NyUI.escapeHtml(totalText) + '</span>' +
                '</div>' +
                '<ol class="mt-3 space-y-1 text-xs text-gray-600">' +
                    '<li>1. Buka aplikasi ' + window.NyUI.escapeHtml(meta.label) + ' di ponselmu.</li>' +
                    '<li>2. Konfirmasi tagihan NontonYuk sebesar ' + window.NyUI.escapeHtml(totalText) + '.</li>' +
                    '<li>3. Masukkan PIN, lalu klik tombol konfirmasi di bawah.</li>' +
                '</ol>' +
            '</div>';
    }

    function renderSummary(booking) {
        setText('sum-movie', booking.movie_title);
        setText('sum-studio', booking.cinema_name + ' · ' + booking.studio_name);
        setText('sum-time', window.NyUI.dateLabel(booking.show_date) + ' · ' + booking.start_time + ' WIB');
        setText('sum-count', String(booking.seat_count || (booking.seat_codes || []).length));
        setText('sum-total', window.NyUI.rupiah(booking.total_price));

        var poster = $('sum-poster');
        if (poster) {
            poster.innerHTML = window.NyUI.posterFrame(booking.poster_path, booking.movie_title, 'aspect-[2/3] w-full rounded-xl');
        }

        var seatsBox = $('sum-seats');
        if (seatsBox) {
            seatsBox.innerHTML = (booking.seat_codes || []).map(function (code) {
                return '<span class="rounded-lg bg-lime px-2 py-1 text-[11px] font-extrabold text-forest">' +
                    window.NyUI.escapeHtml(code) + '</span>';
            }).join('');
        }
    }

    function showPaidState(booking) {
        stopTimer();
        hide('pay-loading');
        hide('pay-workspace');
        hide('pay-cancelled');
        hide('countdown-pill');

        var methodMeta = METHODS[booking.payment_method] || { label: booking.payment_method || 'Simulasi' };
        setText('paid-method-label', methodMeta.label);
        setText('et-movie', booking.movie_title);
        setText('et-meta', booking.cinema_name + ' · ' + booking.studio_name + ' · ' +
            window.NyUI.dateLabel(booking.show_date) + ' ' + booking.start_time + ' WIB');
        setText('et-code', booking.booking_code);
        setText('et-total', window.NyUI.rupiah(booking.total_price));
        setText('et-seats', (booking.seat_codes || []).join(', ') || '—');
        setText('et-pay-code', booking.payment_code || '—');

        show('pay-success');
    }

    function showCancelledState(title, desc) {
        stopTimer();
        hide('pay-loading');
        hide('pay-workspace');
        hide('pay-success');
        hide('countdown-pill');

        if (title) { setText('cancelled-title', title); }
        if (desc) { setText('cancelled-desc', desc); }

        var rebook = $('btn-rebook');
        if (rebook && state.booking && state.booking.movie_id) {
            rebook.href = window.NyApi.BASE + 'booking/' + state.booking.movie_id;
        }

        show('pay-cancelled');
    }

    function startCountdown(expiresIso) {
        stopTimer();
        if (!expiresIso) { return; }

        var expiresMs = new Date(expiresIso).getTime();
        if (isNaN(expiresMs)) { return; }

        var pill = $('countdown-pill');
        if (pill) {
            pill.classList.remove('hidden');
            pill.classList.add('inline-flex');
        }

        function tick() {
            var nowMs = Date.now() + state.clockOffsetMs;
            var diffSec = Math.max(0, Math.floor((expiresMs - nowMs) / 1000));
            var mins = String(Math.floor(diffSec / 60)).padStart(2, '0');
            var secs = String(diffSec % 60).padStart(2, '0');
            setText('countdown-text', mins + ':' + secs);

            if (diffSec <= 0) {
                stopTimer();
                // Trigger backend check so seats are released immediately
                window.NyApi.get('api/bookings/' + encodeURIComponent(cfg.bookingCode))
                    .catch(function () { /* ignore */ })
                    .finally(function () {
                        showCancelledState(
                            'Waktu Pembayaran Habis',
                            'Batas waktu 10 menit telah berakhir dan kursi telah dilepas kembali ke studio.'
                        );
                    });
            }
        }

        tick();
        state.timerId = setInterval(tick, 1000);
    }

    function setPayBusy(busy) {
        state.busy = busy;
        var btn = $('btn-confirm-pay');
        var cancelBtn = $('btn-cancel-order');
        if (btn) {
            btn.disabled = busy;
            var label = btn.querySelector('[data-pay-label]');
            var spinner = btn.querySelector('[data-pay-spinner]');
            if (label) { label.classList.toggle('hidden', busy); }
            if (spinner) { spinner.classList.toggle('hidden', !busy); }
        }
        if (cancelBtn) { cancelBtn.disabled = busy; }
    }

    async function confirmPayment() {
        if (!state.booking || state.busy) { return; }
        setPayBusy(true);

        try {
            var data = await window.NyApi.post('api/bookings/' + state.booking.booking_id + '/pay', {
                payment_method: state.method
            });
            state.booking = data.booking;
            window.NyUI.toast('Pembayaran berhasil! E-Ticket terbit.', 'success');
            showPaidState(data.booking);
        } catch (error) {
            window.NyUI.toast(error.message, 'error');
            if (error.status === 409 || error.status === 410) {
                loadBooking();
            }
        } finally {
            setPayBusy(false);
        }
    }

    async function cancelOrder() {
        if (!state.booking || state.busy) { return; }
        if (!window.confirm('Batalkan pesanan ' + state.booking.booking_code + '? Kursi akan dilepas kembali.')) {
            return;
        }

        setPayBusy(true);
        try {
            await window.NyApi.post('api/bookings/' + state.booking.booking_id + '/cancel', {});
            window.NyUI.toast('Pesanan berhasil dibatalkan.', 'success');
            showCancelledState(
                'Pesanan Dibatalkan',
                'Kamu membatalkan pesanan ini. Kursi yang sempat dikunci sudah dilepas kembali.'
            );
        } catch (error) {
            window.NyUI.toast(error.message, 'error');
        } finally {
            setPayBusy(false);
        }
    }

    function loadBooking() {
        if (!window.NyApi.token()) {
            window.sessionStorage.setItem('ny_open_login', '1');
            window.location.href = window.NyApi.BASE;
            return;
        }

        show('pay-loading');
        hide('pay-error');
        hide('pay-workspace');
        hide('pay-success');
        hide('pay-cancelled');

        window.NyApi.get('api/bookings/' + encodeURIComponent(cfg.bookingCode))
            .then(function (data) {
                var booking = data.booking;
                state.booking = booking;

                if (data.server_now) {
                    var serverMs = new Date(data.server_now).getTime();
                    if (!isNaN(serverMs)) {
                        state.clockOffsetMs = serverMs - Date.now();
                    }
                }

                hide('pay-loading');

                if (booking.payment_status === 'PAID') {
                    showPaidState(booking);
                    return;
                }

                if (booking.payment_status === 'CANCELLED' || !booking.is_payable) {
                    showCancelledState();
                    return;
                }

                renderSummary(booking);
                renderMethodButtons();
                renderInstructions();
                show('pay-workspace');
                startCountdown(booking.payment_expires_at);
            })
            .catch(function (error) {
                hide('pay-loading');
                var errBox = $('pay-error');
                if (errBox) {
                    errBox.classList.remove('hidden');
                    window.NyUI.errorState(errBox, error.message, 'Coba lagi');
                }
            });
    }

    document.addEventListener('click', function (event) {
        var methodBtn = event.target.closest('.pay-method-btn');
        if (methodBtn) {
            state.method = methodBtn.dataset.method;
            renderMethodButtons();
            renderInstructions();
            return;
        }

        var copyBtn = event.target.closest('[data-copy-text]');
        if (copyBtn) {
            var text = copyBtn.dataset.copyText || '';
            if (navigator.clipboard && text) {
                navigator.clipboard.writeText(text).then(function () {
                    window.NyUI.toast('Nomor VA disalin: ' + text, 'success');
                });
            }
            return;
        }

        if (event.target.closest('#pay-error [data-retry]')) {
            loadBooking();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        loadBooking();

        var confirmBtn = $('btn-confirm-pay');
        if (confirmBtn) { confirmBtn.addEventListener('click', confirmPayment); }

        var cancelBtn = $('btn-cancel-order');
        if (cancelBtn) { cancelBtn.addEventListener('click', cancelOrder); }

        var printBtn = $('btn-print-eticket');
        if (printBtn) {
            printBtn.addEventListener('click', function () { window.print(); });
        }
    });
})();
