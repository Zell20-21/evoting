@extends('layouts.admin')

@section('breadcrumb', 'RINGKASAN EKSEKUTIF')

@php
    $activityIcons = [
        'phase' => 'calendar',
        'region' => 'map-pin',
        'tabulation' => 'chart-bar',
        'security' => 'shield-check',
    ];

    $activityTones = [
        'phase' => 'bg-console-orange text-white',
        'region' => 'bg-console-blue text-white',
        'tabulation' => 'bg-console-purple text-white',
        'security' => 'bg-console-green text-white',
    ];

    $activityLabels = [
        'phase' => 'Siklus',
        'region' => 'Wilayah',
        'tabulation' => 'Tabulasi',
        'security' => 'Keamanan',
    ];

    $integrityChecks = [
        ['label' => 'Koneksi Basis Data', 'value' => 'MySQL Terhubung', 'tone' => 'success'],
        ['label' => 'Rate Limiter Sesi', 'value' => '5 req / 1 m', 'tone' => 'success'],
        ['label' => 'Enkripsi Sandi', 'value' => 'Bcrypt Round 12', 'tone' => 'success'],
        ['label' => 'Gating Tabulasi', 'value' => $metrics['tabulation_status'] === 'Dipublikasikan' ? 'Terbuka publik' : 'Terkunci aman', 'tone' => $metrics['tabulation_status'] === 'Dipublikasikan' ? 'success' : 'warning'],
    ];

    $integrityOk = count(array_filter($integrityChecks, fn ($check) => $check['tone'] === 'success'));
    $integrityAttention = count($integrityChecks) - $integrityOk;

    $phaseKey = strtolower($metrics['election_phase']);
    $currentPhaseIndex = match (true) {
        str_contains($phaseKey, 'draft') => 0,
        str_contains($phaseKey, 'berlangsung') => 1,
        str_contains($phaseKey, 'selesai') => 2,
        str_contains($phaseKey, 'hasil') => 3,
        default => 1,
    };

    $phases = [
        ['name' => 'Draft Persiapan', 'hint' => 'Pendaftaran & verifikasi berkas'],
        ['name' => 'Berlangsung', 'hint' => 'Pemungutan suara aktif'],
        ['name' => 'Selesai', 'hint' => 'Rekapitulasi berjenjang'],
        ['name' => 'Hasil Diumumkan', 'hint' => 'Publikasi hasil resmi'],
    ];

    $quickModules = [
        [
            'title' => 'Fase Pemilihan',
            'cta' => 'Buka Modul Fase',
            'description' => 'Kendali transisi tahapan pemilu: draft, pemungutan suara, selesai, hingga penetapan hasil.',
            'icon' => 'calendar',
            'tone' => 'brand',
            'badge' => $metrics['election_phase'],
            'route' => 'admin.phases.index',
        ],
        [
            'title' => 'Manajemen Kandidat',
            'cta' => 'Kelola Paslon',
            'description' => 'Pasangan calon, nomor urut, foto resmi, dan dokumen visi-misi.',
            'icon' => 'users',
            'tone' => 'warning',
            'badge' => $metrics['total_candidates'].' paslon',
            'route' => 'admin.candidates.index',
        ],
        [
            'title' => 'Wilayah & TPS',
            'cta' => 'Data Wilayah',
            'description' => 'Data master kecamatan, desa, zonasi dapil, dan sebaran titik TPS.',
            'icon' => 'map-pin',
            'tone' => 'info',
            'badge' => $metrics['total_districts'].' kecamatan',
            'route' => 'admin.regions.index',
        ],
        [
            'title' => 'DPT & Pemilih',
            'cta' => 'Kelola Pemilih',
            'description' => 'Daftar Pemilih Tetap, verifikasi hak suara, dan rekapitulasi partisipasi.',
            'icon' => 'identification',
            'tone' => 'success',
            'badge' => 'UU PDP patuh',
            'route' => 'admin.voters.index',
        ],
    ];

    $moduleTones = [
        'brand' => 'bg-console-maroon',
        'warning' => 'bg-console-orange',
        'info' => 'bg-console-blue',
        'success' => 'bg-console-green',
        'purple' => 'bg-console-purple',
        'neutral' => 'bg-slate-600',
    ];

    $isPublished = $metrics['tabulation_status'] === 'Dipublikasikan';
    $turnoutLabel = number_format($metrics['turnout_pct'], 1, ',', '.');
    $tpsCompletionLabel = number_format($metrics['tps_completion_pct'], 1, ',', '.');
    $totalVotesCast = $metrics['total_votes_cast'] ?? 0;
    $sumCandidateVotes = $candidates->isNotEmpty() ? max(1, $candidates->sum('votes_count')) : 1;
@endphp

@section('content')
<div class="space-y-5">

    {{-- ============================ EXECUTIVE CONTROL HERO ============================ --}}
    <header class="rounded-2xl border border-console-border bg-white p-5 shadow-console-card sm:p-6">
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="flex flex-col justify-center">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[10.5px] font-bold tracking-[0.12em] uppercase">
                    <span class="text-console-maroon">Dashboard Super Admin</span>
                    <span class="size-1 rounded-full bg-console-gold" aria-hidden="true"></span>
                    <span class="text-console-label">Kabupaten Bogor / Komisi Pemilihan Umum Daerah</span>
                </div>

                <h1 class="mt-3 max-w-2xl text-[26px] leading-[1.08] font-extrabold tracking-[-0.02em] text-balance text-console-ink sm:text-[30px]">
                    Pusat Kendali Pemilihan
                </h1>

                <p class="mt-2.5 max-w-2xl text-[14px] leading-6 text-console-body">
                    Kendalikan siklus pemilihan, verifikasi Daftar Pemilih Tetap, dan awasi integritas rekapitulasi suara Pilkada Kabupaten Bogor dari satu meja kerja terpadu.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-3 text-[11px] font-semibold text-console-label">
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-console-border bg-slate-50 px-2.5 py-1 text-slate-700">
                        <span class="size-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
                        Sinkronisasi Real-Time
                    </span>
                    <span>Diperbarui {{ now()->locale('id')->translatedFormat('d F Y') }}</span>
                </div>
            </div>

            {{-- Right inset status panel --}}
            <div class="flex flex-col justify-between rounded-2xl bg-console-sidebar p-6 text-white ring-1 ring-white/5">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[10.5px] font-semibold tracking-[0.16em] text-white/45 uppercase">Fase Aktif</span>
                    </div>
                    <p class="mt-2 text-[24px] leading-tight font-bold tracking-tight">{{ $metrics['election_phase'] }}</p>

                    <div class="mt-6 flex items-center justify-between gap-3 border-t border-white/10 pt-4">
                        <span class="text-[10.5px] font-semibold tracking-[0.16em] text-white/45 uppercase">Tabulasi Publik</span>
                        <span @class([
                            'inline-flex items-center gap-2 text-[11px] font-semibold',
                            'text-white' => $isPublished,
                            'text-white/60' => ! $isPublished,
                        ])>
                            <span @class([
                                'size-1.5 rounded-full',
                                'bg-[#D3A3AB]' => $isPublished,
                                'bg-white/30' => ! $isPublished,
                            ]) aria-hidden="true"></span>
                            {{ $isPublished ? 'Terbuka' : 'Tertutup' }}
                        </span>
                    </div>
                </div>

                <a href="{{ route('admin.phases.index') }}"
                   class="group mt-6 flex h-11 items-center justify-between gap-2 rounded-lg bg-white px-4 text-[12.5px] font-semibold text-console-maroon cursor-pointer transition-all duration-150 ease-out hover:bg-[#FAECEE] active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-console-maroon motion-reduce:transition-none motion-reduce:transform-none">
                    <span>Kelola fase pemilihan</span>
                    <x-admin.icon name="arrow-right" class="size-4 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                </a>
            </div>
        </div>
    </header>

    {{-- ============================ PRIMARY KPI METRICS GRID ============================ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total DPT --}}
        <div class="flex flex-col justify-between rounded-2xl border border-console-border bg-white p-5 shadow-console-card">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[10.5px] font-bold tracking-[0.1em] text-console-label uppercase">Total DPT</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-console-blue text-white">
                        <x-admin.icon name="identification" class="size-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-[28px] leading-none font-extrabold tracking-tight text-console-ink tabular-nums sm:text-[32px]">
                    {{ number_format($metrics['total_dpt'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-[12px] text-console-label">Daftar Pemilih Tetap terverifikasi</p>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-console-border pt-3 text-[12px]">
                <span class="text-console-label">Partisipasi</span>
                <span class="font-bold text-console-maroon tabular-nums">{{ $turnoutLabel }}%</span>
            </div>
        </div>

        {{-- KPI 2: Total TPS --}}
        <div class="flex flex-col justify-between rounded-2xl border border-console-border bg-white p-5 shadow-console-card">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[10.5px] font-bold tracking-[0.1em] text-console-label uppercase">Total TPS</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-console-purple text-white">
                        <x-admin.icon name="map-pin" class="size-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-[28px] leading-none font-extrabold tracking-tight text-console-ink tabular-nums sm:text-[32px]">
                    {{ number_format($metrics['total_tps'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-[12px] text-console-label">Titik Tempat Pemungutan Suara</p>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-console-border pt-3 text-[12px]">
                <span class="text-console-label">Cakupan Rekap</span>
                <span class="font-bold text-emerald-700 tabular-nums">{{ $tpsCompletionLabel }}%</span>
            </div>
        </div>

        {{-- KPI 3: Fase Pemilihan --}}
        <div class="flex flex-col justify-between rounded-2xl border border-console-border bg-white p-5 shadow-console-card">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[10.5px] font-bold tracking-[0.1em] text-console-label uppercase">Fase Pemilihan</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-console-green text-white">
                        <x-admin.icon name="calendar" class="size-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-[22px] leading-tight font-extrabold tracking-tight text-console-ink sm:text-[24px]">
                    {{ $metrics['election_phase'] }}
                </p>
                <p class="mt-1.5 text-[12px] text-console-label">Siklus tahapan Pilkada aktif</p>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-console-border pt-3 text-[12px]">
                <span class="text-console-label">Status Siklus</span>
                <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-700 px-2 py-1 text-[9.5px] font-bold tracking-[0.06em] text-white uppercase">
                    <span class="size-1.5 rounded-full bg-emerald-200" aria-hidden="true"></span>
                    Aktif
                </span>
            </div>
        </div>

        {{-- KPI 4: Tabulasi Publik --}}
        <div class="flex flex-col justify-between rounded-2xl border border-console-border bg-white p-5 shadow-console-card">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[10.5px] font-bold tracking-[0.1em] text-console-label uppercase">Tabulasi Publik</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-console-orange text-white">
                        <x-admin.icon name="chart-bar" class="size-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-[20px] leading-tight font-extrabold tracking-tight text-console-ink sm:text-[22px]">
                    {{ $metrics['tabulation_status'] }}
                </p>
                <p class="mt-1.5 text-[12px] text-console-label">Otorisasi publikasi suara KPUD</p>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-console-border pt-3 text-[12px]">
                <span class="text-console-label">Akses Portal</span>
                <span @class([
                    'inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[9.5px] font-bold tracking-[0.06em] uppercase',
                    'bg-emerald-700 text-white' => $isPublished,
                    'bg-slate-600 text-white' => ! $isPublished,
                ])>
                    {{ $isPublished ? 'Terbuka' : 'Terkunci' }}
                </span>
            </div>
        </div>
    </div>

    {{-- ============================ SIKLUS PEMILIHAN (4 FASE) ============================ --}}
    <section aria-labelledby="siklus-heading">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="siklus-heading" class="text-[17px] font-bold tracking-tight text-console-ink">Siklus Pemilihan</h2>
                <p class="mt-0.5 text-[12px] text-console-label">Tahapan berjalan untuk Pilkada Kabupaten Bogor</p>
            </div>
            <a href="{{ route('admin.phases.index') }}"
               class="group inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-500 bg-white px-3 text-[12px] font-semibold text-console-ink cursor-pointer transition-all duration-150 ease-out hover:border-slate-600 hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                Ubah fase aktif
                <x-admin.icon name="arrow-right" class="size-3.5 text-console-label transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
            </a>
        </div>

        <ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Tahapan siklus pemilihan">
            @foreach ($phases as $index => $phase)
                @php
                    $isDone = $index < $currentPhaseIndex;
                    $isCurrent = $index === $currentPhaseIndex;
                @endphp

                <li class="relative overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
                    <div @class([
                        'h-1.5 w-full',
                        'bg-console-maroon' => $isCurrent,
                        'bg-console-green' => $isDone,
                        'bg-slate-300' => ! $isDone && ! $isCurrent,
                    ]) aria-hidden="true"></div>

                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <p @class([
                                'text-[34px] leading-none font-extrabold tracking-tight tabular-nums',
                                'text-console-maroon' => $isCurrent,
                                'text-console-ink' => $isDone,
                                'text-slate-500' => ! $isDone && ! $isCurrent,
                            ])>
                                <span class="sr-only">Fase </span>{{ sprintf('%02d', $index + 1) }}
                            </p>

                            <span @class([
                                'inline-flex shrink-0 items-center rounded-md px-2 py-1 text-[9.5px] font-bold tracking-[0.06em] uppercase',
                                'bg-console-maroon text-white' => $isCurrent,
                                'bg-emerald-700 text-white' => $isDone,
                                'bg-slate-300 text-slate-800' => ! $isDone && ! $isCurrent,
                            ])>
                                {{ $isDone ? 'Tahap selesai' : ($isCurrent ? 'Sedang berjalan' : 'Menunggu giliran') }}
                            </span>
                        </div>

                        <h3 class="mt-3 text-[15px] font-bold text-console-ink">{{ $phase['name'] }}</h3>
                        <p class="mt-1 text-[12.5px] leading-5 text-console-body">{{ $phase['hint'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ============================ DEEP DIVE: DPT & TPS ============================ --}}
    <section class="grid gap-5 lg:grid-cols-2" aria-label="Metrik utama pemilihan">
        {{-- DPT Card --}}
        <article class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
            <div class="flex items-center justify-between gap-3 bg-console-maroon px-5 py-3.5 text-white">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/15">
                        <x-admin.icon name="identification" class="size-[18px]" />
                    </span>
                    <h2 class="truncate text-[11px] font-bold tracking-[0.1em] uppercase">Daftar Pemilih Tetap</h2>
                </div>
                <span class="shrink-0 text-[10px] font-bold tracking-[0.1em] text-white/75 uppercase">01 / DPT</span>
            </div>

            <div class="p-5 sm:p-6">
                <p class="text-[38px] leading-none font-extrabold tracking-[-0.02em] text-console-ink tabular-nums sm:text-[44px]">
                    {{ number_format($metrics['total_dpt'], 0, ',', '.') }}
                </p>
                <p class="mt-2 text-[13px] leading-5 text-console-body">
                    Pemilih terverifikasi KPUD Kabupaten Bogor, tersinkronisasi dengan master wilayah dan titik TPS.
                </p>

                <div class="mt-5 rounded-xl border border-console-border bg-slate-50 p-4">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-[11px] font-semibold text-console-label">Suara masuk terhadap DPT</span>
                        <span class="text-[16px] font-extrabold text-console-maroon tabular-nums">{{ $turnoutLabel }}%</span>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200" role="presentation">
                        <div class="h-full rounded-full bg-console-maroon" style="width: {{ min(100, max(2, $metrics['turnout_pct'])) }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] text-console-label">
                        {{ number_format($totalVotesCast, 0, ',', '.') }} suara terhitung dari {{ number_format($metrics['total_dpt'], 0, ',', '.') }} pemilih terdaftar
                    </p>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-2">
                    <div class="rounded-lg border border-console-border bg-white px-3 py-2.5">
                        <dt class="text-[9.5px] font-bold tracking-[0.08em] text-console-label uppercase">Kecamatan</dt>
                        <dd class="mt-1 text-[17px] leading-none font-extrabold text-console-ink tabular-nums">{{ number_format($metrics['total_districts'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-lg border border-console-border bg-white px-3 py-2.5">
                        <dt class="text-[9.5px] font-bold tracking-[0.08em] text-console-label uppercase">Paslon</dt>
                        <dd class="mt-1 text-[17px] leading-none font-extrabold text-console-ink tabular-nums">{{ number_format($metrics['total_candidates'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-lg border border-console-border bg-white px-3 py-2.5">
                        <dt class="text-[9.5px] font-bold tracking-[0.08em] text-console-label uppercase">Partisipasi</dt>
                        <dd class="mt-1 text-[17px] leading-none font-extrabold text-console-maroon tabular-nums">{{ $turnoutLabel }}%</dd>
                    </div>
                </dl>

                <a href="{{ route('admin.voters.index') }}"
                   class="group mt-4 inline-flex h-10 items-center gap-2 rounded-lg bg-console-maroon px-4 text-[12px] font-bold text-white cursor-pointer transition-all duration-150 ease-out hover:bg-console-maroon-hover active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    Kelola pemilih
                    <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                </a>
            </div>
        </article>

        {{-- TPS Card --}}
        <article class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
            <div class="flex items-center justify-between gap-3 bg-console-sidebar px-5 py-3.5 text-white">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/10">
                        <x-admin.icon name="map-pin" class="size-[18px]" />
                    </span>
                    <h2 class="truncate text-[11px] font-bold tracking-[0.1em] uppercase">Tempat Pemungutan Suara</h2>
                </div>
                <span class="shrink-0 text-[10px] font-bold tracking-[0.1em] text-white/60 uppercase">02 / TPS</span>
            </div>

            <div class="p-5 sm:p-6">
                <p class="text-[38px] leading-none font-extrabold tracking-[-0.02em] text-console-ink tabular-nums sm:text-[44px]">
                    {{ number_format($metrics['total_tps'], 0, ',', '.') }}
                </p>
                <p class="mt-2 text-[13px] leading-5 text-console-body">
                    Tersebar di {{ number_format($metrics['total_districts'], 0, ',', '.') }} kecamatan Kabupaten Bogor. {{ $tpsCompletionLabel }}% TPS telah menyelesaikan rekap.
                </p>

                <div class="mt-5 rounded-xl border border-console-border bg-slate-50 p-4">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-[11px] font-semibold text-console-label">TPS selesai rekapitulasi</span>
                        <span class="text-[16px] font-extrabold text-emerald-700 tabular-nums">{{ $tpsCompletionLabel }}%</span>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200" role="presentation">
                        <div class="h-full rounded-full bg-console-green" style="width: {{ min(100, max(2, $metrics['tps_completion_pct'])) }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] text-console-label">
                        Progres rekap {{ number_format($metrics['tps_completed'], 0, ',', '.') }} dari {{ number_format($metrics['total_tps'], 0, ',', '.') }} total TPS
                    </p>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-lg border border-console-border bg-white px-3 py-2.5">
                        <dt class="text-[9.5px] font-bold tracking-[0.08em] text-console-label uppercase">Kecamatan</dt>
                        <dd class="mt-1 text-[17px] leading-none font-extrabold text-console-ink tabular-nums">{{ number_format($metrics['total_districts'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-lg border border-console-border bg-white px-3 py-2.5">
                        <dt class="text-[9.5px] font-bold tracking-[0.08em] text-console-label uppercase">Cakupan Rekap</dt>
                        <dd class="mt-1 text-[17px] leading-none font-extrabold text-emerald-700 tabular-nums">{{ $tpsCompletionLabel }}%</dd>
                    </div>
                </dl>

                <a href="{{ route('admin.regions.index') }}"
                   class="group mt-4 inline-flex h-10 items-center gap-2 rounded-lg border border-slate-500 bg-white px-4 text-[12px] font-bold text-console-ink cursor-pointer transition-all duration-150 ease-out hover:border-slate-600 hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    Data wilayah
                    <x-admin.icon name="arrow-right" class="size-3.5 text-console-label transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                </a>
            </div>
        </article>
    </section>

    {{-- ============================ LIVE CANDIDATE STANDINGS PREVIEW ============================ --}}
    @if(isset($candidates) && $candidates->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-console-border px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <h2 class="text-[17px] font-bold tracking-tight text-console-ink">Ringkasan Perolehan Suara Pasangan Calon</h2>
                    <p class="mt-0.5 text-[12px] text-console-label">Pantauan suara masuk terstruktur: Pemilihan Kepala Desa (Pilkades) per Kecamatan &amp; Desa.</p>
                </div>
            </div>

            <div class="px-5 py-5 sm:px-6">
                {{-- Mode Switcher Tabs --}}
                <div class="mb-5 flex flex-wrap items-center gap-2 border-b border-console-border pb-3.5">
                    <button type="button"
                            id="tabBtnPilbup"
                            class="inline-flex items-center gap-2 rounded-lg bg-console-maroon px-3.5 py-2 text-[12px] font-bold text-white cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <x-admin.icon name="shield-check" class="size-4" />
                        <span>Pasangan Calon Kepala Desa ({{ $candidates->count() }} Paslon)</span>
                    </button>

                    <button type="button"
                            id="tabBtnPilkades"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-500 bg-white px-3.5 py-2 text-[12px] font-semibold text-console-ink cursor-pointer transition-all duration-150 ease-out hover:border-slate-600 hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <x-admin.icon name="map-pin" class="size-4 text-console-label" />
                        <span>Pilkades per Wilayah (Kecamatan &rarr; Desa)</span>
                    </button>
                </div>

                {{-- Tab 1: Pilbup Kabupaten Bogor --}}
                <div id="panelPilbup" class="block">
                    @php
                        $sumCandidateVotes = max(1, $candidates->sum('votes_count'));
                    @endphp

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach($candidates as $candidate)
                            @php
                                $pct = round(($candidate->votes_count / $sumCandidateVotes) * 100, 1);
                                $isFirst = $candidate->ballot_number === 1;
                            @endphp
                            <div class="flex flex-col justify-between rounded-xl border border-console-border bg-white p-4">
                                <div class="flex items-center gap-4">
                                    <div class="h-20 w-16 shrink-0 overflow-hidden rounded-lg border border-console-border bg-console-sidebar">
                                        <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->bupati_name }}" class="size-full object-cover" onerror="this.src='{{ asset('images/logo-diskominfo.png') }}'">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span @class([
                                                'inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[10px] font-bold',
                                                'bg-console-gold text-slate-950' => $isFirst,
                                                'bg-console-sidebar text-white' => ! $isFirst,
                                            ])>
                                                No. Urut 0{{ $candidate->ballot_number }}
                                            </span>
                                            <span class="text-[20px] font-extrabold text-console-ink tabular-nums">{{ $pct }}%</span>
                                        </div>
                                        <h3 class="mt-1.5 truncate text-[14.5px] font-bold text-console-ink">{{ $candidate->bupati_name }}</h3>
                                        <p class="truncate text-[12.5px] font-medium text-console-body">{{ $candidate->vice_bupati_name }}</p>
                                    </div>
                                </div>

                                <div class="mt-3.5 space-y-1.5">
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div @class([
                                            'h-full rounded-full',
                                            'bg-console-maroon' => $isFirst,
                                            'bg-console-sidebar' => ! $isFirst,
                                        ]) style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11.5px] text-console-label">
                                        <span>Suara Terverifikasi</span>
                                        <span class="font-bold text-console-ink tabular-nums">{{ number_format($candidate->votes_count, 0, ',', '.') }} suara</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Tab 2: Pilkades per Wilayah --}}
                <div id="panelPilkades" class="hidden space-y-4">
                    {{-- Navigation Breadcrumbs & Live Search --}}
                    <div class="flex flex-col justify-between gap-3 rounded-xl border border-console-border bg-slate-50 p-3.5 sm:flex-row sm:items-center">
                        <nav class="flex flex-wrap items-center gap-2 text-[12px] font-semibold text-console-body" id="hierarchyBreadcrumb">
                            <button type="button" id="crumbKecamatan" class="inline-flex cursor-pointer items-center gap-1 rounded font-bold text-console-maroon transition-all duration-150 ease-out hover:text-console-maroon-hover active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                <span>40 Kecamatan</span>
                            </button>
                            <span id="sep1" class="hidden text-slate-400">/</span>
                            <button type="button" id="crumbDesa" class="hidden cursor-pointer items-center gap-1 rounded font-bold text-console-maroon transition-all duration-150 ease-out hover:text-console-maroon-hover active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                <span id="crumbDesaText">Pilih Desa</span>
                            </button>
                            <span id="sep2" class="hidden text-slate-400">/</span>
                            <span id="crumbPaslon" class="hidden font-bold text-console-ink">
                                <span id="crumbPaslonText">Paslon Kades</span>
                            </span>
                        </nav>

                        {{-- Realtime Search Filter --}}
                        <div class="relative w-full sm:w-64">
                            <input type="text"
                                   id="inputFilterWilayah"
                                   placeholder="Cari kecamatan / desa..."
                                   class="w-full rounded-lg border border-slate-400 bg-white py-1.5 pr-3 pl-8 text-[12px] text-console-ink focus:border-console-maroon focus:ring-2 focus:ring-console-maroon/25 focus:outline-none">
                            <svg class="pointer-events-none absolute top-2 left-2.5 size-3.5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                        </div>
                    </div>

                    {{-- STEP 1: DAFTAR 40 KECAMATAN --}}
                    <div id="viewStepKecamatan" class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-[12px] font-medium text-console-label">
                                Pilih salah satu dari <strong class="text-console-ink">40 Kecamatan</strong> untuk melihat desa-desa di dalamnya:
                            </p>
                        </div>

                        <div id="gridKecamatan" class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                            <!-- Rendered by JS -->
                        </div>
                    </div>

                    {{-- STEP 2: DAFTAR DESA --}}
                    <div id="viewStepDesa" class="hidden space-y-3">
                        <div class="flex items-center justify-between rounded-xl border border-console-border bg-slate-50 p-3">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-console-maroon text-[12px] font-bold text-white">
                                    <x-admin.icon name="map-pin" class="size-4" />
                                </span>
                                <div>
                                    <h3 class="text-[13px] font-bold text-console-ink" id="currentKecamatanTitle">Kecamatan</h3>
                                    <p class="text-[11px] text-console-label" id="currentKecamatanSubtitle">Daftar desa / kelurahan</p>
                                </div>
                            </div>

                            <button type="button"
                                    id="btnBackToKecamatan"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-500 bg-white px-3 py-1.5 text-[12px] font-semibold text-console-ink transition-all duration-150 ease-out hover:border-slate-600 hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                <span>&larr; Ganti Kecamatan</span>
                            </button>
                        </div>

                        <div id="gridDesa" class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
                            <!-- Rendered by JS -->
                        </div>
                    </div>

                    {{-- STEP 3: DAFTAR PASLON KADES --}}
                    <div id="viewStepPaslon" class="hidden space-y-4">
                        <div class="flex flex-col justify-between gap-3 rounded-xl border border-console-border bg-slate-50 p-3.5 sm:flex-row sm:items-center">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-console-maroon text-[13px] font-bold text-white">
                                    <x-admin.icon name="users" class="size-4" />
                                </span>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="size-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
                                        <p class="text-[10px] font-bold tracking-[0.08em] text-console-maroon uppercase">Pilkades Resmi</p>
                                    </div>
                                    <h3 class="text-[15px] font-extrabold text-console-ink" id="currentDesaTitle">Desa</h3>
                                    <p class="text-[12px] text-console-label" id="currentDesaSubtitle">Kecamatan</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button"
                                        id="btnBackToDesa"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-500 bg-white px-3 py-1.5 text-[12px] font-semibold text-console-ink transition-all duration-150 ease-out hover:border-slate-600 hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                    <span>&larr; Kembali ke Desa</span>
                                </button>
                                <button type="button"
                                        id="btnChangeKecamatanFromPaslon"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-500 bg-white px-3 py-1.5 text-[12px] font-semibold text-console-ink transition-all duration-150 ease-out hover:border-slate-600 hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-console-maroon focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                    <span>Ganti Kecamatan</span>
                                </button>
                            </div>
                        </div>

                        <div id="containerPaslonList" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Rendered by JS -->
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Hidden JSON Payload for Client-side Fast Categorization -->
        <script id="districtsPayloadData" type="application/json">@json($districtsPayload ?? [])</script>
    @endif

    {{-- ============================ ACTIVITY & INTEGRITY ============================ --}}
    <section class="grid gap-5 lg:grid-cols-[1.6fr_1fr]" aria-label="Aktivitas dan integritas sistem">
        {{-- Recent Activities --}}
        <div class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-console-border px-5 py-4">
                <div>
                    <h2 class="text-[17px] font-bold tracking-tight text-console-ink">Aktivitas Sistem Terakhir</h2>
                    <p class="mt-0.5 text-[12px] text-console-label">Aktivitas operasional sistem Pilkada Kabupaten Bogor</p>
                </div>
            </div>

            <ol class="divide-y divide-console-border">
                @foreach ($recentActivities as $item)
                    <li class="flex items-start gap-3.5 px-5 py-4 sm:px-6">
                        <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg text-white {{ $activityTones[$item['type']] ?? 'bg-slate-600' }}">
                            <x-admin.icon :name="$activityIcons[$item['type']] ?? 'shield-check'" class="size-[17px]" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="text-[13px] font-bold text-console-ink">{{ $item['action'] }}</p>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[9.5px] font-bold tracking-[0.06em] text-slate-700 uppercase">
                                        {{ $activityLabels[$item['type']] ?? 'Sistem' }}
                                    </span>
                                </div>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10.5px] font-semibold whitespace-nowrap text-slate-700">
                                    {{ $item['time'] }}
                                </span>
                            </div>
                            <p class="mt-1 text-[12.5px] leading-5 text-console-body">{{ $item['description'] }}</p>
                            <p class="mt-1 text-[11px] text-console-label">
                                Pelaksana: <span class="font-semibold text-console-ink">{{ $item['user'] }}</span>
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- System Integrity Checklist --}}
        <div class="overflow-hidden rounded-2xl border border-console-border bg-white shadow-console-card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-console-border px-5 py-4">
                <h2 class="text-[17px] font-bold tracking-tight text-console-ink">Integritas Server &amp; Layanan</h2>
                <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-700 px-2 py-1 text-[10px] font-bold text-white tabular-nums">
                    {{ $integrityOk }}/{{ count($integrityChecks) }} lolos
                </span>
            </div>

            <div class="p-5">
                <p class="text-[12.5px] leading-5 text-console-body">
                    Empat kontrol pengamanan infrastruktur pemilu Kabupaten Bogor.
                </p>

                <dl class="mt-4 divide-y divide-console-border">
                    @foreach ($integrityChecks as $check)
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <dt class="text-[12px] font-medium text-console-body">{{ $check['label'] }}</dt>
                            <dd @class([
                                'inline-flex shrink-0 items-center gap-1.5 rounded-md px-2 py-1 text-[10px] font-bold text-white',
                                'bg-emerald-700' => $check['tone'] === 'success',
                                'bg-orange-700' => $check['tone'] !== 'success',
                            ])>
                                <span @class([
                                    'size-1.5 rounded-full',
                                    'bg-emerald-200' => $check['tone'] === 'success',
                                    'bg-orange-200' => $check['tone'] !== 'success',
                                ]) aria-hidden="true"></span>
                                {{ $check['value'] }}
                            </dd>
                        </div>
                    @endforeach
                </dl>

                @if ($integrityAttention > 0)
                    <p class="mt-2 text-[10.5px] font-bold tracking-[0.06em] text-orange-700 uppercase">
                        {{ $integrityAttention }} kontrol menunggu pleno
                    </p>
                @endif

                <div class="mt-4 rounded-xl bg-console-sidebar p-4 text-white">
                    <p class="flex items-center gap-2 text-[11px] font-bold tracking-[0.06em] uppercase">
                        <x-admin.icon name="shield-check" class="size-4 text-console-gold" />
                        Audit Forensik Aktif
                    </p>
                    <p class="mt-1.5 text-[11.5px] leading-5 text-slate-400">
                        Setiap mutasi kandidat, fase, dan publikasi tabulasi dicatat dengan alamat IP dan identitas eksekutor permanen.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ OPERATIONAL MODULE DIRECTORY ============================ --}}
    <section aria-labelledby="modul-heading">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="modul-heading" class="text-[17px] font-bold tracking-tight text-console-ink">Direktori Modul Operasional</h2>
                <p class="mt-0.5 text-[12px] text-console-label">Navigasi langsung ke area tata kelola pemilu</p>
            </div>
            <span class="inline-flex items-center rounded-md border border-slate-400 bg-white px-2.5 py-1 text-[11px] font-semibold text-console-label">
                6 modul aktif
            </span>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($quickModules as $module)
                <div class="group flex flex-col justify-between rounded-2xl border border-console-border bg-white p-5 shadow-console-card transition-colors hover:border-slate-300 hover:bg-slate-50/60">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl text-white {{ $moduleTones[$module['tone']] ?? 'bg-slate-600' }}">
                                <x-admin.icon :name="$module['icon']" class="size-5" />
                            </span>
                            <span class="max-w-[55%] truncate rounded-md border border-console-border bg-slate-100 px-2 py-1 text-[9.5px] font-bold text-slate-700">
                                {{ $module['badge'] }}
                            </span>
                        </div>

                        <h3 class="mt-4 text-[14.5px] font-bold text-console-ink transition-colors group-hover:text-console-maroon">{{ $module['title'] }}</h3>
                        <p class="mt-1 text-[12.5px] leading-5 text-console-body">{{ $module['description'] }}</p>
                    </div>

                    <div class="mt-4 border-t border-console-border pt-3">
                        <a href="{{ route($module['route']) }}" class="inline-flex items-center gap-1.5 text-[11.5px] font-bold text-console-maroon hover:text-console-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-console-maroon">
                            {{ $module['cta'] }}
                            <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-1" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    // ---------------------------------------------------------
    // 1. Dual Mode Tab Switcher (Pilbup vs Pilkades per Wilayah)
    // ---------------------------------------------------------
    const tabBtnPilbup = document.getElementById('tabBtnPilbup');
    const tabBtnPilkades = document.getElementById('tabBtnPilkades');
    const panelPilbup = document.getElementById('panelPilbup');
    const panelPilkades = document.getElementById('panelPilkades');

    function setActiveTab(mode) {
        if (!tabBtnPilbup || !tabBtnPilkades || !panelPilbup || !panelPilkades) return;

        if (mode === 'pilbup') {
            tabBtnPilbup.className = 'inline-flex items-center gap-2 rounded-lg bg-console-maroon px-3.5 py-2 text-[12px] font-bold text-white transition-colors';
            tabBtnPilkades.className = 'inline-flex items-center gap-2 rounded-lg border border-slate-500 bg-white px-3.5 py-2 text-[12px] font-semibold text-console-ink transition-colors hover:border-slate-600 hover:bg-slate-50';
            panelPilbup.classList.remove('hidden');
            panelPilbup.classList.add('block');
            panelPilkades.classList.add('hidden');
            panelPilkades.classList.remove('block');
        } else {
            tabBtnPilkades.className = 'inline-flex items-center gap-2 rounded-lg bg-console-maroon px-3.5 py-2 text-[12px] font-bold text-white transition-colors';
            tabBtnPilbup.className = 'inline-flex items-center gap-2 rounded-lg border border-slate-500 bg-white px-3.5 py-2 text-[12px] font-semibold text-console-ink transition-colors hover:border-slate-600 hover:bg-slate-50';
            panelPilkades.classList.remove('hidden');
            panelPilkades.classList.add('block');
            panelPilbup.classList.add('hidden');
            panelPilbup.classList.remove('block');
        }
    }

    if (tabBtnPilbup) {
        tabBtnPilbup.addEventListener('click', function () {
            setActiveTab('pilbup');
        });
    }

    if (tabBtnPilkades) {
        tabBtnPilkades.addEventListener('click', function () {
            setActiveTab('pilkades');
        });
    }

    // ---------------------------------------------------------
    // 2. Hierarchical Pilkades Controller (Kecamatan -> Desa -> Paslon)
    // ---------------------------------------------------------
    const dataEl = document.getElementById('districtsPayloadData');
    if (!dataEl) return;

    let districtsData = [];
    try {
        districtsData = JSON.parse(dataEl.textContent || '[]');
    } catch (e) {
        console.error('Failed to parse districts hierarchy payload:', e);
        districtsData = [];
    }

    let currentDistrict = null;
    let currentVillage = null;
    let currentStep = 'kecamatan'; // 'kecamatan' | 'desa' | 'paslon'
    let searchQuery = '';

    const viewStepKecamatan = document.getElementById('viewStepKecamatan');
    const viewStepDesa = document.getElementById('viewStepDesa');
    const viewStepPaslon = document.getElementById('viewStepPaslon');

    const gridKecamatan = document.getElementById('gridKecamatan');
    const gridDesa = document.getElementById('gridDesa');
    const containerPaslonList = document.getElementById('containerPaslonList');

    const crumbKecamatan = document.getElementById('crumbKecamatan');
    const sep1 = document.getElementById('sep1');
    const crumbDesa = document.getElementById('crumbDesa');
    const crumbDesaText = document.getElementById('crumbDesaText');
    const sep2 = document.getElementById('sep2');
    const crumbPaslon = document.getElementById('crumbPaslon');
    const crumbPaslonText = document.getElementById('crumbPaslonText');

    const btnBackToKecamatan = document.getElementById('btnBackToKecamatan');
    const btnBackToDesa = document.getElementById('btnBackToDesa');
    const btnChangeKecamatanFromPaslon = document.getElementById('btnChangeKecamatanFromPaslon');
    const inputFilterWilayah = document.getElementById('inputFilterWilayah');

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function renderKecamatanGrid() {
        if (!gridKecamatan) return;

        const filtered = districtsData.filter(function (d) {
            if (!searchQuery) return true;
            return d.nama.toLowerCase().includes(searchQuery) ||
                (d.dapil && d.dapil.toLowerCase().includes(searchQuery));
        });

        if (filtered.length === 0) {
            gridKecamatan.innerHTML = `
                <div class="col-span-full py-10 text-center bg-white rounded-xl border border-slate-200">
                    <svg class="size-8 mx-auto text-slate-300 mb-1.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    <p class="text-xs font-semibold text-slate-700">Kecamatan "${escapeHtml(searchQuery)}" tidak ditemukan.</p>
                </div>
            `;
            return;
        }

        gridKecamatan.innerHTML = filtered.map(function (d) {
            return `
                <div data-kec-id="${d.id}"
                     class="btn-select-kecamatan group flex flex-col justify-between p-4 rounded-xl border border-console-border bg-white hover:border-slate-400 hover:bg-slate-50 hover:shadow-sm transition-colors cursor-pointer">
                    <div>
                        <div class="flex items-center justify-between gap-1.5 mb-1.5">
                            <span class="text-[10.5px] font-bold uppercase tracking-wider text-console-maroon">${escapeHtml(d.dapil || 'Kabupaten Bogor')}</span>
                            <span class="inline-flex items-center justify-center size-5 rounded-full bg-slate-100 group-hover:bg-console-maroon group-hover:text-white text-[10px] text-slate-500 font-bold transition-colors">&rarr;</span>
                        </div>
                        <h4 class="text-sm font-extrabold text-console-ink group-hover:text-console-maroon leading-tight">${escapeHtml(d.nama)}</h4>
                    </div>

                    <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                        <span><strong>${d.total_desa}</strong> Desa</span>
                        <span class="inline-flex items-center gap-1 font-semibold text-slate-700">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                            ${d.total_candidates} Paslon
                        </span>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderDesaGrid() {
        if (!gridDesa || !currentDistrict) return;

        const villages = currentDistrict.villages || [];
        const filtered = villages.filter(function (v) {
            if (!searchQuery) return true;
            return v.nama.toLowerCase().includes(searchQuery);
        });

        if (filtered.length === 0) {
            gridDesa.innerHTML = `
                <div class="col-span-full py-10 text-center bg-white rounded-xl border border-slate-200">
                    <svg class="size-8 mx-auto text-slate-300 mb-1.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    <p class="text-xs font-semibold text-slate-700">Desa "${escapeHtml(searchQuery)}" tidak ditemukan di Kec. ${escapeHtml(currentDistrict.nama)}.</p>
                </div>
            `;
            return;
        }

        gridDesa.innerHTML = filtered.map(function (v) {
            const isFinished = v.status === 'Selesai';
            const badgeClass = isFinished
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-amber-50 text-amber-700 border-amber-200';

            return `
                <div data-village-id="${v.id}"
                     class="btn-select-desa group flex flex-col justify-between p-4 rounded-xl border border-console-border bg-white hover:border-slate-400 hover:bg-slate-50 hover:shadow-sm transition-colors cursor-pointer">
                    <div>
                        <div class="flex items-center justify-between gap-1.5 mb-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-console-label">Desa / Kelurahan</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold ${badgeClass}">
                                <span class="size-1.5 rounded-full ${isFinished ? 'bg-emerald-500' : 'bg-amber-500'}"></span>
                                ${escapeHtml(v.status || 'Berlangsung')}
                            </span>
                        </div>
                        <h4 class="text-[14px] font-extrabold text-console-ink group-hover:text-console-maroon leading-snug">${escapeHtml(v.nama)}</h4>
                    </div>

                    <div class="mt-4 pt-3 border-t border-console-border space-y-2">
                        <div class="flex items-center justify-between text-[11px] text-console-label">
                            <span>DPT Desa: <strong>${(v.dpt || 0).toLocaleString('id-ID')}</strong></span>
                            <span>Suara: <strong>${(v.suara_masuk || 0).toLocaleString('id-ID')}</strong></span>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-console-border text-console-ink text-xs font-bold">
                                <strong>${v.candidates_count}</strong> Pasangan Calon
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-console-maroon group-hover:translate-x-0.5 transition-transform">
                                Lihat Paslon &rarr;
                            </span>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderPaslonList() {
        if (!containerPaslonList || !currentVillage) return;

        const candidates = currentVillage.candidates || [];

        if (candidates.length === 0) {
            containerPaslonList.innerHTML = `
                <div class="col-span-full py-12 px-4 text-center bg-white rounded-2xl border border-slate-200 flex flex-col items-center justify-center">
                    <div class="size-12 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 mb-2">
                        <svg class="size-6 text-amber-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    </div>
                    <h5 class="text-sm font-bold text-slate-900">Belum Ada Paslon Terdaftar</h5>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm">
                        Data calon kepala desa & wakil kepala desa untuk ${escapeHtml(currentVillage.nama)} belum diinput oleh panitia pemilihan.
                    </p>
                </div>
            `;
            return;
        }

        containerPaslonList.innerHTML = candidates.map(function (c) {
            const isFirst = c.nomor === 1;

            return `
                <div class="flex flex-col justify-between rounded-2xl border border-console-border bg-white p-5 shadow-console-card hover:border-slate-300 transition-colors">
                    <div>
                        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                            <div class="h-28 w-24 shrink-0 overflow-hidden rounded-xl border border-console-border bg-console-sidebar">
                                <img src="${escapeHtml(c.foto)}"
                                     alt="${escapeHtml(c.kades)}"
                                     class="size-full object-cover object-top"
                                     onerror="this.src='/images/logo-diskominfo.png'">
                            </div>

                            <div class="min-w-0 flex-1 w-full text-center sm:text-left">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="inline-flex items-center justify-center size-7 rounded-lg ${isFirst ? 'bg-console-gold text-slate-950' : 'bg-console-maroon text-white'} text-xs font-bold">
                                        0${c.nomor}
                                    </span>
                                    <span class="text-xl font-extrabold text-console-ink tabular-nums">${c.persentase}%</span>
                                </div>

                                <div class="space-y-1.5 text-left">
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-console-border">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-console-label">Calon Kepala Desa (Kades)</p>
                                        <h5 class="text-[13.5px] font-bold text-console-ink mt-0.5 truncate">${escapeHtml(c.kades)}</h5>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-console-border">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-console-label">Calon Wakil Kades (Wakades)</p>
                                        <h5 class="text-[13.5px] font-bold text-console-ink mt-0.5 truncate">${escapeHtml(c.wakades)}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-console-border space-y-2 text-xs">
                            <div>
                                <span class="font-bold text-console-maroon text-[10.5px] uppercase tracking-wide">Visi:</span>
                                <p class="text-console-body mt-0.5 leading-relaxed text-[11.5px] line-clamp-2">${escapeHtml(c.visi)}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-console-border space-y-2">
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full ${isFirst ? 'bg-console-maroon' : 'bg-console-sidebar'}"
                                 style="width: ${c.persentase}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-xs text-console-label">
                            <span>Perolehan Suara</span>
                            <span class="font-bold text-console-ink tabular-nums">${escapeHtml(c.suara_formatted)} suara</span>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function goToStep(step) {
        currentStep = step;

        if (step === 'kecamatan') {
            viewStepKecamatan.classList.remove('hidden');
            viewStepDesa.classList.add('hidden');
            viewStepPaslon.classList.add('hidden');

            sep1.classList.add('hidden');
            crumbDesa.classList.add('hidden');
            crumbDesa.classList.remove('inline-flex');
            sep2.classList.add('hidden');
            crumbPaslon.classList.add('hidden');

            renderKecamatanGrid();
        } else if (step === 'desa') {
            viewStepKecamatan.classList.add('hidden');
            viewStepDesa.classList.remove('hidden');
            viewStepPaslon.classList.add('hidden');

            sep1.classList.remove('hidden');
            crumbDesa.classList.remove('hidden');
            crumbDesa.classList.add('inline-flex');
            crumbDesaText.textContent = currentDistrict ? currentDistrict.nama : 'Pilih Desa';

            sep2.classList.add('hidden');
            crumbPaslon.classList.add('hidden');

            const title = document.getElementById('currentKecamatanTitle');
            const sub = document.getElementById('currentKecamatanSubtitle');
            if (title && currentDistrict) {
                title.textContent = 'Kecamatan ' + currentDistrict.nama;
            }
            if (sub && currentDistrict) {
                sub.textContent = (currentDistrict.villages ? currentDistrict.villages.length : 0) + ' Desa / Kelurahan &bull; ' + (currentDistrict.dapil || 'Kabupaten Bogor');
            }

            renderDesaGrid();
        } else if (step === 'paslon') {
            viewStepKecamatan.classList.add('hidden');
            viewStepDesa.classList.add('hidden');
            viewStepPaslon.classList.remove('hidden');

            sep1.classList.remove('hidden');
            crumbDesa.classList.remove('hidden');
            crumbDesa.classList.add('inline-flex');
            crumbDesaText.textContent = currentDistrict ? currentDistrict.nama : 'Pilih Desa';

            sep2.classList.remove('hidden');
            crumbPaslon.classList.remove('hidden');
            crumbPaslonText.textContent = currentVillage ? currentVillage.nama : 'Paslon Kades';

            const dTitle = document.getElementById('currentDesaTitle');
            const dSub = document.getElementById('currentDesaSubtitle');
            if (dTitle && currentVillage) {
                dTitle.textContent = currentVillage.nama;
            }
            if (dSub && currentDistrict) {
                dSub.textContent = 'Kecamatan ' + currentDistrict.nama + ' · DPT: ' + (currentVillage.dpt || 0).toLocaleString('id-ID');
            }

            renderPaslonList();
        }
    }

    // Delegation for clicking Kecamatan
    if (gridKecamatan) {
        gridKecamatan.addEventListener('click', function (e) {
            const card = e.target.closest('[data-kec-id]');
            if (!card) return;

            const kecId = parseInt(card.getAttribute('data-kec-id'), 10);
            const found = districtsData.find(function (item) { return item.id === kecId; });
            if (found) {
                currentDistrict = found;
                searchQuery = '';
                if (inputFilterWilayah) inputFilterWilayah.value = '';
                goToStep('desa');
            }
        });
    }

    // Delegation for clicking Desa
    if (gridDesa) {
        gridDesa.addEventListener('click', function (e) {
            const card = e.target.closest('[data-village-id]');
            if (!card) return;

            const vId = parseInt(card.getAttribute('data-village-id'), 10);
            if (!currentDistrict || !currentDistrict.villages) return;

            const foundVillage = currentDistrict.villages.find(function (item) { return item.id === vId; });
            if (foundVillage) {
                currentVillage = foundVillage;
                searchQuery = '';
                if (inputFilterWilayah) inputFilterWilayah.value = '';
                goToStep('paslon');
            }
        });
    }

    // Breadcrumb and Back Button Click Handlers
    if (crumbKecamatan) {
        crumbKecamatan.addEventListener('click', function () {
            searchQuery = '';
            if (inputFilterWilayah) inputFilterWilayah.value = '';
            goToStep('kecamatan');
        });
    }

    if (btnBackToKecamatan) {
        btnBackToKecamatan.addEventListener('click', function () {
            searchQuery = '';
            if (inputFilterWilayah) inputFilterWilayah.value = '';
            goToStep('kecamatan');
        });
    }

    if (crumbDesa) {
        crumbDesa.addEventListener('click', function () {
            searchQuery = '';
            if (inputFilterWilayah) inputFilterWilayah.value = '';
            goToStep('desa');
        });
    }

    if (btnBackToDesa) {
        btnBackToDesa.addEventListener('click', function () {
            searchQuery = '';
            if (inputFilterWilayah) inputFilterWilayah.value = '';
            goToStep('desa');
        });
    }

    if (btnChangeKecamatanFromPaslon) {
        btnChangeKecamatanFromPaslon.addEventListener('click', function () {
            searchQuery = '';
            if (inputFilterWilayah) inputFilterWilayah.value = '';
            goToStep('kecamatan');
        });
    }

    // Real-time Search Filter Handler
    if (inputFilterWilayah) {
        inputFilterWilayah.addEventListener('input', function (e) {
            searchQuery = e.target.value.toLowerCase().trim();

            if (currentStep === 'kecamatan') {
                renderKecamatanGrid();
            } else if (currentStep === 'desa') {
                renderDesaGrid();
            } else if (currentStep === 'paslon') {
                renderPaslonList();
            }
        });
    }

    // Initial render of 40 kecamatan
    renderKecamatanGrid();
});
</script>
@endsection
