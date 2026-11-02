<!-- NIK Verification Widget: Interactive NIK Verification (F3) -->
<!-- Target File: resources/views/components/nik-verifier.blade.php -->
<section id="cek-status" class="w-full bg-surface py-space-xl relative z-20">
    <div class="max-w-5xl mx-auto px-margin-mobile lg:px-margin -mt-20">
        <div class="bg-surface-container-lowest rounded-xl shadow-xl p-6 sm:p-10 flex flex-col gap-space-lg">
            <!-- Widget Header -->
            <div class="flex flex-col items-start gap-space-xs">
                <span class="px-2.5 py-1 rounded bg-error-container text-on-error-container font-label-badge text-label-badge uppercase tracking-wider">
                    PELACAKAN HAK SUARA
                </span>
                <h2 class="font-headline-md text-headline-md text-on-surface font-bold">
                    Cek Status Pemilih Berdasarkan NIK
                </h2>
                <p class="font-body-md text-body-md text-on-surface-variant">
                    Sistem terhubung langsung dengan basis data DPT Kabupaten Bogor tanpa syarat registrasi akun.
                </p>
            </div>

            <!-- NIK Search Form -->
            <form id="formCekNik" class="flex flex-col sm:flex-row gap-space-sm items-stretch" onsubmit="event.preventDefault(); window.simulasiCekNik();">
                <div class="relative flex-1">
                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline" aria-hidden="true">badge</span>
                    <!-- Attribute ordering: id="inputNik" must precede maxlength="16" for E2E regex compatibility -->
                    <input id="inputNik" 
                           maxlength="16" 
                           type="text" 
                           inputmode="numeric" 
                           placeholder="Masukkan 16 Digit NIK Anda (contoh: 3201xxxxxxxxxxxx)" 
                           required 
                           autocomplete="off"
                           class="w-full h-12 pl-12 pr-4 bg-surface-container-lowest text-on-surface placeholder:text-outline rounded focus:outline-none focus:ring-2 focus:ring-primary-container font-body-md text-body-md shadow-sm border border-outline-variant" />
                </div>
                <button type="submit" 
                        class="h-12 px-8 bg-primary-container text-on-primary rounded font-label-md text-label-md hover:bg-primary transition-colors flex items-center justify-center gap-space-xs shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-lg" aria-hidden="true">search</span>
                    <span>Lacak Status</span>
                </button>
            </form>

            <!-- Inline Validation Alert (Hidden by default) -->
            <div id="nikValidationFeedback" class="hidden -mt-2 text-error font-body-sm text-body-sm flex items-center gap-1.5" role="alert">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">error</span>
                <span id="nikValidationMessage">Mohon masukkan 16 digit NIK secara lengkap.</span>
            </div>

            <!-- Interactive Simulation State Switcher Tabs (4 States) -->
            <div class="flex flex-col gap-space-sm pt-space-xs">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <span class="font-label-md text-label-md text-on-surface font-semibold">
                        Simulasi Respons Sistem (Klik untuk melihat variasi status):
                    </span>
                    <div id="statusTabs" class="flex flex-wrap gap-1.5">
                        <button id="tabStatus-belum" 
                                data-state="belum" 
                                type="button" 
                                class="status-tab-btn px-3 py-1 rounded font-label-sm text-label-sm bg-primary-fixed text-on-primary-fixed font-bold hover:opacity-90 transition-colors" 
                                onclick="window.tampilkanStatus('belum')">
                            1. Terdaftar - Belum Memilih
                        </button>
                        <button id="tabStatus-sudah" 
                                data-state="sudah" 
                                type="button" 
                                class="status-tab-btn px-3 py-1 rounded font-label-sm text-label-sm bg-surface-container-high text-on-surface hover:bg-surface-container-highest transition-colors" 
                                onclick="window.tampilkanStatus('sudah')">
                            2. Sudah Memilih
                        </button>
                        <button id="tabStatus-tidak" 
                                data-state="tidak" 
                                type="button" 
                                class="status-tab-btn px-3 py-1 rounded font-label-sm text-label-sm bg-surface-container-high text-on-surface hover:bg-surface-container-highest transition-colors" 
                                onclick="window.tampilkanStatus('tidak')">
                            3. NIK Tidak Ditemukan
                        </button>
                        <button id="tabStatus-proses" 
                                data-state="proses" 
                                type="button" 
                                class="status-tab-btn px-3 py-1 rounded font-label-sm text-label-sm bg-surface-container-high text-on-surface hover:bg-surface-container-highest transition-colors" 
                                onclick="window.tampilkanStatus('proses')">
                            4. Sedang Berlangsung
                        </button>
                    </div>
                </div>

                <!-- Dynamic Response Status Box Container -->
                <div id="statusBoxContainer" class="p-5 rounded-lg bg-surface-container transition-all">
                    <div id="statusContent">
                        <!-- State 1: Terdaftar – Belum Memilih (Active by Default) -->
                        <div id="status-panel-belum" class="status-state-panel flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                            <div class="flex items-start gap-space-sm">
                                <span class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-secondary text-headline-sm" aria-hidden="true">how_to_vote</span>
                                </span>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-space-xs flex-wrap">
                                        <span class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                            Terdaftar – Hak Suara Aktif
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-label-badge bg-secondary-container text-on-secondary font-bold uppercase">
                                            BELUM MEMILIH
                                        </span>
                                    </div>
                                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                                        NIK valid terdata pada DPT Kecamatan Cibinong, TPS 014. Hak suara Anda belum digunakan.
                                    </p>
                                </div>
                            </div>
                            <a href="#cara-memilih" class="inline-flex items-center justify-center px-4 py-2 rounded bg-primary text-on-primary font-label-sm text-label-sm shrink-0 hover:bg-primary-container transition-colors">
                                Buka Panduan Bilik
                            </a>
                        </div>

                        <!-- State 2: Sudah Memilih – Suara Sah (Hidden initially) -->
                        <div id="status-panel-sudah" class="status-state-panel hidden flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                            <div class="flex items-start gap-space-sm">
                                <span class="w-10 h-10 rounded-full bg-surface-container-highest flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-secondary text-headline-sm" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">check_circle</span>
                                </span>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-space-xs flex-wrap">
                                        <span class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                            Sudah Memilih – Suara Sah
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-label-badge bg-surface-container-highest text-secondary font-bold uppercase">
                                            TERVERIFIKASI
                                        </span>
                                    </div>
                                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                                        Hak suara Anda telah digunakan dan tercatat di server blockchain pemilu pada pukul 09:42:15 WIB. Terima kasih atas partisipasi Anda!
                                    </p>
                                </div>
                            </div>
                            <div class="inline-flex items-center gap-1 font-label-sm text-label-sm text-secondary shrink-0 font-bold">
                                <span class="material-symbols-outlined text-body-md" aria-hidden="true">lock</span>
                                <span>Pilihan Terkunci</span>
                            </div>
                        </div>

                        <!-- State 3: NIK Tidak Ditemukan (Hidden initially) -->
                        <div id="status-panel-tidak" class="status-state-panel hidden flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                            <div class="flex items-start gap-space-sm">
                                <span class="w-10 h-10 rounded-full bg-error-container flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-error text-headline-sm" aria-hidden="true">error</span>
                                </span>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-space-xs flex-wrap">
                                        <span class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                            NIK Tidak Ditemukan
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-label-badge bg-error text-on-error font-bold uppercase">
                                            PERIKSA KEMBALI
                                        </span>
                                    </div>
                                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                                        NIK belum terdaftar di DPT Pemilu Kab. Bogor. Pastikan 16 digit telah sesuai atau hubungi petugas DPT kecamatan setempat.
                                    </p>
                                </div>
                            </div>
                            <a href="#faq" class="inline-flex items-center justify-center px-4 py-2 rounded bg-surface-container-high text-on-surface font-label-sm text-label-sm shrink-0 hover:bg-surface-container-highest transition-colors">
                                Petunjuk Bantuan
                            </a>
                        </div>

                        <!-- State 4: Terdaftar – Sedang Berlangsung (Hidden initially) -->
                        <div id="status-panel-proses" class="status-state-panel hidden flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                            <div class="flex items-start gap-space-sm">
                                <span class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-secondary text-headline-sm animate-spin" aria-hidden="true">sync</span>
                                </span>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-space-xs flex-wrap">
                                        <span class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                            Terdaftar – Sedang Berlangsung
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-label-badge bg-secondary-container text-on-secondary font-bold uppercase">
                                            BILIK DIBUKA
                                        </span>
                                    </div>
                                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                                        Pemilihan pada wilayah Anda sedang dibuka hingga pukul 16.00 WIB. Segera gunakan hak suara Anda di TPS atau perangkat terdaftar.
                                    </p>
                                </div>
                            </div>
                            <button type="button" class="inline-flex items-center justify-center px-4 py-2 rounded bg-primary-container text-on-primary font-label-sm text-label-sm shrink-0 hover:bg-primary transition-colors cursor-pointer">
                                Masuk Bilik Digital
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Privacy & Security Guarantee Boxes (Dual Columns) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md pt-space-xs">
                <!-- Box 1: Privacy Guarantee -->
                <div class="p-4 rounded bg-surface-container-low flex items-start gap-space-sm border border-outline-variant/30">
                    <span class="material-symbols-outlined text-secondary text-headline-sm shrink-0 mt-0.5" aria-hidden="true">shield_lock</span>
                    <div class="flex flex-col">
                        <span class="font-label-md text-label-md text-on-surface font-bold">Privasi Terjaga</span>
                        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed mt-0.5">
                            Sistem HANYA menampilkan status partisipasi pemilu, BUKAN data identitas pribadi sensitif atau rekam pilihan pasangan calon Anda.
                        </p>
                    </div>
                </div>

                <!-- Box 2: Absolute Vote Security -->
                <div class="p-4 rounded bg-surface-container-low flex items-start gap-space-sm border border-outline-variant/30">
                    <span class="material-symbols-outlined text-primary-container text-headline-sm shrink-0 mt-0.5" aria-hidden="true">bolt</span>
                    <div class="flex flex-col">
                        <span class="font-label-md text-label-md text-on-surface font-bold">Keamanan Suara Mutlak</span>
                        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed mt-0.5">
                            Prinsip Satu NIK Satu Suara. Alamat IP perangkat dan token sesi penjelajah dicatat aman untuk mitigasi duplikasi pemungutan suara ganda.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
