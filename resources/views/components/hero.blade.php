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
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin pt-14 pb-14 md:pt-20 md:pb-20">
        <div class="max-w-3xl">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                    {{ $electionSetting->title ?? 'PORTAL RESMI PEMILIHAN ELEKTRONIK KABUPATEN BOGOR' }}
                </p>
                <span class="hidden sm:inline-block h-3 w-px bg-outline-variant" aria-hidden="true"></span>
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                    Fase: {{ $currentPhase }}
                </p>
            </div>

            <h1 class="mt-4 text-4xl md:text-5xl font-bold leading-[1.1] tracking-tight text-on-surface">
                Cek status pemilih, ikuti tahapan, pantau hasil per kecamatan.
            </h1>

            <p class="mt-5 max-w-2xl text-base md:text-lg leading-relaxed text-on-surface-variant">
                Satu NIK, satu suara. Masukkan NIK Anda untuk memastikan status pada Daftar Pemilih Tetap Kabupaten Bogor, tanpa perlu daftar akun.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="#kandidat"
                   class="inline-flex items-center justify-center h-11 px-5 rounded bg-primary text-on-primary font-semibold text-[14px] hover:bg-primary/90 transition-colors shadow-sm">
                    Lihat Pasangan Calon
                </a>
                <a href="#cek-status"
                   class="inline-flex items-center justify-center h-11 px-5 rounded bg-primary-container text-on-primary font-semibold text-[14px] hover:bg-primary transition-colors">
                    Cek Status Suara
                </a>
                <a href="#cara-memilih"
                   class="inline-flex items-center justify-center h-11 px-5 rounded border border-outline-variant bg-surface-container-lowest text-on-surface-variant font-semibold text-[14px] hover:bg-surface-container transition-colors">
                    Lihat Cara Memilih
                </a>
            </div>
        </div>

        <dl class="mt-12 grid grid-cols-1 sm:grid-cols-3 border-y border-outline-variant/50 divide-y sm:divide-y-0 sm:divide-x divide-outline-variant/50">
            <div class="py-5 sm:pr-6">
                <dt class="text-[12px] font-medium text-on-surface-variant">Daftar Pemilih Tetap</dt>
                <dd class="mt-1 text-[28px] font-bold leading-none tracking-tight tabular-nums text-on-surface">{{ $totalDpt }}</dd>
            </div>
            <div class="py-5 sm:px-6">
                <dt class="text-[12px] font-medium text-on-surface-variant">Tempat Pemungutan Suara</dt>
                <dd class="mt-1 text-[28px] font-bold leading-none tracking-tight tabular-nums text-on-surface">{{ $totalTps }}</dd>
            </div>
            <div class="py-5 sm:pl-6">
                <dt class="text-[12px] font-medium text-on-surface-variant">Kecamatan</dt>
                <dd class="mt-1 text-[28px] font-bold leading-none tracking-tight tabular-nums text-on-surface">{{ $kecamatanCount }}</dd>
            </div>
        </dl>
    </div>
</section>
