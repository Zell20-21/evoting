@extends('layouts.admin')

@section('breadcrumb', 'DPT & Pemilih')

@section('content')
<div class="space-y-6">

    <x-admin.page-header
        eyebrow="Perlindungan Data Pemilih"
        title="Verifikasi DPT & Status Pemilih"
        subtitle="Pengawasan integritas Daftar Pemilih Tetap (DPT) dan status penyaluran hak suara mematuhi standar enkripsi dan privasi UU PDP No. 27/2022.">
        <x-slot:actions>
            <x-admin.badge tone="warning" dot>
                <x-admin.icon name="shield-check" class="size-3.5" />
                Masking NIK & Perlindungan Data Pribadi
            </x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card
            label="Total DPT Resmi"
            :value="number_format($stats['total_dpt'], 0, ',', '.')"
            note="40 Kecamatan Terverifikasi"
            icon="identification"
            tone="brand"
            size="md" />

        <x-admin.stat-card
            label="Pemilih Terdata Sample"
            :value="number_format($stats['total_voters_registered'], 0, ',', '.')"
            note="Sampel Audit Terindeks"
            icon="users"
            tone="neutral"
            size="md" />

        <x-admin.stat-card
            label="Sudah Memilih"
            :value="number_format($stats['total_voted'], 0, ',', '.')"
            note="Hak Suara Telah Digunakan"
            icon="check-circle"
            tone="success"
            size="md" />

        <x-admin.stat-card
            label="Tingkat Partisipasi"
            :value="$stats['turnout_percentage'].'%'"
            note="Rasio Verifikasi Kehadiran TPS"
            icon="chart-bar"
            tone="info"
            size="md" />
    </div>

    <!-- Search & Filter Toolbar -->
    <x-admin.card padding="sm">
        <form action="{{ route('admin.voters.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="w-full grow">
                <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Cari berdasarkan NIK atau nama pemilih..." leading="search" />
            </div>

            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <x-admin.select name="district_id" class="sm:w-48">
                    <option value="">Semua Kecamatan (40)</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ $districtFilter == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </x-admin.select>

                <x-admin.select name="has_voted" class="sm:w-44">
                    <option value="">Semua Status Suara</option>
                    <option value="1" {{ $votedFilter === '1' ? 'selected' : '' }}>Sudah Memilih</option>
                    <option value="0" {{ $votedFilter === '0' ? 'selected' : '' }}>Belum Memilih</option>
                </x-admin.select>

                <x-admin.button type="submit" class="shrink-0">
                    <x-admin.icon name="search" class="size-4" />
                    Filter Data
                </x-admin.button>

                @if($search || $districtFilter || ($votedFilter !== null && $votedFilter !== ''))
                    <x-admin.button :href="route('admin.voters.index')" variant="secondary" class="shrink-0">
                        Reset
                    </x-admin.button>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- DPT Records Table -->
    <x-admin.card
        padding="none"
        title="Daftar Pemilih Tetap (DPT Terproteksi)"
        subtitle="Identitas NIK dan nama lengkap disamarkan sebagian (masked) untuk kepatuhan perlindungan data pribadi.">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="toggleAllNikBtn"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-700 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 hover:border-slate-400 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    <x-admin.icon name="eye" id="toggleAllNikIconShow" class="size-3.5 text-slate-600" />
                    <x-admin.icon name="eye-off" id="toggleAllNikIconHide" class="hidden size-3.5 text-slate-600" />
                    <span id="toggleAllNikLabel">Tampilkan NIK</span>
                </button>
                <span class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11.5px] font-semibold text-slate-600">
                    Menampilkan {{ $voters->count() }} dari {{ number_format($voters->total(), 0, ',', '.') }} record
                </span>
            </div>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="w-60">NIK Terproteksi</th>
                        <th>Identitas Pemilih</th>
                        <th>Kecamatan</th>
                        <th>Kode TPS</th>
                        <th>Status Hak Suara</th>
                        <th>Waktu Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($voters as $voter)
                        <tr>
                            <td>
                                <div class="flex items-center gap-1.5">
                                    <span class="nik-badge inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-[12.5px] font-semibold text-slate-800 transition-colors"
                                          data-masked="{{ $voter->masked_nik }}"
                                          data-full="{{ $voter->nik }}"
                                          data-revealed="false">
                                        <x-admin.icon name="lock" class="nik-lock-icon size-3 text-brand-700" />
                                        <x-admin.icon name="identification" class="nik-unlocked-icon hidden size-3 text-emerald-600" />
                                        <span class="nik-text">{{ $voter->masked_nik }}</span>
                                    </span>
                                    <button type="button"
                                            class="nik-row-toggle inline-flex size-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 shadow-2xs cursor-pointer transition-all duration-150 ease-out hover:bg-slate-100 hover:text-slate-800 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none"
                                            title="Tampilkan / Sembunyikan NIK ini"
                                            aria-label="Tampilkan NIK">
                                        <x-admin.icon name="eye" class="row-icon-show size-3.5 text-slate-500" />
                                        <x-admin.icon name="eye-off" class="row-icon-hide hidden size-3.5 text-slate-700" />
                                    </button>
                                </div>
                            </td>
                            <td>
                                <div class="font-bold text-slate-900">{{ $voter->masked_name }}</div>
                                <div class="text-[11px] text-slate-500">ID Pemilih #{{ str_pad((string) $voter->id, 5, '0', STR_PAD_LEFT) }}</div>
                            </td>
                            <td>
                                <span class="font-semibold text-slate-700">{{ $voter->district?->name ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="inline-flex items-center rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-[12px] font-semibold text-slate-700">
                                    {{ $voter->pollingStation?->tps_code ?? 'TPS-' . ($voter->polling_station_id ?? '001') }}
                                </span>
                            </td>
                            <td>
                                @if($voter->has_voted)
                                    <x-admin.badge tone="success" dot>Sudah Memilih</x-admin.badge>
                                @else
                                    <x-admin.badge tone="neutral" dot>Belum Memilih</x-admin.badge>
                                @endif
                            </td>
                            <td class="font-mono text-[12px] whitespace-nowrap text-slate-600">
                                {{ $voter->voted_at ? $voter->voted_at->format('d/m/Y H:i') . ' WIB' : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-[13px] text-slate-500">
                                Belum ada catatan pemilih yang cocok dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($voters->hasPages())
            <div class="border-t border-slate-200/80 bg-slate-50/50 p-4">
                {{ $voters->links() }}
            </div>
        @endif
    </x-admin.card>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleAllBtn = document.getElementById('toggleAllNikBtn');
        const toggleAllLabel = document.getElementById('toggleAllNikLabel');
        const iconShow = document.getElementById('toggleAllNikIconShow');
        const iconHide = document.getElementById('toggleAllNikIconHide');
        let allRevealed = false;

        function setRowState(row, reveal) {
            const badge = row.querySelector('.nik-badge');
            const text = row.querySelector('.nik-text');
            const lockIcon = row.querySelector('.nik-lock-icon');
            const unlockedIcon = row.querySelector('.nik-unlocked-icon');
            const rowBtn = row.querySelector('.nik-row-toggle');
            const rowShow = rowBtn ? rowBtn.querySelector('.row-icon-show') : null;
            const rowHide = rowBtn ? rowBtn.querySelector('.row-icon-hide') : null;

            if (!badge || !text) return;

            if (reveal) {
                text.textContent = badge.getAttribute('data-full');
                badge.setAttribute('data-revealed', 'true');
                badge.classList.remove('bg-slate-50', 'text-slate-800', 'border-slate-200');
                badge.classList.add('bg-emerald-50', 'text-emerald-900', 'border-emerald-300');
                if (lockIcon) lockIcon.classList.add('hidden');
                if (unlockedIcon) unlockedIcon.classList.remove('hidden');
                if (rowShow) rowShow.classList.add('hidden');
                if (rowHide) rowHide.classList.remove('hidden');
                if (rowBtn) {
                    rowBtn.setAttribute('title', 'Sembunyikan NIK ini');
                    rowBtn.setAttribute('aria-label', 'Sembunyikan NIK');
                }
            } else {
                text.textContent = badge.getAttribute('data-masked');
                badge.setAttribute('data-revealed', 'false');
                badge.classList.remove('bg-emerald-50', 'text-emerald-900', 'border-emerald-300');
                badge.classList.add('bg-slate-50', 'text-slate-800', 'border-slate-200');
                if (lockIcon) lockIcon.classList.remove('hidden');
                if (unlockedIcon) unlockedIcon.classList.add('hidden');
                if (rowShow) rowShow.classList.remove('hidden');
                if (rowHide) rowHide.classList.add('hidden');
                if (rowBtn) {
                    rowBtn.setAttribute('title', 'Tampilkan NIK ini');
                    rowBtn.setAttribute('aria-label', 'Tampilkan NIK');
                }
            }
        }

        if (toggleAllBtn) {
            toggleAllBtn.addEventListener('click', function () {
                allRevealed = !allRevealed;
                const rows = document.querySelectorAll('tbody tr');
                rows.forEach(function (row) {
                    setRowState(row, allRevealed);
                });

                if (allRevealed) {
                    toggleAllLabel.textContent = 'Sembunyikan NIK';
                    if (iconShow) iconShow.classList.add('hidden');
                    if (iconHide) iconHide.classList.remove('hidden');
                    toggleAllBtn.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
                } else {
                    toggleAllLabel.textContent = 'Tampilkan NIK';
                    if (iconShow) iconShow.classList.remove('hidden');
                    if (iconHide) iconHide.classList.add('hidden');
                    toggleAllBtn.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
                }
            });
        }

        document.querySelectorAll('.nik-row-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const tr = btn.closest('tr');
                const badge = tr ? tr.querySelector('.nik-badge') : null;
                if (!badge) return;
                const isCurrentlyRevealed = badge.getAttribute('data-revealed') === 'true';
                setRowState(tr, !isCurrentlyRevealed);

                const allBadges = document.querySelectorAll('.nik-badge');
                if (allBadges.length > 0 && toggleAllBtn) {
                    const revealedCount = Array.from(allBadges).filter(function (b) {
                        return b.getAttribute('data-revealed') === 'true';
                    }).length;

                    if (revealedCount === allBadges.length) {
                        allRevealed = true;
                        toggleAllLabel.textContent = 'Sembunyikan NIK';
                        if (iconShow) iconShow.classList.add('hidden');
                        if (iconHide) iconHide.classList.remove('hidden');
                        toggleAllBtn.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
                    } else if (revealedCount === 0) {
                        allRevealed = false;
                        toggleAllLabel.textContent = 'Tampilkan NIK';
                        if (iconShow) iconShow.classList.remove('hidden');
                        if (iconHide) iconHide.classList.add('hidden');
                        toggleAllBtn.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
                    }
                }
            });
        });
    });
</script>
@endsection
