@php
    $stats = $stats ?? [];
    $kecamatanCount = $kecamatanCount ?? 40;
    $totalDpt = $stats['total_dpt_formatted'] ?? '4.001.659';
    $totalTps = number_format((int) ($stats['total_tps'] ?? 15288), 0, ',', '.');
    $currentPhase = $electionSetting->current_phase ?? 'Berlangsung';
@endphp

<!-- Hero Component: Institutional Hero Section (F2) -->
<!-- Target File: resources/views/components/hero.blade.php -->
<section id="beranda" class="w-full bg-surface border-b border-outline-variant/40">
    @include('components.landing-backdrop')
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin pt-14 pb-14 md:pt-20 md:pb-20">
        <div class="max-w-3xl">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 hero-enter" style="--hero-order: 0">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                    {{ $electionSetting->title ?? 'PORTAL RESMI PEMILIHAN ELEKTRONIK KABUPATEN BOGOR' }}
                </p>
                <span class="hidden sm:inline-block h-3 w-px bg-outline-variant" aria-hidden="true"></span>
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                    Fase: {{ $currentPhase }}
                </p>
            </div>

            <h1 class="mt-4 text-4xl md:text-5xl font-bold leading-[1.1] tracking-tight text-on-surface hero-enter" style="--hero-order: 1">
                Cek status pemilih, ikuti tahapan, pantau hasil per kecamatan.
            </h1>

            <p class="mt-5 max-w-2xl text-base md:text-lg leading-relaxed text-on-surface-variant hero-enter" style="--hero-order: 2">
                Satu NIK, satu suara. Masukkan NIK Anda untuk memastikan status pada Daftar Pemilih Tetap Kabupaten Bogor, tanpa perlu daftar akun.
            </p>

            <div class="mt-8 flex flex-col gap-3.5 hero-enter" style="--hero-order: 3">
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    <a href="{{ session('verified_voter') ? route('voting-booth.index') : '#cek-status' }}"
                       class="btn-charge-vote group inline-flex w-full items-center justify-center h-12 px-6 rounded-xl relative overflow-hidden select-none cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none sm:w-auto"
                       aria-label="Masuk ke Bilik Suara">
                        <!-- Base text (Dark red on white background) -->
                        <span class="btn-charge-text-base" aria-hidden="true">
                            Masuk ke Bilik Suara
                        </span>

                        <!-- Charging overlay layer (Solid red background with white text) -->
                        <div class="btn-charge-fill" aria-hidden="true">
                            <span class="btn-charge-text-overlay">
                                Masuk ke Bilik Suara
                            </span>
                        </div>

                        <!-- Glowing charge front / spark line -->
                        <span class="btn-charge-edge" aria-hidden="true"></span>

                        <span class="sr-only">Masuk ke Bilik Suara</span>
                    </a>
                    <a href="#kandidat"
                       class="inline-flex w-full items-center justify-center h-12 px-5 rounded-xl border border-outline-variant bg-surface-container-lowest text-on-surface font-semibold text-[14px] hover:bg-surface-container shadow-sm cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none sm:w-auto">
                        Lihat Pasangan Calon
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-on-surface-variant pt-1 hero-enter" style="--hero-order: 4">
                    <span class="text-outline">Panduan Cepat:</span>
                    <a href="#cek-status" class="bg-primary-container/0 hover:text-primary underline underline-offset-4 decoration-outline-variant transition-colors">
                        Cek Status Suara
                    </a>
                    <span class="text-outline" aria-hidden="true">•</span>
                    <a href="#cara-memilih" class="border-b border-transparent hover:text-primary underline underline-offset-4 decoration-outline-variant transition-colors">
                        Lihat Cara Memilih
                    </a>
                </div>
            </div>
        </div>

        <dl class="mt-10 grid grid-cols-2 gap-x-6 gap-y-5 border-y border-outline-variant/50 sm:mt-12 sm:grid-cols-3 sm:gap-x-0 sm:gap-y-0 sm:divide-x sm:divide-outline-variant/50 hero-enter" style="--hero-order: 5">
            <div class="py-1 sm:py-5 sm:pr-6">
                <dt class="text-[12px] font-medium text-on-surface-variant">Daftar Pemilih Tetap</dt>
                <dd class="mt-1 text-[24px] sm:text-[28px] font-bold leading-none tracking-tight tabular-nums text-on-surface">{{ $totalDpt }}</dd>
            </div>
            <div class="py-1 sm:py-5 sm:px-6">
                <dt class="text-[12px] font-medium text-on-surface-variant">Tempat Pemungutan Suara</dt>
                <dd class="mt-1 text-[24px] sm:text-[28px] font-bold leading-none tracking-tight tabular-nums text-on-surface">{{ $totalTps }}</dd>
            </div>
            <div class="py-1 sm:py-5 sm:pl-6 col-span-2 sm:col-span-1">
                <dt class="text-[12px] font-medium text-on-surface-variant">Kecamatan</dt>
                <dd class="mt-1 text-[24px] sm:text-[28px] font-bold leading-none tracking-tight tabular-nums text-on-surface">{{ $kecamatanCount }}</dd>
            </div>
        </dl>
    </div>
</section>
