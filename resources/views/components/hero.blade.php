<!-- Hero Component: Institutional Hero Section (F2) -->
<!-- Target File: resources/views/components/hero.blade.php -->
<section id="beranda" class="relative w-full overflow-hidden bg-gradient-to-b from-surface-container-low via-surface to-surface pb-24 pt-12 md:pt-16">
    <!-- Topographic Curve Decorative Background -->
    <div class="absolute inset-0 pointer-events-none opacity-40" aria-hidden="true">
        <svg class="w-full h-full" fill="none" viewBox="0 0 1440 600" xmlns="http://www.w3.org/2000/svg">
            <path d="M-80 320C120 280 240 400 480 350C720 300 860 160 1140 220C1320 260 1480 180 1560 210V600H-80V320Z" 
                  fill="url(#topo-gradient)" 
                  opacity="0.4"></path>
            <path d="M-40 440C160 390 320 480 600 430C880 380 980 290 1260 330C1400 350 1500 310 1580 320V600H-40V440Z" 
                  fill="url(#topo-gradient)" 
                  opacity="0.3"></path>
            <defs>
                <linearGradient id="topo-gradient" x1="720" y1="150" x2="720" y2="600" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#ffb3b2" stop-opacity="0.25"></stop>
                    <stop offset="1" stop-color="#f7f9fb" stop-opacity="0"></stop>
                </linearGradient>
            </defs>
        </svg>
    </div>

    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter items-center">
            <!-- Left Column: Copy & CTAs (7 / 12 cols) -->
            <div class="lg:col-span-7 flex flex-col items-start gap-space-md">
                <!-- Verified Institutional Super-Title Badge -->
                <div class="inline-flex items-center gap-space-xs px-3 py-1.5 rounded-full bg-primary-fixed text-primary">
                    <span class="material-symbols-outlined text-body-md" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">verified</span>
                    <span class="font-label-badge text-label-badge uppercase tracking-wider">
                        PORTAL RESMI PEMILIHAN ELEKTRONIK KABUPATEN BOGOR
                    </span>
                </div>

                <!-- Display Headline -->
                <h1 class="font-display text-display-mobile md:text-display text-on-surface font-extrabold tracking-tight" 
                    title="E-Voting Kabupaten Bogor yang Aman, Mudah, dan Transparan"
                    aria-label="E-Voting Kabupaten Bogor yang Aman, Mudah, dan Transparan">
                    <span class="sr-only">E-Voting Kabupaten Bogor yang Aman, Mudah, dan Transparan</span>
                    <span aria-hidden="true">E-Voting Kabupaten Bogor yang <span class="text-primary-container underline decoration-secondary-container decoration-4 underline-offset-8">Aman, Mudah,</span> dan Transparan</span>
                </h1>

                <!-- Body Description -->
                <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl leading-relaxed">
                    Gunakan hak pilih Anda dengan sistem digital resmi. Satu NIK Satu Suara, langsung tanpa perlu daftar akun pemilih mandiri guna menjaga kedaulatan warga Tegar Beriman.
                </p>

                <!-- Dual CTAs -->
                <div class="flex flex-wrap items-center gap-space-md pt-space-sm w-full sm:w-auto">
                    <!-- Primary CTA -->
                    <a href="#cek-status" 
                       class="inline-flex items-center justify-center gap-space-xs bg-primary-container text-on-primary px-6 py-3.5 rounded shadow-md hover:bg-primary transition-all font-label-md text-label-md">
                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">person_search</span>
                        <span>Cek Status Suara</span>
                    </a>

                    <!-- Secondary CTA -->
                    <a href="#cara-memilih" 
                       class="inline-flex items-center justify-center gap-space-xs bg-surface-container-lowest text-primary border border-outline-variant px-6 py-3.5 rounded shadow-sm hover:bg-surface-container transition-all font-label-md text-label-md">
                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">menu_book</span>
                        <span>Lihat Cara Memilih</span>
                    </a>
                </div>

                <!-- Institutional Trust Badges Row -->
                <div class="flex items-center gap-space-lg pt-space-xs text-on-surface-variant">
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-secondary text-body-lg" aria-hidden="true">shield</span>
                        <span class="font-label-sm text-label-sm">Enkripsi SHA-256</span>
                    </div>
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-secondary text-body-lg" aria-hidden="true">fingerprint</span>
                        <span class="font-label-sm text-label-sm">Otentikasi Dukcapil Terpadu</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Live Gateway & Minimap Silhouette Card (5 / 12 cols) -->
            <div class="lg:col-span-5 relative mt-8 lg:mt-0">
                <div class="relative w-full aspect-square max-w-md mx-auto bg-surface-container-lowest rounded-xl shadow-lg p-6 flex flex-col justify-between overflow-hidden">
                    <!-- Amber and Rose Glow Accent Gradients -->
                    <div class="absolute -right-12 -top-12 w-44 h-44 rounded-full bg-secondary-fixed/50 blur-2xl pointer-events-none" aria-hidden="true"></div>
                    <div class="absolute -left-12 -bottom-12 w-44 h-44 rounded-full bg-primary-fixed/40 blur-2xl pointer-events-none" aria-hidden="true"></div>

                    <!-- Mini Card Live Gateway Header -->
                    <div class="flex items-center justify-between relative z-10">
                        <div class="flex items-center gap-space-xs">
                            <span class="w-3 h-3 rounded-full bg-secondary animate-ping" aria-hidden="true"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-secondary -ml-2.5" aria-hidden="true"></span>
                            <span class="font-label-badge text-label-badge text-on-surface uppercase">Live Gateway</span>
                        </div>
                        <span class="font-label-sm text-label-sm px-2.5 py-0.5 rounded bg-surface-container-high text-tertiary">
                            Server Cibinong 01
                        </span>
                    </div>

                    <!-- Digital Silhouette Territorial Minimap SVG (Kabupaten Bogor) -->
                    <div class="relative my-4 flex-1 flex items-center justify-center">
                        <svg class="w-full h-full text-surface-container-highest" 
                             fill="currentColor" 
                             viewBox="0 0 320 240" 
                             aria-label="Peta Siluet Teritorial Kabupaten Bogor">
                            <!-- Territorial Outline Polygon -->
                            <polygon class="text-surface-container-high fill-current" 
                                     points="40,90 90,40 170,30 220,60 280,80 290,140 250,190 200,210 130,220 70,180 30,130">
                            </polygon>

                            <!-- Highlighted Central Electoral District Area -->
                            <path class="text-primary-fixed fill-current opacity-80" 
                                  d="M120,70 L140,80 L160,65 L180,85 L200,95 L180,120 L150,130 L130,110 Z">
                            </path>

                            <!-- Strategic Territorial Coordinate Hubs -->
                            <!-- Cibinong / Pemkab HQ -->
                            <circle class="fill-primary animate-pulse" cx="160" cy="85" r="5"></circle>
                            <text class="font-label-sm fill-primary font-bold text-[10px]" x="170" y="88">Cibinong</text>

                            <!-- Gunung Putri -->
                            <circle class="fill-secondary" cx="210" cy="95" r="4"></circle>
                            <text class="font-label-sm fill-on-surface font-semibold text-[9px]" x="218" y="98">Gunung Putri</text>

                            <!-- Leuwiliang -->
                            <circle class="fill-secondary" cx="110" cy="115" r="4"></circle>
                            <text class="font-label-sm fill-on-surface font-semibold text-[9px]" x="75" y="118">Leuwiliang</text>

                            <!-- Cisarua / Puncak -->
                            <circle class="fill-secondary" cx="190" cy="160" r="4"></circle>
                            <text class="font-label-sm fill-on-surface font-semibold text-[9px]" x="145" y="165">Cisarua / Puncak</text>

                            <!-- Cariu -->
                            <circle class="fill-secondary" cx="240" cy="120" r="4"></circle>
                            <text class="font-label-sm fill-on-surface font-semibold text-[9px]" x="246" y="123">Cariu</text>
                        </svg>
                    </div>

                    <!-- Security Protocol Active Footer Banner -->
                    <div class="relative z-10 bg-surface-container p-3 rounded flex items-center justify-between">
                        <div class="flex items-center gap-space-xs">
                            <span class="material-symbols-outlined text-primary text-headline-sm" aria-hidden="true">lock</span>
                            <div>
                                <div class="font-label-sm text-label-sm font-bold text-on-surface">Protokol Keamanan Aktif</div>
                                <div class="font-body-sm text-body-sm text-on-surface-variant">Kriptografi Asimetris 256-Bit</div>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-secondary text-headline-sm" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">check_circle</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
