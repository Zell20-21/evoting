import fs from 'fs';
import path from 'path';

const geojsonPath = path.resolve('public/geojson/bogor-kecamatan.geojson');

console.log('=== GEOJSON ADVERSARIAL STRESS TEST & EMPIRICAL VERIFICATION ===');

if (!fs.existsSync(geojsonPath)) {
    console.error('FAIL: GeoJSON file does not exist at:', geojsonPath);
    process.exit(1);
}

const stats = fs.statSync(geojsonPath);
console.log(`File size: ${stats.size} bytes (${(stats.size / (1024 * 1024)).toFixed(2)} MB)`);

let data;
try {
    const raw = fs.readFileSync(geojsonPath, 'utf8');
    data = JSON.parse(raw);
    console.log('PASS: GeoJSON parsed successfully as valid JSON.');
} catch (e) {
    console.error('FAIL: Invalid JSON syntax:', e);
    process.exit(1);
}

// 1. Root structure
if (data.type !== 'FeatureCollection') {
    console.error(`FAIL: Root type is '${data.type}', expected 'FeatureCollection'`);
    process.exit(1);
}

if (!Array.isArray(data.features)) {
    console.error('FAIL: Root does not contain a features array.');
    process.exit(1);
}

const featureCount = data.features.length;
console.log(`Feature count: ${featureCount}`);
if (featureCount !== 40) {
    console.error(`FAIL: Expected exactly 40 features, found ${featureCount}`);
    process.exit(1);
} else {
    console.log('PASS: Exactly 40 features present.');
}

// Kabupaten Bogor geographic bounding box (approximate with reasonable margins)
// Real Bogor bounds: Lat ~ -6.80 to -6.30, Lng ~ 106.45 to 107.15
const BOGOR_BBOX = {
    minLng: 106.35,
    maxLng: 107.25,
    minLat: -6.85,
    maxLat: -6.20
};

let globalMinLng = Infinity, globalMaxLng = -Infinity;
let globalMinLat = Infinity, globalMaxLat = -Infinity;
let totalVertices = 0;
let errors = [];
let warnings = [];

// Shoelace formula to compute polygon ring signed area
function computeRingArea(ring) {
    let area = 0;
    const n = ring.length;
    for (let i = 0; i < n - 1; i++) {
        const [x1, y1] = ring[i];
        const [x2, y2] = ring[i + 1];
        area += (x1 * y2) - (x2 * y1);
    }
    return area / 2;
}

// Helper: check line segment intersection
function ccw(p1, p2, p3) {
    return (p3[1] - p1[1]) * (p2[0] - p1[0]) > (p2[1] - p1[1]) * (p3[0] - p1[0]);
}

function segmentsIntersect(a1, a2, b1, b2) {
    // If segments share an endpoint, they don't count as an invalid self-intersection
    if ((a1[0] === b1[0] && a1[1] === b1[1]) ||
        (a1[0] === b2[0] && a1[1] === b2[1]) ||
        (a2[0] === b1[0] && a2[1] === b1[1]) ||
        (a2[0] === b2[0] && a2[1] === b2[1])) {
        return false;
    }
    return (ccw(a1, b1, b2) !== ccw(a2, b1, b2)) && (ccw(a1, a2, b1) !== ccw(a1, a2, b2));
}

function checkRingSelfIntersections(ring, featureName, ringIdx) {
    const n = ring.length;
    // Check if rings are too large for O(n^2) intersection check, sample if > 500 points
    const step = n > 500 ? Math.ceil(n / 250) : 1;
    for (let i = 0; i < n - 1; i += step) {
        const a1 = ring[i];
        const a2 = ring[Math.min(i + step, n - 1)];
        for (let j = i + (step * 2); j < n - 1; j += step) {
            const b1 = ring[j];
            const b2 = ring[Math.min(j + step, n - 1)];
            if (segmentsIntersect(a1, a2, b1, b2)) {
                return `Self-intersection detected in ring ${ringIdx} between segments [${i}-${i+step}] and [${j}-${j+step}]`;
            }
        }
    }
    return null;
}

function validateLinearRing(ring, featureName, ringIdx, isExterior = true) {
    if (!Array.isArray(ring)) {
        errors.push(`${featureName}: Ring ${ringIdx} is not an array.`);
        return;
    }

    if (ring.length < 4) {
        errors.push(`${featureName}: Ring ${ringIdx} has only ${ring.length} points (minimum required by RFC 7946 is 4).`);
        return;
    }

    const first = ring[0];
    const last = ring[ring.length - 1];

    if (!Array.isArray(first) || !Array.isArray(last) || first.length < 2 || last.length < 2) {
        errors.push(`${featureName}: Ring ${ringIdx} points are not valid 2D coordinates.`);
        return;
    }

    // Check ring closure (first point equals last point)
    const EPS = 1e-9;
    if (Math.abs(first[0] - last[0]) > EPS || Math.abs(first[1] - last[1]) > EPS) {
        errors.push(`${featureName}: Ring ${ringIdx} is NOT closed: first=[${first}] last=[${last}]`);
    }

    // Inspect all points
    for (let pIdx = 0; pIdx < ring.length; pIdx++) {
        const pt = ring[pIdx];
        totalVertices++;

        if (!Array.isArray(pt) || pt.length < 2) {
            errors.push(`${featureName}: Ring ${ringIdx} point ${pIdx} is invalid: ${JSON.stringify(pt)}`);
            continue;
        }

        const [lng, lat] = pt;

        if (typeof lng !== 'number' || typeof lat !== 'number' || isNaN(lng) || isNaN(lat) || !isFinite(lng) || !isFinite(lat)) {
            errors.push(`${featureName}: Ring ${ringIdx} point ${pIdx} contains NaN, null, or non-finite coordinate: [${lng}, ${lat}]`);
            continue;
        }

        // Coordinate order check (lng should be ~106, lat should be ~ -6)
        if (lng < lat) {
            errors.push(`${featureName}: Possible inverted coordinates at [${lng}, ${lat}] (longitude is smaller than latitude!)`);
        }

        if (lng < BOGOR_BBOX.minLng || lng > BOGOR_BBOX.maxLng || lat < BOGOR_BBOX.minLat || lat > BOGOR_BBOX.maxLat) {
            warnings.push(`${featureName}: Point [${lng}, ${lat}] is outside expected Bogor BBox [${BOGOR_BBOX.minLng}, ${BOGOR_BBOX.minLat}, ${BOGOR_BBOX.maxLng}, ${BOGOR_BBOX.maxLat}]`);
        }

        if (lng < globalMinLng) globalMinLng = lng;
        if (lng > globalMaxLng) globalMaxLng = lng;
        if (lat < globalMinLat) globalMinLat = lat;
        if (lat > globalMaxLat) globalMaxLat = lat;
    }

    // Check area
    const area = computeRingArea(ring);
    if (Math.abs(area) < 1e-12) {
        errors.push(`${featureName}: Ring ${ringIdx} has zero or degenerate area (${area}).`);
    }

    // Self intersection check
    const selfInt = checkRingSelfIntersections(ring, featureName, ringIdx);
    if (selfInt) {
        warnings.push(`${featureName}: ${selfInt}`);
    }
}

const observedNames = [];

data.features.forEach((feature, idx) => {
    const fId = `Feature[${idx}]`;
    if (feature.type !== 'Feature') {
        errors.push(`${fId}: Invalid feature type '${feature.type}'`);
    }

    const props = feature.properties || {};
    const name = props.name || props.KECAMATAN || props.kecamatan;
    if (!name) {
        errors.push(`${fId}: Missing name in properties: ${JSON.stringify(props)}`);
    } else {
        observedNames.push(name);
    }

    const geom = feature.geometry;
    if (!geom) {
        errors.push(`${fId} (${name}): Missing geometry object.`);
        return;
    }

    if (geom.type === 'Polygon') {
        if (!Array.isArray(geom.coordinates) || geom.coordinates.length === 0) {
            errors.push(`${fId} (${name}): Invalid Polygon coordinates structure.`);
            return;
        }
        geom.coordinates.forEach((ring, rIdx) => {
            validateLinearRing(ring, `${name}`, rIdx, rIdx === 0);
        });
    } else if (geom.type === 'MultiPolygon') {
        if (!Array.isArray(geom.coordinates) || geom.coordinates.length === 0) {
            errors.push(`${fId} (${name}): Invalid MultiPolygon coordinates structure.`);
            return;
        }
        geom.coordinates.forEach((poly, pIdx) => {
            if (!Array.isArray(poly) || poly.length === 0) {
                errors.push(`${fId} (${name}): Invalid polygon in MultiPolygon at ${pIdx}`);
                return;
            }
            poly.forEach((ring, rIdx) => {
                validateLinearRing(ring, `${name} (poly ${pIdx})`, rIdx, rIdx === 0);
            });
        });
    } else {
        errors.push(`${fId} (${name}): Unsupported geometry type '${geom.type}'`);
    }
});

console.log(`Total vertices inspected: ${totalVertices}`);
console.log(`Dataset Bounding Box: [Lng: ${globalMinLng.toFixed(5)} to ${globalMaxLng.toFixed(5)}, Lat: ${globalMinLat.toFixed(5)} to ${globalMaxLat.toFixed(5)}]`);

console.log('\n--- GEOMETRY VALIDATION RESULTS ---');
if (errors.length === 0) {
    console.log('PASS: 0 geometry errors detected. All 40 features are valid Polygons/MultiPolygons with closed rings and valid coordinates.');
} else {
    console.error(`FAIL: Found ${errors.length} geometry errors:`);
    errors.slice(0, 10).forEach(e => console.error('  - ' + e));
    if (errors.length > 10) console.error(`  ... and ${errors.length - 10} more`);
}

if (warnings.length > 0) {
    console.log(`NOTE: ${warnings.length} warnings:`);
    warnings.slice(0, 5).forEach(w => console.log('  - ' + w));
    if (warnings.length > 5) console.log(`  ... and ${warnings.length - 5} more`);
} else {
    console.log('PASS: 0 warnings.');
}

// Check duplicates in observed names
const uniqueNames = new Set(observedNames.map(n => n.trim().toLowerCase()));
console.log(`Unique kecamatan names in GeoJSON: ${uniqueNames.size} of ${observedNames.length}`);
if (uniqueNames.size !== 40) {
    console.error(`FAIL: Duplicated kecamatan names in GeoJSON! Unique: ${uniqueNames.size}`);
} else {
    console.log('PASS: All 40 kecamatan names in GeoJSON are unique.');
}
