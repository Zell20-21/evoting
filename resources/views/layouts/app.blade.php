<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'E-Voting Kabupaten Bogor') . ' — Portal Resmi Pemilihan Elektronik Terpadu' }}</title>

    <meta name="description" content="Portal Resmi Pemilihan Elektronik (E-Voting) Terpadu Pemerintah Kabupaten Bogor. Sistem kedaulatan warga Tegar Beriman yang aman, mudah, dan transparan.">
    <meta name="theme-color" content="#7B0E1E">
    <meta name="viewport-fit" content="cover">

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-diskominfo-small.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-diskominfo-small.png') }}">

    <!-- Preconnect Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Typography: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Google Material Symbols Outlined — subset: only icons referenced by the
         public UI ship in the font file (the full variable font weighs ~3.9 MB).
         Keep this list in sync with every material-symbols icon used on public
         pages (footer, minimap, regional-table, faq, minimap.js, table-filter.js). --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=account_balance%2Carrow_back%2Carrow_downward%2Carrow_upward%2Ccall%2Ccampaign%2Cclose%2Cdatabase%2Cerror%2Cexpand_more%2Cgroups%2Choliday_village%2Chow_to_reg%2Chow_to_vote%2Cinfo%2Clocation_on%2Clock%2Cmail%2Cpublic%2Crefresh%2Crestart_alt%2Csearch%2Csearch_off%2Cunfold_more&display=block" />

    <!-- Vite Styles and Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="min-h-screen bg-surface font-sans text-on-surface antialiased selection:bg-primary selection:text-on-primary flex flex-col">
    <!-- Optional Header Hook / Blade Component -->
    @includeIf('components.header')
    @hasSection('header')
        @yield('header')
    @endif

    <!-- Main Content Slot / Section -->
    <main id="main-content" class="flex-1">
        @hasSection('content')
            @yield('content')
        @else
            {{ $slot ?? '' }}
        @endif
    </main>

    <!-- Optional Footer Hook / Blade Component -->
    @includeIf('components.footer')
    @hasSection('footer')
        @yield('footer')
    @endif

    @stack('scripts')
</body>
</html>
