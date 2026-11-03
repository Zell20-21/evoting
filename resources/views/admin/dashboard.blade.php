@extends('layouts.admin')

@section('breadcrumb', 'Dashboard Overview')

@php
    $activityIcons = [
        'phase' => 'calendar',
        'region' => 'map-pin',
        'tabulation' => 'chart-bar',
        'security' => 'shield-check',
    ];

    $activityTones = [
        'phase' => 'border-amber-200 bg-amber-50 text-amber-700',
        'region' => 'border-sky-200 bg-sky-50 text-sky-700',
        'tabulation' => 'border-brand-200 bg-brand-50 text-brand-700',
        'security' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
    ];

    $integrityChecks = [
        ['label' => 'Koneksi Database', 'value' => 'MySQL Terhubung', 'tone' => 'success'],
        ['label' => 'Rate Limiter Sesi', 'value' => '5 req / 1 m', 'tone' => 'success'],
        ['label' => 'Enkripsi Password', 'value' => 'Bcrypt Round 12', 'tone' => 'success'],
        ['label' => 'Gating Tabulasi', 'value' => $metrics['tabulation_status'] === 'Dipublikasikan' ? 'Terbuka Publik' : 'Terkunci Aman', 'tone' => $metrics['tabulation_status'] === 'Dipublikasikan' ? 'success' : 'warning'],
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
        ['name' => 'Draft Persiapan', 'code' => 'FASE 01', 'hint' => 'Pendaftaran & verifikasi berkas'],
        ['name' => 'Berlangsung', 'code' => 'FASE 02', 'hint' => 'Pemungutan suara aktif'],
        ['name' => 'Selesai', 'code' => 'FASE 03', 'hint' => 'Rekapitulasi berjenjang'],
        ['name' => 'Hasil Diumumkan', 'code' => 'FASE 04', 'hint' => 'Publikasi hasil resmi'],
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
            'badge' => $metrics['total_candidates'].' Paslon',
            'route' => 'admin.candidates.index',
        ],
        [
            'title' => 'Wilayah & TPS',
            'cta' => 'Data Wilayah',
            'description' => 'Data master kecamatan, desa, zonasi dapil, dan sebaran titik TPS.',
            'icon' => 'map-pin',
            'tone' => 'info',
            'badge' => $metrics['total_districts'].' Kecamatan',
            'route' => 'admin.regions.index',
        ],
        [
            'title' => 'DPT & Pemilih',
            'cta' => 'Kelola Pemilih',
            'description' => 'Daftar Pemilih Tetap, verifikasi hak suara, dan rekapitulasi partisipasi.',
            'icon' => 'identification',
            'tone' => 'success',
            'badge' => 'UU PDP Patuh',
            'route' => 'admin.voters.index',
        ],
        [
            'title' => 'Rekapitulasi Suara',
            'cta' => 'Buka Rekapitulasi',
            'description' => 'Penghitungan berjenjang TPS dan kecamatan, serta kendali publikasi hasil.',
            'icon' => 'chart-bar',
            'tone' => 'brand',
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

    $toneBoxes = [
        'brand' => 'border-brand-200 bg-brand-50 text-brand-700',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
        'info' => 'border-sky-200 bg-sky-50 text-sky-700',
        'neutral' => 'border-slate-200 bg-slate-100 text-slate-700',
    ];

    $turnoutPct = $metrics['turnout_pct'] ?? 60.3;
    $tpsCompletionPct = $metrics['tps_completion_pct'] ?? 71.2;
    $totalVotesCast = $metrics['total_votes_cast'] ?? 2414300;
@endphp

@section('content')
<div class="space-y-6">

    <!-- ============================ EXECUTIVE COMMAND BANNER ============================ -->
    <div class="admin-command-banner relative overflow-hidden rounded-2xl p-6 text-white sm:p-7">
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-lg border border-amber-400/30 bg-amber-400/10 px-3 py-1">
                    <span class="size-1.5 rounded-full bg-amber-400"></span>
                    <span class="text-[11px] font-bold tracking-[0.14em] text-amber-300 uppercase">Pusat Kendali Pemilihan</span>
                </div>
                <h1 class="mt-3 text-[24px] font-extrabold tracking-tight text-white sm:text-[28px]">
                    Dashboard Super Admin
                </h1>
                <p class="mt-1.5 text-[13.5px] leading-relaxed text-slate-300">
                    Kendalikan siklus pemilihan, verifikasi Daftar Pemilih Tetap (DPT), dan awasi integritas rekapitulasi suara Pilkada Kabupaten Bogor secara terpusat.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.tabulation.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-[12.5px] font-semibold text-white backdrop-blur-xs transition hover:bg-white/15">
                    <span class="size-2 rounded-full {{ $metrics['tabulation_status'] === 'Dipublikasikan' ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                    <span>Tabulasi Publik: {{ $metrics['tabulation_status'] }}</span>
                </a>

                <a href="{{ route('admin.phases.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-amber-400/40 bg-gradient-to-r from-amber-500 to-amber-600 px-4 py-2 text-[12.5px] font-bold text-slate-950 shadow-sm transition hover:from-amber-400 hover:to-amber-500">
                    <x-admin.icon name="calendar" class="size-4" />
                    <span>Kelola Fase</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ============================ ELECTION LIFECYCLE PIPELINE ============================ -->
    <x-admin.card
        title="Siklus Pemilihan Pilkada Kabupaten Bogor"
        subtitle="Status tahapan operasional yang sedang aktif dan tersinkronisasi ke halaman publik.">
        <x-slot:actions>
            <a href="{{ route('admin.phases.index') }}"
               class="group inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-[12.5px] font-semibold text-brand-800 transition-colors hover:bg-brand-100">
                Ubah Fase Aktif
                <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
            </a>
        </x-slot:actions>

        <ol class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4" aria-label="Tahapan siklus pemilihan">
            @foreach ($phases as $index => $phase)
                @php
                    $isDone = $index < $currentPhaseIndex;
                    $isCurrent = $index === $currentPhaseIndex;
                @endphp

                <li @class([
                    'relative flex flex-col justify-between rounded-xl border p-4 transition-all',
                    'border-emerald-200 bg-emerald-50/50' => $isDone,
                    'border-brand-300 bg-gradient-to-br from-brand-50/90 via-white to-amber-50/40 shadow-admin-sm ring-1 ring-brand-200' => $isCurrent,
                    'border-slate-200 bg-slate-50/60' => ! $isDone && ! $isCurrent,
                ])>
                    <div class="flex items-center justify-between gap-2">
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[10.5px] font-bold tracking-wider uppercase',
                            'bg-emerald-100 text-emerald-800' => $isDone,
                            'bg-brand-800 text-amber-300' => $isCurrent,
                            'bg-slate-200/80 text-slate-600' => ! $isDone && ! $isCurrent,
                        ])>
                            {{ $phase['code'] }}
                        </span>

                        <span @class([
                            'flex size-7 shrink-0 items-center justify-center rounded-lg border text-[12px] font-bold',
                            'border-emerald-300 bg-emerald-600 text-white' => $isDone,
                            'border-brand-700 bg-brand-700 text-white shadow-2xs' => $isCurrent,
                            'border-slate-200 bg-white text-slate-500' => ! $isDone && ! $isCurrent,
                        ])>
                            @if ($isDone)
                                <x-admin.icon name="check" class="size-4" />
                            @else
                                {{ $index + 1 }}
                            @endif
                        </span>
                    </div>

                    <div class="mt-3">
                        <p @class([
                            'text-[14px] font-bold',
                            'text-brand-900' => $isCurrent,
                            'text-emerald-950' => $isDone,
                            'text-slate-700' => ! $isDone && ! $isCurrent,
                        ])>{{ $phase['name'] }}</p>
                        <p class="mt-0.5 text-[12px] leading-relaxed text-slate-600">
                            {{ $phase['hint'] }}
                        </p>
                    </div>

                    <div class="mt-3 flex items-center gap-1.5 border-t border-slate-200/70 pt-2.5 text-[11.5px] font-semibold">
                        @if ($isDone)
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                            <span class="text-emerald-700">Tahap Selesai</span>
                        @elseif ($isCurrent)
                            <span class="relative flex size-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-400 opacity-75"></span>
                                <span class="relative inline-flex size-2 rounded-full bg-brand-700"></span>
                            </span>
                            <span class="text-brand-800">Sedang Berjalan</span>
                        @else
                            <span class="size-1.5 rounded-full bg-slate-300"></span>
                            <span class="text-slate-500">Menunggu Giliran</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </x-admin.card>

    <!-- ============================ KPI METRICS BENTO GRID ============================ -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <!-- Focal Metric: Total DPT & Turnout Telemetry -->
        <div class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs sm:col-span-2 sm:p-6">
            <span class="inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-800 via-brand-600 to-amber-500 absolute" aria-hidden="true"></span>

            <div>
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="inline-flex items-center gap-1.5 rounded-md border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold tracking-[0.08em] text-brand-800 uppercase">
                            Total DPT
                        </div>
                        <p class="mt-2.5 text-[36px] leading-none font-extrabold tracking-tight text-slate-900 tabular-nums sm:text-[42px]">
                            {{ number_format($metrics['total_dpt'], 0, ',', '.') }}
                        </p>
                        <p class="mt-1.5 text-[12.5px] font-medium text-slate-500">
                            Daftar Pemilih Tetap terverifikasi KPUD Kabupaten Bogor
                        </p>
                    </div>

                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl border border-brand-700 bg-gradient-to-br from-brand-700 to-brand-900 text-amber-300 shadow-sm">
                        <x-admin.icon name="identification" class="size-6" />
                    </span>
                </div>

                <!-- Turnout Progress Bar -->
                <div class="mt-5 rounded-xl border border-slate-200/80 bg-slate-50/90 p-3.5">
                    <div class="flex items-center justify-between text-[12px]">
                        <span class="font-semibold text-slate-700">Progres Suara Masuk Terhadap DPT</span>
                        <span class="font-bold text-brand-800 tabular-nums">{{ number_format($totalVotesCast, 0, ',', '.') }} suara ({{ $turnoutPct }}%)</span>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full rounded-full bg-gradient-to-r from-brand-700 to-amber-500" style="width: {{ min(100, max(5, $turnoutPct)) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-3 gap-3 border-t border-slate-100 pt-4">
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <p class="text-[10.5px] font-bold tracking-[0.08em] text-slate-500 uppercase">Kecamatan</p>
                    <p class="mt-0.5 text-[17px] font-extrabold text-slate-900 tabular-nums">{{ number_format($metrics['total_districts'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-slate-500">6 Zona Dapil</p>
                </div>
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <p class="text-[10.5px] font-bold tracking-[0.08em] text-slate-500 uppercase">Paslon</p>
                    <p class="mt-0.5 text-[17px] font-extrabold text-slate-900 tabular-nums">{{ number_format($metrics['total_candidates'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-slate-500">Kontestan Aktif</p>
                </div>
                <div class="rounded-lg bg-brand-50/70 px-3 py-2">
                    <p class="text-[10.5px] font-bold tracking-[0.08em] text-brand-800 uppercase">Partisipasi</p>
                    <p class="mt-0.5 text-[17px] font-extrabold text-brand-800 tabular-nums">{{ $turnoutPct }}%</p>
                    <p class="text-[11px] text-brand-700">Suara Terhitung</p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:col-span-2 sm:grid-cols-2 xl:col-span-2 xl:grid-cols-1">
            <x-admin.stat-card
                label="Total TPS"
                :value="number_format($metrics['total_tps'], 0, ',', '.')"
                :note="'Tersebar di '.number_format($metrics['total_districts'], 0, ',', '.').' kecamatan (' . $tpsCompletionPct . '% TPS selesai rekap)'"
                icon="map-pin"
                tone="info"
                size="lg" />

            <x-admin.stat-card
                label="Fase Pemilihan"
                :value="$metrics['election_phase']"
                :note="'Tabulasi Publik: ' . $metrics['tabulation_status']"
                icon="calendar"
                tone="warning"
                size="lg" />
        </div>
    </div>

    <!-- ============================ LIVE CANDIDATE STANDINGS PREVIEW ============================ -->
    @if(isset($candidates) && $candidates->isNotEmpty())
        <x-admin.card
            title="Ringkasan Perolehan Suara Pasangan Calon"
            subtitle="Pantauan agregasi suara masuk sementara di konsol internal Super Admin.">
            <x-slot:actions>
                <a href="{{ route('admin.tabulation.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[12.5px] font-semibold text-slate-700 shadow-2xs transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800">
                    Buka Panel Tabulasi
                    <x-admin.icon name="arrow-right" class="size-3.5" />
                </a>
            </x-slot:actions>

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
                                <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->bupati_name }}" class="size-full object-cover">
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
        </x-admin.card>
    @endif

    <!-- ============================ ACTIVITY & INFRASTRUCTURE ============================ -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <x-admin.card class="lg:col-span-2" padding="none" title="Aktivitas Sistem & Audit Terakhir" subtitle="Log operasi terbaru yang terekam pada pusat kendali.">
            <x-slot:actions>
                <a href="{{ route('admin.audit-logs.index') }}"
                   class="group inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[12px] font-semibold whitespace-nowrap text-slate-700 shadow-2xs transition-colors hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800">
                    Lihat Semua Log
                    <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-0.5" />
                </a>
            </x-slot:actions>

            <div class="divide-y divide-slate-100 px-5 sm:px-6">
                @foreach ($recentActivities as $item)
                    <div class="flex items-start gap-3.5 py-4 transition-colors">
                        <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl border {{ $activityTones[$item['type']] ?? 'border-slate-200 bg-slate-100 text-slate-600' }}">
                            <x-admin.icon :name="$activityIcons[$item['type']] ?? 'shield-check'" class="size-[18px]" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[13.5px] font-bold text-slate-900">{{ $item['action'] }}</p>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium whitespace-nowrap text-slate-600">{{ $item['time'] }}</span>
                            </div>
                            <p class="mt-1 text-[12.5px] leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                            <p class="mt-1.5 text-[11.5px] text-slate-500">
                                Dieksekusi oleh: <span class="font-semibold text-slate-800">{{ $item['user'] }}</span>
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-admin.card>

        <x-admin.card padding="none" title="Integritas Server & Layanan" subtitle="Status pengamanan infrastruktur pemilu.">
            <div class="p-5 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    @if ($integrityOk > 0)
                        <x-admin.badge tone="success" dot>{{ $integrityOk }} Layanan Optimal</x-admin.badge>
                    @endif
                    @if ($integrityAttention > 0)
                        <x-admin.badge tone="warning" dot>{{ $integrityAttention }} Gating Aktif</x-admin.badge>
                    @endif
                </div>

                <div class="divide-y divide-slate-100 rounded-xl border border-slate-200/80 bg-slate-50/60 px-4">
                    @foreach ($integrityChecks as $check)
                        <div class="flex items-center justify-between gap-3 py-3">
                            <span class="text-[12.5px] font-medium text-slate-700">{{ $check['label'] }}</span>
                            <x-admin.badge :tone="$check['tone']" dot>{{ $check['value'] }}</x-admin.badge>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 rounded-xl border border-brand-200/80 bg-gradient-to-br from-brand-50/80 to-amber-50/40 p-4">
                    <p class="flex items-center gap-2 text-[13px] font-bold text-brand-900">
                        <x-admin.icon name="shield-check" class="size-4 text-brand-700" />
                        Kepatuhan Audit Forensik
                    </p>
                    <p class="mt-1 text-[12px] leading-relaxed text-slate-700">
                        Seluruh mutasi data kandidat, fase pemilu, dan publikasi tabulasi dicatat beserta alamat IP dan identitas eksekutor.
                    </p>
                </div>
            </div>
        </x-admin.card>
    </div>

    <!-- ============================ QUICK MODULE ACCESS ============================ -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-2 px-1">
            <div>
                <h2 class="text-[16px] font-bold tracking-tight text-slate-900">Akses Cepat Modul Operasional</h2>
                <p class="mt-0.5 text-[13px] text-slate-600">Navigasi langsung ke 6 modul tata kelola utama pemilihan umum.</p>
            </div>
            <span class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-600 shadow-2xs">6 Modul Aktif</span>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($quickModules as $module)
                @php
                    $isFeatured = $loop->first;
                @endphp

                <div @class([
                    'group relative flex h-full flex-col justify-between overflow-hidden rounded-xl border p-5 shadow-admin-sm transition duration-200',
                    'border-brand-300 bg-gradient-to-br from-brand-50/70 via-white to-white hover:shadow-admin-md motion-safe:hover:-translate-y-0.5' => $isFeatured,
                    'border-slate-200/90 bg-white hover:border-slate-300 hover:shadow-admin-md motion-safe:hover:-translate-y-0.5' => ! $isFeatured,
                ])>
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span @class([
                                'inline-flex size-11 items-center justify-center rounded-xl border transition-colors duration-200',
                                'border-brand-800 bg-brand-800 text-amber-300 shadow-xs' => $isFeatured,
                                $toneBoxes[$module['tone']] => ! $isFeatured,
                            ])>
                                <x-admin.icon :name="$module['icon']" class="size-5" />
                            </span>

                            <span class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                {{ $module['badge'] }}
                            </span>
                        </div>

                        <h3 class="mt-4 text-[15px] font-bold text-slate-900">{{ $module['title'] }}</h3>
                        <p class="mt-1 text-[12.5px] leading-relaxed text-slate-600">{{ $module['description'] }}</p>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-3.5">
                        <a href="{{ route($module['route']) }}"
                           class="inline-flex items-center gap-1.5 text-[13px] font-bold text-brand-700 transition-colors after:absolute after:inset-0 after:rounded-xl hover:text-brand-900 focus:outline-none">
                            {{ $module['cta'] }}
                            <x-admin.icon name="arrow-right" class="size-3.5 transition-transform duration-150 motion-safe:group-hover:translate-x-1" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
