import fs from 'fs';
import path from 'path';

console.log('=== KECAMATAN MATCHING & NORMALIZATION ADVERSARIAL TEST ===');

function normalizeKecamatanKey(name) {
    if (name === null || name === undefined) return '';
    return name.toString().toLowerCase().replace(/^kecamatan(\s+|$)/i, '').replace(/[\s\-_]+/g, '').trim();
}

const geojsonPath = path.resolve('public/geojson/bogor-kecamatan.geojson');
const rawGeo = fs.readFileSync(geojsonPath, 'utf8');
const geojson = JSON.parse(rawGeo);

const controllerList = [
    'Cibinong', 'Gunung Putri', 'Citeureup', 'Sukaraja', 'Babakan Madang',
    'Jonggol', 'Cileungsi', 'Cariu', 'Sukamakmur', 'Klapanunggal',
    'Tanjungsari', 'Bojonggede', 'Leuwiliang', 'Ciampea', 'Cibungbulang',
    'Pamijahan', 'Rumpin', 'Jasinga', 'Parung', 'Gunung Sindur',
    'Kemang', 'Ciawi', 'Cisarua', 'Megamendung', 'Caringin',
    'Cijeruk', 'Ciomas', 'Dramaga', 'Tamansari', 'Cigombong',
    'Nanggung', 'Cigudeg', 'Tenjo', 'Parung Panjang', 'Sukajaya',
    'Tenjolaya', 'Tajurhalang', 'Ciseeng', 'Rancabungur', 'Leuwisadeng'
];

console.log(`Controller kecamatan count: ${controllerList.length}`);

// Map GeoJSON keys
const geojsonByKey = new Map();
geojson.features.forEach((f, i) => {
    const rawName = f.properties?.name || '';
    const key = normalizeKecamatanKey(rawName);
    if (geojsonByKey.has(key)) {
        console.error(`COLLISION in GeoJSON keys: '${key}' already exists!`);
    }
    geojsonByKey.set(key, { rawName, feature: f, index: i });
});

console.log(`Unique GeoJSON normalized keys: ${geojsonByKey.size}`);

// Verify 1:1 match
let missingInGeoJson = [];
let matchedCount = 0;

controllerList.forEach((cName) => {
    const key = normalizeKecamatanKey(cName);
    if (!geojsonByKey.has(key)) {
        missingInGeoJson.push({ cName, key });
    } else {
        matchedCount++;
    }
});

console.log(`\nMatch Results: ${matchedCount} / ${controllerList.length} matched`);

if (missingInGeoJson.length > 0) {
    console.error('FAIL: Missing in GeoJSON:', missingInGeoJson);
} else {
    console.log('PASS: All 40 controller kecamatans match GeoJSON features 100%!');
}

// Check reverse: any GeoJSON key not in controller?
let extraInGeoJson = [];
const controllerKeys = new Set(controllerList.map(c => normalizeKecamatanKey(c)));
for (let [key, val] of geojsonByKey.entries()) {
    if (!controllerKeys.has(key)) {
        extraInGeoJson.push({ key, raw: val.rawName });
    }
}

if (extraInGeoJson.length > 0) {
    console.error('FAIL: Extra keys in GeoJSON not in controller:', extraInGeoJson);
} else {
    console.log('PASS: Bijective 1-to-1 matching confirmed. Zero orphan polygons.');
}

// -------------------------------------------------------------
// ADVERSARIAL STRESS TEST: normalizeKecamatanKey robustness
// -------------------------------------------------------------
console.log('\n--- ADVERSARIAL NORMALIZATION STRESS TEST ---');

const stressCases = [
    // Standard variations
    { input: 'Bojonggede', expected: 'bojonggede' },
    { input: 'BOJONG GEDE', expected: 'bojonggede' },
    { input: 'Bojong Gede', expected: 'bojonggede' },
    { input: 'bojong-gede', expected: 'bojonggede' },
    { input: 'Bojong_Gede', expected: 'bojonggede' },
    { input: '  BOJONG   GEDE  ', expected: 'bojonggede' },
    { input: 'Kecamatan Bojonggede', expected: 'bojonggede' },
    { input: 'KECAMATAN BOJONG GEDE', expected: 'bojonggede' },
    { input: 'kecamatan   bojong gede', expected: 'bojonggede' },

    // Leuwisadeng variations
    { input: 'LEUWISADENG', expected: 'leuwisadeng' },
    { input: 'Leuwisadeng', expected: 'leuwisadeng' },
    { input: 'Leuwi Sadeng', expected: 'leuwisadeng' },
    { input: 'LEUWI SADENG', expected: 'leuwisadeng' },
    { input: 'Kecamatan Leuwisadeng', expected: 'leuwisadeng' },

    // Other multi-word kecamatans
    { input: 'Gunung Putri', expected: 'gunungputri' },
    { input: 'GUNUNG PUTRI', expected: 'gunungputri' },
    { input: 'Gunung-Putri', expected: 'gunungputri' },
    { input: 'Babakan Madang', expected: 'babakanmadang' },
    { input: 'BABAKAN MADANG', expected: 'babakanmadang' },
    { input: 'Parung Panjang', expected: 'parungpanjang' },
    { input: 'PARUNG PANJANG', expected: 'parungpanjang' },
    { input: 'Tajurhalang', expected: 'tajurhalang' },
    { input: 'Tajur Halang', expected: 'tajurhalang' },
    { input: 'TAJUR HALANG', expected: 'tajurhalang' },
    { input: 'Gunung Sindur', expected: 'gunungsindur' },
    { input: 'GUNUNG SINDUR', expected: 'gunungsindur' },

    // Non-breaking spaces and tabs
    { input: 'Bojong\u00A0Gede', expected: 'bojonggede' },
    { input: 'Gunung\tPutri\n', expected: 'gunungputri' },

    // Edge cases: null, undefined, empty, numbers
    { input: null, expected: '' },
    { input: undefined, expected: '' },
    { input: '', expected: '' },
    { input: 0, expected: '0' },
    { input: 12345, expected: '12345' },
    { input: '   ', expected: '' },
    { input: '---', expected: '' },
    { input: '___', expected: '' },

    // Attack payloads / weird strings
    { input: '<script>alert(1)</script>', expected: '<script>alert(1)</script>' },
    { input: "' OR '1'='1", expected: "'or'1'='1" },
    { input: 'Kecamatan ', expected: '' }
];

let stressFailures = 0;
stressCases.forEach(({ input, expected }, idx) => {
    let result;
    try {
        result = normalizeKecamatanKey(input);
        if (result !== expected) {
            console.error(`FAIL Case ${idx} [${input}]: got '${result}', expected '${expected}'`);
            stressFailures++;
        }
    } catch (e) {
        console.error(`EXCEPTION Case ${idx} [${input}]:`, e);
        stressFailures++;
    }
});

if (stressFailures === 0) {
    console.log(`PASS: All ${stressCases.length} adversarial normalization cases passed!`);
} else {
    console.error(`FAIL: ${stressFailures} adversarial normalization cases failed!`);
}
