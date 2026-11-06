<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Bilik Suara Elektronik — Pemilihan Kepala Desa dan Wakil Kepala Desa Kabupaten Bogor' }}</title>

    <meta name="description" content="Surat Suara Elektronik Resmi Pemilihan Kepala Desa dan Wakil Kepala Desa Kabupaten Bogor. Kedaulatan pemilih yang langsung, umum, bebas, rahasia, jujur, dan adil.">
    <meta name="theme-color" content="#7B0E1E">

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-diskominfo-small.png') }}">

    <!-- Typography: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Vite Styles and Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased selection:bg-brand-900 selection:text-white flex flex-col">
    <!-- Official Kiosk Government Header -->
    <header class="bg-brand-900 text-white border-b-4 border-amber-500 shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            <!-- Brand & Official Badging -->
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo-diskominfo-small.png') }}"
                     alt="Logo Resmi Kabupaten Bogor"
                     width="42"
                     height="42"
                     class="h-10 w-auto object-contain shrink-0" />
                <div class="flex flex-col">
                    <span class="text-[11px] font-bold tracking-widest uppercase text-amber-300">
                        KOMISI PEMILIHAN UMUM • KABUPATEN BOGOR
                    </span>
                    <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-white leading-tight">
                        SURAT SUARA ELEKTRONIK (E-VOTING)
                    </h1>
                </div>
            </div>

            <!-- Link Back to Portal -->
            <div class="flex items-center gap-3">
                <a href="{{ route('landing') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-white/20 text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 shadow-xs cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-900 motion-reduce:transition-none motion-reduce:transform-none">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col justify-center py-6 sm:py-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            @yield('content')
        </div>
    </main>

    <!-- Minimal Institutional Footer -->
    <footer class="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>Sistem Pemungutan Suara Berbasis Asas LUBER JURDIL • Kerahasiaan Pilihan Dijamin Undang-Undang</span>
            <span class="font-medium text-slate-600">Pemerintah Kabupaten Bogor &copy; {{ date('Y') }}</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

