/**
 * Minimap Component Engine: Leaflet.js Interactive Geospatial Integration
 * File: resources/js/components/minimap.js
 * Features: F8 (Minimap Section R2) & F9 (Map Provider Configuration)
 */

// Strategic Election and Civic Governance Command Centers in Cibinong
const COMMAND_CENTERS = [
    {
        nama: 'Kantor Bupati Bogor (Gedung Tegar Beriman)',
        kategori: 'Pusat Pemerintahan',
        lat: -6.4845,
        lng: 106.8340,
        alamat: 'Kompleks Pemkab Bogor, Jl. Raya Tegar Beriman No. 1, Cibinong',
        peran: 'Pusat Komando Wilayah & Posko Utama Pemantauan Pemilu Terpadu',
        icon: 'account_balance'
    },
    {
        nama: 'KPU Kabupaten Bogor',
        kategori: 'Penyelenggara Pemilu',
        lat: -6.4842,
        lng: 106.8302,
        alamat: 'Jl. Raya Tegar Beriman No. 35, Cibinong',
        peran: 'Komisi Pemilihan Umum — Tabulasi & Rekapitulasi Suara Kabupaten',
        icon: 'how_to_vote'
    },
    {
        nama: 'Bawaslu Kabupaten Bogor',
        kategori: 'Pengawas Pemilu',
        lat: -6.4862,
        lng: 106.8401,
        alamat: 'Kompleks Perkantoran Pemda Bogor, Cibinong',
        peran: 'Badan Pengawas Pemilu — Pengawasan & Penegasan Integritas Suara',
        icon: 'verified_user'
    },
    {
        nama: 'Data Center Diskominfo Kab. Bogor',
        kategori: 'Pusat Data & Server',
        lat: -6.4851,
        lng: 106.8348,
        alamat: 'Gedung Diskominfo Kab. Bogor, Jl. Tegar Beriman, Cibinong',
        peran: 'Server Gateway E-Voting & Pengamanan Infrastruktur Siber Terpusat',
        icon: 'dns'
    }
];

function participationColor(pct) {
    if (pct < 60.0) {
        return '#8B7170';
    }
    if (pct < 75.0) {
        return '#D97706';
    }
    return '#7B0E1E';
}

/**
 * Normalizes kecamatan names across differing administrative spellings
 * (e.g., 'Bojonggede' vs 'BOJONG GEDE', 'Gunung Putri' vs 'GUNUNG PUTRI').
 */
function normalizeKecamatanKey(name) {
    if (name === null || name === undefined) return '';
    return name.toString().toLowerCase().replace(/^kecamatan(\s+|$)/i, '').replace(/[\s\-_]+/g, '').trim();
}

class BogorMinimapController {
    constructor() {
        this.container = document.getElementById('bogor-minimap');
        if (!this.container) return;

        // Prevent redundant initialization
        if (this.container.dataset.minimapInitialized === 'true') return;

        this.map = null;
        this.tileLayer = null;
        this.markers = new Map();
        this.commandCenterMarkers = [];
        this.anchorMarker = null;
        this.activeMarkerEl = null;
        this.config = {};
        this.kecamatanList = [];

        this.panel = document.getElementById('minimapInfoPanel');
        this.panelContent = document.getElementById('mmPanelContent');
        this.panelKicker = document.getElementById('mmPanelKicker');
        this.btnOpenPanel = document.getElementById('btnOpenInfoPanel');
        this.btnClosePanel = document.getElementById('btnCloseInfoPanel');

        // Milestone M5: GeoJSON boundary layers and polygon styling
        this.geojsonUrl = this.container.dataset.geojsonUrl || this.container.dataset.boundaryUrl || '/geojson/bogor-kecamatan.geojson';
        this.geoJsonLayer = null;
        this.polygonLayers = new Map();
        this.selectedKecamatan = null;
        this.polygonStyles = {
            selected: {
                color: '#1D4ED8',
                weight: 2.5,
                opacity: 1.0,
                fillColor: '#2563EB',
                fillOpacity: 0.25
            },
            default: {
                color: '#60A5FA',
                weight: 1.0,
                opacity: 0.7,
                fillColor: '#3B82F6',
                fillOpacity: 0.10
            },
            hover: {
                color: '#2563EB',
                weight: 1.6,
                opacity: 0.9,
                fillColor: '#3B82F6',
                fillOpacity: 0.14
            },
            dimmed: {
                color: '#94a3b8',
                weight: 1.0,
                opacity: 0.25,
                fillColor: 'transparent',
                fillOpacity: 0.0
            }
        };

        this.init();
    }

    init() {
        // Safe JSON parsing of data attributes
        this.config = this.parseJson(this.container.dataset.config, {
            provider: 'osm',
            tileUrl: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            defaultLat: -6.5500,
            defaultLng: 106.8000,
            defaultZoom: 10,
            bounds: [[-6.80, 106.45], [-6.30, 107.15]]
        });

        this.kecamatanList = this.parseJson(this.container.dataset.kecamatan, []);
        this.paslonList = this.parseJson(
    this.container.dataset.paslon,
    []
);

        this.bindPanelControls();

        // Ensure Leaflet is loaded
        if (typeof window.L === 'undefined') {
            console.warn('[BogorMinimap] Leaflet.js library not yet detected. Deferring mount...');
            window.addEventListener('load', () => this.mountLeaflet());
            setTimeout(() => this.mountLeaflet(), 1000);
            return;
        }

        this.mountLeaflet();
    }

    parseJson(str, fallback) {
        if (!str) return fallback;
        try {
            return JSON.parse(str);
        } catch (e) {
            console.error('[BogorMinimap] JSON parse error on map data attribute:', e);
            return fallback;
        }
    }

    mountLeaflet() {
        if (!window.L || this.map) return;

        const L = window.L;
        const defaultLat = parseFloat(this.container.dataset.lat || this.config.defaultLat || -6.5500);
        const defaultLng = parseFloat(this.container.dataset.lng || this.config.defaultLng || 106.8000);
        const defaultZoom = parseInt(this.container.dataset.zoom || this.config.defaultZoom || 10, 10);
        const bounds = this.config.bounds || [[-6.80, 106.45], [-6.30, 107.15]];

        // Fallback tile URL if Mapbox is specified without an API key
        let tileUrl = this.config.tileUrl || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        if (this.config.provider === 'mapbox' && (!this.config.apiKey || this.config.apiKey.trim() === '')) {
            console.info('[BogorMinimap] Mapbox selected without API key. Falling back cleanly to OpenStreetMap.');
            tileUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        }

        try {
            // Leaflet Map Initialization with scroll hijacking prevention
            this.map = L.map('bogor-minimap', {
                center: [defaultLat, defaultLng],
                zoom: defaultZoom,
                minZoom: 9,
                maxZoom: 17,
                maxBounds: bounds,
                maxBoundsViscosity: 0.8,
                scrollWheelZoom: false, // Prevents unintended page scroll hijacking (F8 boundary)
                preferCanvas: true,
                zoomControl: true,
                attributionControl: false
            });

            // Keep OSM attribution visible, bottom-left so the side panel never covers it
            if (L.control && L.control.attribution) {
                L.control.attribution({
                    position: 'bottomleft',
                    prefix: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors | Pemkab Bogor'
                }).addTo(this.map);
            }

            // Tile Layer
            this.tileLayer = L.tileLayer(tileUrl, {
                maxZoom: 19,
                subdomains: 'abc'
            }).addTo(this.map);

            // Add markers & geospatial boundaries
            this.renderRegionAnchor();
            this.renderCommandCenters();
            this.renderKecamatanMarkers();
            this.loadGeoJsonBoundaries();

            // Toolbar buttons
            this.bindToolbarButtons(bounds);

            // Bi-directional sync with table & filters
            this.setupBiDirectionalSync();

            // Default panel state
            this.openPanel(this.renderOverviewHtml(), false);
            if (this.isMobileViewport()) {
                this.closePanel(false);
            }

            // Responsive map resize invalidation
            window.addEventListener('resize', () => {
                if (this.map) this.map.invalidateSize();
            });

            this.container.dataset.minimapInitialized = 'true';
            console.info('[BogorMinimap] Leaflet initialized successfully for Kabupaten Bogor.');
        } catch (err) {
            console.error('[BogorMinimap] Failed to mount Leaflet map:', err);
        }
    }

    isMobileViewport() {
        return window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches;
    }

    /* ------------------------------------------------------------------
     * Detail Info Panel
     * ------------------------------------------------------------------ */

  
bindPanelControls() {
    if (this.btnClosePanel) {
        this.btnClosePanel.addEventListener('click', () => this.closePanel());
    }

    if (this.btnOpenPanel) {
        this.btnOpenPanel.addEventListener('click', () => {
            this.openPanel(this.renderOverviewHtml());
        });
    }

    // Event delegation untuk tombol di panel kecamatan
    if (this.panelContent) {
        this.panelContent.addEventListener('click', (e) => {
            const centerEl = e.target.closest('[data-mm-center]');

            if (centerEl) {
                const center = COMMAND_CENTERS[
                    parseInt(centerEl.getAttribute('data-mm-center'), 10)
                ];

                if (center) {
                    this.showCommandCenter(center);
                }

                return;
            }

            // Tombol detail pasangan calon
            const detailPaslonEl = e.target.closest('[data-mm-detail-paslon]');

            if (detailPaslonEl) {
                const namaKecamatan = detailPaslonEl.dataset.mmDetailPaslon;
                this.openPaslonModal(namaKecamatan);
                return;
            }

            const syncEl = e.target.closest('[data-mm-sync-table]');

            if (syncEl) {
                this.scrollToTableRow(
                    syncEl.getAttribute('data-mm-sync-table')
                );
                return;
            }

            const backEl = e.target.closest('[data-mm-back-overview]');

            if (backEl) {
                this.clearActiveMarker();
                this.openPanel(this.renderOverviewHtml());
            }
        });
    }

    // Event untuk menutup modal
    const modal = document.getElementById('modalDetailPaslon');
    const btnClose = document.getElementById('btnCloseModalPaslon');

    if (btnClose) {
        btnClose.addEventListener('click', () => {
            this.closePaslonModal();
        });
    }

    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                this.closePaslonModal();
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            this.closePaslonModal();
        }
    });
}


    setKicker(text) {
        if (this.panelKicker) {
            this.panelKicker.textContent = text;
        }
    }

    swapContent(html, kicker) {
        if (!this.panelContent) return;
        if (kicker) {
            this.setKicker(kicker);
        }
        this.panelContent.innerHTML = `<div class="mm-content-swap">${html}</div>`;
    }

    openPanel(html, animate = true) {
        if (!this.panel) {
            // Harness/SSR-less environments: content may still update
            this.swapContent(html, null);
            return;
        }

        this.swapContent(html, null);

        this.panel.classList.remove('hidden');
        this.panel.style.display = 'flex';

        if (this.btnOpenPanel) {
            this.btnOpenPanel.classList.add('hidden');
            this.btnOpenPanel.classList.remove('flex');
        }

        if (animate) {
            this.panel.classList.remove('mm-panel-enter');
            void this.panel.offsetWidth;
            this.panel.classList.add('mm-panel-enter');
        }
    }

    closePanel(animated = true) {
        if (!this.panel) return;

        if (animated) {
            this.panel.classList.add('hidden');
        } else {
            this.panel.classList.add('hidden');
        }
        this.panel.style.display = 'none';

        if (this.btnOpenPanel) {
            this.btnOpenPanel.classList.remove('hidden');
            this.btnOpenPanel.classList.add('flex');
        }
    }

    renderOverviewHtml() {
        let totalDpt = 0;
        let totalSuara = 0;
        let totalTps = 0;

        this.kecamatanList.forEach((k) => {
            const suara = parseInt(k.suara_masuk || 0, 10);
            const pct = parseFloat(k.persentase || 0);
            const dpt = k.dpt ? parseInt(k.dpt, 10) : (pct > 0 ? Math.round(suara / (pct / 100)) : 0);

            totalDpt += dpt;
            totalSuara += suara;
            totalTps += parseInt(k.total_tps || 0, 10);
        });

        const partisipasi = totalDpt > 0 ? (totalSuara / totalDpt) * 100 : 0;
        const fmtPartisipasi = partisipasi.toFixed(1).replace('.', ',');
        const fmt = (n) => (n || 0).toLocaleString('id-ID');

        this.setKicker('Kabupaten Bogor');

        const centers = COMMAND_CENTERS.map((c, idx) => `
            <button type="button"
                    data-mm-center="${idx}"
                    class="group flex w-full items-start gap-2.5 rounded-lg border border-outline-variant/70 bg-surface px-3 py-2.5 text-left transition-colors hover:border-primary-fixed hover:bg-surface-container-low">
                <span class="material-symbols-outlined mt-0.5 text-[18px] text-secondary shrink-0" aria-hidden="true">${c.icon || 'account_balance'}</span>
                <span class="min-w-0">
                    <span class="block text-[13px] font-semibold text-on-surface leading-snug group-hover:text-primary transition-colors">${c.nama}</span>
                    <span class="mt-0.5 block text-[11px] leading-snug text-on-surface-variant truncate">${c.alamat}</span>
                </span>
                <svg class="ml-auto mt-0.5 w-4 h-4 text-outline shrink-0 group-hover:text-primary transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        `).join('');

        return `
            <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-outline">40 kecamatan</p>
            <h5 class="mt-1 text-xl font-bold tracking-tight text-on-surface">Kabupaten Bogor</h5>
            <p class="mt-1.5 text-[13px] leading-relaxed text-on-surface-variant">
                Klik pin bernomor untuk detail kecamatan, atau pin teardrop untuk pusat administrasi.
            </p>

            <div class="mt-4">
                <p class="mb-2 text-[11px] font-bold uppercase tracking-[0.1em] text-outline">Alamat pusat administrasi</p>
                <div class="space-y-2" role="list">${centers}</div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-outline-variant/60 pt-4">
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">DPT</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface">${fmt(totalDpt)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Suara Masuk</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface">${fmt(totalSuara)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Total TPS</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface">${fmt(totalTps)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Partisipasi</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-secondary">${fmtPartisipasi}%</dd>
                </div>
            </dl>
        `;
    }

    renderKecamatanHtml(data) {
        const { k, index, colorHex, pct } = data;
        const fmt = (n) => (n || 0).toLocaleString('id-ID');
        const pctText = `${pct.toString().replace('.', ',')}%`;
        const dpt = k.dpt ? parseInt(k.dpt, 10) : (pct > 0 ? Math.round((k.suara_masuk || 0) / (pct / 100)) : 0);

        this.setKicker('Detail Kecamatan');

        const noBadge = String(index).padStart(2, '0');

        return `
            <div class="flex items-start gap-2.5">
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-full px-1.5 text-[12px] font-extrabold text-white shrink-0" style="background:${colorHex}">
                    ${noBadge}
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-outline">${k.dapil || 'Kabupaten Bogor'}</p>
                    <h5 class="text-lg font-bold tracking-tight text-on-surface leading-tight truncate">${k.nama}</h5>
                </div>
            </div>

            <span class="mt-2.5 inline-flex items-center gap-1.5 rounded-full bg-surface-container-high/70 px-2.5 py-1 text-[11px] font-bold text-on-surface whitespace-nowrap">
                <span class="w-2 h-2 rounded-full" style="background:${colorHex}"></span>
                ${k.status || 'Berlangsung'}
            </span>

            <div class="mt-4">
                <div class="flex items-end justify-between">
                    <span class="text-[12px] font-semibold text-on-surface-variant">Partisipasi</span>
                    <span class="text-2xl font-extrabold tracking-tight" style="color:${colorHex}">${pctText}</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-surface-container-highest" role="progressbar" aria-valuenow="${Math.round(Math.min(100, Math.max(0, pct)))}" aria-valuemin="0" aria-valuemax="100" aria-label="Partisipasi ${k.nama}">
                    <div class="h-full rounded-full transition-all duration-700" style="width:${Math.min(100, Math.max(0, pct))}%; background:${colorHex}"></div>
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Suara Masuk</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface tabular-nums">${fmt(k.suara_masuk)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">DPT</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface tabular-nums">${fmt(dpt)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Total TPS</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface tabular-nums">${fmt(k.total_tps)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Dapil</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface">${k.dapil || '-'}</dd>
                </div>
            </dl>

            <button type="button"
                    data-mm-sync-table="${k.nama}"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 h-9 rounded-lg border border-outline-variant bg-surface-container-lowest text-[12px] font-bold text-primary hover:bg-surface-container transition-all active:scale-[0.98] cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M7 12h10M10 18h4"/></svg>
                Sorot di Tabel Rekapitulasi
            </button>

            <button type="button"
        data-mm-detail-paslon="${this.escapeHtml(k.nama)}"
        class="mt-3 inline-flex w-full items-center justify-center gap-2 h-10 rounded-lg bg-[#7B0E1E] text-white text-[12px] font-bold hover:bg-[#600B18] transition-all active:scale-[0.98] cursor-pointer">

    <span class="material-symbols-outlined text-[17px]">
        groups
    </span>

    Lihat Detail Paslon
</button>
        `;
    }

    escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

openPaslonModal(namaKecamatan) {
    const modal = document.getElementById('modalDetailPaslon');
    const content = document.getElementById('modalPaslonContent');
    const title = document.getElementById('modalNamaKecamatan');

    if (!modal || !content || !title) return;

    title.textContent = `Kecamatan ${namaKecamatan}`;

    if (!Array.isArray(this.paslonList) || this.paslonList.length === 0) {
        content.innerHTML = `
            <div class="py-10 text-center">
                <p class="font-semibold text-gray-700">
                    Data pasangan calon belum tersedia.
                </p>
                <p class="text-sm text-gray-500 mt-2">
                    Silakan hubungi administrator.
                </p>
            </div>
        `;
    } else {
        content.innerHTML = this.paslonList.map((paslon) => {
            const escape = (value) => this.escapeHtml(value);
            const foto = escape(paslon.photo_url || '');
            const nomor = escape(paslon.ballot_number);
            const bupati = escape(paslon.bupati_name);
            const wakil = escape(paslon.vice_bupati_name);
            const partai = escape(paslon.party_endorsements || '-');
            const visi = escape(paslon.vision || '-');
            const misi = escape(paslon.mission || '-');

            return `
                <article class="mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white">

                    <div class="flex items-center justify-between px-5 py-3 bg-gray-50 border-b">
                        <h4 class="font-bold text-gray-900">
                            Pasangan Calon Nomor Urut ${nomor}
                        </h4>

                        <span class="rounded-full bg-[#7B0E1E]/10 px-3 py-1 text-xs font-bold text-[#7B0E1E]">
                            No. ${nomor}
                        </span>
                    </div>

                    <div class="p-5">

                        <div class="flex flex-col sm:flex-row items-center gap-5">

                            <img
                                src="${foto}"
                                alt="Foto pasangan calon nomor ${nomor}"
                                class="w-32 h-32 rounded-xl object-cover bg-gray-100"
                                loading="lazy"
                            >

                            <div class="flex-1 text-center sm:text-left">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Calon Bupati
                                </p>

                                <h5 class="text-lg font-bold text-gray-900">
                                    ${bupati}
                                </h5>

                                <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Calon Wakil Bupati
                                </p>

                                <h5 class="text-lg font-bold text-gray-900">
                                    ${wakil}
                                </h5>
                            </div>

                        </div>

                        <div class="mt-5 space-y-4 border-t pt-4">

                            <div>
                                <h6 class="text-sm font-bold text-[#7B0E1E]">
                                    Partai Pengusung
                                </h6>
                                <p class="mt-1 text-sm text-gray-600 whitespace-pre-line">
                                    ${partai}
                                </p>
                            </div>

                            <div>
                                <h6 class="text-sm font-bold text-[#7B0E1E]">
                                    Visi
                                </h6>
                                <p class="mt-1 text-sm leading-relaxed text-gray-600 whitespace-pre-line">
                                    ${visi}
                                </p>
                            </div>

                            <div>
                                <h6 class="text-sm font-bold text-[#7B0E1E]">
                                    Misi
                                </h6>
                                <p class="mt-1 text-sm leading-relaxed text-gray-600 whitespace-pre-line">
                                    ${misi}
                                </p>
                            </div>

                        </div>

                    </div>
                </article>
            `;
        }).join('');
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    document.body.style.overflow = 'hidden';
}

closePaslonModal() {
    const modal = document.getElementById('modalDetailPaslon');

    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    document.body.style.overflow = '';
}

    renderCommandCenterHtml(c) {
        this.setKicker(c.kategori || 'Pusat Komando');

        return `
            <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-secondary">Pusat Komando</p>
            <h5 class="mt-1 text-lg font-bold tracking-tight text-on-surface leading-tight">${c.nama}</h5>
            <p class="mt-2 flex items-start gap-2 text-[12px] leading-relaxed text-on-surface-variant">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>${c.alamat}</span>
            </p>
            <div class="mt-3 rounded-lg border border-outline-variant/70 bg-surface px-3 py-2.5 text-[12px] leading-snug text-on-surface">
                <span class="font-semibold text-primary">Fungsi: </span><span class="text-on-surface-variant">${c.peran}</span>
            </div>
            <button type="button"
                    data-mm-back-overview="1"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 h-9 rounded-lg border border-outline-variant bg-surface-container-lowest text-[12px] font-semibold text-on-surface hover:bg-surface-container transition-all active:scale-[0.98] cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                Kembali ke Ringkasan
            </button>
        `;
    }

    showCommandCenter(c) {
        this.clearActiveMarker();
        this.resetPolygonStyles();
        this.openPanel(this.renderCommandCenterHtml(c));

        const entry = this.commandCenterMarkers.find((item) => item.data === c || item.data.nama === c.nama);
        if (entry && entry.marker && typeof entry.marker.getLatLng === 'function') {
            this.safePanTo(entry.marker.getLatLng());
        }
    }

    /**
     * Animated map recentering, guarded for environments where panTo is unavailable.
     */
    safePanTo(latLng, duration = 0.45) {
        if (!this.map || typeof this.map.panTo !== 'function') return;
        this.map.panTo(latLng, { animate: true, duration });
    }

    /* ------------------------------------------------------------------
     * Markers
     * ------------------------------------------------------------------ */

    computeCentroid() {
        let sumLat = 0;
        let sumLng = 0;
        let n = 0;

        this.kecamatanList.forEach((k) => {
            if (k.lat && k.lng) {
                sumLat += parseFloat(k.lat);
                sumLng += parseFloat(k.lng);
                n += 1;
            }
        });

        if (n === 0) {
            return [this.config.defaultLat || -6.55, this.config.defaultLng || 106.8];
        }

        return [sumLat / n, sumLng / n];
    }

    renderRegionAnchor() {
        const L = window.L;
        const [lat, lng] = this.computeCentroid();

            const iconHtml = `
            <div class="anchor-pin" title="Kabupaten Bogor — Pusat Administrasi" style="animation-delay: 0ms">
                <div class="anchor-pin-body">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h6M9 13h6"/></svg>
                </div>
                <div class="anchor-pin-halo"></div>
            </div>
        `;

        const icon = L.divIcon({
            className: 'region-anchor-marker-icon',
            html: iconHtml,
            iconSize: [34, 40],
            iconAnchor: [17, 38],
            popupAnchor: [0, -36]
        });

        this.anchorMarker = L.marker([lat, lng], { icon, zIndexOffset: 300 })
            .addTo(this.map);

        this.anchorMarker.on('click', () => this.showAnchor());
    }

    showAnchor() {
        this.clearActiveMarker();
        this.setActiveMarkerEl(this.anchorMarker);
        this.resetPolygonStyles();
        this.openPanel(this.renderOverviewHtml());

        if (this.map && typeof this.map.fitBounds === 'function') {
            this.map.fitBounds(
                this.config.bounds || [[-6.80, 106.45], [-6.30, 107.15]],
                { padding: [24, 24], maxZoom: 11 }
            );
        }
    }

    renderCommandCenters() {
        const L = window.L;
        COMMAND_CENTERS.forEach((center) => {
            const iconHtml = `
                <div class="relative flex h-8 w-8 items-center justify-center rounded-lg border-2 border-secondary bg-primary-container text-white shadow-md transition-transform hover:scale-110" title="${center.nama}">
                    <span class="material-symbols-outlined text-[16px] text-secondary">${center.icon || 'account_balance'}</span>
                </div>
            `;

            const icon = L.divIcon({
                className: 'command-center-marker-icon',
                html: iconHtml,
                iconSize: [32, 32],
                iconAnchor: [16, 16],
                popupAnchor: [0, -18]
            });

            const marker = L.marker([center.lat, center.lng], { icon })
                .addTo(this.map);

            marker.on('click', () => this.showCommandCenter(center));

            this.commandCenterMarkers.push({ data: center, marker });
        });
    }

    renderKecamatanMarkers() {
        const L = window.L;
        if (!Array.isArray(this.kecamatanList)) return;

        this.kecamatanList.forEach((k, index) => {
            if (!k.lat || !k.lng) return;

            const pct = parseFloat(k.persentase || 0);
            const colorHex = participationColor(pct);
            const no = index + 1;

            const iconHtml = `
                <div class="pin-marker" title="(${no}) ${k.nama}: ${pct}% partisipasi" style="--pin-color: ${colorHex}; animation-delay: ${Math.min(30 * no, 1200)}ms">
                    <span class="pin-halo"></span>
                    <span class="pin-dot">${no}</span>
                </div>
            `;

            const icon = L.divIcon({
                className: 'kecamatan-marker-icon',
                html: iconHtml,
                iconSize: [30, 30],
                iconAnchor: [15, 15],
                popupAnchor: [0, -16]
            });

            const marker = L.marker([k.lat, k.lng], { icon })
                .addTo(this.map);

            marker._kecamatanData = { k, index: no, colorHex, pct, lat: k.lat, lng: k.lng };

            marker.on('click', () => {
                const data = marker._kecamatanData;
                window.dispatchEvent(new CustomEvent('minimap-marker-clicked', {
                    detail: { nama: k.nama }
                }));
                this.selectKecamatan(data);
            });

            this.markers.set(normalizeKecamatanKey(k.nama), marker);
        });
    }

    markMarkerActive(marker) {
        if (!marker) return;
        this.safePanTo(marker.getLatLng());
    }

    setActiveMarkerEl(marker) {
        this.clearActiveMarker();

        if (!marker || typeof marker.getElement !== 'function') return;
        const el = marker.getElement();
        const pin = el ? el.querySelector('.pin-marker, .anchor-pin') : null;
        if (pin) {
            pin.classList.add('pin-active');
            this.activeMarkerEl = pin;
        }
    }

    clearActiveMarker() {
        if (this.activeMarkerEl) {
            this.activeMarkerEl.classList.remove('pin-active');
            this.activeMarkerEl = null;
        }
    }

    /* ------------------------------------------------------------------
     * GeoJSON Boundaries, Polygon Highlighting & Dark Tooltips (Milestone M5)
     * ------------------------------------------------------------------ */

    loadGeoJsonBoundaries() {
        if (!this.geojsonUrl) return;

        fetch(this.geojsonUrl)
            .then((res) => {
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status} loading GeoJSON`);
                }
                return res.json();
            })
            .then((geojsonData) => {
                this.renderGeoJsonBoundaries(geojsonData);
            })
            .catch((err) => {
                console.warn('[BogorMinimap] Failed to fetch GeoJSON boundaries:', err);
            });
    }

    findKecamatanData(nama) {
        if (!nama || !Array.isArray(this.kecamatanList)) return null;
        const targetKey = normalizeKecamatanKey(nama);
        const index = this.kecamatanList.findIndex((k) => normalizeKecamatanKey(k.nama) === targetKey);
        if (index === -1) return null;

        const k = this.kecamatanList[index];
        const pct = parseFloat(k.persentase || 0);
        const colorHex = participationColor(pct);
        const no = index + 1;
        return { k, index: no, colorHex, pct, lat: k.lat, lng: k.lng };
    }

    renderGeoJsonBoundaries(geojsonData) {
        const L = window.L;
        if (!L || !this.map || !geojsonData) return;

        if (this.geoJsonLayer) {
            this.map.removeLayer(this.geoJsonLayer);
            this.polygonLayers.clear();
        }

        this.geoJsonLayer = L.geoJSON(geojsonData, {
            className: 'kecamatan-polygon-interactive',
            style: () => ({
                color: this.polygonStyles.default.color,
                weight: this.polygonStyles.default.weight,
                opacity: this.polygonStyles.default.opacity,
                fillColor: this.polygonStyles.default.fillColor,
                fillOpacity: this.polygonStyles.default.fillOpacity
            }),
            onEachFeature: (feature, layer) => {
                const rawName = feature.properties?.name || '';
                const key = normalizeKecamatanKey(rawName);
                const displayName = (feature.properties?.fullName || `KECAMATAN ${rawName}`).toUpperCase();
                const tooltipText = displayName.startsWith('KECAMATAN ') ? displayName : `KECAMATAN ${displayName}`;

                // Bind floating dark badge tooltip (M5 Specification)
                layer.bindTooltip(tooltipText, {
                    className: 'kecamatan-tooltip',
                    direction: 'top',
                    sticky: false,
                    offset: [0, -10],
                    opacity: 1
                });

                this.polygonLayers.set(key, layer);

                layer.on({
                    mouseover: () => {
                        if (this.selectedKecamatan !== key) {
                            layer.setStyle(this.polygonStyles.hover);
                            if (typeof layer.bringToFront === 'function') layer.bringToFront();
                            layer.openTooltip();
                        }
                    },
                    mouseout: () => {
                        if (this.selectedKecamatan !== key) {
                            if (this.selectedKecamatan) {
                                layer.setStyle(this.polygonStyles.dimmed);
                            } else {
                                layer.setStyle(this.polygonStyles.default);
                            }
                            layer.closeTooltip();

                            // Re-bring active selected polygon to front if exists
                            const activeLayer = this.polygonLayers.get(this.selectedKecamatan);
                            if (activeLayer) {
                                if (typeof activeLayer.bringToFront === 'function') activeLayer.bringToFront();
                            }
                        } else {
                            layer.openTooltip();
                        }
                    },
                    click: (e) => {
                        if (L.DomEvent && typeof L.DomEvent.stopPropagation === 'function' && e.originalEvent) {
                            L.DomEvent.stopPropagation(e.originalEvent);
                        }
                        const data = this.findKecamatanData(key);
                        if (data) {
                            window.dispatchEvent(new CustomEvent('minimap-marker-clicked', {
                                detail: { nama: data.k.nama }
                            }));
                            this.selectKecamatan(data, true);
                        }
                    }
                });
            }
        }).addTo(this.map);

        // If a district was pre-selected before GeoJSON loaded, apply highlight
        if (this.selectedKecamatan) {
            const selectedLayer = this.highlightPolygon(this.selectedKecamatan);
            if (selectedLayer) {
                this.focusPolygon(selectedLayer);
            }
        }
    }

    focusPolygon(layer, maxZoom = 13) {
        if (!this.map || !layer || typeof layer.getBounds !== 'function') {
            return;
        }

        const mobile = this.isMobileViewport();
        this.map.fitBounds(layer.getBounds(), {
            paddingTopLeft: [24, 24],
            paddingBottomRight: mobile ? [24, 300] : [340, 24],
            maxZoom: maxZoom,
            animate: true,
            duration: 1.2
        });

        if (typeof layer.openTooltip === 'function') {
            layer.openTooltip();
        }
    }

    highlightPolygon(nama) {
        if (!nama) return null;
        const targetKey = normalizeKecamatanKey(nama);
        this.selectedKecamatan = targetKey;

        let targetLayer = null;

        this.polygonLayers.forEach((layer, key) => {
            if (key === targetKey) {
                targetLayer = layer;
                layer.setStyle(this.polygonStyles.selected);
                if (typeof layer.bringToFront === 'function') layer.bringToFront();
                layer.openTooltip();
            } else {
                layer.setStyle(this.polygonStyles.dimmed);
                layer.closeTooltip();
            }
        });

        return targetLayer;
    }

    resetPolygonStyles() {
        this.selectedKecamatan = null;
        this.polygonLayers.forEach((layer) => {
            layer.setStyle(this.polygonStyles.default);
            layer.closeTooltip();
        });
    }

    selectKecamatan(data, openPanel = true) {
        if (!data) return;

        this.setKicker('Detail Kecamatan');
        this.showKecamatan(data, openPanel);
    }

    showKecamatan(data, openPanel = true) {
        const { k } = data;
        const targetKey = normalizeKecamatanKey(k.nama);

        // 1. Highlight Polygon boundary on the map
        const targetPolygon = this.highlightPolygon(k.nama);

        // 2. Active marker pin & viewport adjustment
        let marker = this.markers.get(targetKey);
        if (marker) {
            this.setActiveMarkerEl(marker);
        } else {
            this.clearActiveMarker();
        }

        if (targetPolygon) {
            this.focusPolygon(targetPolygon);
        } else if (marker) {
            this.markMarkerActive(marker);
        }

        if (openPanel) {
            this.openPanel(this.renderKecamatanHtml(data));
        }

        this.highlightTableRow(k.nama);
    }

    /* ------------------------------------------------------------------
     * Toolbar & Focus Actions
     * ------------------------------------------------------------------ */

    bindToolbarButtons(bounds) {
        const btnCibinong = document.getElementById('btnFocusCibinong');
        if (btnCibinong) {
            btnCibinong.addEventListener('click', () => this.focusCibinong());
        }

        const btnReset = document.getElementById('btnResetBogorBounds');
        if (btnReset) {
            btnReset.addEventListener('click', () => this.resetBounds(bounds));
        }
    }

    focusCibinong() {
        if (!this.map) return;
        this.resetPolygonStyles();
        this.map.flyTo([-6.4845, 106.8340], 13, { duration: 1.2 });

        const bupatiCenter = this.commandCenterMarkers.find((item) => item.data.nama.includes('Bupati'));
        if (bupatiCenter) {
            setTimeout(() => this.showCommandCenter(bupatiCenter.data), 900);
        }
    }

    resetBounds(bounds) {
        if (!this.map) return;
        const b = bounds || this.config.bounds || [[-6.80, 106.45], [-6.30, 107.15]];
        this.resetPolygonStyles();
        this.clearActiveMarker();
        this.openPanel(this.renderOverviewHtml());
        this.map.fitBounds(b, { padding: [24, 24], maxZoom: 11 });
    }

    focusKecamatan(nama, zoomLevel = 13) {
        if (!this.map || !nama) return;

        const targetKey = normalizeKecamatanKey(nama);
        const data = this.findKecamatanData(targetKey);

        if (data) {
            this.showKecamatan(data, true);
        } else {
            const targetPolygon = this.highlightPolygon(targetKey);
            if (targetPolygon) {
                this.focusPolygon(targetPolygon, zoomLevel);
            } else {
                const marker = this.markers.get(targetKey);
                if (marker && marker._kecamatanData) {
                    this.showKecamatan(marker._kecamatanData, true);
                }
            }
        }
    }

    highlightTableRow(nama, options = {}) {
        if (!nama) return;
        const shouldScroll = options.scroll === true;
        const targetKey = normalizeKecamatanKey(nama);
        const table = document.getElementById('tabelRekapitulasi') || document.querySelector('#sebaran table');
        if (!table) return;

        const rows = table.querySelectorAll('tbody tr');
        let targetRow = null;

        rows.forEach((row) => {
            row.classList.remove('bg-primary-fixed/40', 'ring-2', 'ring-primary-container', 'shadow-sm');
            const dataAttr = row.getAttribute('data-kecamatan') || row.getAttribute('data-nama');
            const nameCell = row.querySelector('td:nth-child(2)') || row.querySelector('td.kecamatan-name');
            const cellText = nameCell ? nameCell.textContent : '';

            if (normalizeKecamatanKey(dataAttr) === targetKey || normalizeKecamatanKey(cellText) === targetKey) {
                targetRow = row;
            }
        });

        if (targetRow) {
            // Manual highlight only. Filter/page navigation stays with the
            // 'minimap-marker-clicked' listener in table-filter.js, which never
            // re-dispatches 'kecamatan-selected' (prevents table <-> map loops).
            targetRow.classList.add('bg-primary-fixed/40', 'ring-2', 'ring-primary-container', 'shadow-sm', 'transition-all', 'duration-300');

            // Map interactions must not yank the page away from the map.
            // Only the explicit "Sorot di Tabel" action scrolls to the table.
            if (shouldScroll) {
                targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    /**
     * Explicit table sync action: navigate the table to the row's page,
     * apply filters if needed, highlight it, and scroll the page to the table.
     */
    scrollToTableRow(nama) {
        if (!nama) return;

        if (typeof window.focusTableRow === 'function') {
            window.focusTableRow(nama);
            return;
        }

        this.highlightTableRow(nama, { scroll: true });
    }

    setupBiDirectionalSync() {
        // Listen to table row clicks
        document.addEventListener('click', (e) => {
            const row = e.target.closest('#tabelRekapitulasi tbody tr, #sebaran table tbody tr');
            if (row) {
                const dataAttr = row.getAttribute('data-kecamatan') || row.getAttribute('data-nama');
                const nameCell = row.querySelector('td:nth-child(2)') || row.querySelector('td.kecamatan-name');
                const name = dataAttr || (nameCell ? nameCell.textContent.trim() : null);
                if (name) {
                    this.focusKecamatan(name);
                }
            }
        });

        // Listen to select dropdown filter changes
        const filterDropdown = document.getElementById('kecamatanFilter');
        if (filterDropdown) {
            filterDropdown.addEventListener('change', (e) => {
                const val = e.target.value;
                if (!val || val === 'all' || val.toLowerCase().includes('semua')) {
                    this.resetBounds();
                } else {
                    this.focusKecamatan(val);
                }
            });
        }

        // Custom Event listener for cross-component interop
        window.addEventListener('minimap:focus', (e) => {
            if (e.detail && e.detail.nama) {
                this.focusKecamatan(e.detail.nama, e.detail.zoom || 13);
            }
        });

        // Listen for kecamatan-selected event from table-filter.js
        window.addEventListener('kecamatan-selected', (e) => {
            if (e.detail && e.detail.nama) {
                this.focusKecamatan(e.detail.nama, 13);
            }
        });
    }
}

// Global bootstrap on DOM ready
export function initBogorMinimap() {
    const controller = new BogorMinimapController();
    window.BogorMinimap = {
        controller,
        focusKecamatan: (nama, zoom) => controller.focusKecamatan(nama, zoom),
        highlightTableRow: (nama) => controller.highlightTableRow(nama),
        highlightPolygon: (nama) => controller.highlightPolygon(nama),
        resetPolygonStyles: () => controller.resetPolygonStyles(),
        focusCibinong: () => controller.focusCibinong(),
        resetBounds: () => controller.resetBounds()
    };
    return controller;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBogorMinimap);
} else {
    initBogorMinimap();
}
