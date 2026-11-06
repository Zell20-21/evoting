@extends('layouts.voting')

@section('content')
<div id="votingBoothApp" class="w-full flex flex-col items-center">

    {{-- PHASE INACTIVE WARNING (IF ELECTION NOT 'BERLANGSUNG') --}}
    @if(!$electionSetting->isVotingActive())
    <div class="w-full max-w-2xl bg-amber-50 border-2 border-amber-400 rounded-xl p-6 sm:p-8 text-center shadow-sm my-8">
        <div class="w-16 h-16 mx-auto bg-amber-100 rounded-full flex items-center justify-center text-amber-800 mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <h2 class="text-xl font-bold text-amber-900 mb-2">Bilik Pemungutan Suara Sedang Ditutup</h2>
        <p class="text-sm text-amber-800 leading-relaxed mb-6">
            Status penyelenggaraan saat ini adalah <strong class="font-bold underline">{{ $electionSetting->current_phase }}</strong>.
            Pemungutan suara hanya dapat dilakukan saat tahapan pemilihan berstatus <strong>Berlangsung</strong>.
        </p>
        <a href="{{ route('landing') }}" class="inline-flex items-center px-5 py-2.5 rounded-lg bg-amber-700 text-white font-semibold text-sm hover:bg-amber-800 shadow cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-600 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
            Kembali ke Portal Publik
        </a>
    </div>
    @else

    {{-- ========================================================================= --}}
    {{-- STEP 1: AUTHENTICATION / INPUT NIK & CEK KUOTA 1 SUARA                    --}}
    {{-- ========================================================================= --}}
    <div id="stepVerification" class="w-full max-w-xl flex flex-col items-center">
        <!-- Official Notice Card -->
        <div class="w-full bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8">
            <div class="text-center mb-6">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-50 border border-brand-200 text-brand-900 text-[11px] font-bold uppercase tracking-wider mb-3">
                    TAHAP 1: VERIFIKASI HAK PILIH
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    Masukkan NIK KTP Elektronik
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1.5">
                    Pastikan NIK 16 digit Anda terdaftar pada DPT Kabupaten Bogor untuk mendapatkan kuota 1 suara.
                </p>
            </div>

            <!-- NIK Input Form -->
            <form id="formVerifyNik" class="space-y-4" onsubmit="event.preventDefault(); window.boothVerifyNik();">
                <div>
                    <label for="inputBoothNik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nomor Induk Kependudukan (16 Digit)
                    </label>
                    <div class="relative">
                        <input id="inputBoothNik"
                               type="text"
                               inputmode="numeric"
                               maxlength="16"
                               value="{{ $prefilledNik }}"
                               placeholder="Masukkan 16 digit NIK Anda"
                               class="w-full h-13 px-4 text-base sm:text-lg font-mono font-semibold tracking-wider rounded-xl border-2 border-slate-300 focus:border-brand-900 focus:ring-4 focus:ring-brand-900/10 text-slate-900 placeholder:text-slate-400 placeholder:font-sans transition-all outline-none"
                               required
                               autocomplete="off" />
                        <div class="absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400 font-mono text-xs">
                            <span id="nikCharCount">0</span>/16
                        </div>
                    </div>
                </div>

                <!-- Error Alert Box -->
                <div id="verifyErrorBox" class="hidden p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div id="verifyErrorMessage" class="font-medium leading-relaxed"></div>
                </div>

                <!-- Action Button -->
                <button type="submit"
                        id="btnVerifyNik"
                        class="w-full h-12 sm:h-13 rounded-xl bg-brand-900 text-white font-bold text-sm sm:text-base tracking-wide hover:bg-brand-950 shadow cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-900 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none flex items-center justify-center gap-2">
                    <span id="btnVerifyLabel">Verifikasi &amp; Cek Kuota Suara</span>
                    <span id="btnVerifySpinner" class="hidden items-center gap-2">
                        <span class="w-4 h-4 rounded-full border-2 border-white/30 border-t-white animate-spin"></span>
                        <span>Mengecek Data DPT...</span>
                    </span>
                </button>
            </form>

            <!-- Eligible / Verified Box (Hidden until valid or prefilled) -->
            <div id="voterEligibleBox" class="{{ $voter ? '' : 'hidden' }} mt-6 pt-6 border-t border-slate-100">
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950 flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">DATA PEMILIH DIVERIFIKASI</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-200 text-emerald-900 text-xs font-extrabold flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            Kuota: 1 Suara Aktif
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                        <div>
                            <span class="text-slate-500 block">Nama Pemilih:</span>
                            <span id="voterName" class="font-bold text-slate-900 text-sm">{{ $voter?->name ?? '' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">NIK Pemilih:</span>
                            <span id="voterMaskedNik" class="font-mono font-bold text-slate-800">{{ $voter ? (substr($voter->nik, 0, 6).'******'.substr($voter->nik, -4)) : '' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Alokasi TPS:</span>
                            <span id="voterTps" class="font-semibold text-slate-800">{{ $voter?->pollingStation ? ('TPS ' . str_pad((string) $voter->pollingStation->tps_number, 3, '0', STR_PAD_LEFT)) : 'TPS Terdaftar' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Kecamatan:</span>
                            <span id="voterDistrict" class="font-semibold text-slate-800">{{ $voter?->district?->name ?? 'Kabupaten Bogor' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-slate-500 block">Desa / Kelurahan:</span>
                            <span id="voterVillage" class="font-bold text-brand-900">{{ $voter?->village?->name ?? '-' }}</span>
                        </div>
                    </div>
                </div>

                <button type="button"
                        onclick="window.boothProceedToBallot();"
                        class="mt-4 w-full h-12 rounded-xl bg-emerald-700 text-white font-bold text-sm tracking-wide hover:bg-emerald-800 shadow-md cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none flex items-center justify-center gap-2">
                    <span>Buka Lembar Surat Suara Digital</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </div>

        <p class="text-xs text-slate-500 text-center mt-4">
            🔒 NIK Anda dienkripsi dan diverifikasi langsung ke server basis data DPT KPU.
        </p>
    </div>

    {{-- ========================================================================= --}}
    {{-- STEP 2: DIGITAL BALLOT PAPER (SURAT SUARA ELEKTRONIK KPU/PILKADES)       --}}
    {{-- ========================================================================= --}}
    <div id="stepBallot" class="hidden w-full max-w-5xl flex flex-col items-center">
        <!-- Ballot Official Header Container -->
        <div class="w-full bg-white border-4 border-slate-800 rounded-t-2xl p-4 sm:p-6 text-center border-b-2">
            <div id="ballotHeaderBadge" class="inline-block px-3 py-1 bg-brand-900 text-white text-[11px] font-extrabold uppercase tracking-widest rounded mb-2">
                SURAT SUARA PEMILIHAN KEPALA DESA
            </div>
            <h2 id="ballotHeaderTitle" class="text-lg sm:text-2xl font-black uppercase tracking-tight text-slate-900">
                @if($voter?->village)
                    {{ strtoupper($voter->village->name) }} - KECAMATAN {{ strtoupper($voter->district?->name ?? '') }}
                @else
                    KABUPATEN BOGOR TAHUN 2024
                @endif
            </h2>
            <div class="flex items-center justify-center gap-2 text-xs text-slate-600 mt-1 flex-wrap">
                <span>Pemilih: <strong id="ballotVoterDisplay" class="font-bold text-slate-900">{{ $voter?->name ?? '' }}</strong></span>
                <span>•</span>
                <span id="ballotRegionDisplay" class="font-semibold text-slate-700">
                    {{ $voter?->village?->name ?? '' }}{{ $voter?->district ? ' (' . $voter->district->name . ')' : '' }}
                </span>
                <span>•</span>
                <span class="inline-flex items-center gap-1 font-bold text-emerald-700">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Sisa Hak Suara: 1 Kali Coblos
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-2 italic">
                Petunjuk: Sentuh atau klik tombol <strong>"COBLOS PASLON INI"</strong> pada kotak pasangan calon yang Anda kehendaki.
            </p>
        </div>

        <!-- Ballot Candidates Grid -->
        <div class="w-full bg-slate-100 border-x-4 border-b-4 border-slate-800 rounded-b-2xl p-4 sm:p-8">
            <div id="ballotCandidatesGrid" class="{{ $candidates->count() <= 2 ? 'grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 max-w-4xl mx-auto' : 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8' }}">
                @forelse($candidates as $candidate)
                <div class="bg-white border-2 border-slate-300 rounded-2xl p-5 sm:p-6 flex flex-col justify-between hover:border-brand-900 transition-all shadow-sm hover:shadow-md relative group candidate-card">
                    <!-- Ballot Number Crest -->
                    <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-4">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">
                            Pasangan Calon
                        </span>
                        <div class="w-12 h-12 rounded-full bg-brand-900 text-white flex items-center justify-center font-black text-2xl shadow-sm">
                            {{ sprintf('%02d', $candidate->ballot_number) }}
                        </div>
                    </div>

                    <!-- Candidate Photo Container -->
                    <div class="w-full aspect-[4/3] rounded-xl bg-slate-50 border border-slate-200 overflow-hidden flex items-center justify-center p-2 mb-4">
                        <img src="{{ $candidate->photo_url }}"
                             alt="{{ $candidate->pair_title }}"
                             class="w-full h-full object-contain filter group-hover:scale-[1.02] transition-transform duration-300"
                             onerror="this.src='{{ asset('images/candidates/paslon-' . $candidate->ballot_number . '.svg') }}'" />
                    </div>

                    <!-- Candidate Names -->
                    <div class="space-y-3 mb-6">
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                            <span class="text-[10px] uppercase font-bold text-slate-500 block">Calon Kepala Desa:</span>
                            <span class="font-extrabold text-sm sm:text-base text-slate-900 block leading-tight">
                                {{ $candidate->bupati_name }}
                            </span>
                        </div>
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                            <span class="text-[10px] uppercase font-bold text-slate-500 block">Calon Wakil Kepala Desa:</span>
                            <span class="font-extrabold text-sm sm:text-base text-slate-900 block leading-tight">
                                {{ $candidate->vice_bupati_name }}
                            </span>
                        </div>
                    </div>

                    <!-- Big Coblos Button -->
                    <button type="button"
                            data-booth-vote="{{ $candidate->id }}"
                            class="w-full h-13 rounded-xl bg-brand-900 hover:bg-brand-950 text-white font-extrabold text-sm sm:text-base tracking-wider uppercase flex items-center justify-center gap-2.5 shadow-md cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-900 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <svg class="w-5 h-5 text-amber-300" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                        </svg>
                        <span>Coblos Paslon {{ sprintf('%02d', $candidate->ballot_number) }}</span>
                    </button>
                </div>
                @empty
                <div class="col-span-full bg-white rounded-2xl p-8 text-center border-2 border-slate-300">
                    <p class="text-slate-600 font-semibold">Belum ada pasangan calon terdaftar untuk desa ini.</p>
                </div>
                @endforelse
            </div>

            <!-- Cancel / Reset link -->
            <div class="text-center mt-6">
                <button type="button"
                        onclick="window.boothResetToVerification();"
                        class="text-xs text-slate-500 hover:text-slate-800 underline font-semibold">
                    ← Keluar / Ganti NIK Lain
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- STEP 3: MODAL CONFIRMATION (ANTI-SALAH SENTUH / MISCLICK PREVENTION)      --}}
    {{-- ========================================================================= --}}
    <div id="modalConfirmVote" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 sm:p-8 shadow-2xl border-4 border-brand-900 text-center animate-in fade-in zoom-in-95 duration-200">
            <div class="w-16 h-16 rounded-full bg-brand-50 border-2 border-brand-200 text-brand-900 mx-auto flex items-center justify-center mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            <span class="text-[11px] font-extrabold uppercase tracking-widest text-slate-500 block mb-1">
                KONFIRMASI PILIHAN SUARA
            </span>
            <h3 class="text-xl font-extrabold text-slate-900 tracking-tight mb-2">
                Yakin dengan Pilihan Anda?
            </h3>
            <p class="text-xs text-slate-600 mb-4 leading-relaxed">
                Anda memilih pasangan calon kepala desa dan wakil kepala desa berikut:
            </p>

            <!-- Selected Candidate Badge -->
            <div class="bg-slate-50 border-2 border-slate-200 rounded-xl p-4 mb-6">
                <span class="text-xs font-black text-brand-900 uppercase block mb-1">
                    PASANGAN CALON NOMOR URUT <span id="confirmBallotNum">01</span>
                </span>
                <span id="confirmCandidateName" class="text-sm font-bold text-slate-900 block leading-tight"></span>
            </div>

            <p class="text-[11px] text-amber-800 bg-amber-50 p-2.5 rounded-lg border border-amber-200 mb-6 text-left leading-relaxed">
                ⚠️ <strong>Perhatian:</strong> Setelah menekan tombol <strong>Kirim Suara Sah</strong>, pilihan Anda akan dimasukkan ke kotak suara digital dan kuota hak suara NIK Anda langsung terkunci. Pilihan tidak dapat diubah kembali.
            </p>

            <div class="grid grid-cols-2 gap-3">
                <button type="button"
                        onclick="window.boothCloseConfirmModal();"
                        class="h-12 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs uppercase tracking-wider hover:bg-slate-50 shadow-xs cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    Pilih Ulang
                </button>
                <button type="button"
                        id="btnSubmitFinalVote"
                        onclick="window.boothExecuteVote();"
                        class="h-12 rounded-xl bg-brand-900 hover:bg-brand-950 text-white font-extrabold text-xs uppercase tracking-wider shadow flex items-center justify-center gap-1.5 cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-900 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                    <span id="btnSubmitFinalLabel">Kirim Suara Sah</span>
                    <span id="btnSubmitFinalSpinner" class="hidden items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-full border-2 border-white/30 border-t-white animate-spin"></span>
                        <span>Menyimpan...</span>
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- STEP 4: SUCCESS RECEIPT SCREEN (ASAS RAHASIA / KUOTA TERKUNCI)           --}}
    {{-- ========================================================================= --}}
    <div id="stepSuccess" class="hidden w-full max-w-xl flex flex-col items-center">
        <div class="w-full bg-white border-2 border-emerald-400 rounded-2xl shadow-lg p-6 sm:p-8 text-center">
            <div class="w-20 h-20 rounded-full bg-emerald-100 text-emerald-700 mx-auto flex items-center justify-center mb-4">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </div>

            <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black uppercase tracking-wider mb-2">
                SUARA TELAH SAH MASUK KOTAK SUARA
            </span>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight mb-2">
                Terima Kasih Atas Partisipasi Anda!
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed mb-6">
                Hak suara Anda pada Pemilihan Kepala Desa (Pilkades) Kabupaten Bogor telah berhasil digunakan. Pilihan Anda dijamin rahasia oleh undang-undang.
            </p>

            <!-- Digital Receipt Box -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-left space-y-2.5 mb-6">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                    <span class="text-xs font-semibold text-slate-500">Kode Bukti Audit Digital:</span>
                    <span id="receiptCode" class="font-mono font-extrabold text-brand-900 text-sm"></span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500">Waktu Pencatatan:</span>
                    <span id="receiptTime" class="font-semibold text-slate-800"></span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500">Wilayah Pemilih:</span>
                    <span id="receiptRegion" class="font-semibold text-slate-800"></span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500">Status Kuota Hak Suara:</span>
                    <span class="font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded">0 (Selesai Digunakan)</span>
                </div>
            </div>

            <div class="p-3 bg-slate-100 rounded-lg text-xs text-slate-600 mb-6">
                Halaman ini akan otomatis kembali ke awal dalam <strong id="countdownTimer" class="text-brand-900 font-bold">10</strong> detik untuk pemilih berikutnya.
            </div>

            <button type="button"
                    onclick="window.location.href = '{{ route('landing') }}';"
                    class="w-full h-12 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm tracking-wide shadow-md cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-900 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                Selesai &amp; Keluar Bilik Suara
            </button>
        </div>
    </div>

    @endif
</div>
@endsection

@push('scripts')
<script>
(function() {
    'use strict';

    let currentVerifiedNik = @json($voter?->nik ?? '');
    let currentVoterVillage = @json($voter?->village?->name ?? '');
    let currentVoterDistrict = @json($voter?->district?->name ?? '');
    let currentCandidates = @json($initialCandidates ?? []);
    let selectedCandidateId = null;
    let countdownInterval = null;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    const inputNik = document.getElementById('inputBoothNik');
    const charCount = document.getElementById('nikCharCount');

    // NIK Character counter & numeric sanitizer
    if (inputNik && charCount) {
        inputNik.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 16);
            charCount.textContent = this.value.length;
        });
        charCount.textContent = inputNik.value.length;
    }

    // Hand-off NIK dari landing tanpa melalui URL (PII tidak menempel di query string)
    let handoffNik = '';
    try {
        handoffNik = sessionStorage.getItem('booth_prefill_nik') || '';
        sessionStorage.removeItem('booth_prefill_nik');
    } catch (e) {}
    if (inputNik && /^[0-9]{16}$/.test(handoffNik)) {
        inputNik.value = handoffNik;
        inputNik.dispatchEvent(new Event('input'));
    }

    // Render candidate cards dynamically into grid
    function renderCandidateCards() {
        const grid = document.getElementById('ballotCandidatesGrid');
        if (!grid || !currentCandidates) return;

        if (currentCandidates.length === 0) {
            grid.className = 'grid grid-cols-1 gap-6';
            grid.innerHTML = `
                <div class="col-span-full bg-white rounded-2xl p-8 text-center border-2 border-slate-300 shadow-sm">
                    <p class="text-slate-700 font-bold text-base mb-1">Belum Ada Paslon Terdaftar</p>
                    <p class="text-xs text-slate-500">Belum ada pasangan calon kepala desa yang ditetapkan untuk desa ini.</p>
                </div>
            `;
            return;
        }

        if (currentCandidates.length <= 2) {
            grid.className = 'grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 max-w-4xl mx-auto';
        } else {
            grid.className = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8';
        }

        grid.innerHTML = currentCandidates.map(function(c) {
            const ballotNum = c.ballot_number_formatted || String(c.ballot_number).padStart(2, '0');
            const roleKades = 'Calon Kepala Desa:';
            const roleWakades = 'Calon Wakil Kepala Desa:';
            const candidatePairEscaped = escapeHtml(c.bupati_name) + ' &amp; ' + escapeHtml(c.vice_bupati_name || '');

            return `
                <div class="bg-white border-2 border-slate-300 rounded-2xl p-5 sm:p-6 flex flex-col justify-between hover:border-brand-900 transition-all shadow-sm hover:shadow-md relative group candidate-card">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-4">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">
                            Pasangan Calon
                        </span>
                        <div class="w-12 h-12 rounded-full bg-brand-900 text-white flex items-center justify-center font-black text-2xl shadow-sm">
                            ${ballotNum}
                        </div>
                    </div>

                    <div class="w-full aspect-[4/3] rounded-xl bg-slate-50 border border-slate-200 overflow-hidden flex items-center justify-center p-2 mb-4">
                        <img src="${escapeHtml(c.photo_url)}"
                             alt="${candidatePairEscaped}"
                             class="w-full h-full object-contain filter group-hover:scale-[1.02] transition-transform duration-300"
                             onerror="this.src='/images/candidates/paslon-${c.ballot_number}.svg'" />
                    </div>

                    <div class="space-y-3 mb-6">
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                            <span class="text-[10px] uppercase font-bold text-slate-500 block">${roleKades}</span>
                            <span class="font-extrabold text-sm sm:text-base text-slate-900 block leading-tight">
                                ${escapeHtml(c.bupati_name)}
                            </span>
                        </div>
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                            <span class="text-[10px] uppercase font-bold text-slate-500 block">${roleWakades}</span>
                            <span class="font-extrabold text-sm sm:text-base text-slate-900 block leading-tight">
                                ${escapeHtml(c.vice_bupati_name || '-')}
                            </span>
                        </div>
                    </div>

                    <button type="button"
                            data-booth-vote="${c.id}"
                            class="w-full h-13 rounded-xl bg-brand-900 hover:bg-brand-950 text-white font-extrabold text-sm sm:text-base tracking-wider uppercase flex items-center justify-center gap-2.5 shadow-md cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-900 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                        <svg class="w-5 h-5 text-amber-300" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                        </svg>
                        <span>Coblos Paslon ${ballotNum}</span>
                    </button>
                </div>
            `;
        }).join('');
    }

    // Verify NIK eligibility
    window.boothVerifyNik = async function() {
        if (!inputNik) return;
        const nik = inputNik.value.trim();
        const errorBox = document.getElementById('verifyErrorBox');
        const errorMessage = document.getElementById('verifyErrorMessage');
        const btnVerify = document.getElementById('btnVerifyNik');
        const label = document.getElementById('btnVerifyLabel');
        const spinner = document.getElementById('btnVerifySpinner');
        const eligibleBox = document.getElementById('voterEligibleBox');

        errorBox.classList.add('hidden');
        eligibleBox.classList.add('hidden');

        if (nik.length !== 16) {
            errorMessage.textContent = 'Nomor Induk Kependudukan (NIK) harus tepat berjumlah 16 digit angka.';
            errorBox.classList.remove('hidden');
            return;
        }

        if (!nik.startsWith('3201')) {
            const prefix = nik.slice(0, 4);
            let region = 'luar wilayah Kabupaten Bogor';
            if (prefix === '3271') {
                region = 'Kota Bogor';
            } else if (prefix === '3276') {
                region = 'Kota Depok';
            } else if (prefix === '3275') {
                region = 'Kota Bekasi';
            } else if (prefix.startsWith('32')) {
                region = 'wilayah Jawa Barat lainnya';
            } else if (prefix.startsWith('31')) {
                region = 'DKI Jakarta';
            }

            errorMessage.textContent = `NIK tidak memenuhi syarat: Terdeteksi NIK dari ${region} (Kode: ${prefix}). Pemilihan Kepala Daerah ini hanya diperuntukkan bagi pemilih ber-KTP Kabupaten Bogor (Kode resmi NIK: 3201).`;
            errorBox.classList.remove('hidden');
            return;
        }

        btnVerify.disabled = true;
        label.classList.add('hidden');
        spinner.classList.remove('hidden');

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('{{ route("voting-booth.verify-nik") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ nik: nik })
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                errorMessage.textContent = data.message || 'NIK tidak valid atau tidak memenuhi syarat memilih.';
                errorBox.classList.remove('hidden');
                return;
            }

            // Success: Display eligible voter summary and store candidate data scoped to village
            currentVerifiedNik = nik;
            currentVoterVillage = data.voter.village || '';
            currentVoterDistrict = data.voter.district || '';
            currentCandidates = data.candidates || [];

            document.getElementById('voterName').textContent = data.voter.name;
            document.getElementById('voterMaskedNik').textContent = data.voter.masked_nik;
            document.getElementById('voterDistrict').textContent = data.voter.district;
            if (document.getElementById('voterVillage')) {
                document.getElementById('voterVillage').textContent = data.voter.village;
            }
            document.getElementById('voterTps').textContent = data.voter.tps;
            eligibleBox.classList.remove('hidden');

        } catch (err) {
            errorMessage.textContent = 'Terjadi gangguan jaringan saat memverifikasi NIK. Silakan coba lagi.';
            errorBox.classList.remove('hidden');
        } finally {
            btnVerify.disabled = false;
            label.classList.remove('hidden');
            spinner.classList.add('hidden');
        }
    };

    // Switch from Verification Screen to Ballot Screen
    window.boothProceedToBallot = function() {
        document.getElementById('stepVerification').classList.add('hidden');
        document.getElementById('stepBallot').classList.remove('hidden');

        const voterDisplay = document.getElementById('ballotVoterDisplay');
        const voterName = document.getElementById('voterName')?.textContent || '';
        if (voterDisplay) {
            voterDisplay.textContent = voterName;
        }

        const village = document.getElementById('voterVillage')?.textContent || currentVoterVillage || '';
        const district = document.getElementById('voterDistrict')?.textContent || currentVoterDistrict || '';
        const regionDisplay = document.getElementById('ballotRegionDisplay');
        if (regionDisplay) {
            regionDisplay.textContent = (village && village !== '-' && village !== 'Semua Desa')
                ? (village + ' (' + district + ')')
                : district;
        }

        const headerBadge = document.getElementById('ballotHeaderBadge');
        const headerTitle = document.getElementById('ballotHeaderTitle');
        if (village && village !== '-' && village !== 'Semua Desa') {
            if (headerBadge) headerBadge.textContent = 'SURAT SUARA PEMILIHAN KEPALA DESA';
            if (headerTitle) headerTitle.textContent = (village + ' - KECAMATAN ' + district).toUpperCase();
        } else {
            if (headerBadge) headerBadge.textContent = 'SURAT SUARA PEMILIHAN KEPALA DESA';
            if (headerTitle) headerTitle.textContent = 'PEMILIHAN KEPALA DESA KABUPATEN BOGOR';
        }

        // Render candidates matching the voter's village
        renderCandidateCards();

        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    // Reset back to Step 1
    window.boothResetToVerification = function() {
        document.getElementById('stepBallot').classList.add('hidden');
        document.getElementById('stepVerification').classList.remove('hidden');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    // Open Confirmation Modal. The candidate object is resolved from
    // currentCandidates and its names are injected via textContent, so attack
    // strings inside candidate names can never execute as markup.
    window.boothPromptVote = function(candidate) {
        if (!candidate || !candidate.id) return;

        selectedCandidateId = candidate.id;

        document.getElementById('confirmBallotNum').textContent = String(candidate.ballot_number).padStart(2, '0');
        document.getElementById('confirmCandidateName').textContent =
            candidate.bupati_name + (candidate.vice_bupati_name ? ' & ' + candidate.vice_bupati_name : '');
        document.getElementById('modalConfirmVote').classList.remove('hidden');
    };

    // Delegated ballot click: resolve the candidate from currentCandidates
    // instead of trusting inline per-card handlers.
    document.getElementById('ballotCandidatesGrid')?.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-booth-vote]');
        if (!btn) return;

        const candidateId = Number(btn.getAttribute('data-booth-vote'));
        const candidate = (currentCandidates || []).find(function(c) { return c.id === candidateId; });
        if (candidate) {
            window.boothPromptVote(candidate);
        }
    });

    // Close Confirmation Modal
    window.boothCloseConfirmModal = function() {
        document.getElementById('modalConfirmVote').classList.add('hidden');
    };

    // Execute Vote Submission
    window.boothExecuteVote = async function() {
        if (!currentVerifiedNik || !selectedCandidateId) return;

        const btn = document.getElementById('btnSubmitFinalVote');
        const label = document.getElementById('btnSubmitFinalLabel');
        const spinner = document.getElementById('btnSubmitFinalSpinner');

        btn.disabled = true;
        label.classList.add('hidden');
        spinner.classList.remove('hidden');

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('{{ route("voting-booth.submit-vote") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    nik: currentVerifiedNik,
                    candidate_id: selectedCandidateId
                })
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                alert(data.message || 'Gagal menyimpan suara.');
                btn.disabled = false;
                label.classList.remove('hidden');
                spinner.classList.add('hidden');
                window.boothCloseConfirmModal();
                return;
            }

            // Success: Reveal Receipt
            window.boothCloseConfirmModal();
            document.getElementById('stepBallot').classList.add('hidden');
            document.getElementById('stepSuccess').classList.remove('hidden');

            document.getElementById('receiptCode').textContent = data.receipt.code;
            document.getElementById('receiptTime').textContent = data.receipt.timestamp;
            const receiptVillage = data.receipt.village && data.receipt.village !== '-' ? data.receipt.village + ', ' : '';
            document.getElementById('receiptRegion').textContent = receiptVillage + data.receipt.district + ' (' + data.receipt.tps + ')';

            window.scrollTo({ top: 0, behavior: 'smooth' });

            // Start 10-second countdown to reset
            let secondsLeft = 10;
            const timerEl = document.getElementById('countdownTimer');
            countdownInterval = setInterval(function() {
                secondsLeft--;
                if (timerEl) timerEl.textContent = secondsLeft;
                if (secondsLeft <= 0) {
                    clearInterval(countdownInterval);
                    window.location.href = '{{ route("landing") }}';
                }
            }, 1000);

        } catch (err) {
            alert('Terjadi kesalahan jaringan saat menyimpan suara. Silakan coba lagi.');
            btn.disabled = false;
            label.classList.remove('hidden');
            spinner.classList.add('hidden');
        }
    };
})();
</script>
@endpush

