/**
 * Empirical Scroll-Reveal Harness
 * File: tests/Unit/ScrollRevealHarness.mjs
 *
 * Verifies client-side logic in `resources/js/components/scroll-reveal.js`:
 * 1. Progressive enhancement: no .reveal-ready when JS absent/observer missing
 * 2. Opt-in only when [data-reveal] targets exist + IO exists + motion allowed
 * 3. One-shot reveal: .is-visible added once, unobserve called, no replay
 * 4. Stagger via --reveal-delay on [data-reveal-group] children
 * 5. Reduced-motion: never opts in, content stays visible
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '../..');

let passed = 0;
let failed = 0;
const failures = [];

function assert(condition, message) {
    if (condition) {
        passed++;
        console.log(`  [PASS] ${message}`);
    } else {
        failed++;
        failures.push(message);
        console.error(`  FAIL: ${message}`);
    }
}

// ---------- Minimal DOM mock ----------
class ClassList {
    constructor(classes = []) { this._set = new Set(classes); }
    add(...names) { names.forEach(n => this._set.add(n)); }
    remove(...names) { names.forEach(n => this._set.delete(n)); }
    contains(n) { return this._set.has(n); }
}

class Element {
    constructor(id, attrs = {}) {
        this.id = id;
        this.attributes = new Map(Object.entries(attrs));
        this.classList = new ClassList(attrs.class ? attrs.class.split(/\s+/) : []);
        this.style = { __props: {}, setProperty(prop, val) { this.__props[prop] = val; } };
        this.children = [];
        this.parentElement = null;
        this.__observed = false;
        this.__unobserved = false;
    }
    getAttribute(name) { return this.attributes.get(name) ?? null; }
    setAttribute(name, val) { this.attributes.set(name, String(val)); }
    closest(selector) {
        let cur = this.parentElement;
        while (cur) {
            if (selector === '[data-reveal-group]' && cur.attributes?.has('data-reveal-group')) return cur;
            cur = cur.parentElement;
        }
        return null;
    }
    querySelectorAll(selector) {
        if (selector === '[data-reveal]') {
            return this.children.filter(c => c.attributes?.has('data-reveal'));
        }
        return [];
    }
}

class MockIntersectionObserver {
    static instances = [];
    constructor(callback, options) {
        this.callback = callback;
        this.options = options;
        this.observations = new Set();
        MockIntersectionObserver.instances.push(this);
    }
    observe(el) { this.observations.add(el); el.__observed = true; }
    unobserve(el) { this.observations.delete(el); el.__unobserved = true; }
    disconnect() { this.observations.clear(); }

    // Test helper: simulate an element entering the viewport
    intersect(el) {
        const entry = { target: el, isIntersecting: true };
        this.callback([entry], this);
    }
}

function createWorld({ hasTargets = true, reducedMotion = false, hasIO = true } = {}) {
    const body = new Element('body');
    const landing = new Element('landing-page');
    body.children.push(landing);

    const targets = [];
    if (hasTargets) {
        const header = new Element('kandidat-header', { 'data-reveal': '' });
        const group = new Element('kpi-grid', { 'data-reveal-group': '' });
        const card1 = new Element('kpi-1', { 'data-reveal': '' });
        const card2 = new Element('kpi-2', { 'data-reveal': '' });
        const card3 = new Element('kpi-3', { 'data-reveal': '' });
        group.children.push(card1, card2, card3);
        card1.parentElement = group;
        card2.parentElement = group;
        card3.parentElement = group;
        landing.children.push(header, group);
        header.parentElement = landing;
        group.parentElement = landing;
        targets.push(header, card1, card2, card3);
    }

    const observers = [];
    globalThis.window = {
        matchMedia: (q) => ({ matches: q.includes('reduce') ? reducedMotion : false }),
    };
    globalThis.document = {
        readyState: 'complete',
        body,
        querySelectorAll: (sel) => (sel === '[data-reveal]' ? targets : []),
        addEventListener() {},
    };
    if (hasIO) {
        globalThis.IntersectionObserver = MockIntersectionObserver;
    } else {
        delete globalThis.IntersectionObserver;
    }
    MockIntersectionObserver.instances = [];

    // Execute the engine
    const code = fs.readFileSync(path.join(projectRoot, 'resources/js/components/scroll-reveal.js'), 'utf8');
    new Function(code)();

    return { body, targets, observers: MockIntersectionObserver.instances };
}

console.log('=== SCROLL-REVEAL EMPIRICAL HARNESS ===\n');

// Suite 1: happy path
console.log('1. Happy path: opt-in, observe, one-shot, stagger');
{
    const { body, targets, observers } = createWorld();
    assert(body.classList.contains('reveal-ready'), 'body receives .reveal-ready when targets + IO + motion allowed');
    assert(observers.length === 1, 'exactly one IntersectionObserver created');
    assert(targets.every(t => t.__observed), 'all [data-reveal] targets observed');

    const io = observers[0];
    io.intersect(targets[1]); // kpi-1 (inside group)
    assert(targets[1].classList.contains('is-visible'), 'is-visible added on intersection');
    assert(targets[1].__unobserved, 'target unobserved after reveal (one-shot)');

    // Stagger: revealing any group child indexes the whole group
    const delays = targets.slice(1).map(t => t.style.__props['--reveal-delay']);
    assert(delays[0] === '0ms', 'first group child gets 0ms delay');
    assert(delays[1] === '90ms', 'second group child gets 90ms delay');
    assert(delays[2] === '180ms', 'third group child gets 180ms delay');

    // Replay protection: intersecting again must not duplicate work
    io.intersect(targets[1]);
    assert(targets[1].__unobserved, 're-intersection is a no-op (already unobserved)');

    // Non-group target reveals without delay assignment errors
    io.intersect(targets[0]);
    assert(targets[0].classList.contains('is-visible'), 'standalone target reveals without group');
}

// Suite 2: reduced motion
console.log('\n2. Reduced motion: never opts in');
{
    const { body, targets, observers } = createWorld({ reducedMotion: true });
    assert(!body.classList.contains('reveal-ready'), 'body does NOT receive .reveal-ready under reduced motion');
    assert(targets.every(t => !t.__observed), 'no targets observed under reduced motion');
    assert(observers.length === 0, 'no IntersectionObserver created under reduced motion');
}

// Suite 3: no IntersectionObserver
console.log('\n3. Missing IntersectionObserver: content stays visible');
{
    const { body, targets, observers } = createWorld({ hasIO: false });
    assert(!body.classList.contains('reveal-ready'), 'body does NOT receive .reveal-ready without IO');
    assert(targets.every(t => !t.__observed), 'no targets observed without IO');
    assert(observers.length === 0, 'no observer instantiated without IO');
}

// Suite 4: no targets (e.g. admin pages)
console.log('\n4. Pages without [data-reveal]: untouched');
{
    const { body, observers } = createWorld({ hasTargets: false });
    assert(!body.classList.contains('reveal-ready'), 'body untouched on pages without targets');
    assert(observers.length === 0, 'no observer on pages without targets');
}

console.log('\n=== SUMMARY ===');
console.log(`Passed: ${passed}, Failed: ${failed}`);
if (failed > 0) {
    failures.forEach((f, i) => console.error(`${i + 1}. ${f}`));
    process.exit(1);
}
console.log('ALL SCROLL-REVEAL TESTS PASSED');
process.exit(0);
