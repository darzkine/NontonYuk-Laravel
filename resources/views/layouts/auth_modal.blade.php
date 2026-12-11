<div id="auth-modal" class="fixed inset-0 z-[80] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="auth-title">
    <div class="absolute inset-0 bg-charcoal/55 backdrop-blur-sm" data-auth-close></div>

    <div class="relative mx-auto mt-20 w-[92%] max-w-md px-1 sm:mt-24">
        <div class="card-soft relative max-h-[86vh] overflow-y-auto p-6 sm:p-7">
            <button type="button" data-auth-close
                    class="absolute right-4 top-4 grid h-9 w-9 place-items-center rounded-full bg-bg text-charcoal/60 transition hover:bg-lime-soft hover:text-forest"
                    aria-label="Tutup dialog">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/>
                </svg>
            </button>

            <div class="pr-8">
                <span class="badge-lime">NontonYuk</span>
                <h2 id="auth-title" class="mt-3 text-2xl font-extrabold tracking-tight text-charcoal">Masuk ke akunmu</h2>
                <p id="auth-subtitle" class="mt-1 text-sm text-gray-500">Lanjutkan pesanan dan lihat semua tiketmu.</p>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-1 rounded-full bg-bg p-1" role="tablist" aria-label="Pilih mode autentikasi">
                <button type="button" role="tab" id="tab-login" data-auth-tab="login" aria-selected="true"
                        class="rounded-full px-4 py-2 text-sm font-bold transition">Masuk</button>
                <button type="button" role="tab" id="tab-register" data-auth-tab="register" aria-selected="false"
                        class="rounded-full px-4 py-2 text-sm font-bold transition">Daftar</button>
            </div>

            <!-- Login -->
            <form id="login-form" class="mt-5 space-y-3" novalidate>
                <div>
                    <label for="login-email" class="mb-1 block text-xs font-semibold text-charcoal/60">Email</label>
                    <input id="login-email" data-field="email" type="email" autocomplete="email" required
                           class="input-pill" placeholder="nama@email.com">
                    <p class="field-error mt-1 text-xs font-medium text-red-500" data-field-error="email"></p>
                </div>
                <div>
                    <label for="login-password" class="mb-1 block text-xs font-semibold text-charcoal/60">Kata sandi</label>
                    <div class="relative">
                        <input id="login-password" data-field="password" type="password" autocomplete="current-password" required
                               class="input-pill pr-12" placeholder="Minimal 8 karakter">
                        <button type="button" data-toggle-password="login-password"
                                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1.5 text-charcoal/40 transition hover:text-forest"
                                aria-label="Tampilkan kata sandi">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>
                            </svg>
                        </button>
                    </div>
                    <p class="field-error mt-1 text-xs font-medium text-red-500" data-field-error="password"></p>
                </div>
                <p id="login-form-error" class="hidden rounded-2xl bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-600"></p>
                <button type="submit" class="btn-lime w-full">
                    <span data-submit-label>Masuk</span>
                    <span data-submit-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-forest/30 border-t-forest"></span>
                </button>
                <p class="pt-1 text-center text-[11px] text-gray-400">
                    Akun demo: satria@nontonyuk.id / password123
                </p>
            </form>

            <!-- Register -->
            <form id="register-form" class="mt-5 hidden space-y-3" novalidate>
                <div>
                    <label for="reg-name" class="mb-1 block text-xs font-semibold text-charcoal/60">Nama lengkap</label>
                    <input id="reg-name" data-field="full_name" type="text" autocomplete="name" required
                           class="input-pill" placeholder="Nama sesuai KTP">
                    <p class="field-error mt-1 text-xs font-medium text-red-500" data-field-error="full_name"></p>
                </div>
                <div>
                    <label for="reg-email" class="mb-1 block text-xs font-semibold text-charcoal/60">Email</label>
                    <input id="reg-email" data-field="email" type="email" autocomplete="email" required
                           class="input-pill" placeholder="nama@email.com">
                    <p class="field-error mt-1 text-xs font-medium text-red-500" data-field-error="email"></p>
                </div>
                <div>
                    <label for="reg-phone" class="mb-1 block text-xs font-semibold text-charcoal/60">Nomor HP <span class="font-normal text-gray-400">(opsional)</span></label>
                    <input id="reg-phone" data-field="phone" type="tel" autocomplete="tel"
                           class="input-pill" placeholder="0812xxxxxxx">
                    <p class="field-error mt-1 text-xs font-medium text-red-500" data-field-error="phone"></p>
                </div>
                <div>
                    <label for="reg-password" class="mb-1 block text-xs font-semibold text-charcoal/60">Kata sandi</label>
                    <div class="relative">
                        <input id="reg-password" data-field="password" type="password" autocomplete="new-password" required
                               class="input-pill pr-12" placeholder="Minimal 8 karakter">
                        <button type="button" data-toggle-password="reg-password"
                                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1.5 text-charcoal/40 transition hover:text-forest"
                                aria-label="Tampilkan kata sandi">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>
                            </svg>
                        </button>
                    </div>
                    <p class="field-error mt-1 text-xs font-medium text-red-500" data-field-error="password"></p>
                </div>
                <p id="register-form-error" class="hidden rounded-2xl bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-600"></p>
                <button type="submit" class="btn-lime w-full">
                    <span data-submit-label>Buat akun</span>
                    <span data-submit-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-forest/30 border-t-forest"></span>
                </button>
                <p class="pt-1 text-center text-[11px] leading-relaxed text-gray-400">
                    Dengan mendaftar kamu setuju pada syarat layanan dan kebijakan privasi NontonYuk.
                </p>
            </form>
        </div>
    </div>
</div>
