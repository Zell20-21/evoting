// Simulation of the interaction between minimap.js and table-filter.js

let mapResetBoundsCalled = 0;
let mapSelectedKecamatan = null;
let mapOverviewOpen = false;

// Mock BogorMinimap
const mockBogorMinimap = {
    selectedKecamatan: null,
    highlightPolygon(nama) {
        this.selectedKecamatan = nama;
        mapSelectedKecamatan = nama;
        mapOverviewOpen = false;
        console.log(`[MockMap] highlightPolygon('${nama}') called. selectedKecamatan='${this.selectedKecamatan}'`);
    },
    resetPolygonStyles() {
        this.selectedKecamatan = null;
        mapSelectedKecamatan = null;
        console.log(`[MockMap] resetPolygonStyles() called.`);
    },
    resetBounds() {
        mapResetBoundsCalled++;
        this.resetPolygonStyles();
        mapOverviewOpen = true;
        console.log(`[MockMap] resetBounds() called. Reset count: ${mapResetBoundsCalled}`);
    }
};

// Mock table state
let tableFilter = 'Cibinong'; // User filtered table to 'Cibinong'
let lastMatchingRows = ['Cibinong']; // only Cibinong is matching

function goToRowPage(rowName) {
    const index = lastMatchingRows.indexOf(rowName);
    return index >= 0;
}

function resetTableFilters(options = { resetMap: true }) {
    console.log('[Table] resetTableFilters() executing...');
    tableFilter = '';
    lastMatchingRows = ['Cibinong', 'Jonggol', 'Cileungsi', '...40 rows'];
    if (options.resetMap !== false && mockBogorMinimap && typeof mockBogorMinimap.resetBounds === 'function') {
        mockBogorMinimap.resetBounds();
    }
}

// User clicks 'Jonggol' polygon on map
console.log('--- USER ACTION: User clicks "Jonggol" polygon on map ---');
mockBogorMinimap.highlightPolygon('Jonggol');

// Minimap dispatches event
console.log('--- EVENT: minimap-marker-clicked dispatched for "Jonggol" ---');
const eventDetailNama = 'Jonggol';

// table-filter.js listener executes:
if (!goToRowPage(eventDetailNama)) {
    console.log(`Row '${eventDetailNama}' is filtered out! Resetting table filters without resetting map...`);
    resetTableFilters({ resetMap: false });
    goToRowPage(eventDetailNama);
}

console.log('\n--- FINAL STATE AFTER CLICKING JONGGOL ---');
console.log('mapSelectedKecamatan:', mapSelectedKecamatan);
console.log('mapOverviewOpen:', mapOverviewOpen);
console.log('mapResetBoundsCalled:', mapResetBoundsCalled);

if (mapSelectedKecamatan === null && mapOverviewOpen === true) {
    console.log('BUG CONFIRMED: Clicking a polygon on the map when a table filter was active wipes out the polygon highlight and resets the map to overview!');
} else {
    console.log('No bug: polygon remains highlighted.');
}
