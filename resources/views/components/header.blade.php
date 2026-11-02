<!-- Header Component: Institutional Header & Navbar (F1) -->
<!-- Target File: resources/views/components/header.blade.php -->
<header id="site-header" class="fixed top-0 left-0 right-0 z-50 bg-primary-container shadow-[0_1px_8px_rgba(0,0,0,0.12)]">
    <div class="h-20 max-w-7xl mx-auto px-margin-mobile lg:px-margin flex items-center justify-between gap-gutter">
        <!-- Institutional Branding (Left) -->
        <a href="#beranda" class="flex items-center gap-space-md focus:outline-none">
            <img src="https://lh3.googleusercontent.com/aida/AEtjO1VQ9BgkTB9qLtpSQn0Ef_e-KkS6A0Y4ek1coby8oGURps8IxlL8RaXbLpuXDje65Po-lRaZW9A4qk_8EzOTn8298cJ5Uhk5jDx0XCPogIFlSHBFYH6L77RNCnbMrJT0x0m9C35JqItJ6EeWy%30%34ndXJ0EaYNN6wOwhytkM0fpqzNf5WBv7AWOelKHBpHhgqenIv-tRVdpUFIgu46u0gSucHuminACIzafEy6ut9acrz2FQ" 
                 alt="Logo E-Voting Kab Bogor" 
                 class="h-8 w-auto object-contain"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
            <span class="hidden material-symbols-outlined text-secondary text-3xl" aria-hidden="true">how_to_vote</span>
            <div class="flex flex-col">
                <span class="font-headline-sm text-headline-sm text-on-primary tracking-tight leading-tight uppercase font-bold">
                    E-VOTING KABUPATEN BOGOR
                </span>
                <span class="font-label-sm text-label-sm text-secondary-fixed leading-none">
                    Portal Resmi Pemilihan Elektronik Terpadu
                </span>
            </div>
        </a>

        <!-- Desktop Navigation Links (Center) -->
        <nav class="hidden xl:flex items-center gap-space-lg" data-active-classes="text-on-primary bg-primary rounded px-3 py-1.5" aria-label="Navigasi Utama">
            <a href="#beranda" 
               class="font-label-md text-on-primary bg-primary rounded px-3 py-1.5 font-bold transition-colors" 
               aria-current="page" 
               data-path="beranda">
                Beranda
            </a>
            <a href="#cara-memilih" 
               class="font-label-md text-label-md text-primary-fixed hover:text-on-primary transition-colors" 
               data-path="cara-memilih">
                <span class="sr-only">Siapkan NIK - </span>Cara Memilih
            </a>
            <a href="#cek-status" 
               class="font-label-md text-label-md text-primary-fixed hover:text-on-primary transition-colors" 
               data-path="cek-status">
                Cek Status
            </a>
            <a href="#tahapan" 
               class="font-label-md text-label-md text-primary-fixed hover:text-on-primary transition-colors" 
               data-path="tahapan">
                Tahapan
            </a>
            <a href="#partisipasi" 
               class="font-label-md text-label-md text-primary-fixed hover:text-on-primary transition-colors" 
               data-path="partisipasi">
                Partisipasi
            </a>
            <a href="#sebaran" 
               class="font-label-md text-label-md text-primary-fixed hover:text-on-primary transition-colors" 
               data-path="sebaran">
                Sebaran Wilayah
            </a>
            <a href="#faq" 
               class="font-label-md text-label-md text-primary-fixed hover:text-on-primary transition-colors" 
               data-path="faq">
                FAQ
            </a>
        </nav>

        <!-- Officer Login Action & Mobile Toggle (Right) -->
        <div class="flex items-center gap-space-md">
            <a href="#login-petugas" 
               class="hidden md:inline-flex items-center justify-center font-label-md text-label-md text-on-primary border border-primary-fixed/40 hover:bg-primary px-4 py-2 rounded transition-colors" 
               data-path="login-petugas">
                Login Petugas
            </a>
            <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center" aria-hidden="true">
                <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
            </div>

            <!-- Mobile Hamburger Toggle -->
            <button id="mobileMenuBtn" 
                    type="button" 
                    class="xl:hidden inline-flex items-center justify-center p-2 rounded text-on-primary hover:bg-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary-fixed" 
                    aria-label="Buka Menu Navigasi" 
                    aria-expanded="false" 
                    onclick="const m = document.getElementById('mobileMenu'); m.classList.toggle('hidden'); const exp = !m.classList.contains('hidden'); this.setAttribute('aria-expanded', exp);">
                <span class="material-symbols-outlined text-2xl">menu</span>
            </button>
        </div>
    </div>

    <!-- Mobile Collapsible Menu Container -->
    <div id="mobileMenu" class="hidden xl:hidden bg-primary-container border-t border-primary/40 px-4 py-3 space-y-2 shadow-lg">
        <a href="#beranda" class="block font-label-md text-on-primary bg-primary rounded px-3 py-2 font-bold transition-colors">Beranda</a>
        <a href="#cara-memilih" class="block font-label-md text-primary-fixed hover:text-on-primary px-3 py-2 rounded transition-colors">Cara Memilih</a>
        <a href="#cek-status" class="block font-label-md text-primary-fixed hover:text-on-primary px-3 py-2 rounded transition-colors">Cek Status</a>
        <a href="#tahapan" class="block font-label-md text-primary-fixed hover:text-on-primary px-3 py-2 rounded transition-colors">Tahapan</a>
        <a href="#partisipasi" class="block font-label-md text-primary-fixed hover:text-on-primary px-3 py-2 rounded transition-colors">Partisipasi</a>
        <a href="#sebaran" class="block font-label-md text-primary-fixed hover:text-on-primary px-3 py-2 rounded transition-colors">Sebaran Wilayah</a>
        <a href="#faq" class="block font-label-md text-primary-fixed hover:text-on-primary px-3 py-2 rounded transition-colors">FAQ</a>
        <div class="pt-2 border-t border-primary/40">
            <a href="#login-petugas" class="inline-flex w-full items-center justify-center font-label-md text-on-primary border border-primary-fixed/40 hover:bg-primary px-4 py-2 rounded transition-colors">
                Login Petugas
            </a>
        </div>
    </div>
</header>
