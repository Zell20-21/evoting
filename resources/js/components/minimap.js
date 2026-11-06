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

const LEAFLET_INTEGRITY = {
    css: 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=',
    js: 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo='
};

/**
 * Lazy-load Leaflet CSS + JS (with SRI integrity) at most once per page load.
 * The map section sits below the fold, so the library is fetched only when
 * the viewport approaches the map (see init()).
 */
let leafletLoadPromise = null;
function ensureLeafletLoaded() {
    if (typeof window.L !== 'undefined') {
        return Promise.resolve();
    }

    if (leafletLoadPromise) {
        return leafletLoadPromise;
    }

    leafletLoadPromise = new Promise((resolve, reject) => {
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        css.integrity = LEAFLET_INTEGRITY.css;
        css.crossOrigin = 'anonymous';

        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.integrity = LEAFLET_INTEGRITY.js;
        script.crossOrigin = 'anonymous';

        script.onload = () => resolve();
        script.onerror = () => {
            leafletLoadPromise = null;
            script.remove();
            reject(new Error('Gagal memuat Leaflet dari unpkg.'));
        };

        document.head.appendChild(css);
        document.head.appendChild(script);
    });

    return leafletLoadPromise;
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

        // Village-level data & markers
        this.villageMarkers = new Map();
        this.activeVillages = [];
        this.activeVillage = null;
        this.currentKecamatanName = null;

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

        // Toolbar + bi-directional table/filters sync bind right away — every
        // map action guards on `this.map`, so they stay safe pre-mount.
        this.bindToolbarButtons();
        this.setupBiDirectionalSync();

        // Defer Leaflet (CSS, JS, tiles, 6.5 MB GeoJSON) until the map
        // section approaches the viewport.
        if (typeof window.L !== 'undefined') {
            this.mountLeaflet();
            return;
        }

        const mountNearViewport = () => {
            ensureLeafletLoaded()
                .then(() => this.mountLeaflet())
                .catch((err) => console.error('[BogorMinimap] Leaflet lazy-load failed:', err));
        };

        const viewport = document.getElementById('minimapViewport') || this.container;
        if (typeof IntersectionObserver === 'undefined') {
            mountNearViewport();
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                mountNearViewport();
            }
        }, { rootMargin: '400px 0px' });
        observer.observe(viewport);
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
                maxBounds: [
                    [bounds[0][0] - 0.25, bounds[0][1] - 0.25],
                    [bounds[1][0] + 0.25, bounds[1][1] + 0.25]
                ],
                maxBoundsViscosity: 0.4,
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

            // Default panel state: closed initially until a kecamatan or village is selected
            this.closePanel(false);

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

            // Tombol detail pasangan calon per desa (Kades & Wakades)
            const villagePaslonEl = e.target.closest('[data-mm-village-paslon]');
            if (villagePaslonEl) {
                const vId = villagePaslonEl.getAttribute('data-mm-village-paslon');
                const vName = villagePaslonEl.getAttribute('data-mm-village-name');
                const kName = villagePaslonEl.getAttribute('data-mm-kecamatan-name') || this.currentKecamatanName;
                this.openVillagePaslonModalById(vId, vName, kName);
                return;
            }

            // Tombol pilih desa dari list panel
            const selectVillageEl = e.target.closest('[data-mm-select-village]');
            if (selectVillageEl) {
                const vId = selectVillageEl.getAttribute('data-mm-select-village');
                this.focusVillageById(vId);
                return;
            }

            // Tombol kembali ke info kecamatan
            const backKecamatanEl = e.target.closest('[data-mm-back-kecamatan]');
            if (backKecamatanEl) {
                const kNama = backKecamatanEl.getAttribute('data-mm-back-kecamatan');
                const data = this.findKecamatanData(kNama);
                if (data) {
                    this.openPanel(this.renderKecamatanHtml(data));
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
                this.clearVillageMarkers();
                this.clearActiveMarker();
                this.resetPolygonStyles();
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
            this.btnOpenPanel.style.display = 'none';
        }

        if (animate) {
            this.panel.classList.remove('mm-panel-enter');
            void this.panel.offsetWidth;
            this.panel.classList.add('mm-panel-enter');
        }
    }

    closePanel(animated = true) {
        if (!this.panel) return;

        this.panel.classList.add('hidden');
        this.panel.style.display = 'none';

        if (this.btnOpenPanel) {
            this.btnOpenPanel.classList.add('hidden');
            this.btnOpenPanel.classList.remove('flex');
            this.btnOpenPanel.style.display = 'none';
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

        return `
            <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-outline">40 kecamatan</p>
            <h5 class="mt-1 text-xl font-bold tracking-tight text-on-surface">Kabupaten Bogor</h5>
            <p class="mt-1.5 text-[13px] leading-relaxed text-on-surface-variant">
                Klik pin bernomor untuk detail kecamatan.
            </p>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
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

            <div class="mt-4">
                <div class="flex items-center justify-between text-[11px] text-on-surface-variant mb-1.5">
                    <span>Kemajuan pemungutan</span>
                    <span class="font-semibold text-on-surface">${fmtPartisipasi}%</span>
                </div>
                <div class="h-2 w-full rounded-full bg-surface-container-highest overflow-hidden">
                    <div class="h-full rounded-full bg-secondary transition-all duration-700" style="width: ${Math.min(100, Math.max(0, partisipasi))}%"></div>
                </div>
            </div>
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

            ${this.renderVillagePillsSection(k)}

            <button type="button"
                    data-mm-sync-table="${k.nama}"
                    class="mt-4 inline-flex w-full items-center justify-center gap-2 h-9 rounded-lg border border-outline-variant bg-surface-container-lowest text-[12px] font-bold text-primary hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M7 12h10M10 18h4"/></svg>
                Sorot di Tabel Rekapitulasi
            </button>

            <button type="button"
                    data-mm-detail-paslon="${this.escapeHtml(k.nama)}"
                    class="mt-2.5 inline-flex w-full items-center justify-center gap-2 h-10 rounded-lg bg-[#7B0E1E] text-white text-[12px] font-bold hover:bg-[#600B18] cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                <span class="material-symbols-outlined text-[17px]">groups</span>
                Lihat Paslon Kades &amp; Wakades
            </button>
        `;
    }

    renderVillagePillsSection(k) {
        const villages = (k.villages && Array.isArray(k.villages)) ? k.villages : (this.activeVillages || []);
        if (!villages || villages.length === 0) return '';

        const pills = villages.map((v) => {
            const isFin = v.status === 'Selesai';
            const isOng = v.status === 'Sedang Berlangsung';
            const bgDot = isFin ? '#10B981' : (isOng ? '#D97706' : '#6B7280');
            const vShort = (v.name || '').replace(/^Desa\s+|^Kelurahan\s+/i, '');

            return `
                <button type="button"
                        data-mm-select-village="${v.id || v.name}"
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-surface-container-highest/80 hover:bg-[#7B0E1E] hover:text-white text-[11px] font-medium text-on-surface cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background:${bgDot}"></span>
                    <span class="truncate max-w-[120px]">${this.escapeHtml(vShort)}</span>
                </button>
            `;
        }).join('');

        return `
            <div class="mt-4 border-t border-outline-variant/60 pt-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-outline">Daftar Desa (${villages.length})</span>
                    <span class="text-[10px] text-gray-500">Klik untuk melihat paslon</span>
                </div>
                <div class="flex flex-wrap gap-1 max-h-36 overflow-y-auto pr-1">
                    ${pills}
                </div>
            </div>
        `;
    }

    renderVillageHtml(v, namaKecamatan) {
        this.setKicker(`Desa &middot; ${namaKecamatan}`);

        const isFinished = v.status === 'Selesai';
        const isOngoing = v.status === 'Sedang Berlangsung';
        const statusColor = isFinished ? '#10B981' : (isOngoing ? '#D97706' : '#6B7280');
        const dptFormatted = v.total_dpt_formatted || (typeof v.total_dpt === 'number' ? v.total_dpt.toLocaleString('id-ID') : '-');
        const suaraFormatted = v.votes_count_formatted || (typeof v.votes_count === 'number' ? v.votes_count.toLocaleString('id-ID') : '-');
        const pct = parseFloat(v.persentase || 0);

        return `
            <div class="flex items-start gap-2.5">
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-full px-1.5 text-[12px] font-extrabold text-white shrink-0 bg-[#7B0E1E]">
                    <span class="material-symbols-outlined text-[16px]">holiday_village</span>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-outline">KECAMATAN ${this.escapeHtml(namaKecamatan.toUpperCase())}</p>
                    <h5 class="text-lg font-bold tracking-tight text-on-surface leading-tight truncate">${this.escapeHtml(v.name)}</h5>
                </div>
            </div>

            <span class="mt-2.5 inline-flex items-center gap-1.5 rounded-full bg-surface-container-high/70 px-2.5 py-1 text-[11px] font-bold text-on-surface whitespace-nowrap">
                <span class="w-2 h-2 rounded-full" style="background:${statusColor}"></span>
                ${this.escapeHtml(v.status || 'Berlangsung')}
            </span>

            <div class="mt-4">
                <div class="flex items-end justify-between">
                    <span class="text-[12px] font-semibold text-on-surface-variant">Partisipasi Desa</span>
                    <span class="text-2xl font-extrabold tracking-tight text-[#7B0E1E]">${pct}%</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-surface-container-highest" role="progressbar" aria-valuenow="${Math.round(pct)}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full transition-all duration-700 bg-[#7B0E1E]" style="width:${Math.min(100, Math.max(0, pct))}%"></div>
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Suara Masuk</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface tabular-nums">${this.escapeHtml(suaraFormatted)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">DPT Desa</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface tabular-nums">${this.escapeHtml(dptFormatted)}</dd>
                </div>
            </dl>

            <button type="button"
                    data-mm-village-paslon="${v.id}"
                    data-mm-village-name="${this.escapeHtml(v.name)}"
                    data-mm-kecamatan-name="${this.escapeHtml(namaKecamatan)}"
                    class="mt-4 inline-flex w-full items-center justify-center gap-2 h-11 rounded-lg bg-[#7B0E1E] text-white text-[13px] font-bold hover:bg-[#600B18] shadow-md cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                <span class="material-symbols-outlined text-[18px]">groups</span>
                <span>Lihat Paslon Kades &amp; Wakades</span>
            </button>

            <button type="button"
                    data-mm-back-kecamatan="${this.escapeHtml(namaKecamatan)}"
                    class="mt-2.5 inline-flex w-full items-center justify-center gap-1.5 h-8 rounded-lg border border-outline-variant bg-surface-container-lowest text-[11px] font-semibold text-on-surface-variant hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                <span>Kembali ke Wilayah Kecamatan</span>
            </button>
        `;
    }

    loadVillagesForKecamatan(namaKecamatan, data) {
        this.currentKecamatanName = namaKecamatan;
        this.clearVillageMarkers();

        let villages = [];
        if (data && data.k && Array.isArray(data.k.villages) && data.k.villages.length > 0) {
            villages = data.k.villages;
        } else {
            const found = this.findKecamatanData(namaKecamatan);
            if (found && found.k && Array.isArray(found.k.villages) && found.k.villages.length > 0) {
                villages = found.k.villages;
            }
        }

        if (villages.length > 0) {
            this.activeVillages = villages;
            this.renderVillageMarkers(villages, namaKecamatan);
            return Promise.resolve(villages);
        }

        return fetch(`/api/districts/${encodeURIComponent(namaKecamatan)}/villages`)
            .then((res) => (res.ok ? res.json() : null))
            .then((json) => {
                if (json && Array.isArray(json.villages)) {
                    this.activeVillages = json.villages;
                    if (data && data.k) {
                        data.k.villages = json.villages;
                    }
                    this.renderVillageMarkers(json.villages, namaKecamatan);
                    if (this.panelContent && document.querySelector('[data-mm-select-village]') === null) {
                        this.openPanel(this.renderKecamatanHtml(data));
                    }
                    return json.villages;
                }
                return [];
            })
            .catch((err) => {
                console.warn('[BogorMinimap] Failed loading villages:', err);
                return [];
            });
    }

    renderVillageMarkers(villages, namaKecamatan) {
        const L = window.L;
        if (!L || !this.map || !Array.isArray(villages)) return;

        this.clearVillageMarkers();

        villages.forEach((v) => {
            if (!v.lat || !v.lng) return;

            const isFinished = v.status === 'Selesai';
            const isOngoing = v.status === 'Sedang Berlangsung';
            const dotColor = isFinished ? '#10B981' : (isOngoing ? '#D97706' : '#6B7280');
            const shortName = (v.name || '').replace(/^Desa\s+|^Kelurahan\s+/i, '');
            const kName = namaKecamatan || v.district_name || 'Kabupaten Bogor';

            const iconHtml = `
                <div class="village-map-pin-pill inline-flex items-center gap-1.5 px-2 py-1 rounded-full bg-white/95 text-gray-800 text-[11px] font-bold shadow-md border border-[#7B0E1E]/30 hover:border-[#7B0E1E] hover:scale-105 transition-all cursor-pointer whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full shrink-0" style="background:${dotColor}"></span>
                    <span class="truncate max-w-[120px]">${this.escapeHtml(shortName)}</span>
                </div>
            `;

            const marker = L.marker([parseFloat(v.lat), parseFloat(v.lng)], {
                icon: L.divIcon({
                    className: 'village-leaflet-marker',
                    html: iconHtml,
                    iconAnchor: [30, 14],
                    iconSize: null
                }),
                zIndexOffset: 1000
            });

            marker.bindTooltip(`
                <div class="text-xs">
                    <strong>${this.escapeHtml(v.name)}</strong><br>
                    <span class="text-[10px] text-gray-500">Kecamatan ${this.escapeHtml(kName)}</span><br>
                    <span>Partisipasi: ${v.persentase || 0}%</span><br>
                    <span class="text-[10px] text-gray-500">${this.escapeHtml(v.status || '')}</span>
                </div>
            `, {
                direction: 'top',
                offset: [0, -10]
            });

            marker.on('click', (e) => {
                if (L.DomEvent) L.DomEvent.stopPropagation(e);
                this.selectVillage(v, kName);
            });

            marker.on('mouseover', () => {
                if (typeof marker.setZIndexOffset === 'function') marker.setZIndexOffset(3000);
            });

            marker.on('mouseout', () => {
                if (typeof marker.setZIndexOffset === 'function') marker.setZIndexOffset(1000);
            });

            marker.addTo(this.map);
            this.villageMarkers.set(String(v.id || v.name), marker);
        });
    }

    clearVillageMarkers() {
        if (this.villageMarkers && this.map) {
            this.villageMarkers.forEach((marker) => {
                if (typeof marker.remove === 'function') {
                    marker.remove();
                } else if (this.map.hasLayer(marker)) {
                    this.map.removeLayer(marker);
                }
            });
            this.villageMarkers.clear();
        }
        this.activeVillages = [];
        this.activeVillage = null;
    }

    selectVillage(v, namaKecamatan) {
        this.activeVillage = v;
        if (this.map && v.lat && v.lng) {
            const vLat = parseFloat(v.lat);
            const vLng = parseFloat(v.lng);
            const currentZoom = (typeof this.map.getZoom === 'function') ? this.map.getZoom() : 13.5;
            const visualCenter = this.getVisualCenter(vLat, vLng, currentZoom);
            if (typeof this.map.panTo === 'function') {
                this.map.panTo(visualCenter, { animate: true, duration: 0.8 });
            }
        }
        this.openPanel(this.renderVillageHtml(v, namaKecamatan));
    }

    focusVillageById(vId) {
        if (!Array.isArray(this.activeVillages)) return;
        const v = this.activeVillages.find((item) => String(item.id || item.name) === String(vId));
        if (v) {
            this.selectVillage(v, this.currentKecamatanName || 'Kabupaten Bogor');
        }
    }

    openVillagePaslonModalById(vId, vName, kName) {
        const v = (this.activeVillages || []).find((item) => String(item.id) === String(vId))
            || { id: vId, name: vName, candidates: [] };
        this.openVillagePaslonModal(v, kName || this.currentKecamatanName || 'Kabupaten Bogor');
    }

    openVillagePaslonModal(village, namaKecamatan) {
        const modal = document.getElementById('modalDetailPaslon');
        const content = document.getElementById('modalPaslonContent');
        const title = document.getElementById('modalNamaKecamatan');
        const titleH3 = document.getElementById('modalTitlePaslon');
        const kickerP = document.getElementById('modalKickerPaslon');

        if (!modal || !content) return;

        if (kickerP) kickerP.textContent = 'Pemilihan Kepala Desa (Pilkades)';
        if (titleH3) titleH3.textContent = 'Daftar Pasangan Calon Kades & Wakades';
        if (title) {
            title.innerHTML = `
                <span class="inline-flex items-center gap-1 font-semibold text-gray-700">
                    <span class="material-symbols-outlined text-[15px] text-[#7B0E1E]">holiday_village</span>
                    ${this.escapeHtml(village.name)}
                </span>
                <span class="text-gray-300">&bull;</span>
                <span>Kecamatan ${this.escapeHtml(namaKecamatan)}</span>
            `;
        }

        const candidates = village.candidates || [];
        if (!Array.isArray(candidates) || candidates.length === 0) {
            content.innerHTML = `
                <div class="py-12 px-4 text-center flex flex-col items-center justify-center">
                    <div class="relative w-14 h-14 mb-4">
                        <div class="absolute inset-0 rounded-full border-4 border-[#7B0E1E]/20"></div>
                        <div class="absolute inset-0 rounded-full border-4 border-[#7B0E1E] border-t-transparent animate-spin"></div>
                        <span class="material-symbols-outlined text-xl text-[#7B0E1E] absolute inset-0 flex items-center justify-center">how_to_vote</span>
                    </div>
                    <h5 class="font-bold text-gray-800 text-base">Memuat Pasangan Calon...</h5>
                    <p class="text-xs text-gray-500 mt-1">Mengambil data resmi untuk ${this.escapeHtml(village.name)}</p>
                </div>
            `;

            if (village.id) {
                fetch(`/api/villages/${village.id}/rekapitulasi`)
                    .then((res) => (res.ok ? res.json() : null))
                    .then((json) => {
                        if (json && Array.isArray(json.candidates) && json.candidates.length > 0) {
                            village.candidates = json.candidates;
                            village.results_published = json.results_published === true;
                            content.innerHTML = this.renderVillagePaslonCards(json.candidates, village, village.results_published);
                        } else {
                            content.innerHTML = `
                                <div class="py-12 px-4 text-center flex flex-col items-center justify-center">
                                    <div class="w-14 h-14 rounded-2xl bg-amber-50 border border-amber-200/60 flex items-center justify-center text-amber-600 mb-3 shadow-xs">
                                        <span class="material-symbols-outlined text-2xl">campaign</span>
                                    </div>
                                    <h5 class="font-bold text-gray-800 text-base">Paslon Belum Ditetapkan</h5>
                                    <p class="text-xs text-gray-500 mt-1 max-w-sm">
                                        Data pasangan calon untuk ${this.escapeHtml(village.name)} sedang dalam proses validasi panitia pilkades.
                                    </p>
                                </div>
                            `;
                        }
                    })
                    .catch(() => {
                        content.innerHTML = `
                            <div class="py-10 text-center">
                                <span class="material-symbols-outlined text-3xl text-gray-400 mb-2">error</span>
                                <p class="font-semibold text-gray-700">Gagal memuat data paslon.</p>
                            </div>
                        `;
                    });
            }
        } else {
            content.innerHTML = this.renderVillagePaslonCards(candidates, village, village.results_published === true);
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        void modal.offsetWidth; // Force reflow for smooth CSS entrance
        modal.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
    }

    renderVillagePaslonCards(candidates, village, resultsPublished) {
        return candidates.map((paslon, index) => {
            const escape = (val) => this.escapeHtml(val);
            const nomor = escape(paslon.ballot_number);
            const kades = escape(paslon.kades_name || paslon.bupati_name);
            const wakades = escape(paslon.wakades_name || paslon.vice_bupati_name);
            const visi = escape(paslon.vision || '-');
            const misi = escape(paslon.mission || '-');
            const suara = escape(paslon.votes_count_formatted || (typeof paslon.votes_count === 'number' ? paslon.votes_count.toLocaleString('id-ID') : '0'));
            const persen = escape(paslon.vote_percentage || 0);
            const foto = escape(paslon.photo_url || `/images/candidates/paslon-${nomor}.svg`);
            const delayMs = index * 80;

            // Per-candidate tallies stay hidden until results are officially
            // published by KPU; participation counts remain public.
            const resultsBadge = resultsPublished
                ? `
                        <div class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-full border border-gray-200/80 shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-xs font-semibold text-gray-700">
                                Perolehan: <strong class="text-[#7B0E1E] font-bold">${suara} suara</strong> <span class="text-gray-400">(${persen}%)</span>
                            </span>
                        </div>`
                : `
                        <div class="inline-flex items-center gap-1.5 bg-white px-3 py-1.5 rounded-full border border-gray-200/80 shadow-xs">
                            <span class="material-symbols-outlined text-[14px] text-[#7B0E1E]" aria-hidden="true">lock</span>
                            <span class="text-xs font-semibold text-gray-700">Hasil Belum Diumumkan</span>
                        </div>`;

            const voteBar = resultsPublished
                ? `
                    <!-- Vote Percentage Mini Bar -->
                    <div class="h-1.5 w-full bg-gray-100 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-[#7B0E1E] to-[#D97706] rounded-r-full transition-all duration-1000 ease-out"
                             style="width: ${Math.min(100, Math.max(0, parseFloat(persen)))}%"></div>
                    </div>`
                : '';

            return `
                <article class="paslon-card-enter group mb-5 overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-sm hover:shadow-lg hover:border-[#7B0E1E]/40 transition-all duration-300"
                         style="animation-delay: ${delayMs}ms">

                    <!-- Card Header -->
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 bg-gradient-to-r from-gray-50 via-gray-50/80 to-[#7B0E1E]/5 border-b border-gray-100">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-gradient-to-br from-[#7B0E1E] to-[#9E1B2D] text-white text-xs font-black shadow-sm tracking-tight">
                                ${nomor}
                            </span>
                            <div>
                                <h4 class="font-bold text-gray-900 text-sm sm:text-base leading-tight">
                                    Pasangan Calon Nomor Urut ${nomor}
                                </h4>
                                <p class="text-[11px] text-gray-500 font-medium">Pilkades ${escape(village.name)}</p>
                            </div>
                        </div>

                        ${resultsBadge}
                    </div>

                    ${voteBar}

                    <!-- Main Candidate Details -->
                    <div class="p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
                            <!-- Photo Container with Hover Effect -->
                            <div class="relative shrink-0 overflow-hidden rounded-2xl ring-4 ring-gray-100/90 group-hover:ring-[#7B0E1E]/25 transition-all duration-300 shadow-xs">
                                <img src="${foto}"
                                     alt="Foto Paslon ${nomor}"
                                     class="w-28 h-28 sm:w-32 sm:h-32 object-cover object-top bg-gray-100 group-hover:scale-105 transition-transform duration-500"
                                     onerror="this.src='/images/logo-diskominfo-small.png'">
                            </div>

                            <div class="flex-1 text-center sm:text-left min-w-0 w-full">
                                <div class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#7B0E1E]/10 text-[#7B0E1E] text-[10px] font-bold uppercase tracking-wider mb-2">
                                    <span class="material-symbols-outlined text-[12px]">how_to_reg</span>
                                    <span>Kandidat Kepala &amp; Wakil Kepala Desa</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 mt-1">
                                    <div class="p-3 rounded-xl bg-gray-50/80 border border-gray-100 hover:bg-white hover:border-gray-200 transition-colors">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                            Calon Kepala Desa (Kades)
                                        </p>
                                        <h5 class="text-base font-bold text-gray-900 mt-0.5 truncate">${kades}</h5>
                                    </div>

                                    <div class="p-3 rounded-xl bg-gray-50/80 border border-gray-100 hover:bg-white hover:border-gray-200 transition-colors">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                            Calon Wakil Kades (Wakades)
                                        </p>
                                        <h5 class="text-base font-bold text-gray-800 mt-0.5 truncate">${wakades}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Vision & Mission -->
                        <div class="mt-4 pt-4 border-t border-gray-100 space-y-2.5 text-xs">
                            <div class="flex items-start gap-2">
                                <span class="font-bold text-[#7B0E1E] shrink-0 uppercase tracking-wide text-[10px] mt-0.5 w-24">Visi:</span>
                                <span class="text-gray-600 leading-relaxed">${visi}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="font-bold text-[#7B0E1E] shrink-0 uppercase tracking-wide text-[10px] mt-0.5 w-24">Misi:</span>
                                <span class="text-gray-600 leading-relaxed whitespace-pre-line">${misi}</span>
                            </div>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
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
        const titleH3 = document.getElementById('modalTitlePaslon');
        const kickerP = document.getElementById('modalKickerPaslon');

        if (!modal || !content || !title) return;

        if (kickerP) kickerP.textContent = 'Pemilihan Kepala Desa';
        if (titleH3) titleH3.textContent = 'Daftar Pasangan Calon Kepala Desa & Wakil Kepala Desa';
        title.textContent = `Wilayah Kecamatan ${namaKecamatan}`;

        if (!Array.isArray(this.paslonList) || this.paslonList.length === 0) {
            content.innerHTML = `
                <div class="py-12 px-4 text-center flex flex-col items-center justify-center">
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 border border-amber-200/60 flex items-center justify-center text-amber-600 mb-3 shadow-xs">
                        <span class="material-symbols-outlined text-2xl">info</span>
                    </div>
                    <h5 class="font-bold text-gray-800 text-base">Data Paslon Belum Tersedia</h5>
                    <p class="text-xs text-gray-500 mt-1 max-w-sm">
                        Silakan hubungi administrator KPU Kabupaten Bogor.
                    </p>
                </div>
            `;
        } else {
            content.innerHTML = this.paslonList.map((paslon, index) => {
                const escape = (value) => this.escapeHtml(value);
                const foto = escape(paslon.photo_url || '');
                const nomor = escape(paslon.ballot_number);
                const bupati = escape(paslon.bupati_name);
                const wakil = escape(paslon.vice_bupati_name);
                const visi = escape(paslon.vision || '-');
                const misi = escape(paslon.mission || '-');
                const delayMs = index * 80;

                return `
                    <article class="paslon-card-enter group mb-5 overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-sm hover:shadow-lg hover:border-[#7B0E1E]/40 transition-all duration-300"
                             style="animation-delay: ${delayMs}ms">

                        <div class="flex items-center justify-between px-5 py-3.5 bg-gradient-to-r from-gray-50 via-gray-50/80 to-[#7B0E1E]/5 border-b border-gray-100">
                            <h4 class="font-bold text-gray-900 text-sm sm:text-base">
                                Pasangan Calon Nomor Urut ${nomor}
                            </h4>

                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-gradient-to-br from-[#7B0E1E] to-[#9E1B2D] text-white text-xs font-black shadow-sm">
                                ${nomor}
                            </span>
                        </div>

                        <div class="p-5 sm:p-6">
                            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
                                <div class="relative shrink-0 overflow-hidden rounded-2xl ring-4 ring-gray-100/90 group-hover:ring-[#7B0E1E]/25 transition-all duration-300 shadow-xs">
                                    <img src="${foto}"
                                         alt="Foto pasangan calon nomor ${nomor}"
                                         class="w-28 h-28 sm:w-32 sm:h-32 object-cover object-top bg-gray-100 group-hover:scale-105 transition-transform duration-500"
                                         loading="lazy">
                                </div>

                                <div class="flex-1 text-center sm:text-left min-w-0 w-full">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                        Calon Kepala Desa
                                    </p>
                                    <h5 class="text-base font-bold text-gray-900 mt-0.5">
                                        ${bupati}
                                    </h5>

                                    <p class="mt-3 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                        Calon Wakil Kepala Desa
                                    </p>
                                    <h5 class="text-base font-bold text-gray-800 mt-0.5">
                                        ${wakil}
                                    </h5>
                                </div>
                            </div>

                            <div class="mt-4 pt-4 border-t border-gray-100 space-y-2.5 text-xs">
                                <div>
                                    <h6 class="text-[10px] font-bold uppercase tracking-wider text-[#7B0E1E]">Visi</h6>
                                    <p class="mt-0.5 text-xs text-gray-600 leading-relaxed">${visi}</p>
                                </div>
                                <div>
                                    <h6 class="text-[10px] font-bold uppercase tracking-wider text-[#7B0E1E]">Misi</h6>
                                    <p class="mt-0.5 text-xs text-gray-600 leading-relaxed whitespace-pre-line">${misi}</p>
                                </div>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        void modal.offsetWidth; // Force reflow
        modal.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
    }

    closePaslonModal() {
        const modal = document.getElementById('modalDetailPaslon');
        if (!modal) return;

        modal.classList.remove('modal-open');
        document.body.style.overflow = '';

        setTimeout(() => {
            if (!modal.classList.contains('modal-open')) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }, 280);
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
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 h-9 rounded-lg border border-outline-variant bg-surface-container-lowest text-[12px] font-semibold text-on-surface hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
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

    /**
     * Compute camera position offset so the target point appears centered
     * in the VISIBLE portion of the map (accounting for the 300px side panel on desktop
     * or the bottom sheet on mobile).
     */
    getVisualCenter(lat, lng, zoom = 13.5) {
        const L = window.L;
        if (!this.map || !L) {
            return { lat, lng };
        }

        if (typeof this.map.project !== 'function' || typeof this.map.unproject !== 'function') {
            return (typeof L.latLng === 'function') ? L.latLng(lat, lng) : { lat, lng };
        }

        const mobile = this.isMobileViewport();
        // Desktop: side panel is 300px wide on the right.
        // To center the target in the visible area (left of the card),
        // we shift the camera center to the east by half of the panel width (~150px).
        // Mobile: panel is a bottom sheet ~240px high. Shift center to the south (~100px).
        const offsetX = mobile ? 0 : 150;
        const offsetY = mobile ? 100 : 0;

        try {
            const targetPoint = this.map.project([lat, lng], zoom);
            const offsetPoint = L.point(targetPoint.x + offsetX, targetPoint.y + offsetY);
            return this.map.unproject(offsetPoint, zoom);
        } catch {
            return (typeof L.latLng === 'function') ? L.latLng(lat, lng) : { lat, lng };
        }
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
        this.anchorMarker = null;
    }

    showAnchor() {
        this.clearActiveMarker();
        this.resetPolygonStyles();
        this.closePanel();
    }

    renderCommandCenters() {
        COMMAND_CENTERS.forEach((center) => {
            this.commandCenterMarkers.push({ data: center, marker: null });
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
                iconSize: [44, 44],
                iconAnchor: [22, 22],
                popupAnchor: [0, -18]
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

    focusPolygon(layer, maxZoom = 13.5) {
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

        // 2. Active marker pin & viewport adjustment (zoom in close so all villages are spaced & clickable)
        let marker = this.markers.get(targetKey);
        if (marker) {
            this.setActiveMarkerEl(marker);
        } else {
            this.clearActiveMarker();
        }

        const lat = parseFloat(k.lat ?? data.lat);
        const lng = parseFloat(k.lng ?? data.lng);

        if (this.map && !isNaN(lat) && !isNaN(lng)) {
            const visualCenter = this.getVisualCenter(lat, lng, 13.5);
            if (typeof this.map.flyTo === 'function') {
                this.map.flyTo(visualCenter, 13.5, { animate: true, duration: 1.0 });
            } else if (typeof this.map.panTo === 'function') {
                this.map.panTo(visualCenter);
            }
        } else if (targetPolygon) {
            this.focusPolygon(targetPolygon, 13.5);
        } else if (marker) {
            this.markMarkerActive(marker);
        }

        // 3. Load and render villages for this kecamatan on the map
        this.loadVillagesForKecamatan(k.nama, data);

        if (openPanel) {
            this.openPanel(this.renderKecamatanHtml(data));
        }

        this.highlightTableRow(k.nama);
    }

    /* ------------------------------------------------------------------
     * Toolbar & Focus Actions
     * ------------------------------------------------------------------ */

    bindToolbarButtons() {
        const btnCibinong = document.getElementById('btnFocusCibinong');
        if (btnCibinong) {
            btnCibinong.addEventListener('click', () => this.focusCibinong());
        }

        const btnReset = document.getElementById('btnResetBogorBounds');
        if (btnReset) {
            btnReset.addEventListener('click', () => this.resetBounds());
        }

        const btnShowAll = document.getElementById('btnShowAllVillages');
        if (btnShowAll) {
            btnShowAll.addEventListener('click', () => this.showAllVillages());
        }
    }

    showAllVillages() {
        if (!this.map) return;

        const allVillages = [];
        this.kecamatanList.forEach((k) => {
            if (Array.isArray(k.villages)) {
                k.villages.forEach((v) => {
                    const villageWithDistrict = { ...v };
                    if (!villageWithDistrict.district_name) {
                        villageWithDistrict.district_name = k.nama;
                    }
                    allVillages.push(villageWithDistrict);
                });
            }
        });

        if (allVillages.length === 0) {
            console.warn('[BogorMinimap] No village data available to render.');
            return;
        }

        this.currentKecamatanName = null;
        this.activeVillages = allVillages;
        this.clearActiveMarker();
        this.resetPolygonStyles();

        this.renderVillageMarkers(allVillages, null);

        const bounds = this.config.bounds || [[-6.80, 106.45], [-6.30, 107.15]];
        this.map.fitBounds(bounds, { padding: [24, 24], maxZoom: 11 });

        this.openPanel(this.renderAllVillagesOverviewHtml(allVillages));
    }

    renderAllVillagesOverviewHtml(villages) {
        this.setKicker('Sebaran Seluruh Desa');
        const count = villages.length;
        let totalDpt = 0;
        let totalVotes = 0;
        let finishedCount = 0;

        villages.forEach((v) => {
            totalDpt += parseInt(v.total_dpt || 0, 10);
            totalVotes += parseInt(v.votes_count || 0, 10);
            if (v.status === 'Selesai') finishedCount++;
        });

        const pct = totalDpt > 0 ? ((totalVotes / totalDpt) * 100).toFixed(1) : '0,0';
        const fmt = (n) => (n || 0).toLocaleString('id-ID');

        return `
            <div class="flex items-start gap-2.5">
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-full px-1.5 text-[12px] font-extrabold text-white shrink-0 bg-[#7B0E1E]">
                    <span class="material-symbols-outlined text-[16px]">holiday_village</span>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-outline">KABUPATEN BOGOR</p>
                    <h5 class="text-lg font-bold tracking-tight text-on-surface leading-tight">Seluruh Desa &amp; Kelurahan</h5>
                </div>
            </div>

            <p class="mt-2 text-[12px] text-on-surface-variant leading-relaxed">
                Menampilkan <strong>${count} desa/kelurahan</strong> di seluruh 40 kecamatan. Klik salah satu pin desa pada peta untuk melihat detail perolehan suara dan paslon Kades &amp; Wakades.
            </p>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Total Desa</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface">${count} Desa</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Desa Selesai</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-secondary">${finishedCount} Desa</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Total Suara Masuk</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-on-surface tabular-nums">${fmt(totalVotes)}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold text-on-surface-variant">Rata-rata Partisipasi</dt>
                    <dd class="text-[15px] font-bold tracking-tight text-secondary">${pct}%</dd>
                </div>
            </dl>

            <button type="button"
                    data-mm-back-overview
                    class="mt-4 inline-flex w-full items-center justify-center gap-1.5 h-9 rounded-lg border border-outline-variant bg-surface-container-lowest text-[11px] font-semibold text-on-surface hover:bg-surface-container cursor-pointer transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 motion-reduce:transition-none motion-reduce:transform-none">
                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                <span>Kembali ke Tampilan Kecamatan</span>
            </button>
        `;
    }

    focusCibinong() {
        if (!this.map) return;
        this.clearVillageMarkers();
        this.resetPolygonStyles();
        this.map.flyTo([-6.4845, 106.8340], 13, { duration: 1.2 });
    }

    resetBounds(bounds) {
        if (!this.map) return;
        const b = bounds || this.config.bounds || [[-6.80, 106.45], [-6.30, 107.15]];
        this.clearVillageMarkers();
        this.resetPolygonStyles();
        this.clearActiveMarker();
        this.closePanel();
        this.map.fitBounds(b, { padding: [24, 24], maxZoom: 11 });
    }

    focusKecamatan(nama, zoomLevel = 13.5) {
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
