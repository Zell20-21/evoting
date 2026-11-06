@extends('layouts.admin')

@section('breadcrumb', 'Manajemen Pasangan Calon')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <x-admin.page-header
        eyebrow="Pilkades Kabupaten Bogor"
        title="Manajemen Pasangan Calon"
        subtitle="Pilih wilayah kecamatan dan kelurahan/desa untuk mengelola serta memantau profil pasangan calon Kepala Desa & Calon Wakil Kepala Desa se-Kabupaten Bogor.">
        <x-slot:actions>
            <x-admin.button :href="route('admin.candidates.create')">
                <x-admin.icon name="plus" class="size-4" />
                Tambah Paslon Kades
            </x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-[13px] font-semibold text-emerald-800 shadow-admin-xs" role="status">
            <x-admin.icon name="check-circle" class="mt-px size-[18px] text-emerald-600" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- SECTION: Filterisasi & Profil Pasangan Calon Kepala Desa                   --}}
    {{-- ========================================================================= --}}
    <div id="kadesSection">
        
        {{-- Section Title & Subtitle --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-[11.5px] font-bold text-brand-800 uppercase tracking-wider">
                    <x-admin.icon name="building" class="size-3.5 text-brand-700" />
                    Pilkades Serentak
                </span>
                <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                    Lihat Pasangan Calon Kepala Desa
                </h2>
                <p class="mt-1 text-[13.5px] leading-relaxed text-slate-500 max-w-2xl">
                    Pilih wilayah kecamatan dan kelurahan/desa untuk memantau profil lengkap pasangan calon Kepala Desa & Calon Wakil Kepala Desa.
                </p>
            </div>
        </div>

        {{-- Filter Bar Container --}}
        <div class="mt-6 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-admin-sm sm:p-6">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">
                
                {{-- Dropdown Filter Kecamatan --}}
                <div class="md:col-span-5 space-y-1.5">
                    <label for="filterDistrict" class="flex items-center gap-2 text-[13px] font-bold text-slate-700">
                        <x-admin.icon name="map-pin" class="size-4 text-brand-700" />
                        Pilih Kecamatan
                    </label>
                    <div class="relative">
                        <x-dropdown-select id="filterDistrict"
                                           name="filterDistrict"
                                           placeholder="— Pilih Kecamatan (40 Kecamatan) —"
                                           label="Pilih Kecamatan">
                            <option value="">— Pilih Kecamatan (40 Kecamatan) —</option>
                            @foreach($districts as $district)
                                <option value="{{ $district->id }}" {{ $selectedDistrictId == $district->id ? 'selected' : '' }}>
                                    Kecamatan {{ $district->name }}
                                </option>
                            @endforeach
                        </x-dropdown-select>
                    </div>
                </div>

                {{-- Dropdown Filter Kelurahan / Desa (Rounded di samping kecamatan) --}}
                <div class="md:col-span-4 space-y-1.5">
                    <label for="filterVillage" class="flex items-center gap-2 text-[13px] font-bold text-slate-700">
                        <x-admin.icon name="building" class="size-4 text-brand-700" />
                        Pilih Kelurahan / Desa
                    </label>
                    <div class="relative">
                        <x-dropdown-select id="filterVillage"
                                           name="filterVillage"
                                           :disabled="empty($selectedDistrictId)"
                                           placeholder="{{ empty($selectedDistrictId) ? '— Pilih Kecamatan Terlebih Dahulu —' : '— Pilih Kelurahan / Desa —' }}"
                                           label="Pilih Kelurahan / Desa">
                            <option value="">{{ empty($selectedDistrictId) ? '— Pilih Kecamatan Terlebih Dahulu —' : '— Pilih Kelurahan / Desa —' }}</option>
                            @if($selectedDistrictId)
                                @php
                                    $currentDistrict = $districts->firstWhere('id', $selectedDistrictId);
                                @endphp
                                @if($currentDistrict)
                                    @foreach($currentDistrict->villages as $v)
                                        <option value="{{ $v->id }}" {{ $selectedVillageId == $v->id ? 'selected' : '' }}>
                                            {{ $v->name }}
                                        </option>
                                    @endforeach
                                @endif
                            @endif
                        </x-dropdown-select>
                    </div>
                </div>

                {{-- Button "Lihat Paslon Kepala Desa" --}}
                <div class="md:col-span-3">
                    <button type="button"
                            id="btnLihatPaslonKades"
                            class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-800 px-4 text-[13.5px] font-bold text-white shadow-admin-xs cursor-pointer transition-all duration-150 ease-out hover:bg-brand-900 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <x-admin.icon name="users" class="size-4" />
                        <span>Lihat Paslon Kepala Desa</span>
                    </button>
                </div>
            </div>

            {{-- Validation Feedback Alert --}}
            <div id="villageValidationFeedback" class="hidden mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-[12.5px] font-medium text-amber-800 flex items-center gap-2">
                <x-admin.icon name="alert" class="size-4 text-amber-600 shrink-0" />
                <span id="villageValidationMsg">Silakan pilih kecamatan dan kelurahan/desa terlebih dahulu.</span>
            </div>
        </div>

        {{-- Container Display Profil Card Paslon Kades --}}
        <div id="kadesCardsContainer" class="mt-8 space-y-5">
            
            {{-- Loading State --}}
            <div id="kadesLoadingState" class="hidden py-14 text-center">
                <div class="inline-flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-6 py-4 shadow-admin-sm">
                    <span class="size-5 rounded-full border-2 border-brand-800 border-t-transparent animate-spin"></span>
                    <span class="text-[14px] font-semibold text-slate-700">Memuat data pasangan calon kepala desa...</span>
                </div>
            </div>

            {{-- Header Wilayah Terpilih --}}
            <div id="kadesResultsHeader" @class(['flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-3.5 shadow-2xs', 'hidden' => empty($selectedVillage)])>
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-800 border border-brand-200">
                        <x-admin.icon name="building" class="size-4" />
                    </span>
                    <div>
                        <h4 id="headerVillageName" class="text-[15px] font-bold text-slate-900">
                            {{ $selectedVillage ? $selectedVillage->name : '' }}
                        </h4>
                        <p id="headerDistrictName" class="text-[12px] font-medium text-slate-500">
                            {{ $selectedVillage && $selectedVillage->district ? 'Kecamatan ' . $selectedVillage->district->name : '' }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span id="headerDptBadge" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[12px] font-bold text-slate-700">
                        Total DPT: <span id="headerDptValue" class="text-brand-800">{{ $selectedVillage ? number_format($selectedVillage->total_dpt, 0, ',', '.') : '-' }}</span>
                    </span>
                    <span id="headerCandidateCountBadge" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[12px] font-bold text-emerald-800">
                        <span class="size-1.5 rounded-full bg-emerald-600"></span>
                        <span id="headerCandidateCountValue">{{ $villageCandidates->count() }} Pasangan Calon</span>
                    </span>
                </div>
            </div>

            {{-- Empty Prompt State (Sebelum Pilih & Klik) --}}
            <div id="kadesEmptyPrompt" @class(['text-center py-12 rounded-2xl border-2 border-dashed border-slate-200 bg-white/50 px-4', 'hidden' => !empty($selectedVillage)])>
                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                    <x-admin.icon name="search" class="size-6" />
                </span>
                <h4 class="mt-3 text-[15px] font-bold text-slate-800">Pilih Kecamatan dan Kelurahan / Desa</h4>
                <p class="mt-1 text-[13px] text-slate-500 max-w-md mx-auto">
                    Gunakan filter dropdown di atas lalu klik <span class="font-semibold text-brand-800">"Lihat Paslon Kepala Desa"</span> untuk memunculkan profile card pasangan calon pada desa yang dituju.
                </p>
            </div>

            {{-- Empty Result State (Setelah filter tapi belum ada paslon terdaftar di desa tsb) --}}
            <div id="kadesNoDataState" class="hidden text-center py-12 rounded-2xl border border-slate-200 bg-white p-6 shadow-admin-xs">
                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 border border-amber-200">
                    <x-admin.icon name="users" class="size-6" />
                </span>
                <h4 class="mt-3 text-[16px] font-bold text-slate-900">Belum Ada Pasangan Calon Terdaftar</h4>
                <p class="mt-1 text-[13px] text-slate-500 max-w-md mx-auto">
                    Kelurahan/Desa ini belum memiliki pasangan calon Kepala Desa & Calon Wakil Kepala Desa yang didaftarkan ke sistem.
                </p>
                <div class="mt-4">
                    <x-admin.button :href="route('admin.candidates.create')" size="sm">
                        <x-admin.icon name="plus" class="size-4" />
                        Daftarkan Paslon di Desa Ini
                    </x-admin.button>
                </div>
            </div>

            {{-- Grid Profile Cards Paslon Kades --}}
            <div id="kadesCardsGrid" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                @if($selectedVillage && $villageCandidates->isNotEmpty())
                    @php
                        $kadesTotalVotes = max(1, $villageCandidates->sum('votes_count'));
                    @endphp
                    @foreach($villageCandidates as $c)
                        @php
                            $isFirstKades = $c->ballot_number % 2 === 1;
                            $kadesVoteShare = $villageCandidates->sum('votes_count') > 0
                                ? round(($c->votes_count / $kadesTotalVotes) * 100, 1)
                                : 0;
                        @endphp
                        <div class="relative flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-admin-sm transition-shadow hover:shadow-admin-md">
                            <!-- Top Executive Ribbon -->
                            <div @class([
                                'flex items-center justify-between gap-3 border-b px-5 py-3.5',
                                'border-brand-900/20 bg-gradient-to-r from-brand-800 via-brand-700 to-slate-900 text-white' => $isFirstKades,
                                'border-slate-800 bg-gradient-to-r from-slate-900 via-slate-800 to-brand-900 text-white' => ! $isFirstKades,
                            ])>
                                <div class="flex items-center gap-2.5">
                                    <span class="inline-flex size-7 items-center justify-center rounded-lg bg-amber-400 text-[13px] font-extrabold text-slate-950 shadow-2xs">
                                        0{{ $c->ballot_number }}
                                    </span>
                                    <span class="text-[13px] font-bold tracking-wide text-white">
                                        Nomor Urut {{ $c->ballot_number }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="hidden sm:inline-flex items-center rounded-md bg-white/15 px-2 py-0.5 text-[11px] font-semibold text-slate-200">
                                        {{ $selectedVillage->name }}
                                    </span>
                                    @if($c->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/15 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300">
                                            <span class="size-1.5 rounded-full bg-emerald-400"></span>
                                            Aktif Berkontestasi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-slate-300">
                                            Non-Aktif
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col p-5 sm:p-6">
                                <!-- Candidate Portrait & Names (NON-PARTISAN: Tanpa Partai Pengusung) -->
                                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                                    <div class="h-36 w-28 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-900 shadow-admin-xs">
                                        <img src="{{ $c->photo_url }}"
                                             alt="{{ $c->kades_name }}"
                                             class="size-full object-cover"
                                             onerror="this.src='{{ asset('images/logo-diskominfo.png') }}'">
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-2.5">
                                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3">
                                            <p class="text-[10.5px] font-bold tracking-[0.12em] text-brand-700 uppercase">Calon Kepala Desa</p>
                                            <h3 class="mt-0.5 text-[16px] leading-snug font-extrabold text-slate-900">{{ $c->kades_name }}</h3>

                                            <div class="my-2 h-px bg-slate-200/80"></div>

                                            <p class="text-[10.5px] font-bold tracking-[0.12em] text-slate-500 uppercase">Calon Wakil Kepala Desa</p>
                                            <h4 class="mt-0.5 text-[14px] leading-snug font-bold text-slate-700">{{ $c->wakades_name }}</h4>
                                        </div>
                                        {{-- KETERANGAN PARTAI DIHILANGKAN SECARA PERMANEN SESUAI INSTRUKSI --}}
                                    </div>
                                </div>

                                <!-- Vision & Mission Enclosure -->
                                <div class="mt-5 rounded-xl border border-brand-100 bg-gradient-to-br from-brand-50/50 via-white to-slate-50 p-4">
                                    <p class="text-[10.5px] font-bold tracking-[0.12em] text-brand-800 uppercase">Visi Utama Pasangan Calon</p>
                                    <p class="mt-1 text-[13px] leading-relaxed font-medium text-slate-800 italic">"{{ $c->vision }}"</p>

                                    @if($c->mission)
                                        <div class="mt-3 border-t border-slate-200/70 pt-2.5">
                                            <p class="text-[10.5px] font-bold tracking-[0.12em] text-slate-500 uppercase">Pokok Misi Prioritas</p>
                                            <p class="mt-1 line-clamp-2 text-[12px] leading-relaxed text-slate-600">{{ $c->mission }}</p>
                                        </div>
                                    @endif
                                </div>

                                <!-- Footer Telemetry & Actions -->
                                <div class="mt-auto pt-5">
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                        <div>
                                            <p class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Perolehan Suara Sementara</p>
                                            <p class="mt-0.5 text-[15px] font-extrabold text-slate-900 tabular-nums">
                                                {{ number_format($c->votes_count, 0, ',', '.') }}
                                                <span class="text-[12px] font-semibold text-brand-700">({{ $kadesVoteShare }}%)</span>
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <x-admin.button :href="route('admin.candidates.edit', $c)" variant="secondary" size="sm">
                                                <x-admin.icon name="pencil" class="size-3.5" />
                                                Edit
                                            </x-admin.button>

                                            <form action="{{ route('admin.candidates.destroy', $c) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Paslon No. {{ $c->ballot_number }}? Aksi ini permanen.');">
                                                @csrf
                                                @method('DELETE')
                                                <x-admin.button type="submit" variant="danger" size="sm">
                                                    <x-admin.icon name="trash" class="size-3.5" />
                                                    Hapus
                                                </x-admin.button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

        </div>
    </div>

</div>

{{-- Inline JavaScript for dynamic dependent dropdown & instant card fetching --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Dataset distrik dan desa se-Kabupaten Bogor
    const districtsData = @json($districtsJson);

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const filterDistrict = document.getElementById('filterDistrict');
    const filterVillage = document.getElementById('filterVillage');
    const btnLihatPaslon = document.getElementById('btnLihatPaslonKades');
    const validationFeedback = document.getElementById('villageValidationFeedback');
    const validationMsg = document.getElementById('villageValidationMsg');

    const kadesLoadingState = document.getElementById('kadesLoadingState');
    const kadesEmptyPrompt = document.getElementById('kadesEmptyPrompt');
    const kadesNoDataState = document.getElementById('kadesNoDataState');
    const kadesResultsHeader = document.getElementById('kadesResultsHeader');
    const kadesCardsGrid = document.getElementById('kadesCardsGrid');

    const headerVillageName = document.getElementById('headerVillageName');
    const headerDistrictName = document.getElementById('headerDistrictName');
    const headerDptValue = document.getElementById('headerDptValue');
    const headerCandidateCountValue = document.getElementById('headerCandidateCountValue');

    // Handle Perubahan Dropdown Kecamatan
    filterDistrict.addEventListener('change', function () {
        const districtId = parseInt(this.value, 10);
        validationFeedback.classList.add('hidden');

        if (!districtId) {
            filterVillage.disabled = true;
            filterVillage.innerHTML = '<option value="">— Pilih Kecamatan Terlebih Dahulu —</option>';
            return;
        }

        const selectedDistrict = districtsData.find(d => d.id === districtId);
        if (selectedDistrict && selectedDistrict.villages) {
            let optionsHtml = '<option value="">— Pilih Kelurahan / Desa —</option>';
            selectedDistrict.villages.forEach(function (v) {
                optionsHtml += `<option value="${v.id}">${v.name}</option>`;
            });
            filterVillage.innerHTML = optionsHtml;
            filterVillage.disabled = false;
            filterVillage.focus();
        } else {
            filterVillage.disabled = true;
            filterVillage.innerHTML = '<option value="">— Tidak ada desa terdaftar —</option>';
        }
    });

    // Handle Perubahan Dropdown Kelurahan
    filterVillage.addEventListener('change', function () {
        validationFeedback.classList.add('hidden');
    });

    // Helper fungsi render card paslon kades (NON-PARTISAN: tanpa partai pengusung)
    function renderKadesCards(candidates, villageName, totalVotes) {
        kadesCardsGrid.innerHTML = '';

        if (!candidates || candidates.length === 0) {
            kadesNoDataState.classList.remove('hidden');
            return;
        }

        kadesNoDataState.classList.add('hidden');

        candidates.forEach(function (c) {
            const isFirst = c.ballot_number % 2 === 1;
            const ribbonGrad = isFirst
                ? 'border-brand-900/20 bg-gradient-to-r from-brand-800 via-brand-700 to-slate-900 text-white'
                : 'border-slate-800 bg-gradient-to-r from-slate-900 via-slate-800 to-brand-900 text-white';

            const activeBadge = c.is_active
                ? `<span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/15 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300">
                     <span class="size-1.5 rounded-full bg-emerald-400"></span>
                     Aktif Berkontestasi
                   </span>`
                : `<span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-slate-300">
                     Non-Aktif
                   </span>`;

            const missionHtml = c.mission
                ? `<div class="mt-3 border-t border-slate-200/70 pt-2.5">
                     <p class="text-[10.5px] font-bold tracking-[0.12em] text-slate-500 uppercase">Pokok Misi Prioritas</p>
                     <p class="mt-1 line-clamp-2 text-[12px] leading-relaxed text-slate-600">${escapeHtml(c.mission)}</p>
                   </div>`
                : '';

            const cardHtml = `
                <div class="relative flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-admin-sm transition-shadow hover:shadow-admin-md">
                    <!-- Top Ribbon -->
                    <div class="flex items-center justify-between gap-3 border-b px-5 py-3.5 ${ribbonGrad}">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex size-7 items-center justify-center rounded-lg bg-amber-400 text-[13px] font-extrabold text-slate-950 shadow-2xs">
                                0${c.ballot_number}
                            </span>
                            <span class="text-[13px] font-bold tracking-wide text-white">
                                Nomor Urut ${c.ballot_number}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="hidden sm:inline-flex items-center rounded-md bg-white/15 px-2 py-0.5 text-[11px] font-semibold text-slate-200">
                                ${escapeHtml(villageName)}
                            </span>
                            ${activeBadge}
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5 sm:p-6">
                        <!-- Portrait & Names (NON-PARTAI) -->
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                            <div class="h-36 w-28 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-900 shadow-admin-xs">
                                <img src="${c.photo_url || '/images/logo-diskominfo.png'}"
                                     alt="${escapeHtml(c.kades_name)}"
                                     class="size-full object-cover"
                                     onerror="this.src='/images/logo-diskominfo.png'">
                            </div>

                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3">
                                    <p class="text-[10.5px] font-bold tracking-[0.12em] text-brand-700 uppercase">Calon Kepala Desa</p>
                                    <h3 class="mt-0.5 text-[16px] leading-snug font-extrabold text-slate-900">${escapeHtml(c.kades_name)}</h3>

                                    <div class="my-2 h-px bg-slate-200/80"></div>

                                    <p class="text-[10.5px] font-bold tracking-[0.12em] text-slate-500 uppercase">Calon Wakil Kepala Desa</p>
                                    <h4 class="mt-0.5 text-[14px] leading-snug font-bold text-slate-700">${escapeHtml(c.wakades_name)}</h4>
                                </div>
                                {{-- Keterangan partai dihilangkan secara permanen untuk Pilkades --}}
                            </div>
                        </div>

                        <!-- Visi Misi -->
                        <div class="mt-5 rounded-xl border border-brand-100 bg-gradient-to-br from-brand-50/50 via-white to-slate-50 p-4">
                            <p class="text-[10.5px] font-bold tracking-[0.12em] text-brand-800 uppercase">Visi Utama Pasangan Calon</p>
                            <p class="mt-1 text-[13px] leading-relaxed font-medium text-slate-800 italic">"${escapeHtml(c.vision || 'Mewujudkan desa yang maju, mandiri, dan sejahtera.')}"</p>
                            ${missionHtml}
                        </div>

                        <!-- Perolehan Suara & Aksi -->
                        <div class="mt-auto pt-5">
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Perolehan Suara Sementara</p>
                                    <p class="mt-0.5 text-[15px] font-extrabold text-slate-900 tabular-nums">
                                        ${c.votes_count_formatted}
                                        <span class="text-[12px] font-semibold text-brand-700">(${c.vote_share}%)</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="${c.edit_url}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[12.5px] font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900 transition-colors">
                                        <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                        </svg>
                                        <span>Edit</span>
                                    </a>

                                    <form action="${c.delete_url}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Paslon No. ${c.ballot_number}? Aksi ini permanen.');">
                                        <input type="hidden" name="_token" value="${csrfToken}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[12.5px] font-semibold text-rose-700 shadow-2xs hover:bg-rose-100 transition-colors cursor-pointer">
                                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            kadesCardsGrid.insertAdjacentHTML('beforeend', cardHtml);
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Handle Klik Tombol "Lihat Paslon Kepala Desa"
    btnLihatPaslon.addEventListener('click', function () {
        const districtId = filterDistrict.value;
        const villageId = filterVillage.value;

        if (!districtId) {
            validationMsg.textContent = 'Silakan pilih kecamatan terlebih dahulu.';
            validationFeedback.classList.remove('hidden');
            filterDistrict.focus();
            return;
        }

        if (!villageId) {
            validationMsg.textContent = 'Silakan pilih kelurahan atau desa di sebelah kecamatan.';
            validationFeedback.classList.remove('hidden');
            filterVillage.focus();
            return;
        }

        validationFeedback.classList.add('hidden');
        kadesEmptyPrompt.classList.add('hidden');
        kadesNoDataState.classList.add('hidden');
        kadesCardsGrid.innerHTML = '';
        kadesLoadingState.classList.remove('hidden');
        btnLihatPaslon.disabled = true;

        fetch(`/admin/candidates/village/${villageId}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            }
        })
        .then(res => {
            if (!res.ok) {
                throw new Error('Gagal memuat data pasangan calon.');
            }
            return res.json();
        })
        .then(data => {
            kadesLoadingState.classList.add('hidden');
            btnLihatPaslon.disabled = false;

            if (data.success && data.village) {
                // Update info header
                headerVillageName.textContent = data.village.name;
                headerDistrictName.textContent = 'Kecamatan ' + (data.village.district_name || '');
                headerDptValue.textContent = data.village.total_dpt_formatted || '0';
                headerCandidateCountValue.textContent = `${data.candidates.length} Pasangan Calon`;
                kadesResultsHeader.classList.remove('hidden');

                // Render profil card paslon kades
                renderKadesCards(data.candidates, data.village.name, data.total_votes);

                // Update query parameter URL tanpa reload agar bookmarkable
                const url = new URL(window.location.href);
                url.searchParams.set('district_id', districtId);
                url.searchParams.set('village_id', villageId);
                window.history.replaceState({}, '', url.toString());

                // Scroll halus ke header hasil
                kadesResultsHeader.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        })
        .catch(err => {
            kadesLoadingState.classList.add('hidden');
            btnLihatPaslon.disabled = false;
            validationMsg.textContent = err.message || 'Terjadi kesalahan saat memuat data.';
            validationFeedback.classList.remove('hidden');
        });
    });
});
</script>
@endsection
