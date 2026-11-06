<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Super Admin Login | E-Voting Kabupaten Bogor' }}</title>

    <!-- Typography: Plus Jakarta Sans (UI) + Source Serif 4 (masthead statement) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <link rel="icon" type="image/png" href="{{ asset('images/logo-diskominfo.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-canvas min-h-[100dvh] font-sans text-slate-800 antialiased selection:bg-brand-600 selection:text-white">

    <div class="flex min-h-[100dvh]">

        <!-- ============================ FORM COLUMN ============================ -->
        <div class="flex w-full flex-col lg:w-[55%] xl:w-[57%]">

            <!-- Brand lockup -->
            <header class="flex items-center justify-between px-6 pt-6 sm:px-10 lg:px-12 lg:pt-8">
                <a href="{{ route('landing') }}" class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl border border-slate-200 bg-white p-1.5 shadow-admin-xs">
                        <img src="{{ asset('images/logo-diskominfo.png') }}" alt="Logo Pemerintah Kabupaten Bogor" class="size-full object-contain">
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-[13.5px] font-bold text-slate-900">E-Voting Kabupaten Bogor</span>
                        <span class="text-[11.5px] font-medium text-slate-500">Konsol Eksekutif KPUD</span>
                    </span>
                </a>
                <a href="{{ route('landing') }}" class="hidden text-[12.5px] font-semibold text-slate-500 transition-colors hover:text-brand-800 sm:inline-flex">
                    Kembali ke Beranda
                </a>
            </header>

            <main class="flex flex-1 items-center justify-center px-5 py-10 sm:px-10">
                <div class="w-full max-w-[440px]">

                    <!-- Lembar dokumen resmi -->
                    <div class="login-rise overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-admin-md">
                        <div class="h-[3px] bg-gradient-to-r from-brand-900 via-brand-600 to-brand-900" aria-hidden="true"></div>

                        <div class="px-7 py-9 sm:px-10 sm:py-11">

                            <!-- Rejected credentials / throttled -->
                            @if ($errors->any() || session('error'))
                                <div class="mb-7 rounded-xl border border-rose-200 bg-rose-50 p-4" role="alert">
                                    <div class="flex items-start gap-2.5">
                                        <x-admin.icon name="alert" class="mt-px size-[18px] shrink-0 text-rose-600" />
                                        <div class="flex-1 text-[12.5px]">
                                            <p class="font-bold text-rose-800">Autentikasi Ditolak</p>
                                            @if (session('error'))
                                                <p class="mt-0.5 leading-relaxed text-rose-700">{{ session('error') }}</p>
                                            @endif
                                            @if ($errors->any())
                                                <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-rose-700">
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
                                <div class="mb-7 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-[12.5px] font-medium text-emerald-800" role="status">
                                    <x-admin.icon name="check-circle" class="mt-px size-[18px] shrink-0 text-emerald-600" />
                                    <span>{{ session('status') }}</span>
                                </div>
                            @endif

                            <p class="text-[11px] font-bold tracking-[0.18em] text-slate-400 uppercase">Akses Terbatas</p>
                            <h1 class="mt-2 text-[27px] font-extrabold leading-[1.15] tracking-tight text-slate-900 sm:text-[29px]">
                                Masuk ke Konsol Admin<span class="text-brand-400">.</span>
                            </h1>
                            <p class="mt-2.5 text-[14px] leading-relaxed text-slate-600">
                                Otorisasi super admin untuk pengelolaan siklus E-Voting Kabupaten Bogor.
                            </p>

                            <form id="admin-login-form" action="{{ route('admin.login.submit') }}" method="POST" class="mt-9 space-y-5" novalidate>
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
                                            placeholder="••••••••••••"
                                            class="pr-11" />
                                        <button type="button"
                                                id="toggle-password"
                                                class="absolute inset-y-0 right-0 flex items-center rounded-md px-3.5 text-slate-500 cursor-pointer transition-all duration-150 ease-out hover:text-slate-800 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 motion-reduce:transition-none motion-reduce:transform-none"
                                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                                aria-pressed="false">
                                            <x-admin.icon id="password-icon-show" name="eye" class="size-[18px]" />
                                            <x-admin.icon id="password-icon-hide" name="eye-off" class="hidden size-[18px]" />
                                        </button>
                                    </div>
                                </x-admin.field>

                                <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                    <input type="checkbox" name="remember" id="remember"
                                           class="size-4 cursor-pointer rounded border-slate-300 accent-brand-700 focus:ring-2 focus:ring-brand-600" />
                                    <span class="text-[13px] font-medium text-slate-600">Ingat sesi di perangkat ini</span>
                                </label>

                                <x-admin.button type="submit" id="btn-submit" class="h-11 w-full">
                                    <span id="btn-submit-label" class="inline-flex items-center gap-2">
                                        Masuk ke Konsol Admin
                                        <x-admin.icon name="arrow-right" class="size-4" />
                                    </span>
                                </x-admin.button>
                            </form>
                        </div>
                    </div>

                    <!-- Kredensial uji coba: helper, bukan bagian dokumen -->
                    <details id="demo-credentials" class="login-rise login-delay-1 group mx-auto mt-5 w-fit max-w-full rounded-lg border border-transparent bg-white/0 px-2 open:rounded-xl open:border-slate-200 open:bg-white/80">
                        <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-md px-2 py-1.5 text-[12px] font-semibold text-slate-400 transition-colors hover:text-slate-700 [&::-webkit-details-marker]:hidden">
                            <x-admin.icon name="plus" class="size-3.5 transition-transform duration-200 group-open:rotate-45" />
                            Kredensial uji coba
                        </summary>

                        <div class="mt-2 w-[420px] max-w-full rounded-xl border border-slate-200 bg-white p-4 shadow-admin-sm">
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2">
                                    <div class="min-w-0 pr-1.5">
                                        <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Email</p>
                                        <p id="cred-email" class="truncate font-mono text-[12px] font-semibold text-slate-800 select-all">admin@bogorkab.go.id</p>
                                    </div>
                                    <button type="button"
                                            onclick="copyCredential('cred-email', this)"
                                            title="Salin Email"
                                            class="shrink-0 rounded-md border border-slate-200 bg-white p-1.5 text-slate-500 cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                        <x-admin.icon name="document-text" class="size-3.5" />
                                    </button>
                                </div>

                                <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2">
                                    <div class="min-w-0 pr-1.5">
                                        <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Kata Sandi</p>
                                        <p id="cred-password" class="truncate font-mono text-[12px] font-semibold text-slate-800 select-all">AdminBogor2026!</p>
                                    </div>
                                    <button type="button"
                                            onclick="copyCredential('cred-password', this)"
                                            title="Salin Kata Sandi"
                                            class="shrink-0 rounded-md border border-slate-200 bg-white p-1.5 text-slate-500 cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                        <x-admin.icon name="document-text" class="size-3.5" />
                                    </button>
                                </div>
                            </div>

                            <button type="button"
                                    id="btn-autofill-credentials"
                                    class="mt-3 inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11.5px] font-bold text-slate-600 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                <x-admin.icon name="check" class="size-3 text-brand-700" />
                                Isi otomatis
                            </button>
                        </div>
                    </details>
                </div>
            </main>

            <footer class="border-t border-slate-200/60 px-6 py-5 text-center text-[11.5px] text-slate-500 sm:px-10">
                &copy; {{ date('Y') }} Pemerintah Kabupaten Bogor &bull; Komisi Pemilihan Umum Daerah
            </footer>
        </div>

        <!-- ============================ VAULT PANEL ============================ -->
        <aside class="admin-command-banner relative hidden flex-col justify-between overflow-hidden p-10 text-white lg:flex lg:w-[45%] xl:w-[43%] xl:p-14">

            <!-- Garis emas masthead resmi -->
            <div class="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-amber-600/0 via-amber-400/90 to-amber-600/0" aria-hidden="true"></div>

            <!-- Lampu meja hangat di balik pernyataan -->
            <div class="admin-login-glow pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <!-- Watermark lambang resmi -->
            <img src="{{ asset('images/logo-diskominfo.png') }}" alt="" aria-hidden="true"
                 class="pointer-events-none absolute -right-16 bottom-[22%] w-[27rem] max-w-none opacity-[0.05] brightness-0 invert select-none">

            <div class="login-rise relative flex items-center gap-3.5">
                <span class="flex size-12 items-center justify-center rounded-xl border border-white/15 bg-white p-2 shadow-md">
                    <img src="{{ asset('images/logo-diskominfo.png') }}" alt="Logo Pemerintah Kabupaten Bogor" class="size-full object-contain">
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-[15px] font-bold text-white">Pemerintah Kabupaten Bogor</span>
                    <span class="text-[12px] font-medium text-amber-300">Komisi Pemilihan Umum Daerah</span>
                </span>
            </div>

            <div class="login-rise login-delay-1 relative my-auto py-8">
                <p class="text-[11px] font-bold tracking-[0.16em] text-amber-300/90 uppercase">Otoritas Kendali Penuh</p>
                <h2 class="admin-serif-display mt-4 max-w-[24rem] text-[32px] leading-[1.16] font-semibold tracking-tight text-white xl:text-[34px]">
                    Menjaga <span class="text-amber-300">netralitas</span> dan transparansi setiap suara warga Bogor.
                </h2>
                <p class="mt-4 max-w-[27rem] text-[13.5px] leading-relaxed text-slate-300">
                    Konsol administrasi ini mengendalikan siklus pemilihan, data pemilih tetap (DPT), profil pasangan calon, dan otorisasi publikasi hasil rekapitulasi.
                </p>

                <ol class="mt-9 divide-y divide-white/10 border-y border-white/10">
                    <li class="flex gap-4 py-4">
                        <span class="pt-0.5 text-[11px] font-bold tracking-widest text-amber-300/80 tabular-nums">01</span>
                        <div>
                            <p class="text-[13px] font-bold text-white">Proteksi Sesi</p>
                            <p class="mt-1 text-[12px] leading-relaxed text-slate-300">Rate limiter 5 percobaan/menit dan hash Bcrypt untuk setiap kredensial.</p>
                        </div>
                    </li>
                    <li class="flex gap-4 py-4">
                        <span class="pt-0.5 text-[11px] font-bold tracking-widest text-amber-300/80 tabular-nums">02</span>
                        <div>
                            <p class="text-[13px] font-bold text-white">Jejak Audit</p>
                            <p class="mt-1 text-[12px] leading-relaxed text-slate-300">Setiap perubahan fase, DPT, dan kandidat tercatat permanen di Audit Log.</p>
                        </div>
                    </li>
                    <li class="flex gap-4 py-4">
                        <span class="pt-0.5 text-[11px] font-bold tracking-widest text-amber-300/80 tabular-nums">03</span>
                        <div>
                            <p class="text-[13px] font-bold text-white">Publikasi Pleno</p>
                            <p class="mt-1 text-[12px] leading-relaxed text-slate-300">Hasil rekapitulasi tersinkron ke halaman publik saat pleno diaktifkan.</p>
                        </div>
                    </li>
                </ol>
            </div>

            <div class="login-rise login-delay-2 relative">
                <div class="flex items-end gap-4 border-t border-white/10 pt-6">
                    <span class="text-[46px] font-extrabold leading-none text-amber-300 tabular-nums">40</span>
                    <span class="pb-1 text-[12px] leading-snug font-medium text-slate-300">
                        Kecamatan terintegrasi<br>dalam satu konsol
                    </span>
                </div>
                <div class="mt-6 flex items-center justify-between text-[11.5px] text-slate-400">
                    <span>Diskominfo Kabupaten Bogor</span>
                    <span>KPUD Kabupaten Bogor</span>
                </div>
            </div>
        </aside>

    </div>

    <!-- Password visibility toggle, credentials helper & submit state (vanilla JS) -->
    <script>
        function copyCredential(elementId, btn) {
            const text = document.getElementById(elementId)?.innerText?.trim();
            if (text) {
                navigator.clipboard.writeText(text).then(function () {
                    const originalHTML = btn.innerHTML;
                    btn.innerHTML = '<span class="text-[10px] font-bold text-emerald-600">Disalin!</span>';
                    setTimeout(function () {
                        btn.innerHTML = originalHTML;
                    }, 1500);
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
            const iconShow = document.getElementById('password-icon-show');
            const iconHide = document.getElementById('password-icon-hide');
            const autoFillBtn = document.getElementById('btn-autofill-credentials');
            const form = document.getElementById('admin-login-form');
            const submitBtn = document.getElementById('btn-submit');
            const submitLabel = document.getElementById('btn-submit-label');

            if (autoFillBtn) {
                autoFillBtn.addEventListener('click', function () {
                    const emailInput = document.getElementById('email');
                    if (emailInput && passwordInput) {
                        emailInput.value = 'admin@bogorkab.go.id';
                        passwordInput.value = 'AdminBogor2026!';
                        passwordInput.focus();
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
                        'Memverifikasi&hellip;';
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
            });
        });
    </script>
</body>
</html>
