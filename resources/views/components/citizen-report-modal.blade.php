@props(['kecamatanList' => []])

<!-- ========================================================================= -->
<!-- MODAL CARD PELAPORAN WARGA PINDAH DOMISILI (PORTAL PUBLIK)                 -->
<!-- ========================================================================= -->
<div id="modalCitizenReport"
     class="fixed inset-0 z-[1001] hidden items-center justify-center p-3 sm:p-5 bg-slate-950/70 backdrop-blur-xs overflow-y-auto transition-opacity duration-200"
     role="dialog"
     aria-modal="true"
     aria-labelledby="reportModalTitle">

    <!-- Backdrop Click to Dismiss -->
    <div class="fixed inset-0" onclick="closeCitizenReportModal()" aria-hidden="true"></div>

    <!-- Main Card Container -->
    <div id="modalCitizenReportCard" class="relative z-10 my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-xl overflow-y-auto overscroll-contain rounded-[28px] border border-red-300/20 bg-[#7B0E1E] shadow-2xl transition-all sm:max-h-[calc(100dvh-2.5rem)]">

        <!-- Sticky Modal Navigation -->
        <div class="sticky top-0 z-30 flex items-center justify-between border-b border-white/10 bg-[#65000f]/95 px-5 py-3 backdrop-blur-sm sm:px-7">
            <button type="button"
                    onclick="closeCitizenReportModal()"
                    class="group flex size-9 items-center justify-center rounded-xl border border-white/10 bg-white/10 text-white cursor-pointer transition-all duration-150 ease-out hover:bg-white/20 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white motion-reduce:transition-none motion-reduce:transform-none"
                    aria-label="Kembali">
                <svg class="size-5 transition-transform duration-150 group-hover:-translate-x-0.5 motion-reduce:transition-none motion-reduce:transform-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
            </button>

            <div id="reportModalTitle" class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.16em] text-red-50">
                <svg class="size-4 shrink-0 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                    <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                    <path d="M6.7 9v6" />
                    <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                    <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                </svg>
                <span>Pelaporan Domisili</span>
            </div>

            <button type="button"
                    onclick="closeCitizenReportModal()"
                    class="group flex size-9 items-center justify-center rounded-xl border border-white/10 bg-white/10 text-white cursor-pointer transition-all duration-150 ease-out hover:bg-white/20 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white motion-reduce:transition-none motion-reduce:transform-none"
                    aria-label="Tutup modal">
                <svg class="size-5 transition-transform duration-150 group-hover:rotate-90 motion-reduce:transition-none motion-reduce:transform-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Header Area -->
        <div class="relative bg-gradient-to-br from-[#56000F] via-[#7B0E1E] to-[#991b1b] px-5 pb-5 pt-5 text-white sm:px-7 sm:pb-6">
            <p class="text-[13px] leading-relaxed text-red-50/90">
                Layanan pendaftaran hak pilih bagi warga luar Kabupaten Bogor yang pindah domisili untuk mengikuti Pemilihan Kepala Desa (Pilkades).
            </p>

            <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-3.5">
                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.12em] text-red-100/80">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                        <span>Konfirmasi petugas</span>
                    </div>
                    <p class="mt-2 text-[12px] font-semibold text-white">Senin–Jumat · 10.00–15.30 WIB</p>
                    <p class="mt-1 text-[11px] text-red-100/80">Sabtu · 10.00–12.00 WIB</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-3.5">
                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.12em] text-red-100/80">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 13a8 8 0 0 1 16 0"/>
                            <path d="M4 13v4a2 2 0 0 0 2 2h1v-6H4"/>
                            <path d="M20 13v4a2 2 0 0 1-2 2h-1v-6h3"/>
                            <path d="M18 19c0 1.1-.9 2-2 2h-3"/>
                        </svg>
                        <span>Operasional teknis</span>
                    </div>
                    <p class="mt-2 text-[12px] font-semibold text-white">10.00–18.00 WIB</p>
                    <p class="mt-1 text-[11px] text-red-100/80">Laporan diverifikasi sebelum pemilih terdaftar</p>
                </div>
            </div>
        </div>

        <!-- Body Form Card -->
        <div class="bg-[#fbfcfd] p-5 text-slate-800 sm:p-7">
            <!-- Alert Notification Container -->
            <div id="reportAlertBox" class="hidden mb-4 rounded-xl p-3.5 text-xs font-medium" role="alert"></div>

            <!-- Form Content -->
            <form id="formCitizenReport" class="space-y-5" onsubmit="event.preventDefault(); submitCitizenReport();">
                @csrf

                <div class="flex items-start gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#b91c1c] ring-1 ring-red-100">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/>
                            <path d="M14 2v5h6"/>
                            <path d="M9 13h6"/>
                            <path d="M9 17h4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-[15px] font-bold text-slate-900">Data Pemohon</h3>
                        <p class="mt-1 text-[12px] leading-relaxed text-slate-500">Lengkapi semua kolom bertanda <span class="font-bold text-[#b91c1c]">*</span> sesuai KTP dan domisili tujuan.</p>
                    </div>
                </div>

                <!-- Input NIK -->
                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <label for="reportNik" class="text-[13px] font-semibold text-slate-800">NIK KTP Asal <span class="text-[#b91c1c]" aria-hidden="true">*</span></label>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-wider text-slate-500">16 digit</span>
                    </div>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400" aria-hidden="true">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <circle cx="8" cy="11" r="2"/>
                                <path d="M5 16c.7-1.3 1.7-2 3-2s2.3.7 3 2"/>
                                <path d="M14 10h4"/>
                                <path d="M14 14h4"/>
                            </svg>
                        </span>
                        <input type="text"
                               id="reportNik"
                               name="nik"
                               maxlength="16"
                               inputmode="numeric"
                               required
                               aria-describedby="reportNikHelp"
                               placeholder="Masukkan NIK sesuai KTP"
                               class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-11 pr-4 font-mono text-base tracking-wider text-slate-800 placeholder-slate-400 transition-all focus:border-[#b91c1c] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#b91c1c]/10 sm:text-sm" />
                    </div>
                    <p id="reportNikHelp" class="mt-2 text-[11px] leading-relaxed text-slate-500">
                        NIK asal luar Kabupaten Bogor, misalnya kode 3271 Kota Bogor, 317x Jakarta, atau 3276 Depok.
                    </p>
                </div>

                <!-- Input Nama Lengkap -->
                <div>
                    <label for="reportName" class="mb-2 block text-[13px] font-semibold text-slate-800">Nama Lengkap <span class="text-[#b91c1c]" aria-hidden="true">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400" aria-hidden="true">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="3"/>
                                <path d="M5 20a7 7 0 0 1 14 0"/>
                            </svg>
                        </span>
                        <input type="text"
                               id="reportName"
                               name="name"
                               required
                               placeholder="Nama lengkap sesuai KTP"
                               class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-11 pr-4 text-base text-slate-800 placeholder-slate-400 transition-all focus:border-[#b91c1c] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#b91c1c]/10 sm:text-sm" />
                    </div>
                </div>

                <!-- Input Alamat Lengkap -->
                <div>
                    <label for="reportAddress" class="mb-2 block text-[13px] font-semibold text-slate-800">Alamat Domisili Baru <span class="text-[#b91c1c]" aria-hidden="true">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-0 top-0 flex h-12 w-11 items-center justify-center text-slate-400" aria-hidden="true">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                                <circle cx="12" cy="10" r="2.5"/>
                            </svg>
                        </span>
                        <textarea id="reportAddress"
                                  name="address"
                                  rows="3"
                                  required
                                  placeholder="Nama jalan, RT/RW, desa, dan kecamatan"
                                  class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 py-3.5 pl-11 pr-4 text-base leading-relaxed text-slate-800 placeholder-slate-400 transition-all focus:border-[#b91c1c] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#b91c1c]/10 sm:text-sm"></textarea>
                    </div>
                </div>

                <!-- Input Wilayah -->
                <fieldset>
                    <legend class="text-[13px] font-semibold text-slate-800">
                        Domisili tujuan di Kabupaten Bogor <span class="text-[#b91c1c]" aria-hidden="true">*</span>
                    </legend>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Pilih kecamatan terlebih dahulu, lalu desa atau kelurahan.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <!-- Dropdown Kecamatan -->
                        <div>
                            <label for="reportDistrictId_trigger" class="mb-1.5 block text-[13px] font-medium text-slate-700">Kecamatan tujuan</label>
                            <x-dropdown-select id="reportDistrictId"
                                               name="district_id"
                                               required
                                               onchange="onReportDistrictChange(this.value)"
                                               placeholder="Pilih kecamatan"
                                               label="Kecamatan tujuan"
                                               triggerClass="h-11 rounded-md border-slate-300 bg-white px-3 shadow-none hover:border-slate-400 focus-visible:ring-[#b91c1c]">
                                <option value="">Pilih kecamatan</option>
                                @foreach($kecamatanList as $kec)
                                    <option value="{{ $kec['id'] ?? $kec['nama'] }}">{{ $kec['nama'] }}</option>
                                @endforeach
                            </x-dropdown-select>
                        </div>

                        <!-- Dropdown Desa -->
                        <div>
                            <label for="reportVillageId_trigger" class="mb-1.5 block text-[13px] font-medium text-slate-700">Desa atau kelurahan tujuan</label>
                            <x-dropdown-select id="reportVillageId"
                                               name="village_id"
                                               required
                                               placeholder="Pilih desa atau kelurahan"
                                               label="Desa atau kelurahan tujuan"
                                               triggerClass="h-11 rounded-md border-slate-300 bg-white px-3 shadow-none hover:border-slate-400 focus-visible:ring-[#b91c1c]">
                                <option value="">Pilih desa atau kelurahan</option>
                            </x-dropdown-select>
                        </div>
                    </div>
                </fieldset>

                <!-- Action Button -->
                <div class="pt-1">
                    <button type="submit"
                            id="btnSubmitReport"
                            class="group flex min-h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#991b1b] to-[#b91c1c] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-red-950/15 transition-all duration-150 ease-out hover:from-[#861616] hover:to-[#a11818] active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-70 motion-reduce:transition-none motion-reduce:transform-none">
                        <svg class="size-4 shrink-0 text-white transition-transform duration-200 group-hover:-translate-y-0.5 motion-reduce:transition-none motion-reduce:transform-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2 11 13"/>
                            <path d="m22 2-7 20-4-9-9-4Z"/>
                        </svg>
                        <span id="btnSubmitReportText">Kirim Pelaporan Pindah Domisili</span>
                    </button>
                    <p class="mt-3 flex items-start justify-center gap-1.5 text-center text-[11px] leading-relaxed text-slate-500">
                        <svg class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="10" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        </svg>
                        <span>Laporan diverifikasi petugas sebelum pemilih terdaftar.</span>
                    </p>
                </div>
            </form>

            <!-- Success State View (Hidden by default) -->
            <div id="reportSuccessState" class="hidden px-1 py-5 text-center sm:px-4 sm:py-8" role="status" aria-live="polite">
                <div class="relative mx-auto flex size-20 items-center justify-center rounded-full bg-red-50 text-[#b91c1c] ring-1 ring-red-100">
                    <span class="absolute inset-2 rounded-full border border-red-200/70" aria-hidden="true"></span>
                    <svg class="size-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.16em] text-[#991b1b]">Status pelaporan</p>
                <h4 id="reportSuccessTitle" class="mx-auto mt-2 max-w-md text-xl font-bold tracking-tight text-slate-900">
                    Pelaporan Diterima — Menunggu Verifikasi
                </h4>
                <p id="reportSuccessMessage" class="mx-auto mt-3 max-w-md text-[13px] leading-relaxed text-slate-600">
                    Laporan Anda masuk antrean verifikasi petugas Pilkades (estimasi 1–3 hari kerja). Anda baru terdaftar sebagai pemilih setelah laporan disetujui.
                </p>

                <div class="mx-auto mt-6 flex max-w-md items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 11v5"/>
                            <path d="M12 8h.01"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[12px] font-bold text-slate-800">Langkah berikutnya</p>
                        <p class="mt-1 text-[12px] leading-relaxed text-slate-500">Gunakan NIK yang sama untuk memeriksa status verifikasi petugas.</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col justify-center gap-2.5 sm:flex-row">
                    <button type="button"
                            onclick="checkRegisteredNikInBooth()"
                            class="group inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#b91c1c] px-5 py-3 text-xs font-bold text-white shadow-sm cursor-pointer transition-all duration-150 ease-out hover:bg-[#991b1b] active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <span>Cek Status NIK Sekarang</span>
                        <svg class="size-4 transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transition-none motion-reduce:transform-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="m13 6 6 6-6 6"/>
                        </svg>
                    </button>
                    <button type="button"
                            onclick="closeCitizenReportModal()"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-xs font-semibold text-slate-700 cursor-pointer transition-all duration-150 ease-out hover:bg-slate-50 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <span>Tutup</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

@php
    $formattedDistricts = collect($kecamatanList ?? [])->map(function ($d) {
        $villages = is_array($d['villages'] ?? null) || ($d['villages'] ?? null) instanceof \Illuminate\Support\Collection
            ? collect($d['villages'])->map(function ($v) {
                return [
                    'id' => is_array($v) ? ($v['id'] ?? 0) : ($v->id ?? 0),
                    'name' => is_array($v) ? ($v['name'] ?? '') : ($v->name ?? ''),
                ];
            })->values()->all()
            : [];

        return [
            'id' => is_array($d) ? ($d['id'] ?? 0) : ($d->id ?? 0),
            'nama' => is_array($d) ? ($d['nama'] ?? $d['name'] ?? '') : ($d->nama ?? $d->name ?? ''),
            'villages' => $villages,
        ];
    })->values()->all();
@endphp

<!-- Raw JSON Data Payload for Districts & Villages -->
<script id="districtsVillagesPayload" type="application/json">
    {!! json_encode($formattedDistricts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
</script>

<script>
    (function () {
        let districtsData = [];
        try {
            const raw = document.getElementById('districtsVillagesPayload');
            if (raw) {
                districtsData = JSON.parse(raw.textContent || '[]');
            }
        } catch (e) {
            districtsData = [];
        }

        window.openCitizenReportModal = function (prefillNik) {
            const modal = document.getElementById('modalCitizenReport');
            const nikInput = document.getElementById('reportNik');
            const alertBox = document.getElementById('reportAlertBox');
            const form = document.getElementById('formCitizenReport');
            const successState = document.getElementById('reportSuccessState');

            if (form) form.classList.remove('hidden');
            if (successState) successState.classList.add('hidden');
            if (alertBox) {
                alertBox.classList.add('hidden');
                alertBox.textContent = '';
            }

            if (prefillNik && nikInput) {
                nikInput.value = prefillNik;
            }

            if (modal) {
                modal.classList.remove('hidden', 'opacity-0');
                modal.classList.add('flex', 'opacity-100');
                delete modal.dataset.isClosing;

                const card = document.getElementById('modalCitizenReportCard');
                if (card) {
                    card.classList.remove('modal-scale-out');
                    card.classList.remove('modal-scale-in');
                    void card.offsetWidth;
                    card.classList.add('modal-scale-in');
                }
                document.body.style.overflow = 'hidden';
            }
        };

        window.closeCitizenReportModal = function () {
            const modal = document.getElementById('modalCitizenReport');
            const card = document.getElementById('modalCitizenReportCard');

            if (!modal || modal.classList.contains('hidden') || modal.dataset.isClosing === 'true') {
                return;
            }

            modal.dataset.isClosing = 'true';

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (prefersReduced || !card) {
                modal.classList.add('hidden');
                modal.classList.remove('flex', 'opacity-100');
                delete modal.dataset.isClosing;
                document.body.style.overflow = '';
                return;
            }

            // Animate card scale & fade out
            card.classList.remove('modal-scale-in');
            void card.offsetWidth;
            card.classList.add('modal-scale-out');

            // Smooth backdrop fade out
            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');

            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex', 'opacity-0');
                card.classList.remove('modal-scale-out');
                delete modal.dataset.isClosing;
                document.body.style.overflow = '';
            }, 200);
        };

        window.onReportDistrictChange = function (selectedDistrictId) {
            const villageSelect = document.getElementById('reportVillageId');
            if (!villageSelect) return;

            villageSelect.innerHTML = '<option value="">Pilih desa atau kelurahan</option>';

            if (!selectedDistrictId) {
                villageSelect.disabled = true;
                return;
            }

            const district = districtsData.find(d => String(d.id) === String(selectedDistrictId) || d.nama.toLowerCase() === String(selectedDistrictId).toLowerCase());

            if (district && Array.isArray(district.villages) && district.villages.length > 0) {
                district.villages.forEach(v => {
                    const opt = document.createElement('option');
                    opt.value = v.id;
                    opt.textContent = v.name;
                    villageSelect.appendChild(opt);
                });
                villageSelect.disabled = false;
            } else {
                // Fallback to fetch from endpoint if not embedded
                fetch('/api/districts/' + encodeURIComponent(selectedDistrictId) + '/villages')
                    .then(res => res.json())
                    .then(data => {
                        const list = data.villages || [];
                        list.forEach(v => {
                            const opt = document.createElement('option');
                            opt.value = v.id;
                            opt.textContent = v.name;
                            villageSelect.appendChild(opt);
                        });
                        villageSelect.disabled = list.length === 0;
                    })
                    .catch(() => {
                        villageSelect.disabled = true;
                    });
            }
        };

        window.submitCitizenReport = function () {
            const btn = document.getElementById('btnSubmitReport');
            const btnText = document.getElementById('btnSubmitReportText');
            const alertBox = document.getElementById('reportAlertBox');
            const nik = (document.getElementById('reportNik')?.value || '').trim();
            const name = (document.getElementById('reportName')?.value || '').trim();
            const address = (document.getElementById('reportAddress')?.value || '').trim();
            const districtId = document.getElementById('reportDistrictId')?.value;
            const villageId = document.getElementById('reportVillageId')?.value;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            if (!nik || nik.length !== 16 || !/^\d{16}$/.test(nik)) {
                showAlert('Mohon masukkan 16 digit NIK secara lengkap dan benar (hanya angka).', 'error');
                return;
            }

            if (!name || name.length < 3) {
                showAlert('Mohon lengkapi Nama Lengkap sesuai KTP.', 'error');
                return;
            }

            if (!address || address.length < 5) {
                showAlert('Mohon lengkapi Alamat Domisili Baru.', 'error');
                return;
            }

            if (!districtId || !villageId) {
                showAlert('Mohon pilih Kecamatan dan Desa domisili tujuan di Kabupaten Bogor.', 'error');
                return;
            }

            if (btn) btn.disabled = true;
            if (btnText) btnText.textContent = 'Memverifikasi...';

            fetch('/citizen-reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    nik: nik,
                    name: name,
                    address: address,
                    district_id: districtId,
                    village_id: villageId
                })
            })
            .then(res => res.json().then(data => ({ status: res.status, body: data })))
            .then(result => {
                if (btn) btn.disabled = false;
                if (btnText) btnText.textContent = 'Kirim Pelaporan Pindah Domisili';

                if (result.status === 200 && result.body.success) {
                    const form = document.getElementById('formCitizenReport');
                    const successState = document.getElementById('reportSuccessState');
                    const successMsg = document.getElementById('reportSuccessMessage');
                    const successTitle = document.getElementById('reportSuccessTitle');

                    if (form) form.classList.add('hidden');
                    if (successState) successState.classList.remove('hidden');
                    if (successTitle) successTitle.textContent = 'Pelaporan Diterima — Menunggu Verifikasi';
                    if (successMsg && result.body.message) {
                        successMsg.textContent = result.body.message;
                    }

                    // Save registered NIK to session storage so user can easily check
                    sessionStorage.setItem('lastReportedNik', nik);
                } else if (result.status === 409 && String(result.body.state || '').startsWith('duplicate')) {
                    // Same NIK already has an active report: show its verification status
                    // instead of a generic error, and stop duplicate submissions.
                    const form = document.getElementById('formCitizenReport');
                    const successState = document.getElementById('reportSuccessState');
                    const successMsg = document.getElementById('reportSuccessMessage');
                    const successTitle = document.getElementById('reportSuccessTitle');

                    if (form) form.classList.add('hidden');
                    if (successState) successState.classList.remove('hidden');
                    if (successTitle) {
                        successTitle.textContent = result.body.status === 'pending'
                            ? 'NIK Sudah Terlapor — Menunggu Verifikasi'
                            : 'NIK Sudah Terdaftar Sebagai Pemilih';
                    }
                    if (successMsg) successMsg.textContent = result.body.message;

                    sessionStorage.setItem('lastReportedNik', nik);
                } else {
                    const msg = result.body.message || (result.body.errors ? Object.values(result.body.errors)[0][0] : 'Terjadi kesalahan saat memproses laporan.');
                    showAlert(msg, 'error');
                }
            })
            .catch(() => {
                if (btn) btn.disabled = false;
                if (btnText) btnText.textContent = 'Kirim Pelaporan Pindah Domisili';
                showAlert('Koneksi terputus. Silakan periksa jaringan dan coba lagi.', 'error');
            });
        };

        function showAlert(msg, type) {
            const box = document.getElementById('reportAlertBox');
            if (!box) return;
            box.classList.remove('hidden', 'bg-rose-50', 'text-rose-800', 'border-rose-200', 'bg-red-50', 'text-red-800', 'border-red-200');

            if (type === 'error') {
                box.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
            } else {
                box.classList.add('bg-red-50', 'text-red-800', 'border', 'border-red-200');
            }
            box.textContent = msg;
        }

        window.checkRegisteredNikInBooth = function () {
            const reportedNik = sessionStorage.getItem('lastReportedNik');
            closeCitizenReportModal();

            const inputNik = document.getElementById('inputNik');
            if (reportedNik && inputNik) {
                inputNik.value = reportedNik;
                const form = document.getElementById('formCekNik');
                if (form) {
                    inputNik.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (window.simulasiCekNik) {
                        setTimeout(() => window.simulasiCekNik(), 300);
                    }
                }
            } else {
                window.location.hash = '#cek-status';
            }
        };

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeCitizenReportModal();
            }
        });
    })();
</script>

