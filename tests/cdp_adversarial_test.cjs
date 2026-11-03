const { spawn } = require('child_process');
const http = require('http');

const EDGE_PATH = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const PORT = 9222;
const TARGET_URL = 'http://127.0.0.1:8000';

async function wait(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

function getJson(url) {
    return new Promise((resolve, reject) => {
        http.get(url, (res) => {
            let data = '';
            res.on('data', chunk => data += chunk);
            res.on('end', () => {
                try {
                    resolve(JSON.parse(data));
                } catch (e) {
                    reject(e);
                }
            });
        }).on('error', reject);
    });
}

class CdpClient {
    constructor(wsUrl) {
        this.ws = new WebSocket(wsUrl);
        this.id = 1;
        this.callbacks = new Map();
        this.events = [];
        this.consoleLogs = [];

        this.ws.onmessage = (event) => {
            const msg = JSON.parse(event.data);
            if (msg.id && this.callbacks.has(msg.id)) {
                const cb = this.callbacks.get(msg.id);
                this.callbacks.delete(msg.id);
                cb(msg);
            } else if (msg.method) {
                if (msg.method === 'Runtime.consoleAPICalled') {
                    const type = msg.params.type;
                    const text = msg.params.args.map(a => a.value || JSON.stringify(a)).join(' ');
                    this.consoleLogs.push({ type, text });
                }
                this.events.push(msg);
            }
        };
    }

    async ready() {
        if (this.ws.readyState === WebSocket.OPEN) return;
        return new Promise(resolve => {
            this.ws.onopen = resolve;
        });
    }

    send(method, params = {}) {
        const id = this.id++;
        return new Promise((resolve) => {
            this.callbacks.set(id, resolve);
            this.ws.send(JSON.stringify({ id, method, params }));
        });
    }

    async evaluate(expression, awaitPromise = true) {
        const res = await this.send('Runtime.evaluate', {
            expression,
            returnByValue: true,
            awaitPromise
        });
        if (res.result && res.result.exceptionDetails) {
            throw new Error(JSON.stringify(res.result.exceptionDetails));
        }
        return res.result ? res.result.result ? res.result.result.value : undefined : undefined;
    }
}

async function run() {
    console.log('=== STARTING EMPIRICAL ADVERSARIAL STRESS TEST ===');
    console.log('Launching Headless Edge at port', PORT);

    const edgeProc = spawn(EDGE_PATH, [
        `--remote-debugging-port=${PORT}`,
        '--headless=new',
        '--disable-gpu',
        '--no-first-run',
        '--no-default-browser-check',
        '--disable-background-networking',
        TARGET_URL
    ], { stdio: 'ignore' });

    let wsUrl = null;
    for (let i = 0; i < 30; i++) {
        await wait(500);
        try {
            const list = await getJson(`http://127.0.0.1:${PORT}/json/list`);
            const pageTarget = list && list.find(t => t.type === 'page' && t.webSocketDebuggerUrl);
            if (pageTarget) {
                wsUrl = pageTarget.webSocketDebuggerUrl;
                break;
            }
        } catch (e) {
            // waiting for browser to bind port
        }
    }

    if (!wsUrl) {
        edgeProc.kill();
        throw new Error('Failed to connect to Edge DevTools port after 15 seconds.');
    }

    console.log('Connected to Edge via CDP WebSocket:', wsUrl);
    const client = new CdpClient(wsUrl);
    await client.ready();

    await client.send('Runtime.enable');
    await client.send('Page.enable');

    console.log('Navigating to', TARGET_URL, '...');
    await client.send('Page.navigate', { url: TARGET_URL });
    await wait(2000);

    console.log('Waiting for Leaflet and GeoJSON to initialize...');
    let ready = false;
    for (let i = 0; i < 40; i++) {
        await wait(500);
        ready = await client.evaluate(`
            Boolean(window.BogorMinimap &&
                    window.BogorMinimap.controller &&
                    window.BogorMinimap.controller.map &&
                    window.BogorMinimap.controller.polygonLayers &&
                    window.BogorMinimap.controller.polygonLayers.size === 40)
        `);
        if (ready) break;
    }

    if (!ready) {
        console.error('Timed out waiting for 40 polygon layers to mount.');
    } else {
        console.log('Successfully mounted: 40 polygon layers detected on Leaflet map.');
    }

    console.log('\n--- TEST SUITE 1: EVENT LIFECYCLE & INFINITE LOOP TEST ---');
    const eventAudit = await client.evaluate(`
        (function() {
            window.__testMetrics = {
                minimapMarkerClickedEvents: 0,
                kecamatanSelectedEvents: 0,
                focusKecamatanCalls: 0,
                selectKecamatanRowCalls: 0,
                resetBoundsCalls: 0,
                callLog: []
            };

            window.addEventListener('minimap-marker-clicked', (e) => {
                window.__testMetrics.minimapMarkerClickedEvents++;
                window.__testMetrics.callLog.push({ type: 'event:minimap-marker-clicked', nama: e.detail?.nama });
            });

            window.addEventListener('kecamatan-selected', (e) => {
                window.__testMetrics.kecamatanSelectedEvents++;
                window.__testMetrics.callLog.push({ type: 'event:kecamatan-selected', nama: e.detail?.nama });
            });

            const origFocus = window.BogorMinimap.controller.focusKecamatan.bind(window.BogorMinimap.controller);
            window.BogorMinimap.controller.focusKecamatan = function(nama, zoom) {
                window.__testMetrics.focusKecamatanCalls++;
                window.__testMetrics.callLog.push({ type: 'fn:focusKecamatan', nama });
                return origFocus(nama, zoom);
            };

            const origResetBounds = window.BogorMinimap.controller.resetBounds.bind(window.BogorMinimap.controller);
            window.BogorMinimap.controller.resetBounds = function(bounds) {
                window.__testMetrics.resetBoundsCalls++;
                window.__testMetrics.callLog.push({ type: 'fn:resetBounds' });
                return origResetBounds(bounds);
            };

            return { initialized: true };
        })()
    `);
    console.log('Event audit hooks installed:', eventAudit);

    console.log('\nSubtest 1.1: Click Polygon on Map (Direct map interaction)');
    const subtest1 = await client.evaluate(`
        (async function() {
            // Pick Cibinong polygon
            const controller = window.BogorMinimap.controller;
            const cibinongLayer = controller.polygonLayers.get('cibinong');
            if (!cibinongLayer) return { error: 'Cibinong layer not found' };

            const beforeMetrics = JSON.parse(JSON.stringify(window.__testMetrics));
            
            // Trigger click on Cibinong polygon
            cibinongLayer.fire('click');
            
            await new Promise(r => setTimeout(r, 100));

            const afterMetrics = JSON.parse(JSON.stringify(window.__testMetrics));
            
            // Check active row in table
            const activeRow = document.querySelector('#tabelRekapitulasi tbody tr.ring-2');
            const activeRowNama = activeRow ? activeRow.dataset.nama : null;
            const tooltipContent = cibinongLayer.getTooltip() ? cibinongLayer.getTooltip().getContent() : null;
            const isTooltipOpen = cibinongLayer.isTooltipOpen ? cibinongLayer.isTooltipOpen() : null;

            return {
                diff: {
                    minimapMarkerClicked: afterMetrics.minimapMarkerClickedEvents - beforeMetrics.minimapMarkerClickedEvents,
                    kecamatanSelected: afterMetrics.kecamatanSelectedEvents - beforeMetrics.kecamatanSelectedEvents,
                    focusKecamatan: afterMetrics.focusKecamatanCalls - beforeMetrics.focusKecamatanCalls,
                    resetBounds: afterMetrics.resetBoundsCalls - beforeMetrics.resetBoundsCalls
                },
                activeRowNama,
                tooltipContent,
                isTooltipOpen,
                selectedKecamatan: controller.selectedKecamatan
            };
        })()
    `);
    console.log('Subtest 1.1 Result:', JSON.stringify(subtest1, null, 2));

    console.log('\nSubtest 1.2: Filter table to hiding Dapil, then click hidden district polygon');
    const subtest2 = await client.evaluate(`
        (async function() {
            const controller = window.BogorMinimap.controller;
            const beforeMetrics = JSON.parse(JSON.stringify(window.__testMetrics));

            // Set Dapil filter to Dapil 1
            const dapilSelect = document.getElementById('dapilFilter');
            if (dapilSelect) {
                dapilSelect.value = 'Dapil 1';
                window.applyTableFilters();
            }

            // Cariu is in Dapil 2 (hidden)
            const cariuLayer = controller.polygonLayers.get('cariu');
            if (!cariuLayer) return { error: 'Cariu layer not found' };

            // Fire click on Cariu polygon
            cariuLayer.fire('click');

            await new Promise(r => setTimeout(r, 150));

            const afterMetrics = JSON.parse(JSON.stringify(window.__testMetrics));

            // Verify table unhid Cariu and highlighted it
            const activeRow = document.querySelector('#tabelRekapitulasi tbody tr.ring-2');
            const activeRowNama = activeRow ? activeRow.dataset.nama : null;
            const cariuTooltip = cariuLayer.getTooltip() ? cariuLayer.getTooltip().getContent() : null;
            const isCariuTooltipOpen = cariuLayer.isTooltipOpen ? cariuLayer.isTooltipOpen() : null;

            return {
                diff: {
                    minimapMarkerClicked: afterMetrics.minimapMarkerClickedEvents - beforeMetrics.minimapMarkerClickedEvents,
                    kecamatanSelected: afterMetrics.kecamatanSelectedEvents - beforeMetrics.kecamatanSelectedEvents,
                    focusKecamatan: afterMetrics.focusKecamatanCalls - beforeMetrics.focusKecamatanCalls,
                    resetBounds: afterMetrics.resetBoundsCalls - beforeMetrics.resetBoundsCalls
                },
                activeRowNama,
                cariuTooltip,
                isCariuTooltipOpen,
                selectedKecamatan: controller.selectedKecamatan
            };
        })()
    `);
    console.log('Subtest 1.2 Result:', JSON.stringify(subtest2, null, 2));

    console.log('\nSubtest 1.3: Table Row Click (Table-to-Map sync & call multiplication check)');
    const subtest3 = await client.evaluate(`
        (async function() {
            const controller = window.BogorMinimap.controller;
            const beforeMetrics = JSON.parse(JSON.stringify(window.__testMetrics));

            // Find Citeureup row in table
            const row = Array.from(document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row'))
                             .find(r => r.dataset.nama === 'Citeureup');
            if (!row) return { error: 'Citeureup row not found' };

            // Simulate user click on row
            row.click();

            await new Promise(r => setTimeout(r, 150));

            const afterMetrics = JSON.parse(JSON.stringify(window.__testMetrics));
            const citeureupLayer = controller.polygonLayers.get('citeureup');
            const isTooltipOpen = citeureupLayer && citeureupLayer.isTooltipOpen ? citeureupLayer.isTooltipOpen() : null;

            return {
                diff: {
                    minimapMarkerClicked: afterMetrics.minimapMarkerClickedEvents - beforeMetrics.minimapMarkerClickedEvents,
                    kecamatanSelected: afterMetrics.kecamatanSelectedEvents - beforeMetrics.kecamatanSelectedEvents,
                    focusKecamatan: afterMetrics.focusKecamatanCalls - beforeMetrics.focusKecamatanCalls,
                    resetBounds: afterMetrics.resetBoundsCalls - beforeMetrics.resetBoundsCalls
                },
                selectedKecamatan: controller.selectedKecamatan,
                isTooltipOpen
            };
        })()
    `);
    console.log('Subtest 1.3 Result:', JSON.stringify(subtest3, null, 2));

    console.log('\nSubtest 1.4: Rapid Alternating Stress Test (40 Rapid Polygon Clicks)');
    const subtest4 = await client.evaluate(`
        (async function() {
            const controller = window.BogorMinimap.controller;
            const keys = Array.from(controller.polygonLayers.keys());
            const beforeMetrics = JSON.parse(JSON.stringify(window.__testMetrics));

            const startTime = performance.now();
            for (let i = 0; i < 40; i++) {
                const key = keys[i % keys.length];
                const layer = controller.polygonLayers.get(key);
                layer.fire('click');
                // Tiny 5ms jitter
                await new Promise(r => setTimeout(r, 5));
            }
            const endTime = performance.now();

            await new Promise(r => setTimeout(r, 300));
            const afterMetrics = JSON.parse(JSON.stringify(window.__testMetrics));

            return {
                durationMs: endTime - startTime,
                diff: {
                    minimapMarkerClicked: afterMetrics.minimapMarkerClickedEvents - beforeMetrics.minimapMarkerClickedEvents,
                    kecamatanSelected: afterMetrics.kecamatanSelectedEvents - beforeMetrics.kecamatanSelectedEvents,
                    focusKecamatan: afterMetrics.focusKecamatanCalls - beforeMetrics.focusKecamatanCalls,
                    resetBounds: afterMetrics.resetBoundsCalls - beforeMetrics.resetBoundsCalls
                },
                selectedKecamatan: controller.selectedKecamatan
            };
        })()
    `);
    console.log('Subtest 1.4 Result:', JSON.stringify(subtest4, null, 2));

    console.log('\n--- TEST SUITE 2: LEAFLET RENDERING, SVG & MEMORY LEAK TEST ---');
    const perfReport = await client.evaluate(`
        (async function() {
            const controller = window.BogorMinimap.controller;
            const map = controller.map;

            // 1. Initial memory snapshot
            const initialHeap = window.performance.memory ? window.performance.memory.usedJSHeapSize : null;

            // 2. Count SVG path elements in Leaflet overlay pane
            const svgPaths = document.querySelectorAll('.leaflet-overlay-pane svg path');
            const pathCount = svgPaths.length;

            // 3. Zoom / Pan Stress Loop (30 iterations)
            const zoomTimes = [];
            for (let i = 0; i < 30; i++) {
                const targetZoom = (i % 2 === 0) ? 14 : 10;
                const t0 = performance.now();
                map.setZoom(targetZoom, { animate: false });
                const t1 = performance.now();
                zoomTimes.push(t1 - t0);
                await new Promise(r => setTimeout(r, 20));
            }

            // Return to default bounds
            controller.resetBounds();
            await new Promise(r => setTimeout(r, 200));

            const finalHeap = window.performance.memory ? window.performance.memory.usedJSHeapSize : null;
            const heapDiffBytes = (finalHeap && initialHeap) ? (finalHeap - initialHeap) : null;

            // Calculate zoom time stats
            const avgZoomTime = zoomTimes.reduce((a, b) => a + b, 0) / zoomTimes.length;
            const maxZoomTime = Math.max(...zoomTimes);

            return {
                initialHeapBytes: initialHeap,
                finalHeapBytes: finalHeap,
                heapDiffBytes,
                pathCount,
                avgZoomTimeMs: avgZoomTime,
                maxZoomTimeMs: maxZoomTime
            };
        })()
    `);
    console.log('Performance & Memory Report:', JSON.stringify(perfReport, null, 2));

    console.log('\n--- TEST SUITE 3: ERROR TOLERANCE & CONSOLE SANITY ---');
    console.log('Testing 404 GeoJSON resilience...');
    const resilienceReport = await client.evaluate(`
        (async function() {
            const controller = window.BogorMinimap.controller;
            const originalUrl = controller.geojsonUrl;
            
            // Set invalid URL
            controller.geojsonUrl = '/geojson/nonexistent-boundary-file-404.geojson';
            controller.loadGeoJsonBoundaries();

            await new Promise(r => setTimeout(r, 600));

            // Restore original URL
            controller.geojsonUrl = originalUrl;

            // Verify map and markers still work
            const markerCount = controller.markers.size;
            const hasMap = Boolean(controller.map);
            
            // Focus Cibinong even without new GeoJSON
            controller.focusKecamatan('Cibinong');
            await new Promise(r => setTimeout(r, 300));
            const activeMarker = controller.activeMarkerEl ? true : false;

            return {
                markerCount,
                hasMap,
                activeMarker,
                selectedKecamatan: controller.selectedKecamatan
            };
        })()
    `);
    console.log('404 Resilience Report:', JSON.stringify(resilienceReport, null, 2));

    console.log('\nConsole Logs count:', client.consoleLogs.length);
    const errors = client.consoleLogs.filter(l => l.type === 'error');
    const warnings = client.consoleLogs.filter(l => l.type === 'warning' || l.type === 'warn');
    console.log('Errors:', errors);
    console.log('Warnings:', warnings);

    console.log('\nTerminating Edge...');
    edgeProc.kill();
    console.log('=== EMPIRICAL ADVERSARIAL STRESS TEST COMPLETE ===');
}

run().catch(err => {
    console.error('Test execution failed:', err);
    process.exit(1);
});
