{{-- 
    Component: Kabupaten Bogor Minimap (F8, F9 - Requirement R2)
    File: resources/views/components/minimap.blade.php
    Target: Section Sebaran Wilayah (#sebaran)
--}}
@props([
    'mapConfig' => null,
    'kecamatanList' => null,
])

@php
    $config = $mapConfig ?? [];
    $provider = $config['provider'] ?? config('map.provider', 'osm');
    $tileUrl = $config['tileUrl'] ?? config('map.tile_url', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png');
    $apiKey = $config['apiKey'] ?? config('map.api_key', null);
    $defaultLat = (float) ($config['defaultLat'] ?? config('map.default_lat', -6.5500));
    $defaultLng = (float) ($config['defaultLng'] ?? config('map.default_lng', 106.8000));
    $defaultZoom = (int) ($config['defaultZoom'] ?? config('map.default_zoom', 10));
    $bounds = $config['bounds'] ?? config('map.bounds', [[-6.80, 106.45], [-6.30, 107.15]]);

    $mapConfigPayload = [
        'provider' => $provider,
        'tileUrl' => $tileUrl,
        'apiKey' => $apiKey,
        'defaultLat' => $defaultLat,
        'defaultLng' => $defaultLng,
        'defaultZoom' => $defaultZoom,
        'bounds' => $bounds,
    ];

    $kecamatans = $kecamatanList ?? [];
@endphp

<div class="w-full bg-surface-container-lowest rounded-xl shadow-md border border-outline-variant overflow-hidden flex flex-col" id="minimapCard">
    <!-- Minimap Top Header & Institutional Legend Bar -->
    <div class="px-5 py-4 border-b border-surface-container-high bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Title & Badges -->
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-[22px]">map</span>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-error-container text-on-error-container">
                        PETA GEOSPASIAL TEGAR BERIMAN
                    </span>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-secondary">
                        <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                        Live GIS
                    </span>
                </div>
                <h4 class="text-base font-bold text-on-surface leading-tight mt-0.5">
                    Peta Sebaran &amp; Pusat Komando Wilayah
                </h4>
            </div>
        </div>

        <!-- Legend Pills (Asserted by Tier1FeatureCoverageTest test_f8_05) -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-3 text-xs text-on-surface" aria-label="Legenda Peta Partisipasi">
            <span class="font-bold text-outline text-[11px] uppercase tracking-wider">Partisipasi:</span>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container border border-surface-container-highest shadow-2xs">
                <span class="w-2.5 h-2.5 rounded-full bg-[#7B0E1E] shrink-0"></span>
                <span class="font-bold text-primary">Tinggi</span>
                <span class="text-[11px] text-outline">(&gt;75%)</span>
            </div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container border border-surface-container-highest shadow-2xs">
                <span class="w-2.5 h-2.5 rounded-full bg-[#D97706] shrink-0"></span>
                <span class="font-bold text-[#D97706]">Sedang</span>
                <span class="text-[11px] text-outline">(60-75%)</span>
            </div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container border border-surface-container-highest shadow-2xs">
                <span class="w-2.5 h-2.5 rounded-full bg-[#8B7170] shrink-0"></span>
                <span class="font-bold text-outline">Rendah</span>
                <span class="text-[11px] text-outline">(&lt;60%)</span>
            </div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-fixed/50 border border-secondary-fixed shadow-2xs">
                <span class="material-symbols-outlined text-[13px] text-secondary">account_balance</span>
                <span class="font-bold text-on-secondary-fixed text-[11px]">Pusat Komando</span>
            </div>
        </div>
    </div>

    <!-- Leaflet Map Container Viewport -->
    <div class="relative w-full h-96 md:h-[500px] min-h-[400px] bg-surface-container-high overflow-hidden" id="minimapViewport">
        <!-- Interactive Leaflet Mount Target -->
        <div id="bogor-minimap"
             class="w-full h-full z-0"
             data-testid="bogor-minimap"
             data-config="{{ json_encode($mapConfigPayload) }}"
             data-kecamatan="{{ json_encode($kecamatans) }}"
             data-lat="{{ $defaultLat }}"
             data-lng="{{ $defaultLng }}"
             data-zoom="{{ $defaultZoom }}"
             data-bound-south="{{ $bounds[0][0] ?? -6.80 }}"
             data-bound-west="{{ $bounds[0][1] ?? 106.45 }}"
             data-bound-north="{{ $bounds[1][0] ?? -6.30 }}"
             data-bound-east="{{ $bounds[1][1] ?? 107.15 }}"
             data-scroll-wheel-zoom="false">
        </div>

        <!-- Floating Quick Action Controls (Top Right) -->
        <div class="absolute top-3 right-3 z-[400] flex flex-col gap-2">
            <button type="button"
                    id="btnFocusCibinong"
                    title="Fokus ke Pusat Pemerintahan & Komando Tegar Beriman di Cibinong"
                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest/95 backdrop-blur text-primary text-xs font-bold shadow-md hover:bg-surface-container border border-outline-variant flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-secondary">account_balance</span>
                <span>Pusat Tegar Beriman</span>
            </button>
            <button type="button"
                    id="btnResetBogorBounds"
                    title="Tampilkan Seluruh Wilayah 40 Kecamatan Kabupaten Bogor"
                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest/95 backdrop-blur text-on-surface text-xs font-semibold shadow-md hover:bg-surface-container border border-outline-variant flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">crop_free</span>
                <span>Seluruh Wilayah (40 Kec)</span>
            </button>
        </div>

        <!-- No-JS & SVG Fallback (Asserted by Tier2 Boundary Edge Cases test_f8_b01) -->
        <noscript>
            <div class="absolute inset-0 z-10 flex flex-col items-center justify-center p-6 bg-surface-container text-center">
                <svg class="w-32 h-32 text-outline-variant mb-4" viewBox="0 0 100 100" fill="currentColor" aria-label="Peta Siluet Teritorial Kabupaten Bogor">
                    <polygon points="15,40 30,15 70,20 85,50 70,85 30,80" fill="#E0E3E5" stroke="#7B0E1E" stroke-width="2"/>
                    <circle cx="55" cy="45" r="4" fill="#D97706"/>
                </svg>
                <p class="text-sm font-bold text-on-surface">Peta Interaktif Kabupaten Bogor</p>
                <p class="text-xs text-on-surface-variant max-w-md mt-1">
                    Aktifkan JavaScript pada peramban Anda untuk menikmati navigasi peta interaktif Leaflet. Data rekapitulasi lengkap tetap dapat diakses pada tabel di bawah.
                </p>
            </div>
        </noscript>
    </div>

    <!-- Minimap Bottom Information Ribbon -->
    <div class="px-5 py-3 border-t border-surface-container-high bg-surface-container-lowest flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-on-surface-variant">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary text-[18px] shrink-0">touch_app</span>
            <span>
                <strong>Petunjuk:</strong> Klik pin kecamatan untuk membuka popup persentase suara dan menyorot baris tabel terkait secara otomatis.
            </span>
        </div>
        <div class="flex items-center gap-2 text-[11px] text-outline shrink-0">
            <span>Provider: {{ strtoupper($provider) }} (OpenStreetMap)</span>
            <span>&bull;</span>
            <span>Batas Wilayah Resmi Pemkab Bogor</span>
        </div>
    </div>
</div>
