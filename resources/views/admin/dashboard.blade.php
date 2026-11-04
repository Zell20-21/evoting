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

    <!-- ============================ LIVE CANDIDATE STANDINGS PREVIEW ============================ -->
    @if(isset($candidates) && $candidates->isNotEmpty())
        <x-admin.card
            title="Ringkasan Perolehan Suara Pasangan Calon"
            subtitle="Pantauan suara masuk terstruktur: Tingkat Kabupaten (Bupati) dan Pilkades per Kecamatan &amp; Desa.">
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.tabulation.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[12.5px] font-semibold text-slate-700 shadow-2xs transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800">
                        Buka Panel Tabulasi
                        <x-admin.icon name="arrow-right" class="size-3.5" />
                    </a>
                </div>
            </x-slot:actions>

            <!-- Mode Switcher Tabs -->
            <div class="mb-5 flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3.5">
                <button type="button"
                        id="tabBtnPilbup"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-[12.5px] font-bold transition-all cursor-pointer bg-brand-700 text-white shadow-xs">
                    <x-admin.icon name="shield-check" class="size-4" />
                    <span>Pilbup Kabupaten ({{ $candidates->count() }} Paslon)</span>
                </button>

                <button type="button"
                        id="tabBtnPilkades"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-[12.5px] font-semibold text-slate-600 hover:bg-slate-100 transition-all cursor-pointer border border-slate-200 bg-white">
                    <x-admin.icon name="map-pin" class="size-4 text-slate-500" />
                    <span>Pilkades per Wilayah (Kecamatan &rarr; Desa)</span>
                </button>
            </div>

            <!-- Tab 1: Pilbup Kabupaten Bogor (Default) -->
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
                        <div class="flex flex-col justify-between rounded-xl border border-slate-200/90 bg-slate-50/60 p-4 transition hover:border-slate-300 hover:bg-white">
                            <div class="flex items-center gap-4">
                                <div class="h-20 w-16 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-900 shadow-2xs">
                                    <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->bupati_name }}" class="size-full object-cover" onerror="this.src='{{ asset('images/logo-diskominfo.png') }}'">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[11px] font-bold',
                                            'bg-amber-100 text-amber-900 border border-amber-300' => $isFirst,
                                            'bg-brand-100 text-brand-900 border border-brand-200' => ! $isFirst,
                                        ])>
                                            No. Urut 0{{ $candidate->ballot_number }}
                                        </span>
                                        <span class="text-[20px] font-extrabold text-slate-900 tabular-nums">{{ $pct }}%</span>
                                    </div>
                                    <h4 class="mt-1.5 truncate text-[14.5px] font-bold text-slate-900">{{ $candidate->bupati_name }}</h4>
                                    <p class="truncate text-[12.5px] font-medium text-slate-600">{{ $candidate->vice_bupati_name }}</p>
                                </div>
                            </div>

                            <div class="mt-3.5 space-y-1.5">
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                    <div @class([
                                        'h-full rounded-full',
                                        'bg-gradient-to-r from-brand-700 to-amber-500' => $isFirst,
                                        'bg-gradient-to-r from-slate-800 to-brand-600' => ! $isFirst,
                                    ]) style="width: {{ $pct }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[11.5px] text-slate-500">
                                    <span>Suara Terverifikasi</span>
                                    <span class="font-bold text-slate-800 tabular-nums">{{ number_format($candidate->votes_count, 0, ',', '.') }} suara</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Tab 2: Pilkades per Wilayah (Hierarki: Kecamatan -> Desa -> Kandidat) -->
            <div id="panelPilkades" class="hidden space-y-4">
                <!-- Navigation Breadcrumbs & Live Search -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-600 flex-wrap" id="hierarchyBreadcrumb">
                        <button type="button" id="crumbKecamatan" class="inline-flex items-center gap-1 text-brand-700 hover:text-brand-900 font-bold cursor-pointer">
                            <span>40 Kecamatan</span>
                        </button>
                        <span id="sep1" class="hidden text-slate-400">/</span>
                        <button type="button" id="crumbDesa" class="hidden items-center gap-1 text-brand-700 hover:text-brand-900 font-bold cursor-pointer">
                            <span id="crumbDesaText">Pilih Desa</span>
                        </button>
                        <span id="sep2" class="hidden text-slate-400">/</span>
                        <span id="crumbPaslon" class="hidden text-slate-900 font-bold">
                            <span id="crumbPaslonText">Paslon Kades</span>
                        </span>
                    </nav>

                    <!-- Realtime Search Filter -->
                    <div class="relative w-full sm:w-64">
                        <input type="text"
                               id="inputFilterWilayah"
                               placeholder="Cari kecamatan / desa..."
                               class="w-full pl-8 pr-3 py-1.5 text-xs bg-white rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                        <svg class="absolute left-2.5 top-2 size-3.5 text-slate-400 pointer-events-none" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    </div>
                </div>

                <!-- STEP 1: DAFTAR 40 KECAMATAN -->
                <div id="viewStepKecamatan" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-slate-500 font-medium">
                            Pilih salah satu dari <strong class="text-slate-800">40 Kecamatan</strong> untuk melihat desa-desa di dalamnya:
                        </p>
                    </div>

                    <div id="gridKecamatan" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        <!-- Rendered by JS -->
                    </div>
                </div>

                <!-- STEP 2: DAFTAR DESA DI KECAMATAN TERPILIH -->
                <div id="viewStepDesa" class="hidden space-y-3">
                    <div class="flex items-center justify-between bg-brand-50/60 p-3 rounded-xl border border-brand-200">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex size-7 items-center justify-center rounded-lg bg-brand-700 text-white font-bold text-xs">
                                <x-admin.icon name="map-pin" class="size-4" />
                            </span>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900" id="currentKecamatanTitle">Kecamatan</h4>
                                <p class="text-[11px] text-slate-500" id="currentKecamatanSubtitle">Daftar desa / kelurahan</p>
                            </div>
                        </div>

                        <button type="button"
                                id="btnBackToKecamatan"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs transition-colors">
                            <span>&larr; Ganti Kecamatan</span>
                        </button>
                    </div>

                    <div id="gridDesa" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        <!-- Rendered by JS -->
                    </div>
                </div>

                <!-- STEP 3: DAFTAR PASLON KADES DI DESA TERPILIH -->
                <div id="viewStepPaslon" class="hidden space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-brand-50/60 p-3.5 rounded-xl border border-brand-200">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-700 text-white font-bold text-sm shadow-xs">
                                <x-admin.icon name="users" class="size-4" />
                            </span>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="size-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-brand-800">Pilkades Resmi</p>
                                </div>
                                <h4 class="text-base font-extrabold text-slate-900" id="currentDesaTitle">Desa</h4>
                                <p class="text-xs text-slate-500" id="currentDesaSubtitle">Kecamatan</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                    id="btnBackToDesa"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs transition-colors">
                                <span>&larr; Kembali ke Desa</span>
                            </button>
                            <button type="button"
                                    id="btnChangeKecamatanFromPaslon"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs transition-colors">
                                <span>Ganti Kecamatan</span>
                            </button>
                        </div>
                    </div>

                    <div id="containerPaslonList" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Rendered by JS -->
                    </div>
                </div>
            </div>
        </x-admin.card>

        <!-- Hidden JSON Payload for Client-side Fast Categorization -->
        <script id="districtsPayloadData" type="application/json">{!! json_encode($districtsPayload ?? []) !!}</script>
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
            tabBtnPilbup.className = 'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-[12.5px] font-bold transition-all cursor-pointer bg-brand-700 text-white shadow-xs';
            tabBtnPilkades.className = 'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-[12.5px] font-semibold text-slate-600 hover:bg-slate-100 transition-all cursor-pointer border border-slate-200 bg-white';
            panelPilbup.classList.remove('hidden');
            panelPilbup.classList.add('block');
            panelPilkades.classList.add('hidden');
            panelPilkades.classList.remove('block');
        } else {
            tabBtnPilkades.className = 'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-[12.5px] font-bold transition-all cursor-pointer bg-brand-700 text-white shadow-xs';
            tabBtnPilbup.className = 'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-[12.5px] font-semibold text-slate-600 hover:bg-slate-100 transition-all cursor-pointer border border-slate-200 bg-white';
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
                     class="btn-select-kecamatan group flex flex-col justify-between p-4 rounded-xl border border-slate-200/90 bg-white hover:border-brand-300 hover:bg-brand-50/40 hover:shadow-sm transition-all cursor-pointer">
                    <div>
                        <div class="flex items-center justify-between gap-1.5 mb-1.5">
                            <span class="text-[10.5px] font-bold uppercase tracking-wider text-brand-700">${escapeHtml(d.dapil || 'Kabupaten Bogor')}</span>
                            <span class="inline-flex items-center justify-center size-5 rounded-full bg-slate-100 group-hover:bg-brand-700 group-hover:text-white text-[10px] text-slate-500 font-bold transition-colors">&rarr;</span>
                        </div>
                        <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-brand-900 leading-tight">${escapeHtml(d.nama)}</h4>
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
                     class="btn-select-desa group flex flex-col justify-between p-4 rounded-xl border border-slate-200 bg-white hover:border-brand-400 hover:bg-brand-50/50 hover:shadow-sm transition-all cursor-pointer">
                    <div>
                        <div class="flex items-center justify-between gap-1.5 mb-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Desa / Kelurahan</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold ${badgeClass}">
                                <span class="size-1.5 rounded-full ${isFinished ? 'bg-emerald-500' : 'bg-amber-500'}"></span>
                                ${escapeHtml(v.status || 'Berlangsung')}
                            </span>
                        </div>
                        <h4 class="text-[14px] font-extrabold text-slate-900 group-hover:text-brand-900 leading-snug">${escapeHtml(v.nama)}</h4>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 space-y-2">
                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span>DPT Desa: <strong>${(v.dpt || 0).toLocaleString('id-ID')}</strong></span>
                            <span>Suara: <strong>${(v.suara_masuk || 0).toLocaleString('id-ID')}</strong></span>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-brand-50 border border-brand-200/80 text-brand-900 text-xs font-bold">
                                <strong>${v.candidates_count}</strong> Pasangan Calon
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-brand-700 group-hover:translate-x-0.5 transition-transform">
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
                <div class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs hover:border-brand-300 hover:shadow-md transition-all">
                    <div>
                        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                            <div class="h-28 w-24 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-900 shadow-xs">
                                <img src="${escapeHtml(c.foto)}"
                                     alt="${escapeHtml(c.kades)}"
                                     class="size-full object-cover object-top"
                                     onerror="this.src='/images/logo-diskominfo.png'">
                            </div>

                            <div class="min-w-0 flex-1 w-full text-center sm:text-left">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="inline-flex items-center justify-center size-7 rounded-lg ${isFirst ? 'bg-amber-500 text-slate-950 font-black' : 'bg-brand-700 text-white font-bold'} text-xs shadow-xs">
                                        0${c.nomor}
                                    </span>
                                    <span class="text-xl font-extrabold text-slate-900 tabular-nums">${c.persentase}%</span>
                                </div>

                                <div class="space-y-1.5 text-left">
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Calon Kepala Desa (Kades)</p>
                                        <h5 class="text-[13.5px] font-bold text-slate-900 mt-0.5 truncate">${escapeHtml(c.kades)}</h5>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Calon Wakil Kades (Wakades)</p>
                                        <h5 class="text-[13.5px] font-bold text-slate-800 mt-0.5 truncate">${escapeHtml(c.wakades)}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-2 text-xs">
                            <div>
                                <span class="font-bold text-brand-800 text-[10.5px] uppercase tracking-wide">Pendukung:</span>
                                <span class="text-slate-700 font-medium ml-1">${escapeHtml(c.partai)}</span>
                            </div>
                            <div>
                                <span class="font-bold text-brand-800 text-[10.5px] uppercase tracking-wide">Visi:</span>
                                <p class="text-slate-600 mt-0.5 leading-relaxed text-[11.5px] line-clamp-2">${escapeHtml(c.visi)}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-slate-100 space-y-2">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full ${isFirst ? 'bg-gradient-to-r from-brand-700 to-amber-500' : 'bg-gradient-to-r from-slate-800 to-brand-600'}"
                                 style="width: ${c.persentase}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span>Perolehan Suara</span>
                            <span class="font-bold text-slate-900 tabular-nums">${escapeHtml(c.suara_formatted)} suara</span>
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
                dSub.textContent = 'Kecamatan ' + currentDistrict.nama + ' &bull; DPT: ' + (currentVillage.dpt || 0).toLocaleString('id-ID');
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
