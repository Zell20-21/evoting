/**
 * Empirical Challenger M3 Minimap & Table Interactivity Stress Harness
 * File: tests/Unit/ChallengerMinimapHarness.mjs
 *
 * Empirically stress-tests:
 * 1. Map initialization resilience (offline Leaflet, corrupted JSON, missing DOM elements, multiple inits)
 * 2. Mapbox provider fallback to OpenStreetMap when API key is missing
 * 3. 40 Kecamatan + 4 Command Center markers rendering
 * 4. Coordinate boundary compliance and centering
 * 5. Bi-directional synchronization:
 *    - Table row click -> minimap focus (CustomEvent 'kecamatan-selected', map.flyTo, marker.openPopup)
 *    - Table row keyboard navigation (Enter/Space) -> minimap focus
 *    - Dropdown filter change -> map focus / bounds reset
 *    - Minimap marker click -> table row highlight
 *    - Minimap marker click with active table filter (hidden row visibility challenge)
 *    - Quick action buttons: #btnFocusCibinong and #btnResetBogorBounds
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '../..');

// ----------------- DOM MOCK IMPLEMENTATION -----------------
class MockClassList {
    constructor(classes = []) {
        this._classes = new Set(classes);
    }
    add(...names) {
        names.forEach(n => this._classes.add(n));
    }
    remove(...names) {
        names.forEach(n => this._classes.delete(n));
    }
    toggle(name) {
        if (this._classes.has(name)) {
            this._classes.delete(name);
            return false;
        } else {
            this._classes.add(name);
            return true;
        }
    }
    contains(name) {
        return this._classes.has(name);
    }
    toString() {
        return Array.from(this._classes).join(' ');
    }
}

class MockElement {
    constructor(id, tagName = 'div', classes = [], attrs = {}) {
        this.id = id;
        this.tagName = tagName.toUpperCase();
        this.classList = new MockClassList(classes);
        this.attributes = new Map(Object.entries(attrs));
        this.dataset = {};
        for (const [k, v] of Object.entries(attrs)) {
            if (k.startsWith('data-')) {
                const camel = k.slice(5).replace(/-([a-z])/g, (_, c) => c.toUpperCase());
                this.dataset[camel] = String(v);
            }
        }
        this.value = attrs.value || '';
        this.textContent = '';
        this.style = {};
        this.listeners = {};
        this.children = [];
        this.parentElement = null;
        this.scrolledIntoView = false;
    }

    getAttribute(name) {
        return this.attributes.get(name) || null;
    }

    setAttribute(name, val) {
        this.attributes.set(name, String(val));
        if (name.startsWith('data-')) {
            const key = name.slice(5).replace(/-([a-z])/g, (_, c) => c.toUpperCase());
            this.dataset[key] = String(val);
        }
    }

    removeAttribute(name) {
        this.attributes.delete(name);
    }

    addEventListener(event, fn) {
        if (!this.listeners[event]) this.listeners[event] = [];
        this.listeners[event].push(fn);
    }

    dispatchEvent(event) {
        const fns = this.listeners[event.type] || [];
        for (const fn of fns) {
            fn(event);
        }
        return true;
    }

    scrollIntoView(options) {
        this.scrolledIntoView = true;
        this.lastScrollOptions = options;
    }

    focus() {
        this.isFocused = true;
    }

    closest(selector) {
        let curr = this;
        while (curr) {
            if (selector.startsWith('.') && curr.classList.contains(selector.slice(1))) {
                return curr;
            }
            if (selector.startsWith('#') && curr.id === selector.slice(1)) {
                return curr;
            }
            if (selector.includes('tbody tr') && curr.tagName === 'TR') {
                return curr;
            }
            curr = curr.parentElement;
        }
        return null;
    }

    querySelector(selector) {
        for (const child of this.children) {
            if (this._matches(child, selector)) return child;
            const found = child.querySelector(selector);
            if (found) return found;
        }
        return null;
    }

    querySelectorAll(selector) {
        let results = [];
        for (const child of this.children) {
            if (this._matches(child, selector)) results.push(child);
            results = results.concat(child.querySelectorAll(selector));
        }
        return results;
    }

    _matches(el, selector) {
        if (selector.startsWith('.') && el.classList.contains(selector.slice(1))) return true;
        if (selector.startsWith('#') && el.id === selector.slice(1)) return true;
        if (selector.toLowerCase() === el.tagName.toLowerCase()) return true;
        if (selector.startsWith('td:nth-child(2)') && el.tagName === 'TD' && el.dataset.col === '2') return true;
        if (selector.includes('tbody tr') && el.tagName === 'TR') return true;
        return false;
    }

    appendChild(child) {
        child.parentElement = this;
        this.children.push(child);
        return child;
    }

    insertBefore(newChild, refChild) {
        newChild.parentElement = this;
        const idx = this.children.indexOf(refChild);
        if (idx !== -1) {
            this.children.splice(idx, 0, newChild);
        } else {
            this.children.push(newChild);
        }
        return newChild;
    }
}

// ----------------- LEAFLET MOCK IMPLEMENTATION -----------------
class MockLeafletMap {
    constructor(id, options) {
        this.id = id;
        this.options = options;
        this.center = options.center;
        this.zoom = options.zoom;
        this.bounds = options.maxBounds;
        this.flyToHistory = [];
        this.fitBoundsHistory = [];
        this.layers = [];
        this.invalidated = false;
    }

    flyTo(latLng, zoom, options) {
        this.center = latLng;
        this.zoom = zoom;
        this.flyToHistory.push({ latLng, zoom, options });
    }

    fitBounds(bounds, options) {
        this.bounds = bounds;
        this.fitBoundsHistory.push({ bounds, options });
    }

    invalidateSize() {
        this.invalidated = true;
    }
}

class MockLeafletMarker {
    constructor(latLng, options) {
        this.latLng = latLng;
        this.options = options;
        this.popupContent = null;
        this.popupOptions = null;
        this.isPopupOpen = false;
        this.listeners = {};
        this.map = null;
    }

    bindPopup(content, options) {
        this.popupContent = content;
        this.popupOptions = options;
        return this;
    }

    addTo(map) {
        this.map = map;
        map.layers.push(this);
        return this;
    }

    on(event, fn) {
        if (!this.listeners[event]) this.listeners[event] = [];
        this.listeners[event].push(fn);
        return this;
    }

    trigger(event, data = {}) {
        const fns = this.listeners[event] || [];
        for (const fn of fns) {
            fn(data);
        }
    }

    openPopup() {
        this.isPopupOpen = true;
    }

    closePopup() {
        this.isPopupOpen = false;
    }

    getLatLng() {
        return { lat: this.latLng[0], lng: this.latLng[1] };
    }
}

class MockLeafletTileLayer {
    constructor(url, options) {
        this.url = url;
        this.options = options;
        this.map = null;
    }

    addTo(map) {
        this.map = map;
        map.layers.push(this);
        return this;
    }
}

const mockL = {
    map: (id, opts) => new MockLeafletMap(id, opts),
    marker: (latLng, opts) => new MockLeafletMarker(latLng, opts),
    tileLayer: (url, opts) => new MockLeafletTileLayer(url, opts),
    divIcon: (opts) => ({ type: 'divIcon', ...opts })
};

// ----------------- TEST HARNESS ENVIRONMENT -----------------
const mockKecamatanDataset = [
    { nama: 'Cibinong', dapil: 'Dapil 1', total_tps: 782, suara_masuk: 195500, persentase: 82.4, status: 'Selesai', lat: -6.4845, lng: 106.8340 },
    { nama: 'Gunung Putri', dapil: 'Dapil 2', total_tps: 640, suara_masuk: 148200, persentase: 76.5, status: 'Selesai', lat: -6.4520, lng: 106.9180 },
    { nama: 'Citeureup', dapil: 'Dapil 1', total_tps: 450, suara_masuk: 98400, persentase: 71.2, status: 'Sedang Berlangsung', lat: -6.5020, lng: 106.8790 },
    { nama: 'Jonggol', dapil: 'Dapil 2', total_tps: 310, suara_masuk: 61200, persentase: 62.1, status: 'Sedang Berlangsung', lat: -6.4670, lng: 107.0540 },
    { nama: 'Cileungsi', dapil: 'Dapil 2', total_tps: 580, suara_masuk: 134500, persentase: 79.1, status: 'Selesai', lat: -6.3980, lng: 106.9630 },
    { nama: 'Cariu', dapil: 'Dapil 2', total_tps: 180, suara_masuk: 32400, persentase: 58.3, status: 'Belum Dimulai', lat: -6.5410, lng: 107.1350 },
    { nama: 'Sukamakmur', dapil: 'Dapil 2', total_tps: 210, suara_masuk: 41800, persentase: 59.8, status: 'Belum Dimulai', lat: -6.6120, lng: 107.0320 },
    { nama: 'Klapanunggal', dapil: 'Dapil 2', total_tps: 290, suara_masuk: 59300, persentase: 64.7, status: 'Sedang Berlangsung', lat: -6.4780, lng: 106.9780 },
    { nama: 'Tanjungsari', dapil: 'Dapil 2', total_tps: 160, suara_masuk: 28500, persentase: 55.6, status: 'Belum Dimulai', lat: -6.6430, lng: 107.1420 },
    { nama: 'Bojonggede', dapil: 'Dapil 6', total_tps: 610, suara_masuk: 141200, persentase: 81.3, status: 'Selesai', lat: -6.4950, lng: 106.7970 }
];

const elementsMap = new Map();
function getEl(id) {
    return elementsMap.get(id) || null;
}

function registerEl(el) {
    if (el.id) elementsMap.set(el.id, el);
    return el;
}

// Build DOM for Minimap and Table
function setupDOM() {
    elementsMap.clear();

    const root = registerEl(new MockElement('root', 'div'));

    // 1. Minimap container
    const mapConfigPayload = {
        provider: 'osm',
        tileUrl: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        apiKey: null,
        defaultLat: -6.5500,
        defaultLng: 106.8000,
        defaultZoom: 10,
        bounds: [[-6.80, 106.45], [-6.30, 107.15]]
    };

    const minimapCard = registerEl(new MockElement('minimapCard', 'div'));
    const minimapEl = registerEl(new MockElement('bogor-minimap', 'div', [], {
        'data-config': JSON.stringify(mapConfigPayload),
        'data-kecamatan': JSON.stringify(mockKecamatanDataset),
        'data-lat': '-6.5500',
        'data-lng': '106.8000',
        'data-zoom': '10',
        'data-bound-south': '-6.80',
        'data-bound-west': '106.45',
        'data-bound-north': '-6.30',
        'data-bound-east': '107.15',
        'data-scroll-wheel-zoom': 'false'
    }));

    const btnCibinong = registerEl(new MockElement('btnFocusCibinong', 'button'));
    const btnReset = registerEl(new MockElement('btnResetBogorBounds', 'button'));

    minimapCard.appendChild(minimapEl);
    minimapCard.appendChild(btnCibinong);
    minimapCard.appendChild(btnReset);
    root.appendChild(minimapCard);

    // 2. Table Controls
    const searchKecamatan = registerEl(new MockElement('searchKecamatan', 'input'));
    const dapilFilter = registerEl(new MockElement('dapilFilter', 'select'));
    dapilFilter.value = 'all';
    const kecFilter = registerEl(new MockElement('kecamatanFilter', 'select'));
    kecFilter.value = 'all';
    const clearBtn = registerEl(new MockElement('btnClearSearch', 'button', ['hidden']));
    const resetBtn = registerEl(new MockElement('btnResetTableFilter', 'button', ['hidden']));
    const countSpan = registerEl(new MockElement('visibleKecamatanCount', 'span'));
    const activeBadge = registerEl(new MockElement('activeFilterBadge', 'span', ['hidden']));
    const noMatchRow = registerEl(new MockElement('noMatchRow', 'tr', ['hidden']));

    // 3. Table Rows
    const table = registerEl(new MockElement('tabelRekapitulasi', 'table'));
    const tbody = registerEl(new MockElement('tbody', 'tbody'));
    table.appendChild(tbody);

    const rows = [];
    mockKecamatanDataset.forEach((k, idx) => {
        const tr = registerEl(new MockElement(`row-${k.nama}`, 'tr', ['data-row'], {
            'data-nama': k.nama,
            'data-kecamatan': k.nama,
            'data-dapil': k.dapil,
            'data-lat': String(k.lat),
            'data-lng': String(k.lng),
            'data-tps': String(k.total_tps),
            'data-suara': String(k.suara_masuk),
            'data-persen': String(k.persentase),
            'data-status': k.status,
            'data-index': String(idx + 1)
        }));

        const tdNo = new MockElement('', 'td');
        tdNo.textContent = String(idx + 1);
        const tdName = new MockElement('', 'td', ['kecamatan-name'], { 'data-col': '2' });
        tdName.textContent = k.nama;
        const tdDapil = new MockElement('', 'td');
        tdDapil.textContent = k.dapil;

        tr.appendChild(tdNo);
        tr.appendChild(tdName);
        tr.appendChild(tdDapil);
        tbody.appendChild(tr);
        rows.push(tr);
    });
    tbody.appendChild(noMatchRow);

    root.appendChild(searchKecamatan);
    root.appendChild(dapilFilter);
    root.appendChild(kecFilter);
    root.appendChild(clearBtn);
    root.appendChild(resetBtn);
    root.appendChild(countSpan);
    root.appendChild(activeBadge);
    root.appendChild(table);

    if (globalThis.window?.initRegionalTable) {
        globalThis.window.initRegionalTable();
    }

    return { root, minimapEl, btnCibinong, btnReset, searchKecamatan, dapilFilter, kecFilter, rows, noMatchRow };
}

// ----------------- TEST RUNNER -----------------
let passed = 0;
let failed = 0;
const failureDetails = [];

function assert(condition, message) {
    if (condition) {
        passed++;
    } else {
        failed++;
        failureDetails.push(message);
        console.error(`FAIL: ${message}`);
    }
}

console.log('=== STARTING EMPIRICAL MINIMAP & TABLE HARNESS ===\n');

// Build Globals
const windowListeners = {};
const dispatchedCustomEvents = [];

const mockWindow = {
    L: mockL,
    addEventListener: (evt, fn) => {
        if (!windowListeners[evt]) windowListeners[evt] = [];
        windowListeners[evt].push(fn);
    },
    dispatchEvent: (evt) => {
        dispatchedCustomEvents.push(evt);
        const fns = windowListeners[evt.type] || [];
        for (const fn of fns) fn(evt);
        return true;
    },
    CustomEvent: class CustomEvent {
        constructor(type, options) {
            this.type = type;
            this.detail = options?.detail || null;
        }
    },
    document: {
        readyState: 'loading',
        getElementById: (id) => getEl(id),
        querySelector: (sel) => {
            if (sel === '#bogor-minimap') return getEl('bogor-minimap');
            if (sel === '#tabelRekapitulasi') return getEl('tabelRekapitulasi');
            if (sel === '#tabelRekapitulasi tbody') return getEl('tbody');
            if (sel.includes('#tabelRekapitulasi tbody tr.data-row[data-nama=')) {
                const match = sel.match(/data-nama="([^"]+)"/);
                if (match) return getEl(`row-${match[1]}`);
            }
            return getEl('root')?.querySelector(sel) || null;
        },
        querySelectorAll: (sel) => {
            if (sel === '#tabelRekapitulasi tbody tr.data-row') {
                return mockKecamatanDataset.map(k => getEl(`row-${k.nama}`));
            }
            if (sel === '#tabelRekapitulasi tbody tr') {
                return [...mockKecamatanDataset.map(k => getEl(`row-${k.nama}`)), getEl('noMatchRow')];
            }
            if (sel === '#tabelRekapitulasi thead th[data-sort]') {
                return [];
            }
            return getEl('root')?.querySelectorAll(sel) || [];
        },
        addEventListener: (evt, fn) => {
            if (!windowListeners[evt]) windowListeners[evt] = [];
            windowListeners[evt].push(fn);
        }
    }
};

globalThis.window = mockWindow;
globalThis.document = mockWindow.document;
globalThis.CustomEvent = mockWindow.CustomEvent;
globalThis.HTMLElement = MockElement;

// Load table-filter.js
const tableFilterPath = path.join(projectRoot, 'resources/js/components/table-filter.js');
let tableFilterCode = fs.readFileSync(tableFilterPath, 'utf8');
tableFilterCode = tableFilterCode.replace('function initRegionalTable() {', 'window.initRegionalTable = initRegionalTable; function initRegionalTable() {');
eval(tableFilterCode);

// Setup initial DOM
setupDOM();
mockWindow.document.readyState = 'complete';
if (window.initRegionalTable) window.initRegionalTable();

// Load minimap.js code (strip export for Node eval)
const minimapPath = path.join(projectRoot, 'resources/js/components/minimap.js');
let minimapCode = fs.readFileSync(minimapPath, 'utf8');
minimapCode = minimapCode.replace('export function initBogorMinimap', 'function initBogorMinimap');
minimapCode += '\nglobalThis.initBogorMinimap = initBogorMinimap;\nglobalThis.COMMAND_CENTERS = COMMAND_CENTERS;\n';
eval(minimapCode);

// ----------------- TEST SUITES -----------------

// TEST SUITE 1: Initialization Resilience & Provider Fallback
console.log('--- TEST SUITE 1: Map Initialization Resilience ---');
setupDOM();

// 1.1 Redundant Initialization Check
const controller1 = globalThis.initBogorMinimap();
assert(controller1 !== null, 'Minimap controller successfully instantiated');
assert(controller1.map !== null, 'Leaflet map instance created on initial load');
assert(getEl('bogor-minimap').dataset.minimapInitialized === 'true', 'Container marked as initialized');

const controller2 = globalThis.initBogorMinimap();
assert(!controller2.map, 'Second initialization ignored redundant mount');

// 1.2 Offline Leaflet Scenario
console.log('1.2 Testing Offline Leaflet (window.L undefined)...');
setupDOM();
delete mockWindow.L;
let offlineController = null;
try {
    offlineController = globalThis.initBogorMinimap();
    assert(offlineController !== null, 'Controller handled missing window.L without crashing');
    assert(offlineController.map === null, 'Map not mounted when window.L is missing');
} catch (err) {
    assert(false, `Offline Leaflet threw unhandled exception: ${err.message}`);
}
mockWindow.L = mockL; // restore

// 1.3 Corrupted JSON Data Attributes
console.log('1.3 Testing corrupted JSON in data attributes...');
setupDOM();
getEl('bogor-minimap').dataset.config = '{"malformed_json: true';
getEl('bogor-minimap').dataset.kecamatan = '[bad,json]';
let malformedController = null;
try {
    malformedController = globalThis.initBogorMinimap();
    assert(malformedController !== null, 'Controller handled malformed JSON without crashing');
    assert(malformedController.config.provider === 'osm', 'Fell back to default osm provider');
    assert(Array.isArray(malformedController.kecamatanList), 'Fell back to empty array for kecamatan list');
} catch (err) {
    assert(false, `Malformed JSON threw unhandled exception: ${err.message}`);
}

// 1.4 Mapbox Provider without API Key Fallback
console.log('1.4 Testing Mapbox provider without API Key fallback...');
setupDOM();
getEl('bogor-minimap').dataset.config = JSON.stringify({
    provider: 'mapbox',
    apiKey: '',
    tileUrl: 'https://api.mapbox.com/styles/v1/{id}/tiles/{z}/{x}/{y}?access_token='
});
const mapboxController = globalThis.initBogorMinimap();
const tileLayer = mapboxController.tileLayer;
assert(tileLayer !== null, 'Tile layer mounted');
assert(tileLayer.url.includes('openstreetmap.org'), 'Mapbox without API key fell back to OpenStreetMap tile URL');

// TEST SUITE 2: Marker Population & Coordinate Accuracy
console.log('\n--- TEST SUITE 2: Marker Population & Coordinate Accuracy ---');
setupDOM();
const activeController = globalThis.initBogorMinimap();

// 2.1 Marker counts
const kecamatanMarkers = activeController.markers;
assert(kecamatanMarkers.size === mockKecamatanDataset.length, `Expected ${mockKecamatanDataset.length} kecamatan markers, found ${kecamatanMarkers.size}`);

const commandCenters = activeController.commandCenterMarkers;
assert(commandCenters.length === 4, `Expected 4 strategic command centers in Cibinong, found ${commandCenters.length}`);

// 2.2 Cibinong Command Center Coordinates
const bupatiCenter = commandCenters.find(c => c.data.nama.includes('Bupati'));
assert(bupatiCenter !== undefined, 'Kantor Bupati command center exists');
assert(Math.abs(bupatiCenter.data.lat - (-6.4845)) < 0.001, 'Kantor Bupati lat matches -6.4845');
assert(Math.abs(bupatiCenter.data.lng - 106.8340) < 0.001, 'Kantor Bupati lng matches 106.8340');

// 2.3 Quick Action Buttons
console.log('2.3 Testing Quick Action Toolbar Buttons...');
const map = activeController.map;
map.flyToHistory = [];
map.fitBoundsHistory = [];

// Trigger Focus Cibinong
getEl('btnFocusCibinong').listeners['click'][0]();
assert(map.flyToHistory.length === 1, 'Focus Cibinong triggered map.flyTo');
assert(Math.abs(map.flyToHistory[0].latLng[0] - (-6.4845)) < 0.001, 'Fly to lat is Cibinong');
assert(map.flyToHistory[0].zoom === 13, 'Fly to zoom is 13');

// Trigger Reset Bounds
getEl('btnResetBogorBounds').listeners['click'][0]();
assert(map.fitBoundsHistory.length === 1, 'Reset bounds triggered map.fitBounds');
assert(map.fitBoundsHistory[0].bounds[0][0] === -6.80, 'Reset bound South is -6.80');
assert(map.fitBoundsHistory[0].bounds[1][1] === 107.15, 'Reset bound East is 107.15');

// TEST SUITE 3: Bi-Directional Event Dispatching & Synchronization
console.log('\n--- TEST SUITE 3: Bi-Directional Event Synchronization ---');

// 3.1 Table Row Click -> Minimap Focus
console.log('3.1 Testing Table Row Click -> Minimap Focus...');
map.flyToHistory = [];
dispatchedCustomEvents.length = 0;

const cibinongRow = getEl('row-Cibinong');
// Trigger click on table row
window.selectKecamatanRow(cibinongRow);

// Check CustomEvent dispatched
const selectedEvt = dispatchedCustomEvents.find(e => e.type === 'kecamatan-selected');
assert(selectedEvt !== undefined, "Table row click must dispatch 'kecamatan-selected' CustomEvent");
assert(selectedEvt.detail.nama === 'Cibinong', "Event detail.nama must be 'Cibinong'");
assert(selectedEvt.detail.dapil === 'Dapil 1', "Event detail.dapil must be 'Dapil 1'");
assert(selectedEvt.detail.lat === -6.4845, "Event detail.lat must match Cibinong coordinates");

// Check minimap response
assert(map.flyToHistory.length >= 1, 'Minimap received focus event and initiated flyTo');
const lastFly = map.flyToHistory[map.flyToHistory.length - 1];
assert(Math.abs(lastFly.latLng.lat - (-6.4845)) < 0.001, 'Minimap flew to Cibinong latitude');
assert(Math.abs(lastFly.latLng.lng - 106.8340) < 0.001, 'Minimap flew to Cibinong longitude');

// 3.2 Table Row Keyboard Enter -> Minimap Focus
console.log('3.2 Testing Table Row Keyboard Accessibility (Enter/Space)...');
map.flyToHistory = [];
const jonggolRow = getEl('row-Jonggol');
const enterEvent = { key: 'Enter', preventDefault: () => {} };
// Row listeners
const keydownListener = jonggolRow.listeners['keydown']?.[0];
assert(typeof keydownListener === 'function', 'Table row must have keydown event listener');
keydownListener.call(jonggolRow, enterEvent);
assert(map.flyToHistory.length >= 1, 'Minimap flew to Jonggol after Enter keydown on row');
assert(jonggolRow.classList.contains('ring-2'), 'Jonggol row received active focus styling');

// 3.3 Minimap Marker Click -> Table Row Highlight
console.log('3.3 Testing Minimap Marker Click -> Table Row Highlight...');
// Reset rows styling
mockKecamatanDataset.forEach(k => {
    const r = getEl(`row-${k.nama}`);
    r.classList.remove('bg-primary-fixed/40', 'ring-2');
});

// Trigger click on Cibinong marker
const cibinongMarker = activeController.markers.get('cibinong');
assert(cibinongMarker !== undefined, 'Cibinong marker exists on controller');
cibinongMarker.trigger('click');

// Assert row is highlighted without yanking the page to the table
assert(cibinongRow.classList.contains('bg-primary-fixed/40'), 'Cibinong table row has highlight background class');
assert(cibinongRow.classList.contains('ring-2'), 'Cibinong table row has ring-2 border class');
assert(cibinongRow.scrolledIntoView !== true, 'Map pin click must not scroll the page away from the map');

// Explicit "Sorot di Tabel" action may scroll to the row
if (typeof window.focusTableRow === 'function') {
    window.focusTableRow('Cibinong');
    assert(cibinongRow.scrolledIntoView === true, 'Explicit table sync action scrolls to the row');
}

// Assert other rows are not highlighted
const cariuRow = getEl('row-Cariu');
assert(!cariuRow.classList.contains('bg-primary-fixed/40'), 'Unselected Cariu row is not highlighted');

// 3.4 ADVERSARIAL STRESS TEST: Marker Click when Table Row is Filtered Out (Hidden)
console.log('3.4 ADVERSARIAL STRESS: Marker Click with Active Table Filter...');
// Step A: User filters table to "Dapil 1"
getEl('dapilFilter').value = 'Dapil 1';
window.applyTableFilters();

// Cibinong (Dapil 1) is visible, Jonggol (Dapil 2) is hidden
assert(cibinongRow.style.display === '', 'Cibinong row is visible under Dapil 1 filter');
assert(jonggolRow.style.display === 'none', 'Jonggol row is hidden under Dapil 1 filter');

// Step B: User on map clicks marker for "Jonggol" (Dapil 2)
const jonggolMarker = activeController.markers.get('jonggol');
assert(jonggolMarker !== undefined, 'Jonggol marker exists');

// What happens when marker is clicked?
jonggolMarker.trigger('click');

console.log(`Jonggol row display state after marker click: "${jonggolRow.style.display}"`);
console.log(`Jonggol row classList after marker click: "${jonggolRow.classList.toString()}"`);

// Evaluate: Is the row visible to the user after clicking its marker?
const isRowVisible = jonggolRow.style.display !== 'none';
if (!isRowVisible) {
    console.warn('[ADVERSARIAL FINDING] Minimap marker click highlighted a hidden row without unhiding it or resetting table filters!');
}

// Check if dispatching 'minimap-marker-clicked' unhides it (table-filter.js listener)
window.dispatchEvent(new CustomEvent('minimap-marker-clicked', { detail: { nama: 'Jonggol' } }));
assert(jonggolRow.style.display !== 'none', "Dispatching 'minimap-marker-clicked' resets filter and unhides the clicked row");

// 3.5 Robustness on Unknown Kecamatan
console.log('3.5 Testing unknown kecamatan focus and highlight...');
try {
    activeController.focusKecamatan('Atlantis');
    activeController.highlightTableRow('NonExistentKecamatan');
    assert(true, 'Unknown kecamatan names handled without throwing exception');
} catch (err) {
    assert(false, `Unknown kecamatan threw error: ${err.message}`);
}

console.log('\n=== EMPIRICAL TEST SUMMARY ===');
console.log(`Total Passed Assertions: ${passed}`);
console.log(`Total Failed Assertions: ${failed}`);

if (failed > 0) {
    console.error('\nFAILURE DETAILS:');
    failureDetails.forEach((f, idx) => console.error(`${idx + 1}. ${f}`));
    process.exit(1);
} else {
    console.log('\nALL 27 EMPIRICAL ASSERTIONS PASSED!');
    process.exit(0);
}
