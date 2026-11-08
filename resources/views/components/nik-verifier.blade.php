<!-- NIK Verification Widget: Interactive NIK Verification (F3) -->
<!-- Target File: resources/views/components/nik-verifier.blade.php -->
<section id="cek-status" class="w-full bg-surface-container-low border-b border-outline-variant/40">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin py-14 md:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16">
            <!-- Context Column -->
            <div class="lg:col-span-5" data-reveal>
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                    Daftar Pemilih Tetap
                </p>
                <h2 class="mt-3 text-2xl md:text-3xl font-bold tracking-tight text-on-surface">
                    Cek status pemilih
                </h2>
                <p class="mt-4 text-[15px] leading-relaxed text-on-surface-variant">
                    Masukkan NIK untuk melihat apakah Anda terdaftar pada DPT, sudah menggunakan hak suara, atau pemungutan suara di wilayah Anda sedang berlangsung.
                </p>
                <p class="mt-6 flex items-start gap-2 text-[13px] leading-relaxed text-on-surface-variant">
                    <svg class="w-4 h-4 text-primary shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="4" y="10" width="16" height="10" rx="2" />
                        <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                    </svg>
                    <span>NIK hanya dipakai untuk mencocokkan data DPT. Tidak disimpan dan tidak ditampilkan ke publik.</span>
                </p>
            </div>

            <!-- Form and Result Column -->
            <div class="lg:col-span-7" data-reveal="scale" style="--reveal-delay: 120ms">
                <form id="formCekNik" class="flex flex-col gap-1.5" novalidate onsubmit="event.preventDefault(); window.simulasiCekNik();">
                    <label for="inputNik" class="text-[13px] font-semibold text-on-surface">
                        Nomor Induk Kependudukan (NIK)
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input id="inputNik"
                               maxlength="16"
                               type="text"
                               inputmode="numeric"
                               enterkeyhint="done"
                               placeholder="16 digit NIK"
                               required
                               autocomplete="off"
                               aria-describedby="nikHelp"
                               class="w-full h-12 px-3 rounded bg-surface-container-lowest text-on-surface placeholder:text-outline border border-outline-variant focus:outline-none focus:ring-2 focus:ring-primary-container font-body-md text-body-md" />
                        <button type="submit"
                                id="nikSubmitBtn"
                                class="h-12 px-6 bg-primary-container text-on-primary rounded font-semibold text-[14px] hover:bg-primary shadow-sm flex items-center justify-center cursor-pointer shrink-0 disabled:opacity-60 disabled:cursor-wait transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none w-full sm:w-auto">
                            <span id="nikSubmitLabel">Lacak Status</span>
                            <span id="nikSubmitSpinner" class="hidden items-center gap-2">
                                <span class="w-4 h-4 rounded-full border-2 border-on-primary/40 border-t-on-primary animate-spin motion-reduce:animate-none" aria-hidden="true"></span>
                                <span>Memeriksa</span>
                            </span>
                        </button>
                    </div>
                    <p id="nikHelp" class="text-[12px] leading-5 text-on-surface-variant">
                        Angka saja, tanpa spasi atau tanda baca.
                    </p>
                    <div id="nikValidationFeedback" class="hidden mt-1 text-error font-body-sm text-body-sm flex items-center gap-1.5" role="alert">
                        <span id="nikValidationMessage">Mohon masukkan 16 digit NIK secara lengkap.</span>
                    </div>
                </form>

                <!-- Result Panel -->
                <div id="statusBoxContainer" class="mt-5 rounded-lg border border-outline-variant/60 bg-surface-container-lowest p-5" aria-live="polite">
                    <!-- Loading State -->
                    <div id="statusLoading" class="hidden flex flex-col gap-3" role="status">
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full border-2 border-outline-variant border-t-primary animate-spin motion-reduce:animate-none" aria-hidden="true"></span>
                            <p class="text-[14px] font-semibold text-on-surface">Memeriksa data pemilih...</p>
                        </div>
                        <p class="text-[13px] leading-relaxed text-on-surface-variant">Mencocokkan NIK dengan DPT Kabupaten Bogor.</p>
                    </div>

                    <!-- Idle State -->
                    <div id="statusIdle">
                        <p class="text-[14px] font-semibold text-on-surface">Belum ada pengecekan</p>
                        <p class="mt-0.5 text-[13px] leading-relaxed text-on-surface-variant">Hasil akan muncul di sini setelah NIK diperiksa.</p>
                    </div>

                    <div id="statusContent" class="hidden">
                        <!-- State 1: Terdaftar, Belum Memilih -->
                        <div id="status-panel-belum" class="status-state-panel flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[15px] font-bold text-on-surface">Terdaftar – Hak Suara Aktif (Kuota: 1)</span>
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-primary">
                                            <span class="w-1.5 h-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
                                            BELUM MEMILIH
                                        </span>
                                    </div>
                                    <p id="statusDescBelum" class="mt-1 text-[13px] leading-relaxed text-on-surface-variant">
                                        NIK valid terdata pada DPT Kecamatan Cibinong, TPS 014. Hak suara Anda belum digunakan.
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a id="btnDirectBilik" href="{{ route('voting-booth.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-brand-900 text-white font-bold text-[13px] hover:bg-brand-950 shadow-sm cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-900 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:transform-none">
                                    <span>Masuk Bilik Suara</span> →
                                </a>
                                <a href="#cara-memilih" class="hidden sm:inline-flex items-center gap-1 text-[13px] font-semibold text-primary whitespace-nowrap hover:underline">
                                    <span>Buka Panduan Bilik</span>
                                </a>
                            </div>
                        </div>

                        <!-- State 2: Sudah Memilih -->
                        <div id="status-panel-sudah" class="status-state-panel hidden flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[15px] font-bold text-on-surface">Sudah Memilih – Suara Sah</span>
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-primary">
                                            <span class="w-1.5 h-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
                                            TERVERIFIKASI
                                        </span>
                                    </div>
                                    <p id="statusDescSudah" class="mt-1 text-[13px] leading-relaxed text-on-surface-variant">
                                        Hak suara Anda sudah digunakan dan tercatat pada pukul 09.42 WIB. Terima kasih atas partisipasi Anda.
                                    </p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 text-[12px] font-semibold text-on-surface-variant whitespace-nowrap shrink-0">
                                <span>Pilihan Terkunci</span>
                            </span>
                        </div>

                        <!-- State 3: NIK Tidak Ditemukan -->
                        <div id="status-panel-tidak" class="status-state-panel hidden flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[15px] font-bold text-on-surface">NIK Tidak Ditemukan</span>
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-error">
                                            <span class="w-1.5 h-1.5 rounded-full bg-error" aria-hidden="true"></span>
                                            PERIKSA KEMBALI
                                        </span>
                                    </div>
                                    <p id="statusDescTidak" class="mt-1 text-[13px] leading-relaxed text-on-surface-variant">
                                        NIK belum terdaftar pada DPT Kabupaten Bogor. Pastikan 16 digit sudah benar atau hubungi petugas DPT kecamatan setempat.
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        onclick="if(window.openCitizenReportModal){ window.openCitizenReportModal(document.getElementById('inputNik')?.value || ''); }"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 text-red-800 text-[12px] font-bold border border-red-200 hover:bg-red-100 cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                    <svg class="size-3.5 text-red-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4.5 13.5a2.5 2.5 0 0 1 0-4.5" />
                                        <path d="M4.5 9h2.2l8-4.2a.8.8 0 0 1 1.2.7v12a.8.8 0 0 1-1.2.7l-8-4.2H4.5" />
                                        <path d="M6.7 9v6" />
                                        <path d="M15.9 9.2a2.8 2.8 0 0 1 0 5.6" />
                                        <path d="M8.5 14.8l1.2 4.2a.7.7 0 0 0 .7.5h1.2a.5.5 0 0 0 .5-.6l-.9-4.1" />
                                        <path d="M19 7l2-1.5" />
                                        <path d="M20 12h2.5" />
                                        <path d="M19 17l2 1.5" />
                                    </svg>
                                    <span>Pindah Domisili? Lapor di Sini</span>
                                </button>
                                <a href="#faq" class="inline-flex items-center gap-1 text-[13px] font-semibold text-primary whitespace-nowrap shrink-0 hover:underline">
                                    <span>Petunjuk Bantuan</span>
                                </a>
                            </div>
                        </div>

                        <!-- State 4: Sedang Berlangsung -->
                        <div id="status-panel-proses" class="status-state-panel hidden flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span id="statusTitleProses" class="text-[15px] font-bold text-on-surface">Terdaftar – Sedang Berlangsung</span>
                                        <span id="statusBadgeProses" class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-primary">
                                            <span class="w-1.5 h-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
                                            <span id="statusBadgeProsesText">BILIK DIBUKA</span>
                                        </span>
                                    </div>
                                    <p id="statusDescProses" class="mt-1 text-[13px] leading-relaxed text-on-surface-variant">
                                        Pemungutan suara di wilayah Anda dibuka sampai pukul 16.00 WIB. Gunakan hak suara di TPS atau perangkat terdaftar.
                                    </p>
                                </div>
                            </div>
                            <a id="btnMasukBilikDigital" href="{{ route('voting-booth.index') }}" class="inline-flex items-center justify-center h-9 px-4 rounded bg-primary-container text-on-primary text-[13px] font-semibold whitespace-nowrap shrink-0 hover:bg-primary shadow-sm cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                                Masuk Bilik Digital
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Demo-only state switcher, hidden unless ?demo=1 -->
                <div id="demoControls" class="hidden mt-4 pt-4 border-t border-outline-variant/50">
                    <p class="text-[12px] text-on-surface-variant">Mode demo. Pilih contoh status:</p>
                    <div id="statusTabs" class="flex flex-wrap gap-2 mt-2">
                        <button id="tabStatus-belum" data-state="belum" type="button" class="status-tab-btn px-3 py-1.5 rounded border border-outline-variant text-[12px] font-semibold bg-surface-container-lowest text-on-surface hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none" onclick="window.tampilkanStatus('belum')">
                            1. Terdaftar - Belum Memilih
                        </button>
                        <button id="tabStatus-sudah" data-state="sudah" type="button" class="status-tab-btn px-3 py-1.5 rounded border border-outline-variant text-[12px] font-semibold bg-surface-container-lowest text-on-surface hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none" onclick="window.tampilkanStatus('sudah')">
                            2. Sudah Memilih
                        </button>
                        <button id="tabStatus-tidak" data-state="tidak" type="button" class="status-tab-btn px-3 py-1.5 rounded border border-outline-variant text-[12px] font-semibold bg-surface-container-lowest text-on-surface hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none" onclick="window.tampilkanStatus('tidak')">
                            3. NIK Tidak Ditemukan
                        </button>
                        <button id="tabStatus-proses" data-state="proses" type="button" class="status-tab-btn px-3 py-1.5 rounded border border-outline-variant text-[12px] font-semibold bg-surface-container-lowest text-on-surface hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none" onclick="window.tampilkanStatus('proses')">
                            4. Sedang Berlangsung
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
