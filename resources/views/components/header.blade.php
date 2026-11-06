<!-- Header Component: Institutional Header & Navbar (F1) -->
<!-- Target File: resources/views/components/header.blade.php -->
<header id="site-header" class="sticky top-0 z-[1000] bg-surface-container-lowest border-b border-outline-variant/60">
    <!-- Main Bar: Branding, Navigation, Actions -->
    <div class="h-16 max-w-7xl mx-auto px-margin-mobile lg:px-margin flex items-center justify-between gap-4">
        <a href="#beranda" class="flex items-center gap-3 shrink-0 focus:outline-none focus:ring-2 focus:ring-primary-container rounded">
            <img src="{{ asset('images/logo-diskominfo.png') }}"
                 alt="Logo Diskominfo Pemerintah Kabupaten Bogor"
                 width="36"
                 height="36"
                 class="h-9 w-auto max-h-9 object-contain shrink-0" />
            <span class="flex flex-col">
                <span class="text-[15px] font-bold leading-tight tracking-tight text-on-surface">
                    E-VOTING KABUPATEN BOGOR
                </span>
                <span class="text-[11px] leading-tight text-on-surface-variant">
                    Portal Resmi Pemilihan Elektronik Terpadu
                </span>
            </span>
        </a>

        <!-- Desktop Navigation -->
        <nav class="hidden lg:flex relative items-center gap-1" aria-label="Navigasi Utama">
            <a href="#beranda" data-nav="beranda" data-nav-link
               class="active font-medium text-[13px] leading-6 whitespace-nowrap text-primary px-2.5 py-2 transition-colors hover:text-primary"
               aria-current="page">
                Beranda
            </a>
            <a href="#cek-status" data-nav="cek-status" data-nav-link class="font-medium text-[13px] leading-6 whitespace-nowrap text-on-surface-variant px-2.5 py-2 transition-colors hover:text-primary">
                Cek Status
            </a>
            <a href="#tahapan" data-nav="tahapan" data-nav-link class="font-medium text-[13px] leading-6 whitespace-nowrap text-on-surface-variant px-2.5 py-2 transition-colors hover:text-primary">
                Tahapan
            </a>
            <a href="#langkah-memilih" data-nav="langkah-memilih" data-nav-link class="font-medium text-[13px] leading-6 whitespace-nowrap text-on-surface-variant px-2.5 py-2 transition-colors hover:text-primary">
                Cara Memilih
            </a>
            <a href="#sebaran" data-nav="sebaran" data-nav-link class="font-medium text-[13px] leading-6 whitespace-nowrap text-on-surface-variant px-2.5 py-2 transition-colors hover:text-primary">
                Sebaran
            </a>
            <a href="#faq" data-nav="faq" data-nav-link class="font-medium text-[13px] leading-6 whitespace-nowrap text-on-surface-variant px-2.5 py-2 transition-colors hover:text-primary">
                FAQ
            </a>
            <span id="navIndicator"
                  aria-hidden="true"
                  class="pointer-events-none absolute bottom-0 left-0 h-0.5 w-0 bg-secondary transition-[transform,width] duration-300 ease-out motion-reduce:transition-none"></span>
        </nav>

        <!-- Actions -->
        <div class="flex items-center gap-2.5 shrink-0">
            <!-- Button Ikon Report Warga Pindah Domisili (Merah & Ikon Megaphone) -->
            <button type="button"
                    onclick="openCitizenReportModal()"
                    id="btnHeaderCitizenReport"
                    class="inline-flex items-center gap-1.5 h-9 px-3 rounded-full border border-red-700/20 bg-red-600 hover:bg-red-700 text-white text-[12px] font-bold transition-all shadow-2xs active:scale-95 cursor-pointer"
                    title="Pelaporan Warga Pindah Domisili ke Kabupaten Bogor">
                <svg class="size-4 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                    <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                    <path d="M6.7 9v6" />
                    <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                    <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                    <path d="M19 7l2-1.5" />
                    <path d="M20 12h2.5" />
                    <path d="M19 17l2 1.5" />
                </svg>
                <span class="hidden sm:inline">Lapor Domisili</span>
            </button>

            @auth
                <a href="{{ route('admin.dashboard') }}"
                   class="hidden sm:inline-flex group items-center gap-2 h-9 pl-4 pr-1.5 rounded-full bg-primary text-on-primary text-[13px] font-semibold whitespace-nowrap hover:bg-primary/95 transition-all duration-300 shadow-sm active:scale-[0.98]">
                    <span>Dashboard Admin</span>
                    <span class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center text-white transition-transform duration-300 group-hover:translate-x-0.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </span>
                </a>
            @elseif (Route::has('admin.login'))
                <a href="{{ route('admin.login') }}"
                   class="hidden sm:inline-flex group items-center gap-2 h-9 pl-4 pr-1.5 rounded-full bg-primary text-on-primary text-[13px] font-semibold whitespace-nowrap hover:bg-primary/95 transition-all duration-300 shadow-sm active:scale-[0.98]">
                    <span>Login Admin</span>
                    <span class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center text-white transition-transform duration-300 group-hover:translate-x-0.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                    </span>
                </a>
            @endauth
            <button id="mobileMenuBtn"
                    type="button"
                    class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded text-on-surface hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary-container transition-colors"
                    aria-label="Buka Menu Navigasi"
                    aria-expanded="false"
                    aria-controls="mobileMenu">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="hidden lg:hidden absolute top-full mt-1 left-auto right-4 w-72 rounded-lg border border-outline-variant/60 bg-surface-container-lowest shadow-xl">
        <div class="p-2 grid grid-cols-1 gap-0.5" role="navigation" aria-label="Navigasi Seluler">
            <a href="#beranda" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">Beranda</a>
            <a href="#cek-status" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">Cek Status</a>
            <a href="#tahapan" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">Tahapan</a>
            <a href="#cara-memilih" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">Cara Memilih</a>
            <a href="#partisipasi" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">Partisipasi</a>
            <a href="#sebaran" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">Sebaran Wilayah</a>
            <a href="#faq" class="font-medium text-[14px] text-on-surface-variant hover:bg-surface-container-low rounded px-3 py-2.5 transition-colors">FAQ</a>
            <button type="button"
                    onclick="openCitizenReportModal(); document.getElementById('mobileMenu').classList.add('hidden');"
                    class="flex items-center gap-2 w-full text-left font-semibold text-[14px] text-red-700 bg-red-50 rounded-lg px-3 py-2.5 transition-colors hover:bg-red-100">
                <svg class="size-4 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                    <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                    <path d="M6.7 9v6" />
                    <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                    <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                    <path d="M19 7l2-1.5" />
                    <path d="M20 12h2.5" />
                    <path d="M19 17l2 1.5" />
                </svg>
                <span>Lapor Pindah Domisili</span>
            </button>
            <div class="pt-2 mt-1 border-t border-outline-variant/40">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between w-full font-semibold text-[14px] text-white bg-primary rounded-lg px-3 py-2.5 transition-colors shadow-sm">
                        <span>Dashboard Admin</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                @elseif (Route::has('admin.login'))
                    <a href="{{ route('admin.login') }}" class="flex items-center justify-between w-full font-semibold text-[14px] text-white bg-primary rounded-lg px-3 py-2.5 transition-colors shadow-sm">
                        <span>Login Admin</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
                        </svg>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</header>
