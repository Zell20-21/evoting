<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Super Admin Login | E-Voting Kabupaten Bogor' }}</title>

    <!-- Typography: Plus Jakarta Sans (UI) + Source Serif 4 (editorial masthead) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <link rel="icon" type="image/png" href="{{ asset('images/logo-diskominfo.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-login-canvas min-h-[100dvh] font-sans text-slate-900 antialiased selection:bg-brand-600 selection:text-white">

    <div class="flex min-h-[100dvh]">

        <!-- ============================ FORM WORKSPACE COLUMN ============================ -->
        <div class="flex w-full flex-col justify-between lg:w-[55%] xl:w-[54%]">

            <!-- Minimal Top Bar (No heavy navbar chrome) -->
            <header class="flex items-center justify-between px-6 pt-5 sm:px-12 lg:px-16 lg:pt-6">
                <a href="{{ route('landing') }}" class="group flex items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600">
                    <span class="flex size-9 items-center justify-center rounded-lg border border-slate-200/90 bg-white p-1.5 shadow-admin-xs transition-transform duration-150 group-hover:scale-[1.02]">
                        <img src="{{ asset('images/logo-diskominfo.png') }}" alt="Logo Pemerintah Kabupaten Bogor" class="size-full object-contain">
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-[13px] font-bold tracking-tight text-slate-900">E-Voting Kabupaten Bogor</span>
                        <span class="text-[11px] font-medium text-slate-500">Konsol Eksekutif KPUD</span>
                    </span>
                </a>
                <a href="{{ route('landing') }}"
                   class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-[12px] font-semibold text-slate-500 transition-colors duration-150 hover:bg-slate-200/50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600">
                    <x-admin.icon name="arrow-left" class="size-3.5 text-slate-400 transition-transform duration-150 group-hover:-translate-x-0.5 group-hover:text-slate-700" />
                    <span>Beranda Publik</span>
                </a>
            </header>

            <!-- Direct Authentication Workspace (Unboxed, Architectural Precision) -->
            <main class="flex flex-1 items-center justify-center px-6 py-4 sm:px-12">
                <div class="login-rise w-full max-w-[392px]">

                    <!-- Rejected credentials / throttled -->
                    @if ($errors->any() || session('error'))
                        <div class="mb-5 rounded-lg border border-rose-200/90 bg-rose-50/90 p-3.5 shadow-2xs" role="alert">
                            <div class="flex items-start gap-2.5">
                                <x-admin.icon name="alert" class="mt-0.5 size-4 shrink-0 text-rose-600" />
                                <div class="flex-1 text-[12px]">
                                    <p class="font-bold text-rose-900">Autentikasi Ditolak</p>
                                    @if (session('error'))
                                        <p class="mt-0.5 leading-relaxed text-rose-700">{{ session('error') }}</p>
                                    @endif
                                    @if ($errors->any())
                                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-rose-700">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-200/90 bg-emerald-50/90 px-3.5 py-2.5 text-[12px] font-medium text-emerald-900 shadow-2xs" role="status">
                            <x-admin.icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-emerald-600" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    <!-- Editorial Masthead & Security Clearance -->
                    <div class="border-b border-slate-200/80 pb-4">
                        <div class="flex items-center gap-2 text-[10.5px] font-bold tracking-[0.16em] text-brand-700 uppercase">
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-brand-600" aria-hidden="true"></span>
                            <span>Portal Otorisasi &bull; Super Admin</span>
                        </div>
                        <h1 class="admin-serif-display mt-2 text-[28px] font-bold leading-[1.15] tracking-tight text-slate-950 sm:text-[31px]">
                            Masuk ke Konsol Admin
                        </h1>
                        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-600">
                            Gunakan kredensial resmi KPUD untuk mengelola siklus pemilihan, data pemilih tetap, dan publikasi hasil.
                        </p>
                    </div>

                    <!-- Primary Login Form -->
                    <form id="admin-login-form" action="{{ route('admin.login.submit') }}" method="POST" class="mt-5 space-y-4" novalidate>
                        @csrf

                        <x-admin.field name="email" label="Alamat Email" required>
                            <x-admin.input
                                id="email"
                                name="email"
                                type="email"
                                leading="mail"
                                autocomplete="email"
                                required
                                value="{{ old('email', 'admin@bogorkab.go.id') }}"
                                placeholder="admin@bogorkab.go.id" />
                        </x-admin.field>

                        <x-admin.field name="password" label="Kata Sandi" required>
                            <div class="relative">
                                <x-admin.input
                                    id="password"
                                    name="password"
                                    type="password"
                                    leading="lock"
                                    autocomplete="current-password"
                                    required
                                    placeholder="Masukkan kata sandi"
                                    class="pr-11" />
                                <button type="button"
                                        id="toggle-password"
                                        class="absolute inset-y-0 right-0 flex items-center rounded-r-lg px-3.5 text-slate-400 cursor-pointer transition-colors duration-150 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                                        aria-label="Tampilkan atau sembunyikan kata sandi"
                                        aria-pressed="false">
                                    <x-admin.icon id="password-icon-show" name="eye" class="size-[18px]" />
                                    <x-admin.icon id="password-icon-hide" name="eye-off" class="hidden size-[18px]" />
                                </button>
                            </div>
                            <!-- Caps Lock live indicator -->
                            <p id="caps-lock-warning" class="mt-1 hidden items-center gap-1.5 text-[11.5px] font-semibold text-amber-700" role="status" aria-live="polite">
                                <x-admin.icon name="alert" class="size-3.5 shrink-0 text-amber-600" />
                                <span>Caps Lock sedang aktif</span>
                            </p>
                        </x-admin.field>

                        <div class="flex items-center justify-between pt-0.5">
                            <label class="inline-flex cursor-pointer items-center gap-2 select-none">
                                <input type="checkbox" name="remember" id="remember"
                                       class="size-4 cursor-pointer rounded border-slate-300 accent-brand-700 focus:ring-2 focus:ring-brand-600" />
                                <span class="text-[12.5px] font-medium text-slate-600">Ingat sesi perangkat</span>
                            </label>
                            <span class="inline-flex items-center gap-1 font-mono text-[11px] font-medium text-slate-400" title="Proteksi Rate Limiter 5 percobaan per menit">
                                <x-admin.icon name="lock" class="size-3 text-slate-400" />
                                <span>Maks. 5x/mnt</span>
                            </span>
                        </div>

                        <div class="pt-1">
                            <x-admin.button type="submit" id="btn-submit" class="h-11 w-full text-[13.5px] shadow-admin-sm">
                                <span id="btn-submit-label" class="inline-flex items-center gap-2">
                                    <span>Otorisasi &amp; Masuk Konsol</span>
                                    <x-admin.icon name="arrow-right" class="size-4" />
                                </span>
                            </x-admin.button>
                        </div>
                    </form>

                    <!-- Machined Developer / Demo Key Ledger (Linear-style compact strip) -->
                    <div class="mt-6 border-t border-slate-200/80 pt-4">
                        <details id="demo-credentials" class="group">
                            <summary class="flex cursor-pointer list-none items-center justify-between rounded-md py-1 text-[11.5px] font-semibold text-slate-500 transition-colors hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 [&::-webkit-details-marker]:hidden">
                                <span class="inline-flex items-center gap-2">
                                    <span class="inline-block size-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                    <span>Kredensial Evaluasi &amp; Pengujian</span>
                                </span>
                                <span class="inline-flex items-center gap-1 font-mono text-[11px] font-medium text-slate-400 group-hover:text-brand-700">
                                    <span class="group-open:hidden">Buka kunci</span>
                                    <span class="hidden group-open:inline">Tutup</span>
                                    <x-admin.icon name="plus" class="size-3 transition-transform duration-200 group-open:rotate-45" />
                                </span>
                            </summary>

                            <div class="mt-2.5 overflow-hidden rounded-lg border border-slate-200/90 bg-white shadow-admin-xs">
                                <!-- Compact two-row key-value ledger -->
                                <div class="divide-y divide-slate-100 font-mono text-[11.5px]">
                                    <div class="flex items-center justify-between px-3 py-1.5">
                                        <span class="font-sans text-[10.5px] font-semibold tracking-wider text-slate-400 uppercase">Akun</span>
                                        <div class="flex items-center gap-2">
                                            <span id="cred-email" class="font-semibold text-slate-800 select-all">admin@bogorkab.go.id</span>
                                            <button type="button"
                                                    onclick="copyCredential('cred-email', this)"
                                                    title="Salin Email"
                                                    class="rounded px-1.5 py-0.5 font-sans text-[10.5px] font-semibold text-slate-500 cursor-pointer transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-1 focus-visible:ring-brand-600">
                                                Salin
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between px-3 py-1.5">
                                        <span class="font-sans text-[10.5px] font-semibold tracking-wider text-slate-400 uppercase">Sandi</span>
                                        <div class="flex items-center gap-2">
                                            <span id="cred-password" class="font-semibold text-slate-800 select-all">AdminBogor2026!</span>
                                            <button type="button"
                                                    onclick="copyCredential('cred-password', this)"
                                                    title="Salin Kata Sandi"
                                                    class="rounded px-1.5 py-0.5 font-sans text-[10.5px] font-semibold text-slate-500 cursor-pointer transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-1 focus-visible:ring-brand-600">
                                                Salin
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action bar -->
                                <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-3 py-1.5">
                                    <span id="autofill-feedback" class="text-[11px] font-medium text-slate-500">Terapkan langsung ke form:</span>
                                    <button type="button"
                                            id="btn-autofill-credentials"
                                            class="inline-flex items-center gap-1 rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer transition-all duration-150 hover:bg-brand-700 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600">
                                        <x-admin.icon name="check" class="size-3 text-amber-300" />
                                        <span id="btn-autofill-label">Isi Otomatis</span>
                                    </button>
                                </div>
                            </div>
                        </details>
                    </div>

                </div>
            </main>

            <!-- Quiet Institutional Colophon -->
            <footer class="flex items-center justify-between px-6 pb-4 text-[11px] font-medium text-slate-400 sm:px-12 lg:px-16">
                <span>&copy; {{ date('Y') }} Pemerintah Kabupaten Bogor</span>
                <span class="font-mono text-[10.5px] text-slate-400">KPUD &bull; DISKOMINFO</span>
            </footer>
        </div>

        <!-- ============================ ARCHITECTURAL VAULT PANEL ============================ -->
        <aside class="admin-command-banner relative hidden flex-col justify-between overflow-hidden border-l border-white/10 px-11 py-8 text-white lg:flex lg:w-[45%] xl:w-[46%] xl:px-14 xl:py-10">

            <!-- Top Gold Hairline -->
            <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-amber-500/0 via-amber-400/80 to-amber-500/0" aria-hidden="true"></div>

            <!-- Subtle Architectural Grid & Warm Lamplight -->
            <div class="admin-vault-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <div class="admin-login-glow pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <!-- Watermark Emblem -->
            <img src="{{ asset('images/logo-diskominfo.png') }}" alt="" aria-hidden="true"
                 class="pointer-events-none absolute -right-16 bottom-[14%] w-[23rem] max-w-none opacity-[0.035] brightness-0 invert select-none">

            <!-- Top Masthead Identity -->
            <div class="login-rise relative flex items-center justify-between gap-4 border-b border-white/10 pb-5">
                <div class="flex items-center gap-3.5">
                    <span class="flex size-10 items-center justify-center rounded-lg border border-white/15 bg-white p-1.5 shadow-sm">
                        <img src="{{ asset('images/logo-diskominfo.png') }}" alt="Logo Pemerintah Kabupaten Bogor" class="size-full object-contain">
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-[14px] font-bold tracking-tight text-white">Pemerintah Kabupaten Bogor</span>
                        <span class="text-[11.5px] font-medium text-amber-300/90">Komisi Pemilihan Umum Daerah</span>
                    </span>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-md border border-white/10 bg-white/[0.05] px-2.5 py-1 font-mono text-[10.5px] font-medium text-slate-300">
                    <span class="size-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    <span>NODE: BOGOR-3201</span>
                </span>
            </div>

            <!-- Center Editorial Statement & Governance Ledger -->
            <div class="login-rise login-delay-1 relative my-auto py-4">
                <p class="font-mono text-[10.5px] font-semibold tracking-[0.2em] text-amber-300/90 uppercase">Otoritas Kendali Penuh</p>
                <h2 class="admin-serif-display mt-2.5 max-w-[26rem] text-[28px] leading-[1.18] font-semibold tracking-tight text-white xl:text-[32px]">
                    Menjaga <span class="text-amber-300">netralitas</span> dan transparansi setiap suara warga Bogor.
                </h2>
                <p class="mt-2.5 max-w-[27rem] text-[13px] leading-relaxed text-slate-300/90">
                    Konsol administrasi ini mengendalikan siklus pemilihan, data pemilih tetap (DPT), profil pasangan calon, dan otorisasi publikasi hasil rekapitulasi.
                </p>

                <!-- Clean Architectural Ledger (No decorative square icon boxes) -->
                <dl class="mt-6 divide-y divide-white/10 border-y border-white/10">
                    <div class="grid grid-cols-[28px_1fr] items-baseline gap-3 py-3">
                        <dt class="font-mono text-[11px] font-semibold text-amber-300/80 tabular-nums">01</dt>
                        <dd>
                            <p class="text-[13px] font-semibold text-white">Proteksi Sesi &amp; Kredensial</p>
                            <p class="mt-0.5 text-[12px] leading-snug text-slate-300/85">Rate limiter 5 percobaan/menit dan enkripsi Bcrypt pada setiap sesi otorisasi.</p>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[28px_1fr] items-baseline gap-3 py-3">
                        <dt class="font-mono text-[11px] font-semibold text-amber-300/80 tabular-nums">02</dt>
                        <dd>
                            <p class="text-[13px] font-semibold text-white">Jejak Audit Permanen</p>
                            <p class="mt-0.5 text-[12px] leading-snug text-slate-300/85">Setiap perubahan fase, DPT, dan kandidat tercatat otomatis di dalam Audit Log.</p>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[28px_1fr] items-baseline gap-3 py-3">
                        <dt class="font-mono text-[11px] font-semibold text-amber-300/80 tabular-nums">03</dt>
                        <dd>
                            <p class="text-[13px] font-semibold text-white">Otorisasi Publikasi Pleno</p>
                            <p class="mt-0.5 text-[12px] leading-snug text-slate-300/85">Rekapitulasi suara terkunci rapat hingga rapat pleno resmi diaktifkan.</p>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Bottom Regional Telemetry Bar -->
            <div class="login-rise login-delay-2 relative border-t border-white/10 pt-5">
                <div class="grid grid-cols-3 gap-6">
                    <div>
                        <span class="font-mono text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Cakupan Wilayah</span>
                        <p class="mt-0.5 text-[22px] font-extrabold leading-none tracking-tight text-amber-300 tabular-nums">40 <span class="text-[12px] font-medium text-slate-300">Kecamatan</span></p>
                    </div>
                    <div class="border-l border-white/10 pl-5">
                        <span class="font-mono text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Daerah Pemilihan</span>
                        <p class="mt-0.5 text-[22px] font-extrabold leading-none tracking-tight text-white tabular-nums">6 <span class="text-[12px] font-medium text-slate-300">Dapil</span></p>
                    </div>
                    <div class="border-l border-white/10 pl-5">
                        <span class="font-mono text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Infrastruktur</span>
                        <p class="mt-0.5 text-[22px] font-extrabold leading-none tracking-tight text-white tabular-nums">15.288 <span class="text-[12px] font-medium text-slate-300">TPS</span></p>
                    </div>
                </div>
            </div>
        </aside>

    </div>

    <!-- Password visibility toggle, Caps Lock detector, credentials helper & submit state (vanilla JS) -->
    <script>
        function copyCredential(elementId, btn) {
            const text = document.getElementById(elementId)?.innerText?.trim();
            if (text) {
                navigator.clipboard.writeText(text).then(function () {
                    const originalHTML = btn.innerHTML;
                    btn.innerHTML = '<span class="text-emerald-600 font-bold">Tersalin</span>';
                    setTimeout(function () {
                        btn.innerHTML = originalHTML;
                    }, 1400);
                }).catch(function () {
                    const el = document.getElementById(elementId);
                    if (el) {
                        const range = document.createRange();
                        range.selectNodeContents(el);
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(range);
                    }
                });
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('toggle-password');
            const passwordInput = document.getElementById('password');
            const emailInput = document.getElementById('email');
            const iconShow = document.getElementById('password-icon-show');
            const iconHide = document.getElementById('password-icon-hide');
            const autoFillBtn = document.getElementById('btn-autofill-credentials');
            const autoFillLabel = document.getElementById('btn-autofill-label');
            const autoFillFeedback = document.getElementById('autofill-feedback');
            const capsWarning = document.getElementById('caps-lock-warning');
            const form = document.getElementById('admin-login-form');
            const submitBtn = document.getElementById('btn-submit');
            const submitLabel = document.getElementById('btn-submit-label');

            // Auto-focus password if email is already prefilled, otherwise focus email
            if (emailInput && passwordInput) {
                if (emailInput.value.trim() !== '' && passwordInput.value === '') {
                    passwordInput.focus();
                } else {
                    emailInput.focus();
                }
            }

            // Caps Lock detection on password field
            if (passwordInput && capsWarning) {
                const checkCapsLock = function (event) {
                    if (typeof event.getModifierState === 'function') {
                        const isCaps = event.getModifierState('CapsLock');
                        capsWarning.classList.toggle('hidden', !isCaps);
                        capsWarning.classList.toggle('flex', isCaps);
                    }
                };
                passwordInput.addEventListener('keydown', checkCapsLock);
                passwordInput.addEventListener('keyup', checkCapsLock);
                passwordInput.addEventListener('blur', function () {
                    capsWarning.classList.add('hidden');
                    capsWarning.classList.remove('flex');
                });
            }

            // Instant autofill demo credentials with tactile confirmation
            if (autoFillBtn) {
                autoFillBtn.addEventListener('click', function () {
                    if (emailInput && passwordInput) {
                        emailInput.value = 'admin@bogorkab.go.id';
                        passwordInput.value = 'AdminBogor2026!';
                        passwordInput.focus();

                        if (autoFillLabel) {
                            const orig = autoFillLabel.textContent;
                            autoFillLabel.textContent = 'Terisi!';
                            setTimeout(function () {
                                autoFillLabel.textContent = orig;
                            }, 1600);
                        }
                        if (autoFillFeedback) {
                            autoFillFeedback.textContent = 'Siap diotorisasi — klik tombol utama di atas.';
                            autoFillFeedback.classList.remove('text-slate-500');
                            autoFillFeedback.classList.add('text-emerald-700', 'font-semibold');
                        }
                    }
                });
            }

            if (form && submitBtn && submitLabel) {
                form.addEventListener('submit', function () {
                    if (submitBtn.disabled) {
                        return;
                    }
                    submitBtn.disabled = true;
                    submitLabel.innerHTML =
                        '<span class="size-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>' +
                        '<span>Memverifikasi&hellip;</span>';
                });
            }

            if (!toggleBtn || !passwordInput || !iconShow || !iconHide) {
                return;
            }

            toggleBtn.addEventListener('click', function () {
                const isHidden = passwordInput.getAttribute('type') === 'password';

                passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                iconShow.classList.toggle('hidden', isHidden);
                iconHide.classList.toggle('hidden', !isHidden);
                passwordInput.focus();
            });
        });
    </script>
</body>
</html>
