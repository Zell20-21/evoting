@props(['kecamatanList' => []])

<!-- ========================================================================= -->
<!-- MODAL CARD PELAPORAN WARGA PINDAH DOMISILI (PORTAL PUBLIK)                 -->
<!-- ========================================================================= -->
<div id="modalCitizenReport"
     class="fixed inset-0 z-[1001] hidden items-end justify-center overflow-y-auto bg-[#0F172A]/55 p-0 backdrop-blur-[2px] transition-opacity duration-200 sm:items-center sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-labelledby="reportModalTitle">

    <!-- Backdrop Click to Dismiss -->
    <div class="fixed inset-0" onclick="closeCitizenReportModal()" aria-hidden="true"></div>

    <!-- Main Card Container -->
    <div id="modalCitizenReportCard" class="relative z-10 flex max-h-[calc(100dvh-0.75rem)] w-full max-w-[600px] flex-col overflow-hidden rounded-t-[28px] bg-surface-container-lowest shadow-[0_32px_90px_-28px_rgb(15_23_42/0.5)] ring-1 ring-black/[0.04] transition-all sm:my-auto sm:max-h-[calc(100dvh-3rem)] sm:rounded-[28px]">

        <!-- Header -->
        <div id="modalSheetHeader" class="relative shrink-0 px-5 pt-2 pb-3 select-none touch-pan-y sm:px-8 sm:pt-7 sm:pb-5">
            <!-- Mobile sheet grabber -->
            <div id="modalSheetHandle" class="group/handle mx-auto mb-2 flex h-5 w-full cursor-grab items-center justify-center active:cursor-grabbing sm:hidden" aria-label="Tarik ke bawah untuk menutup" role="button" tabindex="-1">
                <span class="block h-1.5 w-12 rounded-full bg-outline-variant/80 transition-all duration-200 group-hover/handle:w-14 group-hover/handle:bg-outline active:scale-95" aria-hidden="true"></span>
            </div>

            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary text-on-primary shadow-[0_6px_16px_-8px_rgb(86_0_15/0.8)] sm:size-11 sm:rounded-2xl sm:shadow-[0_8px_20px_-10px_rgb(86_0_15/0.8)]" aria-hidden="true">
                    <svg class="size-4.5 sm:size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                        <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                        <path d="M6.7 9v6" />
                        <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                        <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                    </svg>
                </span>

                <div class="min-w-0 flex-1 pt-0.5">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-primary-container sm:text-[11px]">Layanan pemilih &middot; Pilkades</p>
                    <h2 id="reportModalTitle" class="mt-0.5 text-[18px] font-bold leading-tight tracking-[-0.02em] text-on-surface sm:mt-1 sm:text-[26px] sm:leading-8">Lapor pindah domisili</h2>
                </div>

                <button type="button"
                        id="modalSheetCloseBtn"
                        onclick="closeCitizenReportModal()"
                        class="group flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full border-0 bg-surface-container-high/60 text-on-surface-variant transition-all duration-150 ease-out hover:bg-surface-container-highest hover:text-on-surface active:scale-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 motion-reduce:transform-none motion-reduce:transition-none sm:-mr-1 sm:-mt-1 sm:size-10"
                        aria-label="Tutup modal">
                    <svg class="size-4.5 transition-transform duration-200 group-hover:rotate-90 motion-reduce:transform-none motion-reduce:transition-none sm:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <p class="mt-2 text-[12px] leading-snug text-on-surface-variant sm:mt-4 sm:max-w-[46ch] sm:text-[14px] sm:leading-6">
                Untuk warga dari luar Kabupaten Bogor yang kini tinggal di sini dan ingin ikut memilih kepala desa.
            </p>

            <!-- Service Hours (Compact Pill on Mobile, Full Tags on Desktop) -->
            <div class="mt-2.5 flex items-center gap-1.5 rounded-lg bg-surface-container-low px-2.5 py-1 text-[11px] text-on-surface-variant sm:hidden">
                <svg class="size-3 shrink-0 text-primary-container" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l3 2"/>
                </svg>
                <span class="truncate"><strong class="font-semibold text-on-surface">Layanan:</strong> Sen–Jum 10.00–15.30 &middot; Sab 10.00–12.00</span>
            </div>

            <dl class="mt-4 hidden flex-wrap gap-2 text-[12.5px] sm:flex">
                <div class="inline-flex items-center gap-2 rounded-full bg-surface-container-low px-3 py-1.5">
                    <svg class="size-3.5 shrink-0 text-primary-container" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                    <dt class="font-semibold text-on-surface">Verifikasi</dt>
                    <dd class="text-on-surface-variant">Sen–Jum 10.00–15.30 &middot; Sab 10.00–12.00</dd>
                </div>
                <div class="inline-flex items-center gap-2 rounded-full bg-surface-container-low px-3 py-1.5">
                    <svg class="size-3.5 shrink-0 text-primary-container" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 13a8 8 0 0 1 16 0"/>
                        <path d="M4 13v4a2 2 0 0 0 2 2h1v-6H4"/>
                        <path d="M20 13v4a2 2 0 0 1-2 2h-1v-6h3"/>
                    </svg>
                    <dt class="font-semibold text-on-surface">Teknis</dt>
                    <dd class="text-on-surface-variant">10.00–18.00 WIB</dd>
                </div>
            </dl>
        </div>

        <!-- Body -->
        <form id="formCitizenReport" class="flex min-h-0 flex-1 flex-col" onsubmit="event.preventDefault(); submitCitizenReport();">
            @csrf

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain border-t border-outline-variant/50 px-5 pt-4 pb-6 scroll-pb-24 sm:px-8 sm:pt-6 sm:pb-8 sm:scroll-pb-8">

                <!-- Alert Notification Container -->
                <div id="reportAlertBox" class="mb-5 hidden rounded-2xl border px-4 py-3 text-body-sm font-medium" role="alert"></div>

                <!-- Step 1: Identitas -->
                <section aria-labelledby="reportStepIdentity">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 id="reportStepIdentity" class="flex items-baseline gap-2.5 text-[15px] font-semibold text-on-surface">
                            <span class="font-mono text-[12px] font-medium text-primary-container">01</span>
                            Identitas pemohon
                        </h3>
                        <p class="text-[12px] text-on-surface-variant"><span class="font-semibold text-error">*</span> wajib</p>
                    </div>

                    <div class="mt-4 space-y-4">
                        <!-- Input NIK -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <label for="reportNik" class="text-[13px] font-medium text-on-surface">NIK KTP asal <span class="text-error" aria-hidden="true">*</span></label>
                                <span id="reportNikCounter" class="font-mono text-[12px] tabular-nums text-on-surface-variant" aria-live="polite">0/16</span>
                            </div>
                            <input type="text"
                                   id="reportNik"
                                   name="nik"
                                   maxlength="16"
                                   inputmode="numeric"
                                   autocomplete="off"
                                   required
                                   aria-describedby="reportNikHelp"
                                   placeholder="Contoh: 3271012345670001"
                                   class="h-12 w-full rounded-xl border border-transparent bg-surface-container-low px-4 font-mono text-body-lg tracking-[0.12em] text-on-surface placeholder:font-sans placeholder:tracking-normal placeholder:text-outline/60 transition-all duration-150 hover:border-outline-variant focus:border-primary focus:bg-white focus:outline-none focus:ring-4 focus:ring-primary/10 sm:text-body-md" />
                            <p id="reportNikHelp" class="mt-1.5 text-[12px] leading-5 text-on-surface-variant">
                                NIK asal luar Kabupaten Bogor, misalnya kode 3271 Kota Bogor, 317x Jakarta, atau 3276 Depok.
                            </p>
                        </div>

                        <!-- Input Nama Lengkap -->
                        <div>
                            <label for="reportName" class="mb-1.5 block text-[13px] font-medium text-on-surface">Nama lengkap <span class="text-error" aria-hidden="true">*</span></label>
                            <input type="text"
                                   id="reportName"
                                   name="name"
                                   autocomplete="name"
                                   required
                                   placeholder="Sesuai KTP"
                                   class="h-12 w-full rounded-xl border border-transparent bg-surface-container-low px-4 text-body-lg text-on-surface placeholder:text-outline/70 transition-all duration-150 hover:border-outline-variant focus:border-primary focus:bg-white focus:outline-none focus:ring-4 focus:ring-primary/10 sm:text-body-md" />
                        </div>
                    </div>
                </section>

                <!-- Step 2: Domisili tujuan -->
                <section class="mt-8" aria-labelledby="reportStepDomicile">
                    <h3 id="reportStepDomicile" class="flex items-baseline gap-2.5 text-[15px] font-semibold text-on-surface">
                        <span class="font-mono text-[12px] font-medium text-primary-container">02</span>
                        Domisili baru di Kabupaten Bogor
                    </h3>

                    <div class="mt-4 space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Dropdown Kecamatan -->
                            <div>
                                <label for="reportDistrictId_trigger" class="mb-1.5 block text-[13px] font-medium text-on-surface">Kecamatan <span class="text-error" aria-hidden="true">*</span></label>
                                <x-dropdown-select id="reportDistrictId"
                                                   name="district_id"
                                                   required
                                                   onchange="onReportDistrictChange(this.value)"
                                                   placeholder="Pilih kecamatan"
                                                   label="Kecamatan tujuan"
                                                   triggerClass="h-12 rounded-xl border-transparent! bg-surface-container-low! px-4 shadow-none! hover:border-outline-variant! focus-visible:ring-primary!">
                                    @foreach($kecamatanList as $kec)
                                        <option value="{{ $kec['id'] ?? $kec['nama'] }}">{{ $kec['nama'] }}</option>
                                    @endforeach
                                </x-dropdown-select>
                            </div>

                            <!-- Dropdown Desa -->
                            <div>
                                <label for="reportVillageId_trigger" class="mb-1.5 block text-[13px] font-medium text-on-surface">Desa / kelurahan <span class="text-error" aria-hidden="true">*</span></label>
                                <x-dropdown-select id="reportVillageId"
                                                   name="village_id"
                                                   required
                                                   disabled
                                                   placeholder="Pilih kecamatan dulu"
                                                   label="Desa atau kelurahan tujuan"
                                                   triggerClass="h-12 rounded-xl border-transparent! bg-surface-container-low! px-4 shadow-none! hover:border-outline-variant! focus-visible:ring-primary!">
                                </x-dropdown-select>
                            </div>
                        </div>

                        <!-- Input Alamat Lengkap -->
                        <div>
                            <label for="reportAddress" class="mb-1.5 block text-[13px] font-medium text-on-surface">Alamat lengkap <span class="text-error" aria-hidden="true">*</span></label>
                            <textarea id="reportAddress"
                                      name="address"
                                      rows="3"
                                      autocomplete="street-address"
                                      required
                                      placeholder="Nama jalan, nomor rumah, RT/RW"
                                      class="w-full resize-none rounded-xl border border-transparent bg-surface-container-low px-4 py-3 text-body-lg leading-relaxed text-on-surface placeholder:text-outline/70 transition-all duration-150 hover:border-outline-variant focus:border-primary focus:bg-white focus:outline-none focus:ring-4 focus:ring-primary/10 sm:text-body-md"></textarea>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Action Bar -->
            <div class="shrink-0 border-t border-outline-variant/50 bg-surface-container-lowest px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-8 sm:pt-4 sm:pb-6">
                <button type="submit"
                        id="btnSubmitReport"
                        class="group flex min-h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-on-primary transition-all duration-150 ease-out hover:bg-primary-container active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-70 motion-reduce:transform-none motion-reduce:transition-none">
                    <span id="btnSubmitReportText">Kirim Pelaporan Pindah Domisili</span>
                    <svg class="size-4 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m13 6 6 6-6 6"/>
                    </svg>
                </button>
                <p class="mt-2 text-center text-[11.5px] leading-tight text-on-surface-variant sm:mt-2.5 sm:text-[12px]">
                    Petugas memverifikasi laporan sebelum Anda terdaftar sebagai pemilih.
                </p>
            </div>
        </form>

        <!-- Success State View (Hidden by default) -->
        <div id="reportSuccessState" class="hidden overflow-y-auto border-t border-outline-variant/50 px-5 pb-8 pt-8 sm:px-8 sm:pb-9" role="status" aria-live="polite">
            <div class="flex size-12 items-center justify-center rounded-2xl bg-[#ECFDF3] text-[#067647]">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5" />
                </svg>
            </div>

            <h4 id="reportSuccessTitle" class="mt-5 max-w-md text-[20px] font-bold leading-7 tracking-[-0.01em] text-on-surface">
                Pelaporan Diterima — Menunggu Verifikasi
            </h4>
            <p id="reportSuccessMessage" class="mt-2 max-w-md text-[14px] leading-6 text-on-surface-variant">
                Laporan Anda masuk antrean verifikasi petugas Pilkades (estimasi 1–3 hari kerja). Anda baru terdaftar sebagai pemilih setelah laporan disetujui.
            </p>

            <p class="mt-5 max-w-md border-l-2 border-primary-container/40 pl-3 text-[13px] leading-5 text-on-surface-variant">
                Gunakan NIK yang sama untuk memeriksa status verifikasi.
            </p>

            <div class="mt-7 flex flex-col gap-2.5 sm:flex-row">
                <button type="button"
                        onclick="checkRegisteredNikInBooth()"
                        class="group inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-on-primary transition-all duration-150 ease-out hover:bg-primary-container active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 motion-reduce:transform-none motion-reduce:transition-none">
                    <span>Cek Status NIK Sekarang</span>
                    <svg class="size-4 transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m13 6 6 6-6 6"/>
                    </svg>
                </button>
                <button type="button"
                        onclick="closeCitizenReportModal()"
                        class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-surface-container-low px-5 text-[14px] font-semibold text-on-surface transition-all duration-150 ease-out hover:bg-surface-container-high active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-outline focus-visible:ring-offset-2 motion-reduce:transform-none motion-reduce:transition-none">
                    <span>Tutup</span>
                </button>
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

        let lastFocusedElement = null;

        // Keep the NIK field digits-only and mirror progress in the "x/16" counter.
        function syncNikCounter() {
            const input = document.getElementById('reportNik');
            const counter = document.getElementById('reportNikCounter');
            if (!input) return;
            const digits = input.value.replace(/\D/g, '').slice(0, 16);
            if (input.value !== digits) input.value = digits;
            if (counter) {
                counter.textContent = digits.length + '/16';
                counter.classList.toggle('text-[#067647]', digits.length === 16);
                counter.classList.toggle('text-on-surface-variant', digits.length !== 16);
            }
        }

        document.getElementById('reportNik')?.addEventListener('input', syncNikCounter);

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
            syncNikCounter();

            const districtSelect = document.getElementById('reportDistrictId');
            if (districtSelect && districtSelect.value) {
                window.onReportDistrictChange(districtSelect.value);
            }

            if (modal) {
                lastFocusedElement = document.activeElement;

                modal.classList.remove('hidden', 'opacity-0');
                modal.classList.add('flex', 'opacity-100');
                modal.style.backgroundColor = '';
                delete modal.dataset.isClosing;

                const card = document.getElementById('modalCitizenReportCard');
                if (card) {
                    card.style.transform = '';
                    card.style.transition = '';
                    card.style.willChange = '';
                    card.classList.remove('modal-scale-out');
                    card.classList.remove('modal-scale-in');
                    void card.offsetWidth;
                    card.classList.add('modal-scale-in');
                }
                document.body.style.overflow = 'hidden';

                const focusTarget = prefillNik ? document.getElementById('reportName') : nikInput;
                if (focusTarget) {
                    setTimeout(() => focusTarget.focus({ preventScroll: true }), 120);
                }
            }
        };

        window.closeCitizenReportModal = function (skipAnimation) {
            const modal = document.getElementById('modalCitizenReport');
            const card = document.getElementById('modalCitizenReportCard');

            if (!modal || modal.classList.contains('hidden')) {
                return;
            }

            if (modal.dataset.isClosing === 'true' && !skipAnimation) {
                return;
            }

            modal.dataset.isClosing = 'true';

            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                lastFocusedElement.focus({ preventScroll: true });
                lastFocusedElement = null;
            }

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (skipAnimation || prefersReduced || !card) {
                modal.classList.add('hidden');
                modal.classList.remove('flex', 'opacity-100', 'opacity-0');
                if (card) {
                    card.style.transform = '';
                    card.style.transition = '';
                    card.style.willChange = '';
                    card.classList.remove('modal-scale-out', 'modal-scale-in');
                }
                modal.style.backgroundColor = '';
                modal.style.transition = '';
                delete modal.dataset.isClosing;
                document.body.style.overflow = '';
                return;
            }

            const isMobile = window.innerWidth < 640;
            const exitDuration = isMobile ? 240 : 200;

            // Animate card scale & slide out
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
                card.style.transform = '';
                card.style.transition = '';
                card.style.willChange = '';
                modal.style.backgroundColor = '';
                delete modal.dataset.isClosing;
                document.body.style.overflow = '';
            }, exitDuration);
        };

        window.onReportDistrictChange = function (selectedDistrictId) {
            const villageSelect = document.getElementById('reportVillageId');
            if (!villageSelect) return;

            function syncVillageState(enabled, placeholderText) {
                if (enabled) {
                    villageSelect.removeAttribute('disabled');
                    villageSelect.disabled = false;
                } else {
                    villageSelect.setAttribute('disabled', 'disabled');
                    villageSelect.disabled = true;
                }
                const firstOpt = villageSelect.options[0];
                if (firstOpt && placeholderText) {
                    firstOpt.textContent = placeholderText;
                }
                villageSelect.dispatchEvent(new Event('dropdown-sync'));
            }

            if (!selectedDistrictId) {
                villageSelect.innerHTML = '<option value="">Pilih kecamatan dulu</option>';
                syncVillageState(false, 'Pilih kecamatan dulu');
                return;
            }

            villageSelect.innerHTML = '<option value="">Pilih desa atau kelurahan</option>';

            const district = districtsData.find(d => String(d.id) === String(selectedDistrictId) || (d.nama && d.nama.toLowerCase() === String(selectedDistrictId).toLowerCase()));

            if (district && Array.isArray(district.villages) && district.villages.length > 0) {
                district.villages.forEach(v => {
                    const opt = document.createElement('option');
                    opt.value = v.id;
                    opt.textContent = v.name;
                    villageSelect.appendChild(opt);
                });
                syncVillageState(true, 'Pilih desa atau kelurahan');
            } else {
                // Fallback to fetch from endpoint if not embedded
                syncVillageState(false, 'Memuat daftar desa...');
                fetch('/api/districts/' + encodeURIComponent(selectedDistrictId) + '/villages')
                    .then(res => res.json())
                    .then(data => {
                        villageSelect.innerHTML = '<option value="">Pilih desa atau kelurahan</option>';
                        const list = data.villages || [];
                        list.forEach(v => {
                            const opt = document.createElement('option');
                            opt.value = v.id;
                            opt.textContent = v.name;
                            villageSelect.appendChild(opt);
                        });
                        syncVillageState(list.length > 0, list.length > 0 ? 'Pilih desa atau kelurahan' : 'Tidak ada data desa');
                    })
                    .catch(() => {
                        villageSelect.innerHTML = '<option value="">Gagal memuat desa</option>';
                        syncVillageState(false, 'Gagal memuat desa');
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
            box.classList.remove('hidden', 'border-error/30', 'bg-error-container', 'text-on-error-container');
            box.classList.add('border-error/30', 'bg-error-container', 'text-on-error-container');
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

        function initDraggableBottomSheet() {
            const modal = document.getElementById('modalCitizenReport');
            const card = document.getElementById('modalCitizenReportCard');
            const header = document.getElementById('modalSheetHeader');
            const handle = document.getElementById('modalSheetHandle');
            const formScrollBody = card ? card.querySelector('.overflow-y-auto') : null;

            if (!modal || !card) return;

            let startY = 0;
            let startX = 0;
            let currentTranslateY = 0;
            let isDragging = false;
            let isTouchActive = false;
            let touchStartTime = 0;
            let canDragFromContent = false;

            function isMobile() {
                return window.innerWidth < 640;
            }

            function onTouchStart(e) {
                if (!isMobile() || modal.dataset.isClosing === 'true') return;
                if (modal.classList.contains('hidden')) return;
                if (e.touches.length !== 1) return;

                const target = e.target;
                // Don't drag if tapping interactive buttons, inputs, links, or dropdown elements
                if (target.closest('button, a, input, textarea, select, [role="combobox"], [role="option"]')) {
                    isTouchActive = false;
                    return;
                }

                const touch = e.touches[0];
                startY = touch.clientY;
                startX = touch.clientX;
                touchStartTime = performance.now();
                currentTranslateY = 0;
                isDragging = false;
                isTouchActive = true;

                const isOnHeader = header && (header.contains(target) || (handle && handle.contains(target)));
                if (isOnHeader) {
                    canDragFromContent = true;
                } else if (formScrollBody && formScrollBody.contains(target)) {
                    canDragFromContent = formScrollBody.scrollTop <= 0;
                } else {
                    canDragFromContent = false;
                }
            }

            function onTouchMove(e) {
                if (!isTouchActive || !isMobile() || modal.dataset.isClosing === 'true') return;
                if (e.touches.length !== 1) return;

                const touch = e.touches[0];
                const deltaY = touch.clientY - startY;
                const deltaX = touch.clientX - startX;

                if (!isDragging) {
                    // Vertical gesture check with 6px threshold
                    if (Math.abs(deltaY) > 6 && Math.abs(deltaY) > Math.abs(deltaX)) {
                        if (deltaY > 0 && canDragFromContent) {
                            isDragging = true;
                        } else if (deltaY < 0 && header && header.contains(e.target)) {
                            isDragging = true;
                        }

                        if (isDragging) {
                            if (document.activeElement && (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA')) {
                                document.activeElement.blur();
                            }
                            card.style.transition = 'none';
                            card.style.willChange = 'transform';
                            card.classList.remove('modal-scale-in', 'modal-scale-out');
                        }
                    }
                }

                if (isDragging) {
                    if (e.cancelable) e.preventDefault();

                    if (deltaY > 0) {
                        // Dragging downwards
                        currentTranslateY = deltaY;
                        // Smoothly reduce backdrop opacity as sheet goes down
                        const progress = Math.min(deltaY / 320, 1);
                        const alpha = 0.55 * (1 - progress * 0.75);
                        modal.style.backgroundColor = `rgba(15, 23, 42, ${alpha})`;
                    } else {
                        // Elastic rubber-band resistance when pulling up
                        currentTranslateY = deltaY * 0.22;
                    }

                    card.style.transform = `translateY(${currentTranslateY}px)`;
                }
            }

            function onTouchEnd(e) {
                if (!isTouchActive) return;
                isTouchActive = false;

                if (!isDragging) return;
                isDragging = false;

                const elapsed = Math.max(performance.now() - touchStartTime, 1);
                const velocityY = currentTranslateY / elapsed;

                // Threshold: dragged down > 75px OR downward flick (velocity > 0.3 px/ms with > 20px move)
                const shouldClose = currentTranslateY > 75 || (velocityY > 0.3 && currentTranslateY > 20);

                if (shouldClose) {
                    modal.dataset.isClosing = 'true';
                    card.style.transition = 'transform 240ms cubic-bezier(0.4, 0, 0.2, 1)';
                    card.style.transform = 'translateY(100%)';
                    modal.style.transition = 'background-color 240ms ease-out, opacity 240ms ease-out';
                    modal.style.backgroundColor = 'rgba(15, 23, 42, 0)';
                    modal.classList.remove('opacity-100');
                    modal.classList.add('opacity-0');

                    setTimeout(() => {
                        window.closeCitizenReportModal(true);
                    }, 240);
                } else {
                    // Snap back to top (0)
                    card.style.transition = 'transform 260ms cubic-bezier(0.32, 0.72, 0, 1)';
                    card.style.transform = 'translateY(0)';
                    modal.style.transition = 'background-color 260ms ease-out';
                    modal.style.backgroundColor = '';

                    setTimeout(() => {
                        card.style.transform = '';
                        card.style.transition = '';
                        card.style.willChange = '';
                        modal.style.transition = '';
                    }, 260);
                }
            }

            card.addEventListener('touchstart', onTouchStart, { passive: true });
            window.addEventListener('touchmove', onTouchMove, { passive: false });
            window.addEventListener('touchend', onTouchEnd, { passive: true });
            window.addEventListener('touchcancel', onTouchEnd, { passive: true });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initDraggableBottomSheet);
        } else {
            initDraggableBottomSheet();
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeCitizenReportModal();
            }
        });
    })();
</script>
