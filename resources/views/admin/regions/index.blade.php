@extends('layouts.admin')

@section('breadcrumb', 'Wilayah & TPS')

@section('content')
<div class="space-y-6">

    <x-admin.page-header
        eyebrow="Data Kewilayahan Geospasial"
        title="Tata Kelola Wilayah & TPS"
        subtitle="Data resmi 40 Kecamatan, 6 Daerah Pemilihan (Dapil), dan 15.288 TPS Kabupaten Bogor yang terintegrasi dengan peta interaktif publik.">
        <x-slot:actions>
            <x-admin.badge tone="success" dot>40 Kecamatan 100% Terverifikasi</x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card
            label="Total Wilayah"
            :value="$stats['total_districts'].' Kecamatan'"
            note="Terbagi dalam 6 Zona Dapil"
            icon="map-pin"
            tone="brand"
            size="md" />

        <x-admin.stat-card
            label="Total TPS"
            :value="number_format($stats['total_tps'], 0, ',', '.')"
            :note="number_format($stats['tps_completed'], 0, ',', '.').' TPS Selesai Rekap'"
            icon="building"
            tone="neutral"
            size="md" />

        <x-admin.stat-card
            label="Total DPT"
            :value="number_format($stats['total_dpt'], 0, ',', '.')"
            note="Pemilih Tetap Terdaftar"
            icon="identification"
            tone="info"
            size="md" />

        <x-admin.stat-card
            label="Rata-rata Partisipasi"
            :value="$stats['avg_participation'].'%'"
            :note="number_format($stats['total_votes'], 0, ',', '.').' Suara Sah Masuk'"
            icon="chart-bar"
            tone="success"
            size="md" />
    </div>

    <x-admin.card padding="sm">
        <form action="{{ route('admin.regions.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="w-full grow">
                <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Cari nama kecamatan atau zona dapil..." leading="search" />
            </div>

            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <x-admin.select name="dapil" class="sm:w-44">
                    <option value="">Semua Dapil (6)</option>
                    @foreach($dapilList as $dapil)
                        <option value="{{ $dapil }}" {{ $dapilFilter === $dapil ? 'selected' : '' }}>{{ $dapil }}</option>
                    @endforeach
                </x-admin.select>

                <x-admin.select name="status" class="sm:w-48">
                    <option value="">Semua Status Rekap</option>
                    <option value="Selesai" {{ $statusFilter === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="Sedang Berlangsung" {{ $statusFilter === 'Sedang Berlangsung' ? 'selected' : '' }}>Sedang Berlangsung</option>
                    <option value="Belum Dimulai" {{ $statusFilter === 'Belum Dimulai' ? 'selected' : '' }}>Belum Dimulai</option>
                </x-admin.select>

                <x-admin.button type="submit" size="md" class="shrink-0">
                    <x-admin.icon name="search" class="size-4" />
                    Filter Wilayah
                </x-admin.button>

                @if($search || $dapilFilter || $statusFilter)
                    <x-admin.button :href="route('admin.regions.index')" variant="secondary" class="shrink-0">
                        Reset
                    </x-admin.button>
                @endif
            </div>
        </form>
    </x-admin.card>

    <x-admin.card padding="none" title="Rekapitulasi Wilayah Kecamatan" subtitle="Pemantauan titik TPS, DPT, dan progres penghitungan suara per kecamatan.">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Kecamatan &amp; Koordinat</th>
                        <th>Zona Dapil</th>
                        <th class="text-right">Total TPS</th>
                        <th class="text-right">Total DPT</th>
                        <th class="text-right">Suara Masuk</th>
                        <th>Tingkat Partisipasi</th>
                        <th>Status Rekapitulasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($districts as $district)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-brand-200 bg-brand-50 text-brand-700">
                                        <x-admin.icon name="map-pin" class="size-4" />
                                    </span>
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $district->name }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">
                                            {{ number_format($district->lat, 4) }}, {{ number_format($district->lng, 4) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <x-admin.badge tone="neutral">{{ $district->dapil }}</x-admin.badge>
                            </td>
                            <td class="text-right font-semibold text-slate-800 tabular-nums">
                                {{ number_format($district->total_tps, 0, ',', '.') }}
                            </td>
                            <td class="text-right font-semibold text-slate-800 tabular-nums">
                                {{ number_format($district->total_dpt, 0, ',', '.') }}
                            </td>
                            <td class="text-right font-extrabold text-slate-900 tabular-nums">
                                {{ number_format($district->votes_count, 0, ',', '.') }}
                            </td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="h-2 w-20 shrink-0 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full bg-gradient-to-r from-brand-700 to-amber-500" style="width: {{ min(100, $district->persentase) }}%"></div>
                                    </div>
                                    <span class="text-[12.5px] font-bold text-slate-900 tabular-nums">{{ $district->persentase }}%</span>
                                </div>
                            </td>
                            <td>
                                @if($district->status === 'Selesai')
                                    <x-admin.badge tone="success" dot>Selesai</x-admin.badge>
                                @elseif($district->status === 'Sedang Berlangsung')
                                    <x-admin.badge tone="warning" dot>Sedang Berlangsung</x-admin.badge>
                                @else
                                    <x-admin.badge tone="neutral" dot>Belum Dimulai</x-admin.badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-[13px] text-slate-500">
                                Tidak ada data kecamatan yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($districts->hasPages())
            <div class="border-t border-slate-200/80 bg-slate-50/50 p-4">
                {{ $districts->links() }}
            </div>
        @endif
    </x-admin.card>

</div>
@endsection
