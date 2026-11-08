{{-- 
  ==========================================================================
  Regional Data Table Component (F7 - #sebaran)
  Target File: resources/views/components/regional-table.blade.php
  Framework: Laravel 12 Blade / Tailwind CSS v4
  Design: Modern Institutionalism (Deep Maroon #7B0E1E, Institutional Amber #D97706)
  ==========================================================================
--}}

@props([
    'kecamatanList' => $kecamatanList ?? [],
])

@php
    $pageSize = 10;
    $totalRows = count($kecamatanList);
    $totalPages = max(1, (int) ceil($totalRows / $pageSize));
    $totalTps = (int) array_sum(array_column($kecamatanList, 'total_tps'));
    $initialRange = $totalRows > 0 ? '1-' . min($pageSize, $totalRows) : '0';
@endphp

<div id="regional-table-wrapper" class="flex flex-col gap-space-md w-full scroll-mt-20" data-testid="regional-table">
    
    {{-- Interactive Controls & Filter Bar --}}
    <div class="bg-surface-container-lowest p-4 sm:p-5 rounded-xl shadow-sm border border-outline-variant">
        
        {{-- Filter Group: Kecamatan, Dapil & Search Input --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 w-full">
            
            {{-- 1. Kecamatan Dropdown Filter --}}
            <div class="relative">
                <label for="kecamatanFilter" class="sr-only">Filter Berdasarkan Kecamatan</label>
                <x-dropdown-select id="kecamatanFilter"
                                   placeholder="Semua Kecamatan ({{ count($kecamatanList) ?: 40 }})"
                                   label="Filter berdasarkan kecamatan">
                    <option value="all">Semua Kecamatan ({{ count($kecamatanList) ?: 40 }})</option>
                    @foreach($kecamatanList as $item)
                        <option value="{{ $item['nama'] }}">Kecamatan {{ $item['nama'] }}</option>
                    @endforeach
                </x-dropdown-select>
            </div>

            {{-- 2. Dapil Dropdown Filter (Semua Dapil, Dapil 1 to Dapil 6) --}}
            <div class="relative">
                <label for="dapilFilter" class="sr-only">Filter Berdasarkan Dapil</label>
                <x-dropdown-select id="dapilFilter"
                                   placeholder="Semua Dapil"
                                   label="Filter berdasarkan daerah pemilihan">
                    <option value="all">Semua Dapil</option>
                    <option value="Dapil 1">Dapil 1 (Cibinong Raya)</option>
                    <option value="Dapil 2">Dapil 2 (Bogor Timur)</option>
                    <option value="Dapil 3">Dapil 3 (Bogor Selatan / Ciawi)</option>
                    <option value="Dapil 4">Dapil 4 (Bogor Barat)</option>
                    <option value="Dapil 5">Dapil 5 (Bogor Barat Jauh)</option>
                    <option value="Dapil 6">Dapil 6 (Bogor Utara / Parung)</option>
                </x-dropdown-select>
            </div>

            {{-- 3. Live Search Input --}}
            <div class="relative">
                <label for="searchKecamatan" class="sr-only">Cari Nama Kecamatan</label>
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-body-lg pointer-events-none">
                    search
                </span>
                <input type="text" 
                       id="searchKecamatan" 
                       name="search" 
                       placeholder="Cari nama kecamatan..." 
                       class="w-full h-11 pl-10 pr-9 bg-surface-container text-on-surface placeholder:text-outline rounded font-body-md text-body-md border border-outline-variant focus:outline-none focus:ring-2 focus:ring-primary-container transition-colors"
                       autocomplete="off" />
                <button type="button" 
                        id="btnClearSearch" 
                        class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container motion-reduce:transition-none motion-reduce:transform-none" 
                        aria-label="Bersihkan pencarian">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Live Result Counter Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-body-sm text-on-surface-variant px-1 -mt-1">
        <div>
            Menampilkan <span id="tablePageRange" class="font-bold text-on-surface">{{ $initialRange }}</span> dari <span id="visibleKecamatanCount" class="font-bold text-on-surface">{{ $totalRows }}</span> kecamatan
            <span id="activeFilterBadge" class="hidden ml-2 px-2 py-0.5 rounded bg-primary-fixed text-primary font-label-badge text-label-badge uppercase font-bold">
                Filter Aktif
            </span>
        </div>

        {{-- Legenda Indikator Partisipasi (Tinggi, Sedang, Rendah) --}}
        <div class="flex items-center gap-space-md text-label-sm font-label-sm text-on-surface-variant flex-wrap w-full lg:w-auto justify-start lg:justify-end">
            <span class="font-bold text-on-surface mr-1">Partisipasi:</span>
            <div class="flex items-center gap-1.5" title="Partisipasi di atas 75%">
                <span class="w-3 h-3 rounded-full bg-primary-container shrink-0"></span>
                <span class="font-bold text-primary">Tinggi</span>
                <span class="text-xs text-outline">(&gt;75%)</span>
            </div>
            <div class="flex items-center gap-1.5" title="Partisipasi antara 60% hingga 75%">
                <span class="w-3 h-3 rounded-full bg-secondary-container shrink-0"></span>
                <span class="font-bold text-[#D97706]">Sedang</span>
                <span class="text-xs text-outline">(60-75%)</span>
            </div>
            <div class="flex items-center gap-1.5" title="Partisipasi di bawah 60%">
                <span class="w-3 h-3 rounded-full bg-outline shrink-0"></span>
                <span class="font-bold text-outline">Rendah</span>
                <span class="text-xs text-outline">(&lt;60%)</span>
            </div>
        </div>

        <button type="button" 
                id="btnResetTableFilter" 
                class="hidden text-primary hover:text-primary-container font-label-sm font-semibold flex items-center gap-1 cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 rounded motion-reduce:transition-none motion-reduce:transform-none">
            <span class="material-symbols-outlined text-[16px]">restart_alt</span>
            <span>Reset Semua Filter</span>
        </button>
    </div>

    <p class="sm:hidden text-[11px] text-on-surface-variant px-1" data-table-hint>
        Geser tabel ke samping untuk melihat kolom lainnya.
    </p>

    {{-- Striped Responsive Data Table Container --}}
    <div class="w-full overflow-hidden rounded-xl shadow-sm bg-surface-container-lowest border border-outline-variant" data-table-shell>
        <div class="overflow-x-auto max-w-full" data-table-scroll>
            <table id="tabelRekapitulasi" class="w-full min-w-[760px] text-left border-collapse" aria-label="Tabel Rekapitulasi Suara per Kecamatan">
                <thead>
                    <tr class="bg-primary-container text-on-primary font-label-md text-label-md select-none">
                        <th scope="col" class="py-4 px-4 text-center cursor-pointer hover:bg-primary transition-colors" data-sort="no" title="Klik untuk mengurutkan nomor">
                            <div class="inline-flex items-center gap-1 justify-center">
                                <span>No</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-5 cursor-pointer hover:bg-primary transition-colors" data-sort="nama" title="Klik untuk mengurutkan nama kecamatan">
                            <div class="flex items-center gap-1">
                                <span>Nama Kecamatan</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-4 cursor-pointer hover:bg-primary transition-colors" data-sort="dapil" title="Klik untuk mengurutkan dapil">
                            <div class="flex items-center gap-1">
                                <span>Dapil</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-4 cursor-pointer hover:bg-primary transition-colors text-right" data-sort="dpt" title="Klik untuk mengurutkan jumlah DPT">
                            <div class="flex items-center gap-1 justify-end">
                                <span>Pemilih Terdaftar (DPT)</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-4 cursor-pointer hover:bg-primary transition-colors text-right" data-sort="tps" title="Klik untuk mengurutkan total TPS">
                            <div class="flex items-center gap-1 justify-end">
                                <span>Total TPS</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-4 cursor-pointer hover:bg-primary transition-colors text-right" data-sort="suara" title="Klik untuk mengurutkan suara masuk">
                            <div class="flex items-center gap-1 justify-end">
                                <span>Suara Masuk</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-5 min-w-[200px] cursor-pointer hover:bg-primary transition-colors" data-sort="persentase" title="Klik untuk mengurutkan persentase partisipasi">
                            <div class="flex items-center gap-1">
                                <span>Partisipasi</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                        <th scope="col" class="py-4 px-4 text-center cursor-pointer hover:bg-primary transition-colors" data-sort="status" title="Klik untuk mengurutkan status">
                            <div class="inline-flex items-center gap-1 justify-center">
                                <span>Status</span>
                                <span class="material-symbols-outlined text-[16px] opacity-70 sort-icon">unfold_more</span>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container font-body-md text-body-md text-on-surface">
                    @forelse($kecamatanList as $index => $kecamatan)
                        @php
                            // Calculate or read estimated DPT for display
                            $persen = (float) ($kecamatan['persentase'] ?? 0);
                            $suara = (int) ($kecamatan['suara_masuk'] ?? 0);
                            $tps = (int) ($kecamatan['total_tps'] ?? 0);
                            
                            if (isset($kecamatan['dpt'])) {
                                $dpt = (int) $kecamatan['dpt'];
                            } elseif ($persen > 0) {
                                $dpt = (int) round($suara / ($persen / 100));
                            } else {
                                $dpt = (int) ($tps * 250);
                            }
                            
                            // Clamped width strictly bounded between 0% and 100%
                            $clampedWidth = min(100.0, max(0.0, $persen));
                            
                            // Color logic for progress bars
                            if ($persen >= 75.0) {
                                $barBg = 'bg-primary-container';
                            } elseif ($persen >= 60.0) {
                                $barBg = 'bg-secondary-container';
                            } else {
                                $barBg = 'bg-outline';
                            }
                            
                            // Badge styling by status
                            $status = $kecamatan['status'] ?? 'Belum Dimulai';
                        @endphp
                        
                        <tr class="kecamatan-row data-row cursor-pointer transition-all duration-150 ease-out {{ $loop->even ? 'bg-surface-container-low' : 'bg-surface-container-lowest' }} hover:bg-primary-fixed/20 focus:outline-none focus:ring-2 focus:ring-primary-container motion-reduce:transition-none"
                            id="row-{{ \Illuminate\Support\Str::slug($kecamatan['nama']) }}"
                            data-index="{{ $index + 1 }}"
                            data-nama="{{ $kecamatan['nama'] }}"
                            data-kecamatan="{{ $kecamatan['nama'] }}"
                            data-dapil="{{ $kecamatan['dapil'] ?? 'Dapil 1' }}"
                            data-dpt="{{ $dpt }}"
                            data-tps="{{ $tps }}"
                            data-suara="{{ $suara }}"
                            data-persen="{{ $persen }}"
                            data-status="{{ $status }}"
                            data-lat="{{ $kecamatan['lat'] ?? -6.55 }}"
                            data-lng="{{ $kecamatan['lng'] ?? 106.8 }}"
                            role="button"
                            tabindex="0"
                            aria-label="Kecamatan {{ $kecamatan['nama'] }}, Dapil {{ $kecamatan['dapil'] ?? '' }}, Partisipasi {{ $persen }}%, Status {{ $status }}. Klik untuk memfokuskan peta.">
                            
                            {{-- 1. No --}}
                            <td class="py-3 px-4 text-center font-semibold text-on-surface-variant kec-no">
                                {{ $index + 1 }}
                            </td>

                            {{-- 2. Nama Kecamatan --}}
                            <td class="py-3 px-5 font-bold text-on-surface kec-name kecamatan-name whitespace-nowrap">
                                {{ $kecamatan['nama'] }}
                            </td>

                            {{-- 3. Dapil --}}
                            <td class="py-3 px-4 text-on-surface-variant font-medium kec-dapil whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-surface-container-high text-on-surface font-label-sm text-label-sm">
                                    {{ $kecamatan['dapil'] ?? '-' }}
                                </span>
                            </td>

                            {{-- 4. Pemilih Terdaftar (DPT) --}}
                            <td class="py-3 px-4 text-right text-on-surface font-semibold kec-dpt tabular-nums whitespace-nowrap">
                                {{ number_format($dpt, 0, ',', '.') }}
                            </td>

                            {{-- 5. Total TPS --}}
                            <td class="py-3 px-4 text-right text-on-surface-variant kec-tps tabular-nums whitespace-nowrap">
                                {{ number_format($tps, 0, ',', '.') }}
                            </td>

                            {{-- 6. Suara Masuk --}}
                            <td class="py-3 px-4 text-right font-bold text-primary kec-suara tabular-nums whitespace-nowrap">
                                {{ number_format($suara, 0, ',', '.') }}
                            </td>

                            {{-- 7. Partisipasi (%) & Progress Bar --}}
                            <td class="py-3 px-5 kec-persen min-w-[200px]">
                                <div class="flex items-center gap-space-xs">
                                    <span class="font-bold w-12 text-right tabular-nums">{{ number_format($persen, 1, ',', '.') }}%</span>
                                    <div class="w-24 sm:w-32 bg-surface-container-high h-2.5 rounded-full overflow-hidden shrink-0">
                                        <div class="{{ $barBg }} h-full rounded-full transition-all duration-300" 
                                             style="width: {{ $clampedWidth }}%;">
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- 8. Status Rekapitulasi Badges --}}
                            <td class="py-3 px-4 text-center kec-status whitespace-nowrap">
                                @if($status === 'Selesai')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-badge text-label-badge font-bold uppercase shadow-xs whitespace-nowrap">
                                        <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                        <span>Selesai</span>
                                    </span>
                                @elseif($status === 'Sedang Berlangsung' || $status === 'Berlangsung')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-fixed text-primary font-label-badge text-label-badge font-bold uppercase shadow-xs whitespace-nowrap">
                                        <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                                        <span>Berlangsung</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-highest text-on-surface-variant font-label-badge text-label-badge font-bold uppercase whitespace-nowrap">
                                        <span class="w-2 h-2 rounded-full bg-outline"></span>
                                        <span>Belum Dimulai</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 px-6 text-center text-on-surface-variant font-body-md">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-4xl text-outline">database</span>
                                    <span class="font-semibold text-on-surface">Data rekapitulasi kecamatan belum tersedia saat ini.</span>
                                    <span class="text-body-sm text-on-surface-variant">Silakan muat ulang halaman beberapa saat lagi.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                    {{-- Dynamic No Match Feedback Row --}}
                    <tr id="noMatchRow" class="hidden">
                        <td colspan="8" class="py-12 px-6 text-center text-on-surface-variant font-body-md bg-surface-container-lowest">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-4xl text-outline">search_off</span>
                                <span class="font-bold text-on-surface">Tidak ada data kecamatan yang sesuai dengan filter pencarian.</span>
                                <p class="text-body-sm text-on-surface-variant">
                                    Coba periksa ejaan nama kecamatan atau ganti pilihan Dapil Anda.
                                </p>
                                <button type="button" 
                                        onclick="window.resetTableFilters()" 
                                        class="mt-2 inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary-container text-on-primary font-label-sm text-label-sm hover:bg-primary shadow-sm cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                    <span class="material-symbols-outlined text-[16px]">refresh</span>
                                    <span>Reset Filter</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if ($totalRows > 0)
        <div id="tablePaginationBar" class="flex flex-col sm:flex-row items-center justify-between gap-3 px-1">
            <p class="text-[12px] text-on-surface-variant" aria-live="polite">
                Halaman <span id="tableCurrentPage" class="font-semibold text-on-surface">1</span>
                dari <span id="tableTotalPages" class="font-semibold text-on-surface">{{ $totalPages }}</span>
            </p>
            <nav aria-label="Navigasi halaman tabel" class="flex items-center gap-1">
                <button type="button"
                        id="tablePrevPage"
                        class="inline-flex items-center justify-center h-8 px-3 rounded border border-outline-variant bg-surface-container-lowest text-[12px] font-semibold text-on-surface-variant hover:bg-surface-container disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none"
                        disabled>
                    Sebelumnya
                </button>
                <div id="tablePageButtons" class="flex items-center gap-1">
                    @for ($page = 1; $page <= $totalPages; $page++)
                        <button type="button"
                                data-page="{{ $page }}"
                                aria-label="Halaman {{ $page }}"
                                @if ($page === 1) aria-current="page" @endif
                                class="inline-flex items-center justify-center h-8 min-w-8 px-2 rounded text-[12px] font-semibold cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none {{ $page === 1 ? 'bg-primary-container text-on-primary' : 'bg-surface-container-lowest text-on-surface-variant border border-outline-variant hover:bg-surface-container' }}">
                            {{ $page }}
                        </button>
                    @endfor
                </div>
                <button type="button"
                        id="tableNextPage"
                        class="inline-flex items-center justify-center h-8 px-3 rounded border border-outline-variant bg-surface-container-lowest text-[12px] font-semibold text-on-surface-variant hover:bg-surface-container disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    Berikutnya
                </button>
            </nav>
        </div>
    @endif

    {{-- Table Footnote --}}
    <div class="flex items-center justify-between flex-wrap gap-2 text-on-surface-variant font-body-sm text-body-sm px-1">
        <p>*Data simulasi untuk prototipe, bukan rekapitulasi resmi KPU.</p>
        <p class="flex items-center gap-1">
            <span class="w-2 h-2 rounded-full bg-outline" aria-hidden="true"></span>
            <span>40 kecamatan &middot; {{ number_format($totalTps, 0, ',', '.') }} TPS</span>
        </p>
    </div>

</div>
