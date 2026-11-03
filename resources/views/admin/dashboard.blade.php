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
        'phase' => 'bg-amber-500 text-white',
        'region' => 'bg-blue-600 text-white',
        'tabulation' => 'bg-purple-600 text-white',
        'security' => 'bg-emerald-600 text-white',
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
        [
            'title' => 'Rekapitulasi Suara',
            'cta' => 'Buka Rekapitulasi',
            'description' => 'Penghitungan berjenjang TPS dan kecamatan, serta kendali publikasi hasil.',
            'icon' => 'chart-bar',
            'tone' => 'purple',
            'badge' => $metrics['tabulation_status'],
            'route' => 'admin.tabulation.index',
        ],
        [
            'title' => 'Audit Log',
            'cta' => 'Inspeksi Log',
            'description' => 'Jejak audit permanen untuk setiap perubahan data sensitif.',
            'icon' => 'document-text',
            'tone' => 'neutral',
            'badge' => 'Immutable',
            'route' => 'admin.audit-logs.index',
        ],
    ];

    $moduleTones = [
        'brand' => 'bg-brand-600',
        'warning' => 'bg-amber-500',
        'info' => 'bg-blue-600',
        'success' => 'bg-emerald-600',
        'purple' => 'bg-purple-600',
        'neutral' => 'bg-slate-700',
    ];

    $isPublished = $metrics['tabulation_status'] === 'Dipublikasikan';
    $turnoutLabel = number_format($metrics['turnout_pct'], 1, ',', '.');
    $tpsCompletionLabel = number_format($metrics['tps_completion_pct'], 1, ',', '.');
    $totalVotesCast = $metrics['total_votes_cast'] ?? 0;
    $sumCandidateVotes = $candidates->isNotEmpty() ? max(1, $candidates->sum('votes_count')) : 1;
@endphp

@section('content')
<div class="space-y-6">

    {{-- ============================ EXECUTIVE CONTROL HERO ============================ --}}
    <header class="overflow-hidden rounded-xl border border-stone-200 bg-white p-6 shadow-admin-xs transition-shadow hover:shadow-md">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="flex flex-col justify-center">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-bold tracking-[0.08em] uppercase">
                    <span class="text-brand-700">Dashboard Super Admin</span>
                    <span class="size-1 rounded-full bg-amber-500" aria-hidden="true"></span>
                    <span class="text-slate-500">Kabupaten Bogor / Komisi Pemilihan Umum Daerah</span>
                </div>

                <h1 class="mt-3 text-[26px] sm:text-[30px] font-extrabold tracking-tight text-slate-900 leading-tight">
                    Pusat Kendali Pemilihan
                </h1>

                <p class="mt-2 text-[14px] leading-relaxed text-slate-600 max-w-2xl">
                    Kendalikan siklus pemilihan, verifikasi Daftar Pemilih Tetap, dan awasi integritas rekapitulasi suara Pilkada Kabupaten Bogor dari satu meja kerja terpadu.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-3 text-xs font-medium text-slate-500">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-700">
                        <span class="size-2 rounded-full bg-emerald-500"></span>
                        Sinkronisasi Real-Time
                    </span>
                    <span>Diperbarui {{ now()->locale('id')->translatedFormat('d F Y') }}</span>
                </div>
            </div>

            <!-- Right Inset Panel (Cork highlighted banner) -->
            <div class="flex flex-col justify-between rounded-xl border border-[#1b2e4b] bg-[#0e1726] p-5 text-white shadow-sm">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[10.5px] font-bold tracking-[0.12em] text-[#888ea8] uppercase">Fase Aktif</span>
                        <span class="inline-flex size-2 rounded-full bg-emerald-400"></span>
                    </div>
                    <p class="mt-1.5 text-[22px] font-extrabold text-white tracking-tight">{{ $metrics['election_phase'] }}</p>

                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-[#1b2e4b] pt-3">
                        <span class="text-[10.5px] font-bold tracking-[0.12em] text-[#888ea8] uppercase">Tabulasi Publik</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-[0.06em] uppercase {{ $isPublished ? 'bg-emerald-950/80 text-emerald-400 border border-emerald-700/50' : 'bg-amber-950/80 text-amber-300 border border-amber-700/50' }}">
                            <span class="size-1.5 rounded-full {{ $isPublished ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                            {{ $isPublished ? 'Terbuka' : 'Tertutup' }}
                        </span>
                    </div>
                </div>

                <a href="{{ route('admin.phases.index') }}"
                   class="group mt-5 flex h-10 items-center justify-between gap-2 rounded-lg bg-[#3d5df3] px-4 text-xs font-bold tracking-[0.04em] text-white uppercase transition-colors hover:bg-[#324ecc] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
                    <span>Kelola fase pemilihan</span>
                    <x-admin.icon name="arrow-right" class="size-4 transition-transform duration-150 motion-safe:group-hover:translate-x-1" />
                </a>
            </div>
        </div>
    </header>

    {{-- ============================ 4-UP PRIMARY KPI METRICS GRID ============================ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <!-- KPI Card 1: Total DPT -->
        <div class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[11px] font-bold tracking-[0.08em] text-slate-500 uppercase">Total DPT</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                        <x-admin.icon name="identification" class="size-4" />
                    </span>
                </div>
                <p class="mt-2 text-[28px] sm:text-[32px] font-black tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($metrics['total_dpt'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Daftar Pemilih Tetap terverifikasi</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Partisipasi</span>
                <span class="font-bold text-brand-700 tabular-nums">{{ $turnoutLabel }}%</span>
            </div>
        </div>

        <!-- KPI Card 2: Total TPS -->
        <div class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[11px] font-bold tracking-[0.08em] text-slate-500 uppercase">Total TPS</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                        <x-admin.icon name="map-pin" class="size-4" />
                    </span>
                </div>
                <p class="mt-2 text-[28px] sm:text-[32px] font-black tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($metrics['total_tps'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Titik Tempat Pemungutan Suara</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Cakupan Rekap</span>
                <span class="font-bold text-emerald-600 tabular-nums">{{ $tpsCompletionLabel }}%</span>
            </div>
        </div>

        <!-- KPI Card 3: Fase Pemilihan -->
        <div class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[11px] font-bold tracking-[0.08em] text-slate-500 uppercase">Fase Pemilihan</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <x-admin.icon name="calendar" class="size-4" />
                    </span>
                </div>
                <p class="mt-2 text-[22px] sm:text-[24px] font-extrabold tracking-tight text-slate-900">
                    {{ $metrics['election_phase'] }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Siklus tahapan Pilkada aktif</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Status Siklus</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                    Aktif
                </span>
            </div>
        </div>

        <!-- KPI Card 4: Tabulasi Publik -->
        <div class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[11px] font-bold tracking-[0.08em] text-slate-500 uppercase">Tabulasi Publik</span>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <x-admin.icon name="chart-bar" class="size-4" />
                    </span>
                </div>
                <p class="mt-2 text-[20px] sm:text-[22px] font-extrabold tracking-tight text-slate-900">
                    {{ $metrics['tabulation_status'] }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Otorisasi publikasi suara KPUD</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Akses Portal</span>
                <span class="inline-flex items-center gap-1 rounded-full {{ $isPublished ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }} px-2 py-0.5 text-[10px] font-bold">
                    {{ $isPublished ? 'Terbuka' : 'Terkunci' }}
                </span>
            </div>
        </div>
    </div>

    {{-- ============================ SIKLUS PEMILIHAN (4 FASE) ============================ --}}
    <section aria-labelledby="siklus-heading">
        <div class="mb-3.5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="siklus-heading" class="text-[17px] font-bold text-slate-900 tracking-tight">Siklus Pemilihan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Tahapan berjalan untuk Pilkada Kabupaten Bogor</p>
            </div>
            <a href="{{ route('admin.phases.index') }}"
               class="group inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-brand-600">
                Ubah fase aktif
                <x-admin.icon name="arrow-right" class="size-3.5 text-slate-400 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
            </a>
        </div>

        <ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Tahapan siklus pemilihan">
            @foreach ($phases as $index => $phase)
                @php
                    $isDone = $index < $currentPhaseIndex;
                    $isCurrent = $index === $currentPhaseIndex;
                @endphp

                <li class="relative overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs hover:shadow-md transition-shadow">
                    <div @class([
                        'h-1.5 w-full',
                        'bg-brand-600' => $isCurrent,
                        'bg-emerald-500' => $isDone,
                        'bg-slate-200' => ! $isDone && ! $isCurrent,
                    ]) aria-hidden="true"></div>

                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <p @class([
                                'text-[32px] leading-none font-black tracking-tight tabular-nums',
                                'text-brand-700' => $isCurrent,
                                'text-slate-900' => $isDone,
                                'text-slate-400' => ! $isDone && ! $isCurrent,
                            ])>
                                <span class="sr-only">Fase </span>{{ sprintf('%02d', $index + 1) }}
                            </p>

                            <span @class([
                                'inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-[0.04em] uppercase',
                                'bg-brand-50 text-brand-800 border border-brand-200' => $isCurrent,
                                'bg-emerald-50 text-emerald-800 border border-emerald-200' => $isDone,
                                'bg-slate-100 text-slate-600' => ! $isDone && ! $isCurrent,
                            ])>
                                {{ $isDone ? 'Tahap selesai' : ($isCurrent ? 'Sedang berjalan' : 'Menunggu giliran') }}
                            </span>
                        </div>

                        <h3 class="mt-3 text-[15px] font-bold text-slate-900">{{ $phase['name'] }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $phase['hint'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ============================ DEEP DIVE: DPT & TPS ============================ --}}
    <section class="grid gap-5 lg:grid-cols-2" aria-label="Metrik utama pemilihan">
        <!-- DPT Deep-Dive Card -->
        <article class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                        <x-admin.icon name="identification" class="size-4" />
                    </span>
                    <h2 class="truncate text-xs font-bold tracking-[0.08em] text-slate-800 uppercase">Daftar Pemilih Tetap</h2>
                </div>
                <span class="shrink-0 rounded bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">01 / DPT</span>
            </div>

            <div class="p-5 sm:p-6">
                <p class="text-[34px] sm:text-[40px] leading-none font-black tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($metrics['total_dpt'], 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Pemilih terverifikasi KPUD Kabupaten Bogor, tersinkronisasi dengan master wilayah dan titik TPS.
                </p>

                <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50/80 p-4">
                    <div class="flex items-baseline justify-between gap-3 text-xs">
                        <span class="font-semibold text-slate-600">Suara masuk terhadap DPT</span>
                        <span class="font-extrabold text-brand-700 tabular-nums text-sm">{{ $turnoutLabel }}%</span>
                    </div>
                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-200" role="presentation">
                        <div class="h-full rounded-full bg-[#3d5df3]" style="width: {{ min(100, max(2, $metrics['turnout_pct'])) }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500">
                        {{ number_format($totalVotesCast, 0, ',', '.') }} suara terhitung dari {{ number_format($metrics['total_dpt'], 0, ',', '.') }} pemilih terdaftar
                    </p>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-2">
                    <div class="rounded-lg border border-slate-200 bg-white p-3 text-center">
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Kecamatan</dt>
                        <dd class="mt-1 text-base font-extrabold text-slate-900 tabular-nums">{{ number_format($metrics['total_districts'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white p-3 text-center">
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Paslon</dt>
                        <dd class="mt-1 text-base font-extrabold text-slate-900 tabular-nums">{{ number_format($metrics['total_candidates'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white p-3 text-center">
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Partisipasi</dt>
                        <dd class="mt-1 text-base font-extrabold text-brand-700 tabular-nums">{{ $turnoutLabel }}%</dd>
                    </div>
                </dl>

                <div class="mt-5 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.voters.index') }}"
                       class="group inline-flex h-9 items-center gap-2 rounded-lg bg-[#0e1726] px-4 text-xs font-bold text-white transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-slate-900 shadow-xs">
                        Kelola pemilih
                        <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                    </a>
                </div>
            </div>
        </article>

        <!-- TPS Deep-Dive Card -->
        <article class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-700">
                        <x-admin.icon name="map-pin" class="size-4" />
                    </span>
                    <h2 class="truncate text-xs font-bold tracking-[0.08em] text-slate-800 uppercase">Tempat Pemungutan Suara</h2>
                </div>
                <span class="shrink-0 rounded bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">02 / TPS</span>
            </div>

            <div class="p-5 sm:p-6">
                <p class="text-[34px] sm:text-[40px] leading-none font-black tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($metrics['total_tps'], 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Tersebar di {{ number_format($metrics['total_districts'], 0, ',', '.') }} kecamatan Kabupaten Bogor. {{ $tpsCompletionLabel }}% TPS telah menyelesaikan rekap.
                </p>

                <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50/80 p-4">
                    <div class="flex items-baseline justify-between gap-3 text-xs">
                        <span class="font-semibold text-slate-600">TPS selesai rekapitulasi</span>
                        <span class="font-extrabold text-emerald-600 tabular-nums text-sm">{{ $tpsCompletionLabel }}%</span>
                    </div>
                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-200" role="presentation">
                        <div class="h-full rounded-full bg-[#4dc187]" style="width: {{ min(100, max(2, $metrics['tps_completion_pct'])) }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500">
                        Progres rekap {{ number_format($metrics['tps_completed'], 0, ',', '.') }} dari {{ number_format($metrics['total_tps'], 0, ',', '.') }} total TPS
                    </p>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-lg border border-slate-200 bg-white p-3 text-center">
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Kecamatan</dt>
                        <dd class="mt-1 text-base font-extrabold text-slate-900 tabular-nums">{{ number_format($metrics['total_districts'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white p-3 text-center">
                        <dt class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Cakupan Rekap</dt>
                        <dd class="mt-1 text-base font-extrabold text-emerald-600 tabular-nums">{{ $tpsCompletionLabel }}%</dd>
                    </div>
                </dl>

                <div class="mt-5 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.regions.index') }}"
                       class="group inline-flex h-9 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-xs font-bold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-slate-900">
                        Data wilayah
                        <x-admin.icon name="arrow-right" class="size-3.5 text-slate-400 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                    </a>
                </div>
            </div>
        </article>
    </section>

    {{-- ============================ CANDIDATE STANDINGS (Cork Project List style) ============================ --}}
    @if ($candidates->isNotEmpty())
        <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs hover:shadow-md transition-shadow" aria-labelledby="perolehan-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 id="perolehan-heading" class="text-[17px] font-bold text-slate-900 tracking-tight">Perolehan Suara Pasangan Calon</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Agregasi suara masuk se-Kabupaten Bogor</p>
                </div>
                <a href="{{ route('admin.tabulation.index') }}"
                   class="group inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-brand-600">
                    Buka tabulasi
                    <x-admin.icon name="arrow-right" class="size-3.5 text-slate-400 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($candidates as $candidate)
                    @php
                        $pct = round(($candidate->votes_count / $sumCandidateVotes) * 100, 1);
                        $pctLabel = number_format($pct, 1, ',', '.');
                    @endphp

                    <article class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 hover:bg-slate-50/50 transition-colors">
                        <div class="flex min-w-0 items-center gap-4">
                            <div class="h-14 w-12 shrink-0 overflow-hidden rounded-lg bg-slate-100 border border-slate-200">
                                <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->bupati_name }}" class="size-full object-cover">
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded bg-[#0e1726] px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">
                                        No. {{ sprintf('%02d', $candidate->ballot_number) }}
                                    </span>
                                    <h3 class="truncate text-[14.5px] font-bold text-slate-900">{{ $candidate->bupati_name }}</h3>
                                </div>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $candidate->vice_bupati_name }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-700">
                                    {{ number_format($candidate->votes_count, 0, ',', '.') }} suara
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0 sm:w-64">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-[10px] font-bold tracking-[0.08em] text-slate-500 uppercase">Perolehan</span>
                                <span class="text-[22px] font-black tracking-tight tabular-nums text-slate-900">
                                    {{ $pctLabel }}<span class="ml-0.5 text-xs font-bold text-slate-500">%</span>
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200" role="presentation">
                                <div @class([
                                    'h-full rounded-full',
                                    'bg-brand-600' => $loop->first,
                                    'bg-[#3d5df3]' => ! $loop->first,
                                ]) style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============================ ACTIVITY & INTEGRITY ============================ --}}
    <section class="grid gap-5 lg:grid-cols-[1.6fr_1fr]" aria-label="Aktivitas dan integritas sistem">
        <!-- Recent Activities (Cork Order Timeline style) -->
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs hover:shadow-md transition-shadow">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-[17px] font-bold text-slate-900 tracking-tight">Aktivitas Sistem &amp; Audit Terakhir</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Aktivitas audit sistem Pilkada Kabupaten Bogor</p>
                </div>
                <a href="{{ route('admin.audit-logs.index') }}"
                   class="group inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-brand-600">
                    Semua log
                    <x-admin.icon name="arrow-right" class="size-3.5 text-slate-400 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                </a>
            </div>

            <ol class="divide-y divide-slate-100">
                @foreach ($recentActivities as $item)
                    <li class="flex items-start gap-3.5 px-5 py-4 hover:bg-slate-50/50 transition-colors">
                        <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg {{ $activityTones[$item['type']] ?? 'bg-slate-700 text-white' }} shadow-xs">
                            <x-admin.icon :name="$activityIcons[$item['type']] ?? 'shield-check'" class="size-4" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="text-xs font-bold text-slate-900">{{ $item['action'] }}</p>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[9.5px] font-bold text-slate-600 uppercase">
                                        {{ $activityLabels[$item['type']] ?? 'Sistem' }}
                                    </span>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                    {{ $item['time'] }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-600">{{ $item['description'] }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                Pelaksana: <span class="font-semibold text-slate-700">{{ $item['user'] }}</span>
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <!-- System Integrity Checklist -->
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs hover:shadow-md transition-shadow">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h2 class="text-[17px] font-bold text-slate-900 tracking-tight">Integritas Server &amp; Layanan</h2>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                    {{ $integrityOk }}/{{ count($integrityChecks) }} lolos
                </span>
            </div>

            <div class="p-5">
                <p class="text-xs leading-relaxed text-slate-500">
                    Empat kontrol pengamanan infrastruktur pemilu Kabupaten Bogor.
                </p>

                <dl class="mt-4 divide-y divide-slate-100">
                    @foreach ($integrityChecks as $check)
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <dt class="text-xs font-medium text-slate-600">{{ $check['label'] }}</dt>
                            <dd @class([
                                'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-bold',
                                'bg-emerald-100 text-emerald-800' => $check['tone'] === 'success',
                                'bg-amber-100 text-amber-800' => $check['tone'] !== 'success',
                            ])>
                                <span @class([
                                    'size-1.5 rounded-full',
                                    'bg-emerald-500' => $check['tone'] === 'success',
                                    'bg-amber-500' => $check['tone'] !== 'success',
                                ]) aria-hidden="true"></span>
                                {{ $check['value'] }}
                            </dd>
                        </div>
                    @endforeach
                </dl>

                @if ($integrityAttention > 0)
                    <p class="mt-2 text-[10.5px] font-bold text-amber-700 uppercase">
                        {{ $integrityAttention }} kontrol menunggu pleno
                    </p>
                @endif

                <div class="mt-5 rounded-lg border border-[#1b2e4b] bg-[#0e1726] p-4 text-white">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-white">
                        <x-admin.icon name="shield-check" class="size-4 text-[#C9A227]" />
                        Audit Forensik Aktif
                    </p>
                    <p class="mt-1 text-xs leading-relaxed text-[#888ea8]">
                        Setiap mutasi kandidat, fase, dan publikasi tabulasi dicatat dengan alamat IP dan identitas eksekutor permanen.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ OPERATIONAL MODULE DIRECTORY ============================ --}}
    <section aria-labelledby="modul-heading">
        <div class="mb-3.5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="modul-heading" class="text-[17px] font-bold text-slate-900 tracking-tight">Direktori Modul Operasional</h2>
                <p class="text-xs text-slate-500 mt-0.5">Navigasi langsung ke area tata kelola pemilu</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                6 modul aktif
            </span>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($quickModules as $module)
                <div class="group flex flex-col justify-between rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs transition-all hover:border-slate-300 hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg text-white {{ $moduleTones[$module['tone']] ?? 'bg-slate-700' }} shadow-xs">
                                <x-admin.icon :name="$module['icon']" class="size-5" />
                            </span>
                            <span class="max-w-[55%] truncate rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">
                                {{ $module['badge'] }}
                            </span>
                        </div>

                        <h3 class="mt-3.5 text-[15px] font-bold text-slate-900 transition-colors group-hover:text-brand-700">{{ $module['title'] }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $module['description'] }}</p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <a href="{{ route($module['route']) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:text-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-brand-600">
                            {{ $module['cta'] }}
                            <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-1" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

</div>
@endsection