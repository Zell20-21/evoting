/**
/**
 * Adversarial Recheck Stress Test for Milestone M5 Iteration 2
 * Tests real table-filter.js and minimap synchronization logic
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');

console.log('=== ADVERSARIAL RECHECK: M5 ITERATION 2 MAP-TABLE SYNC ===\n');

let passCount = 0;
let failCount = 0;

function assert(condition, message) {
    if (condition) {
        console.log(`[PASS] ${message}`);
        passCount++;
    } else {
        console.error(`[FAIL] ${message}`);
        failCount++;
    }
}

// Read table-filter.js directly to inspect code patterns
const tableFilterCode = fs.readFileSync(path.join(projectRoot, 'resources/js/components/table-filter.js'), 'utf8');

// 1. Static code assertion for resetMap handling
assert(
    tableFilterCode.includes('window.resetTableFilters = function (options = { resetMap: true })'),
    'table-filter.js declares resetTableFilters with default options { resetMap: true }'
);

assert(
    tableFilterCode.includes('options.resetMap !== false'),
    'table-filter.js checks options.resetMap !== false before invoking resetBounds'
);

assert(
    tableFilterCode.includes('window.resetTableFilters({ resetMap: false })'),
    'table-filter.js invokes resetTableFilters({ resetMap: false }) in minimap-marker-clicked listener'
);

// 2. Behavioral simulation
let mapState = {
    selectedKecamatan: null,
    resetBoundsCallCount: 0,
    resetPolygonStylesCallCount: 0,
    isOverview: true
};

const mockBogorMinimap = {
    highlightPolygon(nama) {
        mapState.selectedKecamatan = nama;
        mapState.isOverview = false;
    },
    resetPolygonStyles() {
        mapState.selectedKecamatan = null;
        mapState.resetPolygonStylesCallCount++;
    },
    resetBounds() {
        mapState.resetBoundsCallCount++;
        this.resetPolygonStyles();
        mapState.isOverview = true;
    }
};

// Setup table state
let tableState = {
    search: '',
    dapil: 'all',
    kecamatan: 'all',
    activeRow: null,
    visibleRows: ['Cibinong'] // initially filtered
};

const allKecamatans = [
    'Babakan Madang', 'Bojonggede', 'Caringin', 'Cariu', 'Ciampea', 'Ciawi', 'Cibinong',
    'Cibungbulang', 'Cigombong', 'Cigudeg', 'Cijeruk', 'Cileungsi', 'Ciomas', 'Cisarua',
    'Ciseeng', 'Citeureup', 'Dramaga', 'Gunung Putri', 'Gunung Sindur', 'Jasinga',
    'Jonggol', 'Kemang', 'Klapanunggal', 'Leuwiliang', 'Leuwisadeng', 'Megamendung',
    'Nanggung', 'Pamijahan', 'Parung', 'Parung Panjang', 'Ranca Bungur', 'Rumpin',
    'Sukajaya', 'Sukamakmur', 'Sukaraja', 'Tajurhalang', 'Tamansari', 'Tanjungsari',
    'Tenjo', 'Tenjolaya'
];

function applyTableFilters() {
    let rows = allKecamatans;
    if (tableState.search) {
        rows = rows.filter(k => k.toLowerCase().includes(tableState.search.toLowerCase()));
    }
    tableState.visibleRows = rows;
}

function resetTableFilters(options = { resetMap: true }) {
    tableState.search = '';
    tableState.dapil = 'all';
    tableState.kecamatan = 'all';
    applyTableFilters();

    if (options.resetMap !== false && mockBogorMinimap && typeof mockBogorMinimap.resetBounds === 'function') {
        mockBogorMinimap.resetBounds();
    }
}

function goToRowPage(targetName) {
    return tableState.visibleRows.includes(targetName);
}

function onMinimapMarkerClicked(nama) {
    if (!goToRowPage(nama)) {
        resetTableFilters({ resetMap: false });
        goToRowPage(nama);
    }
    tableState.activeRow = nama;
}

// SCENARIO 1: Filter table to 'Cibinong', then click 'Jonggol' polygon on map
console.log('\n--- SCENARIO 1: Table filtered to Cibinong, user clicks Jonggol polygon ---');
tableState.search = 'Cibinong';
applyTableFilters();
assert(tableState.visibleRows.length === 1 && tableState.visibleRows[0] === 'Cibinong', 'Table initially shows only Cibinong');

// User clicks Jonggol polygon
mockBogorMinimap.highlightPolygon('Jonggol');
assert(mapState.selectedKecamatan === 'Jonggol', 'Minimap highlighted Jonggol');

// Map emits event to table
onMinimapMarkerClicked('Jonggol');
assert(mapState.selectedKecamatan === 'Jonggol', 'After event: Minimap STILL highlights Jonggol (no false reset)');
assert(mapState.resetBoundsCallCount === 0, 'After event: resetBounds was NOT called (count = 0)');
assert(tableState.activeRow === 'Jonggol', 'After event: Table row Jonggol is selected/active');
assert(tableState.visibleRows.includes('Jonggol'), 'After event: Table filter was cleared, Jonggol is visible');

// SCENARIO 2: User explicitly clicks "Reset Filter" button in table UI
console.log('\n--- SCENARIO 2: User clicks "Reset Filter" on table UI ---');
tableState.search = 'Cibinong';
applyTableFilters();
resetTableFilters(); // Default UI call has options = { resetMap: true }
assert(mapState.resetBoundsCallCount === 1, 'Calling resetTableFilters() without args DOES call resetBounds (count = 1)');
assert(mapState.selectedKecamatan === null, 'Minimap selection cleared on manual table reset');
assert(mapState.isOverview === true, 'Minimap returned to overview on manual table reset');

// SCENARIO 3: Zero-match search query (e.g. "NonExistentPlace")
console.log('\n--- SCENARIO 3: Zero matches in table, user clicks Cariu polygon on map ---');
tableState.search = 'NonExistentPlace';
applyTableFilters();
assert(tableState.visibleRows.length === 0, 'Table has 0 visible rows (zero match state)');

mockBogorMinimap.highlightPolygon('Cariu');
onMinimapMarkerClicked('Cariu');
assert(mapState.selectedKecamatan === 'Cariu', 'Cariu remains selected in map');
assert(mapState.resetBoundsCallCount === 1, 'resetBounds was NOT called during Cariu polygon selection (count stays 1)');
assert(tableState.visibleRows.includes('Cariu'), 'Zero match filter cleared, Cariu is now visible in table');
assert(tableState.activeRow === 'Cariu', 'Cariu is active row in table');

// SCENARIO 4: Rapid multi-polygon click stress test (500 rapid clicks)
console.log('\n--- SCENARIO 4: Rapid 500-cycle polygon switching with active filters ---');
let scenario4Failures = 0;
for (let i = 0; i < 500; i++) {
    // Random filter
    const filterDistrict = allKecamatans[Math.floor(Math.random() * allKecamatans.length)];
    tableState.search = filterDistrict;
    applyTableFilters();

    // Random polygon click (might be different or same)
    const clickedDistrict = allKecamatans[Math.floor(Math.random() * allKecamatans.length)];
    mockBogorMinimap.highlightPolygon(clickedDistrict);
    onMinimapMarkerClicked(clickedDistrict);

    if (mapState.selectedKecamatan !== clickedDistrict) {
        scenario4Failures++;
    }
    if (tableState.activeRow !== clickedDistrict) {
        scenario4Failures++;
    }
}
assert(scenario4Failures === 0, `500-cycle rapid polygon switching completed with 0 errors (failures: ${scenario4Failures})`);

// SCENARIO 5: Argument variations for resetTableFilters
console.log('\n--- SCENARIO 5: Options object variations testing ---');
const prevResetCount = mapState.resetBoundsCallCount;

// options = { resetMap: false } -> No call
resetTableFilters({ resetMap: false });
assert(mapState.resetBoundsCallCount === prevResetCount, 'options = { resetMap: false } does not increment resetBoundsCallCount');

// options = { resetMap: true } -> Calls resetBounds
resetTableFilters({ resetMap: true });
assert(mapState.resetBoundsCallCount === prevResetCount + 1, 'options = { resetMap: true } increments resetBoundsCallCount');

// options = {} -> options.resetMap is undefined -> undefined !== false is true -> Calls resetBounds
resetTableFilters({});
assert(mapState.resetBoundsCallCount === prevResetCount + 2, 'options = {} defaults to resetting map');

console.log(`\n=== ADVERSARIAL STRESS RESULTS: ${passCount} PASSED, ${failCount} FAILED ===\n`);
if (failCount > 0) {
    process.exit(1);
} else {
    process.exit(0);
}
