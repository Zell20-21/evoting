@props([
    'stats' => null
])

@php
    $statsData = $stats ?? [];

    // 1. Total Pemilih Terdaftar (DPT)
    $totalDpt = $statsData['total_dpt'] ?? 4001659;
    $totalDptFormatted = $statsData['total_dpt_formatted'] ?? number_format((int)$totalDpt, 0, ',', '.');

    // 2. Total Suara Masuk
    $suaraMasuk = $statsData['suara_masuk'] ?? 2797400;
    $suaraMasukFormatted = $statsData['suara_masuk_formatted'] ?? number_format((int)$suaraMasuk, 0, ',', '.');

    // 3. Persentase Partisipasi
    $partisipasiVal = isset($statsData['persentase_partisipasi']) 
        ? (float)$statsData['persentase_partisipasi'] 
        : ($totalDpt > 0 ? round(($suaraMasuk / $totalDpt) * 100, 1) : 0.0);
    $partisipasiWidth = min(100, max(0, $partisipasiVal));
    $partisipasiFormatted = number_format($partisipasiVal, 1, ',', '.');

    // 4. TPS Selesai & Cakupan Wilayah
    $totalTps = $statsData['total_tps'] ?? 12902;
    $tpsSelesai = $statsData['tps_selesai'] ?? 3912;
    $tpsPct = isset($statsData['persentase_tps']) 
        ? (float)$statsData['persentase_tps'] 
        : ($totalTps > 0 ? round(($tpsSelesai / $totalTps) * 100, 1) : 0.0);
    $tpsWidth = min(100, max(0, $tpsPct));
    $tpsPctFormatted = number_format($tpsPct, 1, ',', '.');
    $kuorumCopy = $partisipasiVal >= 75.0
        ? 'Target kuorum minimal terpenuhi.'
        : 'Belum mencapai target kuorum 75%.';
@endphp

<!-- SECTION STATISTIK PARTISIPASI (F6 - #partisipasi) -->
<section id="partisipasi" class="w-full bg-surface-container-lowest py-space-xl" aria-labelledby="partisipasi-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        <!-- Section Super-Title & Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-xl" data-reveal>
            <div class="flex flex-col items-start gap-space-xs">
                <span class="px-2.5 py-1 rounded bg-primary-fixed text-primary font-label-badge text-label-badge uppercase tracking-wider font-bold">
                    MONITORING PARTISIPASI
                </span>
                <h2 id="partisipasi-heading" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface font-bold">
                    Statistik Partisipasi Pemilih Kabupaten Bogor
                </h2>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
                    Data tabulasi agregat dari 40 kecamatan Kabupaten Bogor. Dataset simulasi untuk prototipe, bukan rekapitulasi resmi KPU.
                </p>
            </div>

            <!-- Mockup UI Disclaimer Pill -->
            <div class="inline-flex items-center gap-space-xs px-3 py-1.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-label-sm shrink-0 border border-outline-variant/30">
                <span class="w-2 h-2 rounded-full bg-secondary" aria-hidden="true"></span>
                <span>Label: Data contoh (Mockup UI)</span>
            </div>
        </div>

        <!-- 4 KPI Summary Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-gutter" data-reveal-group>
            <!-- Kartu 1: Total Pemilih Terdaftar (DPT) -->
            <div class="bg-surface p-5 sm:p-6 rounded-xl shadow-sm flex flex-col justify-between border border-outline-variant/30 hover:border-primary-fixed transition-colors" data-reveal>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-label-md text-label-md text-on-surface-variant">Total Pemilih Terdaftar (DPT)</span>
                    <div class="font-title-stat text-[30px] leading-[36px] sm:text-title-stat text-on-surface font-extrabold tracking-tight">
                        {{ $totalDptFormatted }}
                    </div>
                    <p class="font-body-sm text-body-sm text-outline">
                        Jumlah pemilih terdaftar pada dataset simulasi ({{ $totalDptFormatted }} pemilih)
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-outline-variant/20 flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant">
                    <span>Sumber Data</span>
                    <span class="font-semibold text-primary">Simulasi internal</span>
                </div>
            </div>

            <!-- Kartu 2: Sudah Memilih / Total Suara Masuk -->
            <div class="bg-surface p-5 sm:p-6 rounded-xl shadow-sm flex flex-col justify-between border border-outline-variant/30 hover:border-primary-fixed transition-colors" data-reveal>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-label-md text-label-md text-on-surface-variant">Sudah Memilih</span>
                        <span class="font-label-badge text-[10px] px-1.5 py-0.5 rounded bg-primary-fixed text-primary font-bold uppercase">
                            Suara Masuk
                        </span>
                    </div>
                    <div class="font-title-stat text-[30px] leading-[36px] sm:text-title-stat text-primary-container font-extrabold tracking-tight">
                        {{ $suaraMasukFormatted }}
                    </div>
                    <p class="font-body-sm text-body-sm text-outline">
                        Suara masuk pada dataset simulasi ({{ $suaraMasukFormatted }} suara)
                    </p>
                </div>
                <div class="mt-6 pt-2">
                    <div class="w-full bg-surface-container-highest h-2.5 rounded-full overflow-hidden" 
                         role="progressbar" 
                         aria-valuenow="{{ $partisipasiWidth }}" 
                         aria-valuemin="0" 
                         aria-valuemax="100" 
                         aria-label="Kemajuan Suara Masuk">
                        <div class="h-full rounded-full bg-gradient-to-r from-primary-container to-primary transition-all duration-500 reveal-bar"
                             style="width: {{ $partisipasiWidth }}%;"></div>
                    </div>
                    <div class="flex justify-between font-label-sm text-label-sm text-on-surface-variant mt-2">
                        <span>Kemajuan</span>
                        <span class="font-bold text-on-surface">{{ $partisipasiFormatted }}%</span>
                    </div>
                </div>
            </div>

            <!-- Kartu 3: Tingkat Partisipasi -->
            <div class="bg-surface p-5 sm:p-6 rounded-xl shadow-sm flex flex-col justify-between border border-outline-variant/30 hover:border-secondary-fixed transition-colors" data-reveal>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-label-md text-label-md text-on-surface-variant">Tingkat Partisipasi</span>
                        <span class="font-label-badge text-[10px] px-1.5 py-0.5 rounded bg-secondary-fixed text-on-secondary-fixed font-bold uppercase">
                            Kuorum 75%
                        </span>
                    </div>
                    <div class="font-title-stat text-[30px] leading-[36px] sm:text-title-stat text-secondary font-extrabold tracking-tight">
                        {{ $partisipasiFormatted }}%
                    </div>
                    <p class="font-body-sm text-body-sm text-outline">
                        {{ $kuorumCopy }}
                    </p>
                </div>
                <div class="mt-6 pt-2">
                    <div class="w-full bg-surface-container-highest h-2.5 rounded-full overflow-hidden" 
                         role="progressbar" 
                         aria-valuenow="{{ $partisipasiWidth }}" 
                         aria-valuemin="0" 
                         aria-valuemax="100" 
                         aria-label="Persentase Partisipasi Pemilih">
                        <div class="h-full rounded-full bg-gradient-to-r from-secondary to-secondary-container transition-all duration-500 reveal-bar"
                             style="width: {{ $partisipasiWidth }}%;"></div>
                    </div>
                    <div class="flex justify-between font-label-sm text-label-sm text-on-surface-variant mt-2">
                        <span>Target Pemda: 75%</span>
                        <span class="font-bold text-secondary">
                            {{ $partisipasiVal >= 75.0 ? '+' . number_format($partisipasiVal - 75.0, 1, ',', '.') . '% Surplus' : 'Dalam Proses' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Kartu 4: Cakupan Wilayah & Rekapitulasi TPS -->
            <div class="bg-surface p-5 sm:p-6 rounded-xl shadow-sm flex flex-col justify-between border border-outline-variant/30 hover:border-outline transition-colors" data-reveal>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-label-md text-label-md text-on-surface-variant">Cakupan Wilayah</span>
                        <span class="font-label-badge text-[10px] px-1.5 py-0.5 rounded bg-surface-container-highest text-on-surface-variant font-bold uppercase">
                            Data contoh
                        </span>
                    </div>
                    <div class="font-title-stat text-[30px] leading-[36px] sm:text-title-stat text-on-surface font-extrabold tracking-tight">
                        <span class="sr-only">40 Kecamatan</span>
                        <span aria-hidden="true">40 <span class="font-title-md text-title-md font-semibold text-outline">Kecamatan</span></span>
                    </div>
                    <p class="font-body-sm text-body-sm text-outline">
                        435 desa/kelurahan di 40 kecamatan
                    </p>
                </div>
                <div class="mt-4 pt-2">
                    <div class="w-full bg-surface-container-highest h-2.5 rounded-full overflow-hidden" 
                         role="progressbar" 
                         aria-valuenow="{{ $tpsWidth }}" 
                         aria-valuemin="0" 
                         aria-valuemax="100" 
                         aria-label="Kemajuan Perhitungan TPS">
                        <div class="h-full rounded-full bg-gradient-to-r from-primary-container to-secondary transition-all duration-500 reveal-bar"
                             style="width: {{ $tpsWidth }}%;"></div>
                    </div>
                    <div class="flex justify-between font-label-sm text-label-sm text-on-surface-variant mt-2">
                        <span>TPS Selesai</span>
                        <span class="font-bold text-on-surface">
                            {{ number_format($tpsSelesai, 0, ',', '.') }} / {{ number_format($totalTps, 0, ',', '.') }} ({{ $tpsPctFormatted }}%)
                        </span>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-outline-variant/20 flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant">
                    <span>Sumber Data</span>
                    <span class="font-semibold text-on-surface-variant flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-outline" aria-hidden="true"></span> Dataset simulasi
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>
