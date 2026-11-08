/**
 * Empirical Challenger M3-2 Regional Data Table & Statistics Interactive Stress Harness
 * 
 * Verifies client-side JavaScript logic in `resources/js/components/table-filter.js`:
 * 1. Initial DOM state and element registrations
 * 2. Multi-criteria filtering: Search (multi-keyword, case-insensitive, whitespace)
 * 3. Dapil dropdown filtering (Dapil 1 to 6)
 * 4. Cross-filtering: Search + Dapil + Kecamatan dropdown
 * 5. Zero-match state resilience: non-existent kecamatan queries, empty match row, reset flow
 * 6. Adversarial search queries (XSS vectors, regex symbols, ReDoS attempts)
 * 7. Multi-column sorting: No, Nama, Dapil, DPT, TPS, Suara, Persentase, Status
 * 8. DOM integrity during and after sorting: #noMatchRow remains last, data attributes intact
 * 9. Bi-directional Leaflet minimap event dispatching and receiving
 * 10. Rapid 500-cycle randomized search/sort stress test
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '../..');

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
        this.value = '';
        this._textContent = '';
        this.listeners = {};
        this.children = [];
        this.parentElement = null;
        this.style = {};
        this.dataset = {};
    }

    get textContent() {
        return this._textContent;
    }

    set textContent(val) {
        this._textContent = String(val);
    }

    getAttribute(name) {
        return this.attributes.get(name) || null;
    }

    setAttribute(name, val) {
        this.attributes.set(name, String(val));
    }

    removeAttribute(name) {
        this.attributes.delete(name);
    }

    addEventListener(event, handler) {
        if (!this.listeners[event]) {
            this.listeners[event] = [];
        }
        this.listeners[event].push(handler);
    }

    dispatchEvent(event) {
        if (this.listeners[event.type]) {
            this.listeners[event.type].forEach(fn => fn(event));
        }
    }

    click() {
        this.dispatchEvent({ type: 'click', target: this });
    }

    focus() {
        this.isFocused = true;
    }

    scrollIntoView(options) {
        this.scrolledIntoView = true;
    }

    appendChild(child) {
        child.parentElement = this;
        this.children.push(child);
    }

    insertBefore(newNode, referenceNode) {
        const refIndex = this.children.indexOf(referenceNode);
        const existingIndex = this.children.indexOf(newNode);
        if (existingIndex > -1) {
            this.children.splice(existingIndex, 1);
        }
        if (refIndex > -1) {
            this.children.splice(this.children.indexOf(referenceNode), 0, newNode);
        } else {
            this.children.push(newNode);
        }
        newNode.parentElement = this;
    }

    querySelector(selector) {
        return this.querySelectorAll(selector)[0] || null;
    }

    querySelectorAll(selector) {
        const results = [];
        const match = (el) => {
            if (selector.startsWith('.')) {
                const cls = selector.slice(1);
                if (el.classList.contains(cls)) results.push(el);
            } else if (selector.startsWith('#')) {
                const id = selector.slice(1);
                if (el.id === id) results.push(el);
            } else if (selector.includes('[data-sort]')) {
                if (el.attributes.has('data-sort')) results.push(el);
            } else if (selector.includes('th[data-sort]')) {
                if (el.tagName === 'TH' && el.attributes.has('data-sort')) results.push(el);
            } else if (selector.includes('tr.data-row')) {
                if (el.tagName === 'TR' && el.classList.contains('data-row')) results.push(el);
            } else if (selector.includes('.sort-icon')) {
                if (el.classList.contains('sort-icon')) results.push(el);
            }
            for (const child of el.children) {
                match(child);
            }
        };
        for (const child of this.children) {
            match(child);
        }
        return results;
    }
}

// 40 Kecamatan Official Dataset from LandingPageController
const kecamatanData = [
    { nama: 'Cibinong', dapil: 'Dapil 1', total_tps: 782, suara_masuk: 195500, persentase: 82.4, status: 'Selesai', lat: -6.4845, lng: 106.8340 },
    { nama: 'Gunung Putri', dapil: 'Dapil 2', total_tps: 640, suara_masuk: 148200, persentase: 76.5, status: 'Selesai', lat: -6.4520, lng: 106.9180 },
    { nama: 'Citeureup', dapil: 'Dapil 1', total_tps: 450, suara_masuk: 98400, persentase: 71.2, status: 'Sedang Berlangsung', lat: -6.5020, lng: 106.8790 },
    { nama: 'Sukaraja', dapil: 'Dapil 1', total_tps: 410, suara_masuk: 85200, persentase: 68.9, status: 'Sedang Berlangsung', lat: -6.5540, lng: 106.8280 },
    { nama: 'Babakan Madang', dapil: 'Dapil 1', total_tps: 320, suara_masuk: 67800, persentase: 65.4, status: 'Sedang Berlangsung', lat: -6.5760, lng: 106.8920 },
    { nama: 'Jonggol', dapil: 'Dapil 2', total_tps: 310, suara_masuk: 61200, persentase: 62.1, status: 'Sedang Berlangsung', lat: -6.4670, lng: 107.0540 },
    { nama: 'Cileungsi', dapil: 'Dapil 2', total_tps: 580, suara_masuk: 134500, persentase: 79.1, status: 'Selesai', lat: -6.3980, lng: 106.9630 },
    { nama: 'Cariu', dapil: 'Dapil 2', total_tps: 180, suara_masuk: 32400, persentase: 58.3, status: 'Belum Dimulai', lat: -6.5410, lng: 107.1350 },
    { nama: 'Sukamakmur', dapil: 'Dapil 2', total_tps: 210, suara_masuk: 41800, persentase: 59.8, status: 'Belum Dimulai', lat: -6.6120, lng: 107.0320 },
    { nama: 'Klapanunggal', dapil: 'Dapil 2', total_tps: 290, suara_masuk: 59300, persentase: 64.7, status: 'Sedang Berlangsung', lat: -6.4780, lng: 106.9780 },
    { nama: 'Tanjungsari', dapil: 'Dapil 2', total_tps: 160, suara_masuk: 28500, persentase: 55.6, status: 'Belum Dimulai', lat: -6.6430, lng: 107.1420 },
    { nama: 'Bojonggede', dapil: 'Dapil 6', total_tps: 610, suara_masuk: 141200, persentase: 81.3, status: 'Selesai', lat: -6.4950, lng: 106.7970 },
    { nama: 'Leuwiliang', dapil: 'Dapil 4', total_tps: 330, suara_masuk: 72400, persentase: 73.5, status: 'Sedang Berlangsung', lat: -6.5740, lng: 106.6310 },
    { nama: 'Ciampea', dapil: 'Dapil 4', total_tps: 380, suara_masuk: 84100, persentase: 70.8, status: 'Sedang Berlangsung', lat: -6.5560, lng: 106.7020 },
    { nama: 'Cibungbulang', dapil: 'Dapil 4', total_tps: 340, suara_masuk: 71500, persentase: 67.2, status: 'Sedang Berlangsung', lat: -6.5670, lng: 106.6850 },
    { nama: 'Pamijahan', dapil: 'Dapil 4', total_tps: 390, suara_masuk: 78900, persentase: 63.4, status: 'Sedang Berlangsung', lat: -6.6480, lng: 106.6540 },
    { nama: 'Rumpin', dapil: 'Dapil 5', total_tps: 350, suara_masuk: 69200, persentase: 61.5, status: 'Sedang Berlangsung', lat: -6.4920, lng: 106.6520 },
    { nama: 'Jasinga', dapil: 'Dapil 5', total_tps: 280, suara_masuk: 54300, persentase: 57.8, status: 'Belum Dimulai', lat: -6.4890, lng: 106.4620 },
    { nama: 'Parung', dapil: 'Dapil 6', total_tps: 310, suara_masuk: 68400, persentase: 74.2, status: 'Sedang Berlangsung', lat: -6.4180, lng: 106.7320 },
    { nama: 'Gunung Sindur', dapil: 'Dapil 6', total_tps: 290, suara_masuk: 62100, persentase: 71.9, status: 'Sedang Berlangsung', lat: -6.3750, lng: 106.7080 },
    { nama: 'Kemang', dapil: 'Dapil 6', total_tps: 270, suara_masuk: 59800, persentase: 69.3, status: 'Sedang Berlangsung', lat: -6.5020, lng: 106.7490 },
    { nama: 'Ciawi', dapil: 'Dapil 3', total_tps: 290, suara_masuk: 67400, persentase: 75.8, status: 'Selesai', lat: -6.6580, lng: 106.8520 },
    { nama: 'Cisarua', dapil: 'Dapil 3', total_tps: 310, suara_masuk: 71200, persentase: 76.4, status: 'Selesai', lat: -6.6980, lng: 106.9380 },
    { nama: 'Megamendung', dapil: 'Dapil 3', total_tps: 260, suara_masuk: 58900, persentase: 72.1, status: 'Sedang Berlangsung', lat: -6.6520, lng: 106.9020 },
    { nama: 'Caringin', dapil: 'Dapil 3', total_tps: 280, suara_masuk: 61500, persentase: 68.7, status: 'Sedang Berlangsung', lat: -6.7120, lng: 106.8450 },
    { nama: 'Cijeruk', dapil: 'Dapil 3', total_tps: 220, suara_masuk: 47800, persentase: 66.2, status: 'Sedang Berlangsung', lat: -6.7020, lng: 106.7890 },
    { nama: 'Ciomas', dapil: 'Dapil 3', total_tps: 380, suara_masuk: 91200, persentase: 78.9, status: 'Selesai', lat: -6.6020, lng: 106.7720 },
    { nama: 'Dramaga', dapil: 'Dapil 4', total_tps: 290, suara_masuk: 65400, persentase: 73.1, status: 'Sedang Berlangsung', lat: -6.5820, lng: 106.7380 },
    { nama: 'Tamansari', dapil: 'Dapil 3', total_tps: 250, suara_masuk: 54100, persentase: 67.5, status: 'Sedang Berlangsung', lat: -6.6620, lng: 106.7620 },
    { nama: 'Cigombong', dapil: 'Dapil 3', total_tps: 260, suara_masuk: 57200, persentase: 69.8, status: 'Sedang Berlangsung', lat: -6.7450, lng: 106.8120 },
    { nama: 'Nanggung', dapil: 'Dapil 5', total_tps: 270, suara_masuk: 52300, persentase: 60.1, status: 'Sedang Berlangsung', lat: -6.6380, lng: 106.5340 },
    { nama: 'Cigudeg', dapil: 'Dapil 5', total_tps: 310, suara_masuk: 59800, persentase: 58.9, status: 'Belum Dimulai', lat: -6.5480, lng: 106.5250 },
    { nama: 'Tenjo', dapil: 'Dapil 5', total_tps: 210, suara_masuk: 39500, persentase: 56.4, status: 'Belum Dimulai', lat: -6.3420, lng: 106.4680 },
    { nama: 'Parung Panjang', dapil: 'Dapil 5', total_tps: 340, suara_masuk: 74200, persentase: 72.8, status: 'Sedang Berlangsung', lat: -6.3580, lng: 106.5620 },
    { nama: 'Sukajaya', dapil: 'Dapil 5', total_tps: 190, suara_masuk: 34100, persentase: 54.2, status: 'Belum Dimulai', lat: -6.6120, lng: 106.4780 },
    { nama: 'Tenjolaya', dapil: 'Dapil 4', total_tps: 180, suara_masuk: 35600, persentase: 62.8, status: 'Sedang Berlangsung', lat: -6.5320, lng: 106.6120 },
    { nama: 'Tajurhalang', dapil: 'Dapil 6', total_tps: 320, suara_masuk: 72800, persentase: 77.2, status: 'Selesai', lat: -6.4650, lng: 106.7620 },
    { nama: 'Ciseeng', dapil: 'Dapil 6', total_tps: 280, suara_masuk: 59100, persentase: 66.8, status: 'Sedang Berlangsung', lat: -6.4420, lng: 106.7020 },
    { nama: 'Rancabungur', dapil: 'Dapil 6', total_tps: 170, suara_masuk: 37400, persentase: 70.4, status: 'Sedang Berlangsung', lat: -6.5280, lng: 106.7210 },
    { nama: 'Leuwisadeng', dapil: 'Dapil 4', total_tps: 210, suara_masuk: 43200, persentase: 65.1, status: 'Sedang Berlangsung', lat: -6.5890, lng: 106.5980 }
];

// Build Mock Document
const elementsById = new Map();

function registerElement(el) {
    if (el.id) elementsById.set(el.id, el);
    return el;
}

const searchInput = registerElement(new MockElement('searchKecamatan', 'input'));
// Mirror real browser state: <x-dropdown-select placeholder> prepends
// <option value="" selected>, so the native selects load with value "" (not "all").
const dapilSelect = registerElement(new MockElement('dapilFilter', 'select'));
dapilSelect.value = '';

const kecSelect = registerElement(new MockElement('kecamatanFilter', 'select'));
kecSelect.value = '';

const clearBtn = registerElement(new MockElement('btnClearSearch', 'button', ['hidden']));
const resetBtn = registerElement(new MockElement('btnResetTableFilter', 'button', ['hidden']));
const countSpan = registerElement(new MockElement('visibleKecamatanCount', 'span'));
countSpan.textContent = '40';

const filterBadge = registerElement(new MockElement('activeFilterBadge', 'span', ['hidden']));
const noMatchRow = registerElement(new MockElement('noMatchRow', 'tr', ['hidden']));

// Table & Tbody
const table = registerElement(new MockElement('tabelRekapitulasi', 'table'));
const thead = new MockElement('', 'thead');
const headerTr = new MockElement('', 'tr');

const sortCols = ['no', 'nama', 'dapil', 'dpt', 'tps', 'suara', 'persentase', 'status'];
const headerThs = sortCols.map(col => {
    const th = new MockElement('', 'th', [], { 'data-sort': col });
    const sortIcon = new MockElement('', 'span', ['sort-icon', 'opacity-70']);
    sortIcon.textContent = 'unfold_more';
    th.appendChild(sortIcon);
    headerTr.appendChild(th);
    return th;
});
thead.appendChild(headerTr);
table.appendChild(thead);

const tbody = new MockElement('', 'tbody');
table.appendChild(tbody);

// Populate 40 data rows
const dataRows = kecamatanData.map((k, index) => {
    const row = new MockElement(`row-${k.nama.toLowerCase().replace(/\s+/g, '-')}`, 'tr', ['data-row', 'kecamatan-row']);
    const dpt = Math.round(k.suara_masuk / (k.persentase / 100));
    row.dataset = {
        index: String(index + 1),
        nama: k.nama,
        kecamatan: k.nama,
        dapil: k.dapil,
        dpt: String(dpt),
        tps: String(k.total_tps),
        suara: String(k.suara_masuk),
        persen: String(k.persentase),
        status: k.status,
        lat: String(k.lat),
        lng: String(k.lng)
    };
    tbody.appendChild(row);
    return row;
});

// Append noMatchRow at the end
tbody.appendChild(noMatchRow);

// Setup Global DOM stubs
const dispatchedWindowEvents = [];

globalThis.document = {
    getElementById(id) {
        return elementsById.get(id) || null;
    },
    querySelectorAll(selector) {
        if (selector === '#tabelRekapitulasi tbody tr.data-row') {
            return tbody.children.filter(c => c.classList.contains('data-row'));
        }
        if (selector === '#tabelRekapitulasi thead th[data-sort]') {
            return headerThs;
        }
        return [];
    },
    querySelector(selector) {
        if (selector === '#tabelRekapitulasi tbody') return tbody;
        if (selector.startsWith('#tabelRekapitulasi tbody tr.data-row[data-nama=')) {
            const match = selector.match(/data-nama="([^"]+)"/);
            if (match) {
                return dataRows.find(r => r.dataset.nama.toLowerCase() === match[1].toLowerCase()) || null;
            }
        }
        return null;
    },
    readyState: 'complete',
    addEventListener(event, fn) {}
};

globalThis.CustomEvent = class {
    constructor(type, init = {}) {
        this.type = type;
        this.detail = init.detail || {};
    }
};

globalThis.window = {
    addEventListener(type, fn) {
        if (!this._listeners) this._listeners = {};
        if (!this._listeners[type]) this._listeners[type] = [];
        this._listeners[type].push(fn);
    },
    dispatchEvent(event) {
        dispatchedWindowEvents.push(event);
        if (this._listeners && this._listeners[event.type]) {
            this._listeners[event.type].forEach(fn => fn(event));
        }
    }
};

// Load and execute table-filter.js
const tableFilterCode = fs.readFileSync(path.join(projectRoot, 'resources/js/components/table-filter.js'), 'utf8');
const runCode = new Function(tableFilterCode);
runCode();

// Test Runner Framework
let passed = 0;
let failed = 0;
const failures = [];

function assert(condition, message) {
    if (condition) {
        passed++;
    } else {
        failed++;
        failures.push(message);
        console.error(`  FAIL: ${message}`);
    }
}

function getVisibleRows() {
    return dataRows.filter(r => r.style.display !== 'none');
}

console.log('=== EMPIRICAL CHALLENGER M3-2 TABLE & SEARCH HARNESS ===\n');

// -----------------------------------------------------------------------------
// Test Suite 1: Initial State & Global Functions
// -----------------------------------------------------------------------------
console.log('1. Testing initial state and function registration...');
assert(typeof window.applyTableFilters === 'function', 'applyTableFilters must be registered on window');
assert(typeof window.filterTableKecamatan === 'function', 'filterTableKecamatan must be registered on window');
assert(typeof window.resetTableFilters === 'function', 'resetTableFilters must be registered on window');
assert(typeof window.selectKecamatanRow === 'function', 'selectKecamatanRow must be registered on window');
assert(typeof window.sortTableByColumn === 'function', 'sortTableByColumn must be registered on window');
assert(typeof window.goToTablePage === 'function', 'goToTablePage must be registered on window');

assert(getVisibleRows().length === 10, 'Initially page 1 must show 10 kecamatan rows');
assert(countSpan.textContent === '40', 'Visible count indicator must read 40');
assert(noMatchRow.classList.contains('hidden'), 'noMatchRow must be hidden initially');
assert(filterBadge.classList.contains('hidden'), 'filterBadge must be hidden initially');
assert(resetBtn.classList.contains('hidden'), 'resetBtn must be hidden initially');
assert(clearBtn.classList.contains('hidden'), 'clearBtn must be hidden initially');

// Regression (initial-load zero-match bug): <x-dropdown-select placeholder> loads
// the native selects with value "" — the filter engine must treat "" as "all".
assert(dapilSelect.value === '' && kecSelect.value === '', 'Native selects load with placeholder value "" (real browser state)');
searchInput.value = '';
window.applyTableFilters();
assert(getVisibleRows().length === 10, 'Placeholder value "" must not hide rows: initial view shows page 1 of 10');
assert(countSpan.textContent === '40', 'Placeholder value "" must not zero the visible count');
assert(noMatchRow.classList.contains('hidden'), 'Placeholder value "" must not reveal noMatchRow on initial load');

// Pagination: 40 rows, 10 per page
window.goToTablePage(2);
assert(getVisibleRows().length === 10, 'Page 2 must show 10 rows');
assert(getVisibleRows()[0].dataset.nama === 'Tanjungsari', 'Page 2 must start at Tanjungsari');

window.goToTablePage(4);
assert(getVisibleRows().length === 10, 'Page 4 must show 10 rows');
assert(getVisibleRows()[0].dataset.nama === 'Nanggung', 'Page 4 must start at Nanggung');

window.goToTablePage(1);
assert(getVisibleRows()[0].dataset.nama === 'Cibinong', 'Page 1 must start at Cibinong');

// -----------------------------------------------------------------------------
// Test Suite 2: Search Input & Multi-Keyword Filtering
// -----------------------------------------------------------------------------
console.log('2. Testing live search filtering...');

// Test 2.1: Single word exact match
searchInput.value = 'cibinong';
window.applyTableFilters();
assert(getVisibleRows().length === 1, 'Search "cibinong" must return exactly 1 row');
assert(getVisibleRows()[0].dataset.nama === 'Cibinong', 'Matched row must be Cibinong');
assert(countSpan.textContent === '1', 'Visible count must update to 1');
assert(!clearBtn.classList.contains('hidden'), 'clearBtn must appear when query is active');
assert(!resetBtn.classList.contains('hidden'), 'resetBtn must appear when filter is active');

// Test 2.2: Case insensitivity & Whitespace
searchInput.value = '   GUNUNG PUTRI   ';
window.applyTableFilters();
assert(getVisibleRows().length === 1, 'Case-insensitive search "   GUNUNG PUTRI   " must match Gunung Putri');
assert(getVisibleRows()[0].dataset.nama === 'Gunung Putri');

// Test 2.3: Partial prefix match with multiple results
searchInput.value = 'gunung';
window.applyTableFilters();
const gunungResults = getVisibleRows().map(r => r.dataset.nama);
assert(gunungResults.length === 2, 'Search "gunung" must match 2 kecamatan (Gunung Putri, Gunung Sindur)');
assert(gunungResults.includes('Gunung Putri') && gunungResults.includes('Gunung Sindur'), 'Both Gunung kecamatan present');

// Test 2.4: Substring match
searchInput.value = 'parung';
window.applyTableFilters();
const parungResults = getVisibleRows().map(r => r.dataset.nama);
assert(parungResults.length === 2, 'Search "parung" must match Parung and Parung Panjang');

// Test 2.5: Substring matching 3+ rows
searchInput.value = 'suk'; // Sukaraja, Sukamakmur, Sukajaya
window.applyTableFilters();
assert(getVisibleRows().length === 3, 'Search "suk" must match Sukaraja, Sukamakmur, Sukajaya');

// Test 2.6: Multi-word kecamatan names in Kabupaten Bogor
const multiWordKecamatans = ['Gunung Putri', 'Babakan Madang', 'Parung Panjang', 'Rancabungur', 'Gunung Sindur'];
multiWordKecamatans.forEach(multiWord => {
    searchInput.value = multiWord;
    window.applyTableFilters();
    assert(getVisibleRows().length === 1, `Multi-word search "${multiWord}" must return exactly 1 row`);
    assert(getVisibleRows()[0].dataset.nama === multiWord, `Matched row must be ${multiWord}`);
});

// -----------------------------------------------------------------------------
// Test Suite 3: Zero-Match State & Reset Flow
// -----------------------------------------------------------------------------
console.log('3. Testing zero-match state & feedback row...');

searchInput.value = 'Atlantis City';
window.applyTableFilters();
assert(getVisibleRows().length === 0, 'Non-existent kecamatan query must yield 0 visible rows');
assert(countSpan.textContent === '0', 'Count must update to 0');
assert(!noMatchRow.classList.contains('hidden'), '#noMatchRow must be revealed');

// Reset via clear search
clearBtn.click();
// Simulating clear click listener behavior:
searchInput.value = '';
window.applyTableFilters();
assert(getVisibleRows().length === 10, 'Clearing search must restore page 1 of 10 rows');
assert(noMatchRow.classList.contains('hidden'), '#noMatchRow must be hidden after reset');
assert(clearBtn.classList.contains('hidden'), 'clearBtn must hide when search is empty');

// Zero match via backward-compatible function
window.filterTableKecamatan('Gotham');
assert(getVisibleRows().length === 0, 'filterTableKecamatan("Gotham") must yield 0 visible rows');
assert(!noMatchRow.classList.contains('hidden'), '#noMatchRow must be unhidden');

// Reset via global resetTableFilters
window.resetTableFilters();
assert(getVisibleRows().length === 10, 'window.resetTableFilters() must restore page 1 of 10 rows');
assert(searchInput.value === '', 'Search input value must be cleared');
assert(dapilSelect.value === 'all', 'Dapil select must be reset to "all"');
assert(kecSelect.value === 'all', 'Kecamatan select must be reset to "all"');

// Regression (dropdown-sync contract): resetTableFilters must emit 'dropdown-sync'
// on both selects so custom trigger labels re-sync, WITHOUT firing 'change'
// (change on #kecamatanFilter would re-trigger BogorMinimap.resetBounds()).
const dropdownSyncEvents = { dapil: 0, kec: 0 };
const changeEventsAfterReset = { dapil: 0, kec: 0 };
dapilSelect.addEventListener('dropdown-sync', () => dropdownSyncEvents.dapil++);
kecSelect.addEventListener('dropdown-sync', () => dropdownSyncEvents.kec++);
dapilSelect.addEventListener('change', () => changeEventsAfterReset.dapil++);
kecSelect.addEventListener('change', () => changeEventsAfterReset.kec++);
window.resetTableFilters();
assert(dropdownSyncEvents.dapil >= 1, 'resetTableFilters dispatches dropdown-sync on dapil select');
assert(dropdownSyncEvents.kec >= 1, 'resetTableFilters dispatches dropdown-sync on kecamatan select');
assert(changeEventsAfterReset.dapil === 0, 'resetTableFilters must NOT dispatch change on dapil select');
assert(changeEventsAfterReset.kec === 0, 'resetTableFilters must NOT dispatch change on kecamatan select');

// -----------------------------------------------------------------------------
// Test Suite 4: Dapil Dropdown Filtering
// -----------------------------------------------------------------------------
console.log('4. Testing Dapil dropdown filtering...');

const dapilExpectations = {
    'Dapil 1': 4,  // Cibinong, Citeureup, Sukaraja, Babakan Madang
    'Dapil 2': 7,  // Gunung Putri, Jonggol, Cileungsi, Cariu, Sukamakmur, Klapanunggal, Tanjungsari
    'Dapil 3': 8,  // Ciawi, Cisarua, Megamendung, Caringin, Cijeruk, Ciomas, Tamansari, Cigombong
    'Dapil 4': 7,  // Leuwiliang, Ciampea, Cibungbulang, Pamijahan, Dramaga, Tenjolaya, Leuwisadeng
    'Dapil 5': 7,  // Rumpin, Jasinga, Nanggung, Cigudeg, Tenjo, Parung Panjang, Sukajaya
    'Dapil 6': 7   // Bojonggede, Parung, Gunung Sindur, Kemang, Tajurhalang, Ciseeng, Rancabungur
};

let totalDapilSum = 0;
for (const [dapil, expectedCount] of Object.entries(dapilExpectations)) {
    dapilSelect.value = dapil;
    window.applyTableFilters();
    const count = getVisibleRows().length;
    assert(count === expectedCount, `${dapil} must have exactly ${expectedCount} kecamatan (got ${count})`);
    assert(countSpan.textContent === String(expectedCount), `Visible count must display ${expectedCount}`);
    
    // Verify all visible rows belong to that Dapil
    const mismatched = getVisibleRows().filter(r => r.dataset.dapil !== dapil);
    assert(mismatched.length === 0, `All rows in ${dapil} filter must match data-dapil`);
    
    totalDapilSum += count;
}
assert(totalDapilSum === 40, 'Sum of all Dapil kecamatan must equal 40');

// Reset Dapil to all
dapilSelect.value = 'all';
window.applyTableFilters();
assert(getVisibleRows().length === 10, 'Resetting Dapil to "all" restores page 1 of 10 rows');

// -----------------------------------------------------------------------------
// Test Suite 5: Cross-Criteria Filtering (Search + Dapil + Kecamatan)
// -----------------------------------------------------------------------------
console.log('5. Testing cross-criteria filtering...');

// Search "gunung" inside Dapil 6 -> Only Gunung Sindur (Gunung Putri is in Dapil 2)
searchInput.value = 'gunung';
dapilSelect.value = 'Dapil 6';
window.applyTableFilters();
assert(getVisibleRows().length === 1, 'Search "gunung" in Dapil 6 must return 1 result');
assert(getVisibleRows()[0].dataset.nama === 'Gunung Sindur', 'Result must be Gunung Sindur');

// Search "gunung" inside Dapil 2 -> Only Gunung Putri
dapilSelect.value = 'Dapil 2';
window.applyTableFilters();
assert(getVisibleRows().length === 1, 'Search "gunung" in Dapil 2 must return 1 result');
assert(getVisibleRows()[0].dataset.nama === 'Gunung Putri', 'Result must be Gunung Putri');

// Search "gunung" inside Dapil 1 -> Zero matches
dapilSelect.value = 'Dapil 1';
window.applyTableFilters();
assert(getVisibleRows().length === 0, 'Search "gunung" in Dapil 1 must return 0 results');
assert(!noMatchRow.classList.contains('hidden'), 'noMatchRow must be revealed');

// Kecamatan Select + Dapil Conflicting Match
searchInput.value = '';
kecSelect.value = 'Cibinong';
dapilSelect.value = 'Dapil 2'; // Cibinong is in Dapil 1, so this is a conflict
window.applyTableFilters();
assert(getVisibleRows().length === 0, 'Conflicting Kecamatan ("Cibinong") and Dapil ("Dapil 2") must produce 0 rows');

// Harmonious Kecamatan + Dapil
dapilSelect.value = 'Dapil 1';
window.applyTableFilters();
assert(getVisibleRows().length === 1, 'Matching Kecamatan and Dapil must return 1 row');
assert(getVisibleRows()[0].dataset.nama === 'Cibinong');

window.resetTableFilters();

// -----------------------------------------------------------------------------
// Test Suite 6: Adversarial Search Inputs (XSS, Special Characters, Regex)
// -----------------------------------------------------------------------------
console.log('6. Testing adversarial search input resilience...');

const adversarialQueries = [
    '<script>alert("xss")</script>',
    '"><img src=x onerror=alert(1)>',
    '\' OR 1=1; --',
    '../../etc/passwd',
    '${7*7}',
    '{{ 7*7 }}',
    '.*',
    '[a-z]+',
    '\\d{16}',
    '(Cibinong|Jonggol|Parung)',
    '^Cibinong$',
    '???***',
    'null',
    'undefined',
    'XYZ_NaN_404'
];

adversarialQueries.forEach(advQuery => {
    try {
        searchInput.value = advQuery;
        window.applyTableFilters();
        assert(true, `Query "${advQuery}" processed without runtime exception`);
        // None of these should match real kecamatan names
        assert(getVisibleRows().length === 0, `Adversarial query "${advQuery}" correctly matched 0 rows`);
        assert(!noMatchRow.classList.contains('hidden'), `noMatchRow shown for "${advQuery}"`);
    } catch (err) {
        assert(false, `Query "${advQuery}" threw exception: ${err.message}`);
    }
});

window.resetTableFilters();

// -----------------------------------------------------------------------------
// Test Suite 7: Table Column Sorting & DOM Integrity
// -----------------------------------------------------------------------------
console.log('7. Testing multi-column sorting & DOM integrity...');

// 7.1 Sort by 'nama' (alphabetic)
window.sortTableByColumn('nama'); // Ascending A-Z first
let sortedRows = tbody.children.filter(c => c.classList.contains('data-row'));
assert(sortedRows[0].dataset.nama === 'Babakan Madang', 'First row A-Z must be Babakan Madang');
assert(sortedRows[sortedRows.length - 1].dataset.nama === 'Tenjolaya', 'Last row A-Z must be Tenjolaya');

// Toggle to descending Z-A
window.sortTableByColumn('nama');
sortedRows = tbody.children.filter(c => c.classList.contains('data-row'));
assert(sortedRows[0].dataset.nama === 'Tenjolaya', 'First row Z-A must be Tenjolaya');
assert(sortedRows[sortedRows.length - 1].dataset.nama === 'Babakan Madang', 'Last row Z-A must be Babakan Madang');

// 7.2 Sort by 'persentase' (numeric)
window.sortTableByColumn('persentase'); // Numeric columns default to descending first
sortedRows = tbody.children.filter(c => c.classList.contains('data-row'));
assert(sortedRows[0].dataset.nama === 'Cibinong', 'Top participation rate must be Cibinong (82.4%)');
assert(parseFloat(sortedRows[0].dataset.persen) === 82.4, 'Cibinong turnout is 82.4%');
assert(parseFloat(sortedRows[1].dataset.persen) === 81.3, 'Second turnout is Bojonggede 81.3%');
assert(sortedRows[sortedRows.length - 1].dataset.nama === 'Sukajaya', 'Lowest participation is Sukajaya (54.2%)');

// Toggle to ascending
window.sortTableByColumn('persentase');
sortedRows = tbody.children.filter(c => c.classList.contains('data-row'));
assert(sortedRows[0].dataset.nama === 'Sukajaya', 'Ascending turnout first row must be Sukajaya (54.2%)');
assert(sortedRows[sortedRows.length - 1].dataset.nama === 'Cibinong', 'Ascending turnout last row must be Cibinong (82.4%)');

// 7.3 Sort by 'suara'
window.sortTableByColumn('suara'); // Descending first
sortedRows = tbody.children.filter(c => c.classList.contains('data-row'));
assert(sortedRows[0].dataset.nama === 'Cibinong', 'Highest votes is Cibinong (195500)');
assert(parseInt(sortedRows[0].dataset.suara, 10) === 195500);

// 7.4 Sort by 'no'
window.sortTableByColumn('no'); // Ascending first
sortedRows = tbody.children.filter(c => c.classList.contains('data-row'));
assert(sortedRows[0].dataset.index === '1', 'Sort by No: first row index is 1');
assert(sortedRows[sortedRows.length - 1].dataset.index === '40', 'Sort by No: last row index is 40');

// 7.5 DOM Position Verification: Verify #noMatchRow remains the LAST child in tbody
const lastTbodyChild = tbody.children[tbody.children.length - 1];
assert(lastTbodyChild.id === 'noMatchRow', '#noMatchRow must remain the last child in tbody after sorting');

// 7.6 Verify all data attributes remain intact after sorting
sortedRows.forEach(r => {
    assert(r.dataset.nama && r.dataset.dapil && r.dataset.persen && r.dataset.status, `Row ${r.dataset.nama} retains all dataset attributes`);
});

// -----------------------------------------------------------------------------
// Test Suite 8: Bi-directional Event Synchronization
// -----------------------------------------------------------------------------
console.log('8. Testing bi-directional event synchronization with Leaflet minimap...');

// 8.1 Table to Map: selectKecamatanRow dispatches CustomEvent 'kecamatan-selected'
dispatchedWindowEvents.length = 0;
window.selectKecamatanRow('Gunung Putri');

assert(dispatchedWindowEvents.length === 1, 'Selecting row must dispatch exactly 1 window event');
const event = dispatchedWindowEvents[0];
assert(event.type === 'kecamatan-selected', 'Dispatched event must be "kecamatan-selected"');
assert(event.detail.nama === 'Gunung Putri', 'Event detail.nama must be Gunung Putri');
assert(event.detail.dapil === 'Dapil 2', 'Event detail.dapil must be Dapil 2');
assert(event.detail.persentase === 76.5, 'Event detail.persentase must be 76.5');
assert(event.detail.source === 'table-row-click', 'Event detail.source must be table-row-click');

// Check highlight classes applied to selected row
const gpRow = dataRows.find(r => r.dataset.nama === 'Gunung Putri');
assert(gpRow.classList.contains('bg-primary-fixed/30'), 'Selected row must have highlight background');
assert(gpRow.classList.contains('ring-2'), 'Selected row must have ring-2 focus');

// 8.2 Map to Table: minimap-marker-clicked listener
const cibinongRow = dataRows.find(r => r.dataset.nama === 'Cibinong');

// Hide Cibinong by applying filter for Dapil 3
dapilSelect.value = 'Dapil 3';
window.applyTableFilters();
assert(cibinongRow.style.display === 'none', 'Cibinong is hidden under Dapil 3 filter');

// Dispatch minimap-marker-clicked for Cibinong
window.dispatchEvent(new CustomEvent('minimap-marker-clicked', {
    detail: { nama: 'Cibinong' }
}));

// Listener should reset table filters and highlight Cibinong
assert(cibinongRow.style.display === '', 'Minimap click must unhide target row by resetting filters');
assert(cibinongRow.classList.contains('bg-primary-fixed/30'), 'Minimap click must highlight target row');
assert(cibinongRow.scrolledIntoView !== true, 'Minimap click must not scroll the page away from the map');

// Explicit table sync action is the only one allowed to scroll
window.focusTableRow('Cibinong');
assert(cibinongRow.scrolledIntoView === true, 'Explicit table sync must scroll row into view');

window.resetTableFilters();

// -----------------------------------------------------------------------------
// Test Suite 9: Rapid 500-Cycle Randomized Stress Test
// -----------------------------------------------------------------------------
console.log('9. Running rapid 500-cycle randomized search, sort, and filter stress loop...');

const sampleKeywords = ['ci', 'gunung', 'dapil', 'parung', 'suk', 'tan', 'jong', 'nonexistent', '', 'cibinong', 'bogor'];
const sampleDapils = ['all', 'Dapil 1', 'Dapil 2', 'Dapil 3', 'Dapil 4', 'Dapil 5', 'Dapil 6'];
const sampleSorts = ['no', 'nama', 'dapil', 'dpt', 'tps', 'suara', 'persentase', 'status'];

let stressCyclesPassed = 0;
for (let i = 0; i < 500; i++) {
    const kw = sampleKeywords[i % sampleKeywords.length];
    const dp = sampleDapils[(i * 3) % sampleDapils.length];
    const sortCol = sampleSorts[(i * 7) % sampleSorts.length];

    searchInput.value = kw;
    dapilSelect.value = dp;
    window.applyTableFilters();
    window.sortTableByColumn(sortCol);

    const visibleCount = getVisibleRows().length;
    const countText = parseInt(countSpan.textContent, 10);
    const expectedVisible = countText === 0 ? 0 : Math.min(10, countText);
    if (visibleCount !== expectedVisible) {
        assert(false, `Cycle ${i}: mismatch visibleCount (${visibleCount}) vs expected page size (${expectedVisible}) for total ${countText}`);
        break;
    }
    if (visibleCount === 0 && noMatchRow.classList.contains('hidden')) {
        assert(false, `Cycle ${i}: noMatchRow must not be hidden when visibleCount is 0`);
        break;
    }
    stressCyclesPassed++;
}
assert(stressCyclesPassed === 500, 'All 500 rapid stress cycles completed successfully with 0 desync');

window.resetTableFilters();

// -----------------------------------------------------------------------------
// Summary
// -----------------------------------------------------------------------------
console.log('\n=== SUMMARY ===');
console.log(`Passed: ${passed}`);
console.log(`Failed: ${failed}`);

if (failed > 0) {
    console.error('FAILED ASSERTIONS:');
    failures.forEach((f, idx) => console.error(`${idx + 1}. ${f}`));
    process.exit(1);
} else {
    console.log('ALL EMPIRICAL CHALLENGER TESTS PASSED WITH 100% SUCCESS!');
    process.exit(0);
}
