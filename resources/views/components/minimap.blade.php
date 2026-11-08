{{--
    Component: Kabupaten Bogor Minimap (F8, F9 - Requirement R2)
    File: resources/views/components/minimap.blade.php
    Target: Section Sebaran Wilayah (#sebaran)
--}}
@props([
    'mapConfig' => null,
    'kecamatanList' => null,
    'stats' => null,
    'paslonList' => null,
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
    $paslons = $paslonList ?? [];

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

    $totalDpt = $stats['total_dpt'] ?? 0;
    $totalSuara = $stats['suara_masuk'] ?? 0;
    $partisipasi = $stats['persentase_partisipasi'] ?? 0.0;
    $totalTps = $stats['total_tps'] ?? 0;

    $fmtDpt = number_format($totalDpt, 0, ',', '.');
    $fmtSuara = number_format($totalSuara, 0, ',', '.');
    $fmtPartisipasi = number_format((float) $partisipasi, 1, ',', '.');
    $fmtTps = number_format($totalTps, 0, ',', '.');
@endphp

<div class="w-full bg-surface-container-lowest rounded-2xl shadow-sm border border-outline-variant overflow-hidden flex flex-col" id="minimapCard">
    <!-- Card Header -->
    <div class="px-5 py-4 border-b border-outline-variant/60 bg-surface-container-lowest">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                    Peta Interaktif &middot; Kabupaten Bogor
                </p>
                <h3 class="mt-1 text-[17px] font-bold tracking-tight text-on-surface">
                    Peta Sebaran Suara per Kecamatan
                </h3>
            </div>

            <!-- Legend Pills -->
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-[12px] text-on-surface-variant" aria-label="Legenda Peta Partisipasi">
                <button type="button"
                        id="btnResetBogorBounds"
                        title="Tampilkan Seluruh Wilayah (40 Kec)"
                        class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface text-[12px] font-semibold hover:bg-surface-container hover:text-primary shadow-xs cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    <span class="material-symbols-outlined text-[15px]">refresh</span>
                    <span>Reset</span>
                </button>
                <span class="font-semibold text-on-surface">Partisipasi:</span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#7B0E1E] shrink-0"></span>
                    <span>Tinggi <span class="text-outline">(&gt;75%)</span></span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#D97706] shrink-0"></span>
                    <span>Sedang <span class="text-outline">(60-75%)</span></span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#8B7170] shrink-0"></span>
                    <span>Rendah <span class="text-outline">(&lt;60%)</span></span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-sm border-2 border-[#1D4ED8] bg-[#2563EB]/20 shrink-0" aria-hidden="true"></span>
                    <span>Wilayah terpilih</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Map Viewport -->
    <div class="relative w-full h-[62dvh] md:h-[520px] min-h-[380px] bg-surface-container-high overflow-hidden" id="minimapViewport">
        <!-- Modal Detail Paslon (Animatif & Interaktif) -->
        <div id="modalDetailPaslon"
             class="hidden fixed inset-0 z-[9999] items-center justify-center bg-black/65 backdrop-blur-md p-3 sm:p-5"
             role="dialog"
             aria-modal="true"
             aria-labelledby="modalTitlePaslon">

            <div id="modalDetailPaslonDialog"
                 class="relative w-full max-w-3xl max-h-[92dvh] overflow-y-auto rounded-3xl bg-white shadow-2xl border border-gray-100 flex flex-col">

                <!-- Vibrant Top Accent Gradient Bar -->
                <div class="h-1.5 w-full bg-gradient-to-r from-[#7B0E1E] via-[#A01528] to-[#D97706] shrink-0 rounded-t-3xl"></div>

                <!-- Sticky Header with Glassmorphism -->
                <div class="sticky top-0 z-20 flex items-center justify-between px-6 py-4 bg-white/95 backdrop-blur-md border-b border-gray-100 shrink-0">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#7B0E1E] animate-ping"></span>
                            <p id="modalKickerPaslon" class="text-[11px] font-extrabold uppercase tracking-widest text-[#7B0E1E]">
                                Pemilihan Kepala Desa (Pilkades)
                            </p>
                        </div>

                        <h3 id="modalTitlePaslon" class="text-lg sm:text-xl font-black text-gray-900 tracking-tight mt-0.5">
                            Daftar Pasangan Calon Kades &amp; Wakades
                        </h3>

                        <p id="modalNamaKecamatan" class="text-xs text-gray-500 font-medium mt-0.5 flex items-center gap-1"></p>
                    </div>

                    <button type="button"
                            id="btnCloseModalPaslon"
                            class="w-9 h-9 rounded-full bg-gray-100/80 hover:bg-[#7B0E1E]/10 hover:text-[#7B0E1E] text-gray-500 flex items-center justify-center cursor-pointer shrink-0 transition-all duration-150 ease-out hover:rotate-90 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none"
                            aria-label="Tutup modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div id="modalPaslonContent" class="p-5 sm:p-6 overflow-y-auto">
                    <!-- Konten paslon diisi JavaScript -->
                </div>

            </div>
        </div>
        <!-- Leaflet Mount Target -->
        <div id="bogor-minimap"
             class="w-full h-full z-0"
             role="region"
             aria-label="Peta interaktif persebaran suara Kabupaten Bogor"
             data-testid="bogor-minimap"
             data-config="{{ json_encode($mapConfigPayload) }}"
             data-kecamatan="{{ json_encode($kecamatans) }}"
             data-geojson-url="{{ asset('geojson/bogor-kecamatan.geojson') }}"
             data-lat="{{ $defaultLat }}"
             data-lng="{{ $defaultLng }}"
             data-zoom="{{ $defaultZoom }}"
             data-bound-south="{{ $bounds[0][0] ?? -6.80 }}"
             data-bound-west="{{ $bounds[0][1] ?? 106.45 }}"
             data-bound-north="{{ $bounds[1][0] ?? -6.30 }}"
             data-bound-east="{{ $bounds[1][1] ?? 107.15 }}"
             data-scroll-wheel-zoom="false"
             data-paslon="{{ json_encode($paslons) }}">
        </div>

        <!-- Detail Info Panel -->
        <aside id="minimapInfoPanel"
               role="complementary"
               aria-label="Detail lokasi pada peta"
               class="hidden absolute z-[500] left-3 right-3 bottom-3 top-3 flex-col overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest/95 backdrop-blur shadow-lg md:left-auto md:right-3 md:top-3 md:bottom-3 md:w-[300px] md:h-auto md:max-h-none"
               style="display: none;">
            <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-outline-variant/60 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary shrink-0" aria-hidden="true"></span>
                    <p id="mmPanelKicker" class="text-[11px] font-bold uppercase tracking-[0.1em] text-primary truncate">
                        Kabupaten Bogor
                    </p>
                </div>
                <button type="button"
                        id="btnCloseInfoPanel"
                        aria-label="Tutup panel detail peta"
                        class="inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface shrink-0 cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <div id="mmPanelContent" class="minimap-panel-content flex-1 overflow-y-auto px-4 py-4" aria-live="polite">
                <!-- Default: Kabupaten Bogor overview (replaced by JS on marker selection) -->
                <div class="mm-content-swap">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-outline">40 kecamatan</p>
                    <h5 class="mt-1 text-xl font-bold tracking-tight text-on-surface">Kabupaten Bogor</h5>
                    <p class="mt-1.5 text-[13px] leading-relaxed text-on-surface-variant">
                        Klik pin bernomor pada peta untuk melihat detail kecamatan.
                    </p>

                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                        <div>
                            <dt class="text-[11px] font-semibold text-on-surface-variant">DPT</dt>
                            <dd class="text-[15px] font-bold text-on-surface tracking-tight">{{ $fmtDpt }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold text-on-surface-variant">Suara Masuk</dt>
                            <dd class="text-[15px] font-bold text-on-surface tracking-tight">{{ $fmtSuara }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold text-on-surface-variant">Total TPS</dt>
                            <dd class="text-[15px] font-bold text-on-surface tracking-tight">{{ $fmtTps }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold text-on-surface-variant">Partisipasi</dt>
                            <dd class="text-[15px] font-bold text-secondary tracking-tight">{{ $fmtPartisipasi }}%</dd>
                        </div>
                    </dl>

                    <div class="mt-4">
                        <div class="flex items-center justify-between text-[11px] text-on-surface-variant mb-1.5">
                            <span>Kemajuan pemungutan</span>
                            <span class="font-semibold text-on-surface">{{ $fmtPartisipasi }}%</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-surface-container-highest overflow-hidden">
                            <div class="h-full rounded-full bg-secondary transition-all duration-700" style="width: {{ min(100, max(0, (float) $partisipasi)) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-1 gap-2 border-t border-outline-variant/60 px-4 py-3 bg-surface-container-low/60 shrink-0">
                <button type="button"
                        id="btnShowAllVillages"
                        title="Tampilkan Seluruh Desa se-Kabupaten Bogor di Peta"
                        class="w-full inline-flex items-center justify-center gap-1.5 min-h-9 h-auto py-1.5 rounded-lg bg-[#7B0E1E] text-white text-[11px] font-bold shadow-sm hover:bg-[#600B18] cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    <span class="material-symbols-outlined text-[15px]">holiday_village</span>
                    <span>Tampilkan Semua Desa (438 Desa)</span>
                </button>
                <button type="button"
                        id="btnFocusCibinong"
                        title="Fokus ke Pusat Pemerintahan Tegar Beriman di Cibinong"
                        class="w-full inline-flex items-center justify-center gap-1.5 min-h-9 h-auto py-1.5 rounded-lg bg-primary-container text-on-primary text-[11px] font-bold shadow-sm hover:bg-primary cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    <span class="material-symbols-outlined text-[14px] text-secondary-fixed">account_balance</span>
                    <span>Pusat Tegar Beriman</span>
                </button>
            </div>
        </aside>

        <!-- Reopen Pill (visible when panel closed) -->
        <button type="button"
                id="btnOpenInfoPanel"
                aria-label="Buka panel info peta"
                class="hidden absolute right-3 bottom-3 md:top-3 md:right-3 md:bottom-auto z-[500] items-center gap-1.5 rounded-full bg-surface-container-lowest/95 backdrop-blur border border-outline-variant px-4 py-2.5 min-h-11 text-[12px] font-bold text-primary shadow-md hover:bg-surface-container cursor-pointer mm-reopen-enter transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none"
                style="display: none;">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
            <span>Info Peta</span>
        </button>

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

    <!-- Bottom Information Ribbon -->
    <div class="px-5 py-3 border-t border-outline-variant/60 bg-surface-container-lowest flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[12px] text-on-surface-variant">
        <p class="flex items-center gap-2 min-w-0">
            <svg class="w-4 h-4 text-secondary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11.5l2.5 2.5L22 3.5M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            <span class="truncate"><strong class="text-on-surface font-semibold">Petunjuk:</strong> Klik kecamatan untuk zoom in &amp; melihat seluruh desa, lalu klik desa untuk melihat paslon Kades &amp; Wakades.</span>
        </p>
        <p class="flex items-center gap-1.5 text-[11px] text-outline shrink-0">
            <span>Provider: {{ strtoupper($provider) }} (OpenStreetMap)</span>
            <span>&bull;</span>
            <span>Data: dataset simulasi</span>
        </p>
    </div>
</div>
