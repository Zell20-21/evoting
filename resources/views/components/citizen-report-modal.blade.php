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

    <!-- Main Card Container (Red & White Theme as requested) -->
    <div class="relative my-auto w-full max-w-lg rounded-3xl overflow-hidden shadow-2xl bg-[#b91c1c] transition-all transform scale-100 z-10 border border-red-400/30">

        <!-- Header Area (Vibrant Red) -->
        <div class="p-5 sm:p-6 text-white relative">
            <!-- Navigation Action Buttons (Back & Close) -->
            <div class="flex items-center justify-between mb-4">
                <button type="button"
                        onclick="closeCitizenReportModal()"
                        class="flex size-9 items-center justify-center rounded-full bg-white/20 hover:bg-white/30 text-white transition-colors cursor-pointer"
                        aria-label="Kembali">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>

                <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-widest text-red-100">
                    <svg class="size-4 shrink-0 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                        <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                        <path d="M6.7 9v6" />
                        <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                        <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                        <path d="M19 7l2-1.5" />
                        <path d="M20 12h2.5" />
                        <path d="M19 17l2 1.5" />
                    </svg>
                    <span>Pelaporan Domisili</span>
                </div>

                <button type="button"
                        onclick="closeCitizenReportModal()"
                        class="flex size-9 items-center justify-center rounded-full bg-white/20 hover:bg-white/30 text-white transition-colors cursor-pointer"
                        aria-label="Tutup modal">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Operational Hours Banner (Identik dengan Gambar Acuan) -->
            <div class="text-center px-1 py-1">
                <p class="text-[13px] sm:text-[14px] font-medium leading-relaxed text-white">
                    Waktu Operasional Konfirmasi : Senin-Jum'at Pukul 10.00-15.30 WIB dan Sabtu pukul 10.00-12.00 WIB | Waktu Operasional Teknis : 10.00 - 18.00
                </p>
                <p class="mt-2 text-[11px] text-red-100/90 leading-normal">
                    Layanan pendaftaran hak pilih bagi warga dari luar Kabupaten Bogor yang pindah domisili agar dapat mengikuti Pemilihan Kepala Desa (Pilkades).
                </p>
            </div>
        </div>

        <!-- Body Form Card (Rounded White Card Overlay - Merah & Putih) -->
        <div class="bg-white rounded-t-3xl p-5 sm:p-7 text-slate-800 shadow-inner">

            <!-- Alert Notification Container -->
            <div id="reportAlertBox" class="hidden mb-4 rounded-2xl p-3.5 text-xs font-medium" role="alert"></div>

            <!-- Form Content -->
            <form id="formCitizenReport" class="space-y-4" onsubmit="event.preventDefault(); submitCitizenReport();">
                @csrf

                <!-- Input NIK (Rounded Pill Style) -->
                <div>
                    <label for="reportNik" class="sr-only">* NIK</label>
                    <div class="relative">
                        <input type="text"
                               id="reportNik"
                               name="nik"
                               maxlength="16"
                               inputmode="numeric"
                               required
                               placeholder="* NIK (16 Digit KTP Asal)"
                               class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#b91c1c] focus:outline-none focus:ring-2 focus:ring-[#b91c1c]/20 transition-all font-mono" />
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400 px-1">
                        Masukkan 16 digit NIK asal luar Kabupaten Bogor (misal: 3271 Kota Bogor, 317x Jakarta, 3276 Depok, dsb).
                    </p>
                </div>

                <!-- Input Nama Lengkap -->
                <div>
                    <label for="reportName" class="sr-only">* Name</label>
                    <input type="text"
                           id="reportName"
                           name="name"
                           required
                           placeholder="* Nama Lengkap Sesuai KTP"
                           class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#b91c1c] focus:outline-none focus:ring-2 focus:ring-[#b91c1c]/20 transition-all" />
                </div>

                <!-- Input Alamat Lengkap -->
                <div>
                    <label for="reportAddress" class="sr-only">* Alamat</label>
                    <textarea id="reportAddress"
                              name="address"
                              rows="2"
                              required
                              placeholder="* Alamat Lengkap Domisili Baru di Kab. Bogor"
                              class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-[#b91c1c] focus:outline-none focus:ring-2 focus:ring-[#b91c1c]/20 transition-all resize-none"></textarea>
                </div>

                <!-- Input Wilayah (Kecamatan & Desa Tujuan di Kabupaten Bogor) -->
                <div class="space-y-2 pt-1">
                    <p class="text-xs font-bold text-slate-700 px-1 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="text-[#b91c1c]">*</span>
                        <span>Wilayah Domisili Tujuan di Kabupaten Bogor:</span>
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <!-- Dropdown Kecamatan -->
                        <div>
                            <select id="reportDistrictId"
                                    name="district_id"
                                    required
                                    onchange="onReportDistrictChange(this.value)"
                                    class="w-full rounded-2xl border border-slate-300 bg-white px-3.5 py-3 text-xs sm:text-sm text-slate-800 focus:border-[#b91c1c] focus:outline-none focus:ring-2 focus:ring-[#b91c1c]/20 transition-all cursor-pointer">
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach($kecamatanList as $kec)
                                    <option value="{{ $kec['id'] ?? $kec['nama'] }}">{{ $kec['nama'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Dropdown Desa (Dinamis Berdasarkan Kecamatan) -->
                        <div>
                            <select id="reportVillageId"
                                    name="village_id"
                                    required
                                    class="w-full rounded-2xl border border-slate-300 bg-white px-3.5 py-3 text-xs sm:text-sm text-slate-800 focus:border-[#b91c1c] focus:outline-none focus:ring-2 focus:ring-[#b91c1c]/20 transition-all cursor-pointer disabled:bg-slate-100 disabled:cursor-not-allowed">
                                <option value="">-- Pilih Desa / Kelurahan --</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="pt-2">
                    <button type="submit"
                            id="btnSubmitReport"
                            class="w-full rounded-2xl bg-[#b91c1c] hover:bg-[#991b1b] text-white font-bold py-3.5 text-sm shadow-md shadow-red-950/20 transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-2">
                        <svg class="size-4 shrink-0 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                            <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                            <path d="M6.7 9v6" />
                            <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                            <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                            <path d="M19 7l2-1.5" />
                            <path d="M20 12h2.5" />
                            <path d="M19 17l2 1.5" />
                        </svg>
                        <span id="btnSubmitReportText">Kirim Pelaporan Pindah Domisili</span>
                    </button>
                </div>
            </form>

            <!-- Success State View (Hidden by default) -->
            <div id="reportSuccessState" class="hidden text-center py-4 space-y-3">
                <div class="flex size-14 items-center justify-center rounded-full bg-red-50 text-red-600 mx-auto ring-8 ring-red-50/50">
                    <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h4 class="text-base font-bold text-slate-900">
                    Pelaporan Berhasil Terdaftar!
                </h4>
                <p id="reportSuccessMessage" class="text-xs text-slate-600 leading-relaxed max-w-sm mx-auto">
                    Data Anda telah tercatat ke dalam DPT Pemilihan Kepala Desa Kabupaten Bogor. Anda sekarang dapat memeriksa status dan mengikuti pemungutan suara di bilik suara.
                </p>
                <div class="pt-2 flex flex-col sm:flex-row gap-2 justify-center">
                    <button type="button"
                            onclick="checkRegisteredNikInBooth()"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#b91c1c] text-white px-4 py-2.5 text-xs font-bold hover:bg-[#991b1b] transition-all cursor-pointer shadow-sm">
                        <span>Cek Status NIK Sekarang</span> &rarr;
                    </button>
                    <button type="button"
                            onclick="closeCitizenReportModal()"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 px-4 py-2.5 text-xs font-semibold hover:bg-slate-50 transition-all cursor-pointer">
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
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }
        };

        window.closeCitizenReportModal = function () {
            const modal = document.getElementById('modalCitizenReport');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }
        };

        window.onReportDistrictChange = function (selectedDistrictId) {
            const villageSelect = document.getElementById('reportVillageId');
            if (!villageSelect) return;

            villageSelect.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';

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

                    if (form) form.classList.add('hidden');
                    if (successState) successState.classList.remove('hidden');
                    if (successMsg && result.body.message) {
                        successMsg.textContent = result.body.message;
                    }

                    // Save registered NIK to session storage so user can easily check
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

