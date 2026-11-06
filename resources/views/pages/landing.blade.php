@extends('layouts.app')

@section('content')
<div id="landing-page" class="w-full">
    @if(session('warning'))
        <div class="bg-amber-500/10 border-b border-amber-500/30 py-3.5 px-4 sm:px-6">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-amber-900 text-sm font-medium">
                    <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>{{ session('warning') }}</span>
                </div>
                <a href="#cek-status" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-primary-container text-on-primary font-bold text-xs hover:bg-primary transition-colors shrink-0">
                    <span>Isi NIK di Bawah</span> ↓
                </a>
            </div>
        </div>
    @endif

    {{-- F2: Hero Section --}}
    @include('components.hero', ['stats' => $stats, 'kecamatanCount' => count($kecamatanList), 'electionSetting' => $electionSetting])

    {{-- Candidates Section (Dynamic Paslon from Database) --}}
    <x-candidate-showcase :candidates="$candidates" :electionSetting="$electionSetting" />

    {{-- F3: Interactive NIK Verification Widget --}}
    @include('components.nik-verifier')

    {{-- F4 + F5: Merged election flow (schedule and voter steps) --}}
    @include('components.election-flow', ['electionSetting' => $electionSetting])

    {{-- F6: Real-time Participation Statistics --}}
    <x-statistics :stats="$stats" />

    {{-- F7, F8, F9: Minimap & Sebaran Wilayah Section (Requirement R2 / M3) --}}
    <section id="sebaran" class="w-full bg-surface-container-low py-space-xl" aria-label="Sebaran Wilayah dan Rekapitulasi Suara">
        <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin flex flex-col gap-space-lg">
            {{-- Section Super-Title & Header --}}
            <div class="flex flex-col items-start gap-space-xs">
                <span class="px-2.5 py-1 rounded bg-error-container text-on-error-container font-label-badge text-label-badge uppercase tracking-wider font-bold">
                    SEBARAN WILAYAH
                </span>
                <h2 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface font-bold tracking-tight">
                    Peta &amp; Rekapitulasi Suara per Kecamatan
                </h2>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                    Pantau distribusi hak pilih masyarakat Tegar Beriman secara transparan di setiap teritorial dari 40 kecamatan se-Kabupaten Bogor.
                </p>
            </div>

            {{-- F8, F9: Leaflet Minimap Component --}}
            <x-minimap
    :mapConfig="$mapConfig"
    :kecamatanList="$kecamatanList"
    :stats="$stats"
    :paslonList="$paslonList"
/>

            {{-- F7: Regional Data Table Component --}}
            <x-regional-table :kecamatanList="$kecamatanList" />
        </div>
    </section>

    {{-- F10: Security Pillars & Institutional Guarantees --}}
    @include('components.security-pillars')

    {{-- F11: FAQ Accordion & Helpdesk --}}
    @include('components.faq')

    {{-- Floating Citizen Report Button (Warga Pindah Domisili - Merah & Ikon Megaphone) --}}
    <aside class="fixed bottom-6 right-6 z-40">
        <button type="button"
                onclick="openCitizenReportModal()"
                id="fabCitizenReport"
                class="group flex items-center gap-2.5 rounded-full bg-[#b91c1c] hover:bg-[#991b1b] text-white px-4 py-3 shadow-xl hover:shadow-2xl transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer ring-4 ring-red-500/20"
                aria-label="Lapor Pindah Domisili">
            <svg class="size-5 shrink-0 transition-transform group-hover:rotate-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                <path d="M6.7 9v6" />
                <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                <path d="M19 7l2-1.5" />
                <path d="M20 12h2.5" />
                <path d="M19 17l2 1.5" />
            </svg>
            <span class="text-[13px] font-bold tracking-wide">Lapor Domisili</span>
            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white text-[#b91c1c] uppercase shadow-2xs">
                Pilkades
            </span>
        </button>
    </aside>

    {{-- Citizen Relocation Report Pop-up Modal --}}
    <x-citizen-report-modal :kecamatanList="$kecamatanList" />
</div>
@endsection
