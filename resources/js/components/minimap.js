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
        peran: 'Badan Pengawas Pemilu — Pengawasan & Penegakan Integritas Suara',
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
        this.config = {};
        this.kecamatanList = [];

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
                zoomControl: true,
                attributionControl: true
            });

            // Tile Layer
            this.tileLayer = L.tileLayer(tileUrl, {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors | Pemkab Bogor',
                maxZoom: 19,
                subdomains: 'abc'
            }).addTo(this.map);

            // Add Markers
            this.renderCommandCenters();
            this.renderKecamatanMarkers();

            // Setup Quick Action Toolbar Buttons
            this.bindToolbarButtons(bounds);

            // Setup Bi-Directional Synchronizations
            this.setupBiDirectionalSync();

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

    renderCommandCenters() {
        const L = window.L;
        COMMAND_CENTERS.forEach((center) => {
            const iconHtml = `
                <div class="relative flex items-center justify-center cursor-pointer group" title="${center.nama}">
                    <span class="absolute w-8 h-8 rounded-full bg-secondary/30 animate-ping"></span>
                    <div class="w-8 h-8 rounded-lg bg-primary-container text-white border-2 border-secondary shadow-lg flex items-center justify-center transition-transform hover:scale-110">
                        <span class="material-symbols-outlined text-[18px] text-secondary">${center.icon || 'account_balance'}</span>
                    </div>
                </div>
            `;

            const icon = L.divIcon({
                className: 'command-center-marker-icon',
                html: iconHtml,
                iconSize: [32, 32],
                iconAnchor: [16, 16],
                popupAnchor: [0, -18]
            });

            const popupHtml = `
                <div class="p-3 min-w-[260px] max-w-[300px] font-sans text-on-surface">
                    <div class="flex items-center gap-1.5 mb-1">
                        <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                        <span class="text-[10px] font-bold text-secondary uppercase tracking-wider">${center.kategori}</span>
                    </div>
                    <h4 class="text-sm font-bold text-primary leading-tight mb-1">${center.nama}</h4>
                    <p class="text-xs text-on-surface-variant mb-2">${center.alamat}</p>
                    <div class="p-2 rounded bg-surface-container-low border border-surface-container-high text-[11px] text-on-surface leading-snug">
                        <span class="font-semibold text-primary">Fungsi:</span> ${center.peran}
                    </div>
                </div>
            `;

            const marker = L.marker([center.lat, center.lng], { icon })
                .bindPopup(popupHtml, { className: 'custom-minimap-popup' })
                .addTo(this.map);

            this.commandCenterMarkers.push({ data: center, marker });
        });
    }

    renderKecamatanMarkers() {
        const L = window.L;
        if (!Array.isArray(this.kecamatanList)) return;

        this.kecamatanList.forEach((k) => {
            if (!k.lat || !k.lng) return;

            const pct = parseFloat(k.persentase || 0);
            let colorHex = '#7B0E1E'; // Tinggi (>75%)
            let textClass = 'text-primary';
            let bgClass = 'bg-[#7B0E1E]';
            let statusBadgeClass = 'bg-secondary-fixed text-on-secondary-fixed';
            let progressClass = 'bg-primary-container';

            if (pct < 60.0) {
                colorHex = '#8B7170'; // Rendah (<60%)
                textClass = 'text-outline';
                bgClass = 'bg-[#8B7170]';
                statusBadgeClass = 'bg-surface-container-highest text-outline';
                progressClass = 'bg-outline';
            } else if (pct < 75.0) {
                colorHex = '#D97706'; // Sedang (60-75%)
                textClass = 'text-secondary';
                bgClass = 'bg-[#D97706]';
                statusBadgeClass = 'bg-secondary-container text-on-secondary';
                progressClass = 'bg-secondary';
            }

            const iconHtml = `
                <div class="relative flex items-center justify-center cursor-pointer group" title="${k.nama}: ${pct}% Partisipasi">
                    <span class="absolute w-7 h-7 rounded-full ${bgClass} opacity-30 group-hover:scale-125 transition-transform"></span>
                    <div class="w-6 h-6 rounded-full ${bgClass} border-2 border-white shadow-md flex items-center justify-center text-white text-[10px] font-bold group-hover:scale-110 transition-transform">
                        ${Math.round(pct)}
                    </div>
                </div>
            `;

            const icon = L.divIcon({
                className: 'kecamatan-marker-icon',
                html: iconHtml,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -14]
            });

            const formattedTotalTps = (k.total_tps || 0).toLocaleString('id-ID');
            const formattedSuara = (k.suara_masuk || 0).toLocaleString('id-ID');

            const popupHtml = `
                <div class="p-3 min-w-[240px] max-w-[280px] font-sans text-on-surface">
                    <div class="flex items-center justify-between gap-2 border-b border-surface-container-high pb-2 mb-2">
                        <div>
                            <span class="text-[10px] font-bold tracking-wider uppercase text-outline">${k.dapil || 'Kabupaten Bogor'}</span>
                            <h4 class="text-sm font-bold text-primary leading-tight">${k.nama}</h4>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold ${statusBadgeClass}">
                            ${k.status || 'Aktif'}
                        </span>
                    </div>
                    <div class="space-y-1.5 text-xs text-on-surface-variant">
                        <div class="flex justify-between items-center">
                            <span>Total TPS:</span>
                            <span class="font-semibold text-on-surface">${formattedTotalTps} TPS</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Suara Masuk:</span>
                            <span class="font-semibold text-on-surface">${formattedSuara}</span>
                        </div>
                        <div class="flex justify-between items-center pt-0.5">
                            <span>Partisipasi:</span>
                            <span class="font-bold ${textClass}">${pct}%</span>
                        </div>
                        <!-- Mini Progress Bar -->
                        <div class="w-full bg-surface-container-highest rounded-full h-1.5 overflow-hidden mt-1">
                            <div class="h-full ${progressClass}" style="width: ${Math.min(100, pct)}%"></div>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-t border-surface-container-high flex justify-end">
                        <button type="button"
                                onclick="window.BogorMinimap && window.BogorMinimap.highlightTableRow('${k.nama}')"
                                class="text-[11px] font-bold text-primary hover:text-primary-container hover:underline flex items-center gap-1 cursor-pointer">
                            <span>Sorot di Tabel</span>
                            <span class="material-symbols-outlined text-[14px]">arrow_downward</span>
                        </button>
                    </div>
                </div>
            `;

            const marker = L.marker([k.lat, k.lng], { icon })
                .bindPopup(popupHtml, { className: 'custom-minimap-popup' })
                .addTo(this.map);

            // Clicking marker also highlights the table row
            marker.on('click', () => {
                this.highlightTableRow(k.nama);
            });

            this.markers.set(k.nama.toLowerCase().trim(), marker);
        });
    }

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
        this.map.flyTo([-6.4845, 106.8340], 13, { duration: 1.2 });
        // Automatically open the Kantor Bupati command center marker popup
        const bupatiCenter = this.commandCenterMarkers.find(c => c.data.nama.includes('Bupati'));
        if (bupatiCenter && bupatiCenter.marker) {
            setTimeout(() => bupatiCenter.marker.openPopup(), 1200);
        }
    }

    resetBounds(bounds) {
        if (!this.map) return;
        const b = bounds || this.config.bounds || [[-6.80, 106.45], [-6.30, 107.15]];
        this.map.fitBounds(b, { padding: [24, 24], maxZoom: 11 });
    }

    focusKecamatan(nama, zoomLevel = 13) {
        if (!this.map || !nama) return;

        const cleanName = nama.toLowerCase().replace(/^kecamatan\s+/i, '').trim();
        const marker = this.markers.get(cleanName);

        if (marker) {
            const latLng = marker.getLatLng();
            this.map.flyTo(latLng, zoomLevel, { duration: 1.2 });
            setTimeout(() => marker.openPopup(), 1200);
        } else {
            // Find coordinate from dataset
            const k = this.kecamatanList.find(item => item.nama.toLowerCase().trim() === cleanName);
            if (k && k.lat && k.lng) {
                this.map.flyTo([k.lat, k.lng], zoomLevel, { duration: 1.2 });
            }
        }
    }

    highlightTableRow(nama) {
        if (!nama) return;
        const cleanName = nama.toLowerCase().replace(/^kecamatan\s+/i, '').trim();
        const table = document.getElementById('tabelRekapitulasi') || document.querySelector('#sebaran table');
        if (!table) return;

        const rows = table.querySelectorAll('tbody tr');
        let targetRow = null;

        rows.forEach((row) => {
            row.classList.remove('bg-primary-fixed/40', 'ring-2', 'ring-primary-container', 'shadow-sm');
            const dataAttr = row.getAttribute('data-kecamatan') || row.getAttribute('data-nama');
            const nameCell = row.querySelector('td:nth-child(2)') || row.querySelector('td.kecamatan-name');
            const cellText = nameCell ? nameCell.textContent.toLowerCase().trim() : '';

            if (dataAttr && dataAttr.toLowerCase().trim() === cleanName) {
                targetRow = row;
            } else if (cellText === cleanName || cellText.includes(cleanName)) {
                targetRow = row;
            }
        });

        if (targetRow) {
            targetRow.classList.add('bg-primary-fixed/40', 'ring-2', 'ring-primary-container', 'shadow-sm', 'transition-all', 'duration-300');
            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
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
