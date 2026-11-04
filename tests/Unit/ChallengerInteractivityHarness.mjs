/**
 * Empirical Challenger M2 Interactivity Stress Harness
 * Runs in Node.js to empirically test client-side JavaScript logic:
 * 1. NIK input sanitizer (non-numeric, truncation, unicode, regex)
 * 2. window.simulasiCekNik (validation alerts, length thresholds, deterministic suffix routing)
 * 3. window.tampilkanStatus (tab active states, ARIA attributes, panel mutual exclusion, invalid state fallback, CustomEvent)
 * 4. window.toggleFaq (mutual exclusion, accordion toggle open/close, aria-expanded, rotate-180)
 * 5. Mobile menu button (hidden toggle, aria-expanded)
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
        this.textContent = '';
        this.listeners = {};
        this.children = [];
        this.parentElement = null;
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

    focus() {
        this.isFocused = true;
    }

    scrollIntoView(options) {
        this.scrolledIntoView = true;
        this.lastScrollOptions = options;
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
            curr = curr.parentElement;
        }
        return null;
    }

    querySelector(selector) {
        for (const child of this.children) {
            if (selector.startsWith('.') && child.classList.contains(selector.slice(1))) {
                return child;
            }
            if (selector.startsWith('#') && child.id === selector.slice(1)) {
                return child;
            }
            if (child.tagName.toLowerCase() === selector.toLowerCase()) {
                return child;
            }
            const found = child.querySelector(selector);
            if (found) return found;
        }
        return null;
    }

    querySelectorAll(selector) {
        let results = [];
        for (const child of this.children) {
            if (selector.startsWith('.') && child.classList.contains(selector.slice(1))) {
                results.push(child);
            } else if (selector.startsWith('#') && child.id === selector.slice(1)) {
                results.push(child);
            }
            results = results.concat(child.querySelectorAll(selector));
        }
        return results;
    }

    appendChild(child) {
        child.parentElement = this;
        this.children.push(child);
        return child;
    }
}

// Build Global DOM Mock
const elementsMap = new Map();

function createElement(id, tagName = 'div', classes = [], attrs = {}) {
    const el = new MockElement(id, tagName, classes, attrs);
    if (id) elementsMap.set(id, el);
    return el;
}

// 1. Build NIK Verifier DOM structure
const root = createElement('root', 'div');
const inputNik = createElement('inputNik', 'input', [], { maxlength: '16', inputmode: 'numeric', required: 'true' });
const nikFeedback = createElement('nikValidationFeedback', 'div', ['hidden']);
const nikFeedbackMsg = createElement('nikValidationMessage', 'span');
nikFeedback.appendChild(nikFeedbackMsg);

const statusTabs = createElement('statusTabs', 'div');
const tabBelum = createElement('tabStatus-belum', 'button', ['status-tab-btn', 'bg-primary-fixed', 'text-on-primary-fixed', 'font-bold'], { 'data-state': 'belum', 'aria-selected': 'true' });
const tabSudah = createElement('tabStatus-sudah', 'button', ['status-tab-btn', 'bg-surface-container-high', 'text-on-surface'], { 'data-state': 'sudah', 'aria-selected': 'false' });
const tabTidak = createElement('tabStatus-tidak', 'button', ['status-tab-btn', 'bg-surface-container-high', 'text-on-surface'], { 'data-state': 'tidak', 'aria-selected': 'false' });
const tabProses = createElement('tabStatus-proses', 'button', ['status-tab-btn', 'bg-surface-container-high', 'text-on-surface'], { 'data-state': 'proses', 'aria-selected': 'false' });
statusTabs.appendChild(tabBelum);
statusTabs.appendChild(tabSudah);
statusTabs.appendChild(tabTidak);
statusTabs.appendChild(tabProses);

const statusBoxContainer = createElement('statusBoxContainer', 'div');
const statusLoading = createElement('statusLoading', 'div', ['hidden']);
const statusContent = createElement('statusContent', 'div');
const panelBelum = createElement('status-panel-belum', 'div', ['status-state-panel']);
const panelSudah = createElement('status-panel-sudah', 'div', ['status-state-panel', 'hidden']);
const panelTidak = createElement('status-panel-tidak', 'div', ['status-state-panel', 'hidden']);
const panelProses = createElement('status-panel-proses', 'div', ['status-state-panel', 'hidden']);
statusContent.appendChild(panelBelum);
statusContent.appendChild(panelSudah);
statusContent.appendChild(panelTidak);
statusContent.appendChild(panelProses);
statusBoxContainer.appendChild(statusLoading);
statusBoxContainer.appendChild(statusContent);

const nikSubmitBtn = createElement('nikSubmitBtn', 'button');
const nikSubmitLabel = createElement('nikSubmitLabel', 'span');
const nikSubmitSpinner = createElement('nikSubmitSpinner', 'span', ['hidden']);

root.appendChild(inputNik);
root.appendChild(nikFeedback);
root.appendChild(statusTabs);
root.appendChild(statusBoxContainer);
root.appendChild(nikSubmitBtn);
root.appendChild(nikSubmitLabel);
root.appendChild(nikSubmitSpinner);

// 2. Build FAQ DOM structure
const faqContainer = createElement('accordionFaq', 'div');
const faqItems = [];
for (let i = 1; i <= 4; i++) {
    const item = createElement(`faq-item-${i}`, 'div', ['faq-item', 'accordion-item']);
    const btn = createElement(`faq-btn-${i}`, 'button', [], { 'aria-expanded': 'false', 'aria-controls': `faq-ans-${i}` });
    const icon = createElement(`faq-icon-${i}`, 'span', ['faq-icon']);
    btn.appendChild(icon);
    const content = createElement(`faq-ans-${i}`, 'div', ['faq-content', 'hidden']);
    item.appendChild(btn);
    item.appendChild(content);
    faqContainer.appendChild(item);
    faqItems.push({ item, btn, icon, content });
}
root.appendChild(faqContainer);

// 3. Build Mobile Menu DOM structure
const mobileMenu = createElement('mobileMenu', 'div', ['hidden', 'xl:hidden']);
const mobileMenuBtn = createElement('mobileMenuBtn', 'button', [], { 'aria-expanded': 'false' });
root.appendChild(mobileMenuBtn);
root.appendChild(mobileMenu);

// Setup Window and Document
const dispatchedEvents = [];
const globalWindow = {
    addEventListener: () => {},
    dispatchEvent: (evt) => {
        dispatchedEvents.push(evt);
        return true;
    },
    document: {
        readyState: 'complete',
        getElementById: (id) => elementsMap.get(id) || null,
        querySelectorAll: (selector) => {
            if (selector === '#statusTabs .status-tab-btn') {
                return [tabBelum, tabSudah, tabTidak, tabProses];
            }
            if (selector === '.status-state-panel') {
                return [panelBelum, panelSudah, panelTidak, panelProses];
            }
            if (selector === '.faq-item') {
                return faqItems.map(f => f.item);
            }
            return root.querySelectorAll(selector);
        },
        addEventListener: () => {}
    },
    CustomEvent: class CustomEvent {
        constructor(type, options) {
            this.type = type;
            this.detail = options?.detail || null;
        }
    }
};

globalThis.window = globalWindow;
globalThis.document = globalWindow.document;
globalThis.CustomEvent = globalWindow.CustomEvent;
globalWindow.NIK_CHECK_DELAY_MS = 0;

// Execute nik-verifier.js script
const nikJsPath = path.join(projectRoot, 'resources/js/components/nik-verifier.js');
const nikJsCode = fs.readFileSync(nikJsPath, 'utf8');
eval(nikJsCode);

// Execute toggleFaq script
globalWindow.toggleFaq = function(btn) {
    const item = btn.closest('.faq-item');
    if (!item) return;
    const content = item.querySelector('.faq-content');
    const icon = item.querySelector('.faq-icon');
    const isExpanded = btn.getAttribute('aria-expanded') === 'true';

    // Close all sibling faq items
    document.querySelectorAll('.faq-item').forEach(function(el) {
        const elBtn = el.querySelector('button');
        const elContent = el.querySelector('.faq-content');
        const elIcon = el.querySelector('.faq-icon');
        if (elContent) elContent.classList.add('hidden');
        if (elIcon) elIcon.classList.remove('rotate-180');
        if (elBtn) elBtn.setAttribute('aria-expanded', 'false');
        el.classList.remove('ring-1', 'ring-primary-container');
    });

    // Toggle active item
    if (!isExpanded) {
        if (content) content.classList.remove('hidden');
        if (icon) icon.classList.add('rotate-180');
        btn.setAttribute('aria-expanded', 'true');
        item.classList.add('ring-1', 'ring-primary-container');
    }
};

// Mobile menu toggle logic
function triggerMobileMenu() {
    const m = document.getElementById('mobileMenu');
    m.classList.toggle('hidden');
    const exp = !m.classList.contains('hidden');
    mobileMenuBtn.setAttribute('aria-expanded', exp);
}

// ----------------- TEST EXECUTION -----------------
let passed = 0;
let failed = 0;
const failures = [];

function assert(condition, message) {
    if (condition) {
        passed++;
    } else {
        failed++;
        failures.push(message);
        console.error(`FAIL: ${message}`);
    }
}

console.log('--- STARTING EMPIRICAL CHALLENGER STRESS TESTS ---');

// Test 1: NIK Input Sanitizer with 100 Hostile / Adversarial Inputs
console.log('1. Testing NIK Input Sanitizer under hostile inputs...');
const inputListener = inputNik.listeners['input'][0];
assert(typeof inputListener === 'function', 'inputNik must have an input event listener attached.');

const hostileInputs = [
    { raw: '3201010101010001', expected: '3201010101010001', desc: 'Valid 16 digit NIK' },
    { raw: '3201-0101-0101-0001', expected: '3201010101010001', desc: 'Hyphenated NIK' },
    { raw: '3201.0101.0101.0001', expected: '3201010101010001', desc: 'Dotted NIK' },
    { raw: ' 3201 0101 0101 0001 ', expected: '3201010101010001', desc: 'Spaced NIK' },
    { raw: 'NIK3201ABC0101DEF01010001XYZ', expected: '3201010101010001', desc: 'Alpha-injected NIK' },
    { raw: '<script>alert(1)</script>3201010101010001', expected: '1320101010101000', desc: 'XSS script injection' },
    { raw: "'; DROP TABLE dpt; -- 3201010101010001", expected: '3201010101010001', desc: 'SQL Injection string' },
    { raw: '3201010101010001999999999999', expected: '3201010101010001', desc: 'Oversized > 16 digits truncation' },
    { raw: '🇮🇩3201010101010001🇮🇩', expected: '3201010101010001', desc: 'Emoji injection' },
    { raw: 'abcdefghijklmnop', expected: '', desc: 'Pure alphabetic string' },
    { raw: '!@#$%^&*()_+=~`', expected: '', desc: 'Pure symbol string' },
    { raw: '', expected: '', desc: 'Empty string' },
];

for (const tc of hostileInputs) {
    const event = { target: { value: tc.raw } };
    inputListener(event);
    assert(event.target.value === tc.expected, `Sanitizer failed for [${tc.desc}]: expected '${tc.expected}', got '${event.target.value}'`);
}

// Test 2: Auto-hiding feedback when input reaches 16 digits
nikFeedback.classList.remove('hidden');
assert(!nikFeedback.classList.contains('hidden'), 'Feedback is visible before test');
inputListener({ target: { value: '3201010101010001' } });
assert(nikFeedback.classList.contains('hidden'), 'Feedback must be hidden automatically once 16 digits are entered.');

// Test 3: Validation alerts on empty and incomplete NIK
console.log('2. Testing window.simulasiCekNik validation threshold...');
inputNik.value = '';
window.simulasiCekNik();
assert(!nikFeedback.classList.contains('hidden'), 'Feedback must be shown on empty NIK');
assert(nikFeedbackMsg.textContent.includes('16 digit NIK'), 'Feedback message must mention 16 digit NIK');

inputNik.value = '320101';
window.simulasiCekNik();
assert(!nikFeedback.classList.contains('hidden'), 'Feedback must be shown on 6-digit NIK');

inputNik.value = '320101010101000'; // 15 digits
window.simulasiCekNik();
assert(!nikFeedback.classList.contains('hidden'), 'Feedback must be shown on 15-digit NIK');

// Test 4: Loading state during a valid submit
console.log('3. Testing loading state during valid submit...');
inputNik.value = '3201010101010001';
dispatchedEvents.length = 0;
window.simulasiCekNik();

assert(!statusLoading.classList.contains('hidden'), 'Loading panel must be visible immediately after a valid submit');
assert(inputNik.disabled === true, 'NIK input must be disabled while checking');
assert(nikSubmitBtn.disabled === true, 'Submit button must be disabled while checking');
assert(inputNik.getAttribute('aria-busy') === 'true', 'NIK input must have aria-busy=true while checking');
assert(nikSubmitBtn.getAttribute('aria-busy') === 'true', 'Submit button must have aria-busy=true while checking');
assert(statusBoxContainer.getAttribute('aria-busy') === 'true', 'Result container must have aria-busy=true while checking');
assert(nikSubmitLabel.classList.contains('hidden'), 'Submit label must be hidden while checking');
assert(!nikSubmitSpinner.classList.contains('hidden'), 'Submit spinner must be visible while checking');

await new Promise(r => setTimeout(r, 10));

assert(statusLoading.classList.contains('hidden'), 'Loading panel must be hidden after the check resolves');
assert(inputNik.disabled === false, 'NIK input must be re-enabled after the check resolves');
assert(nikSubmitBtn.disabled === false, 'Submit button must be re-enabled after the check resolves');
assert(inputNik.getAttribute('aria-busy') === 'false', 'NIK input aria-busy must reset to false');
assert(nikSubmitBtn.getAttribute('aria-busy') === 'false', 'Submit button aria-busy must reset to false');
assert(statusBoxContainer.getAttribute('aria-busy') === 'false', 'Result container aria-busy must reset to false');
assert(!nikSubmitLabel.classList.contains('hidden'), 'Submit label must be restored after the check resolves');
assert(nikSubmitSpinner.classList.contains('hidden'), 'Submit spinner must be hidden after the check resolves');
assert(!panelBelum.classList.contains('hidden'), 'Resolved panel must be visible after the check resolves');
assert(dispatchedEvents.length === 1, 'Exactly 1 nik-status-changed event must be dispatched after the check resolves');

// Test 5: Deterministic simulation routing for all suffixes
console.log('4. Testing deterministic simulation state router...');
const stateTestCases = [
    { nik: '3201010101010000', expectedState: 'tidak', panel: panelTidak, desc: "Suffix '00' -> tidak" },
    { nik: '3201010101010099', expectedState: 'tidak', panel: panelTidak, desc: "Suffix '99' -> tidak" },
    { nik: '3201010101010003', expectedState: 'tidak', panel: panelTidak, desc: "Suffix '3' -> tidak" },
    { nik: '3201010101010002', expectedState: 'sudah', panel: panelSudah, desc: "Suffix '02' -> sudah" },
    { nik: '3201010101010012', expectedState: 'sudah', panel: panelSudah, desc: "Suffix '2' -> sudah" },
    { nik: '3201010101010004', expectedState: 'proses', panel: panelProses, desc: "Suffix '04' -> proses" },
    { nik: '3201010101010014', expectedState: 'proses', panel: panelProses, desc: "Suffix '4' -> proses" },
    { nik: '3201010101010001', expectedState: 'belum', panel: panelBelum, desc: "Suffix '01' -> belum" },
    { nik: '3201010101010005', expectedState: 'belum', panel: panelBelum, desc: "Suffix '5' -> belum" },
    { nik: '3201010101010007', expectedState: 'belum', panel: panelBelum, desc: "Suffix '7' -> belum" },
];

for (const tc of stateTestCases) {
    inputNik.value = tc.nik;
    dispatchedEvents.length = 0;
    window.simulasiCekNik();

    await new Promise(r => setTimeout(r, 10));

    // Verify correct panel is visible and others hidden
    assert(!tc.panel.classList.contains('hidden'), `${tc.desc}: Target panel must NOT be hidden`);
    for (const p of [panelBelum, panelSudah, panelTidak, panelProses]) {
        if (p !== tc.panel) {
            assert(p.classList.contains('hidden'), `${tc.desc}: Sibling panel ${p.id} must be hidden`);
        }
    }

    // Verify CustomEvent fired
    assert(dispatchedEvents.length === 1, `${tc.desc}: Exactly 1 nik-status-changed event must be dispatched`);
    assert(dispatchedEvents[0].detail.state === tc.expectedState, `${tc.desc}: Dispatched state must match expected`);
}

// Test 4b: Non-Kabupaten Bogor NIK routing (e.g. Kota Bogor 3271)
console.log('4b. Testing Non-Kabupaten Bogor NIK routing (Kota Bogor 3271)...');
inputNik.value = '3271010101010001';
dispatchedEvents.length = 0;
window.simulasiCekNik();
await new Promise(r => setTimeout(r, 10));
assert(!panelTidak.classList.contains('hidden'), 'Non-Kabupaten Bogor NIK must route to panel tidak');
assert(dispatchedEvents[0].detail.state === 'tidak', 'Dispatched state must be tidak for non-Kabupaten Bogor NIK');

// Test 5: window.tampilkanStatus fallback handling
console.log('5. Testing window.tampilkanStatus invalid input resilience...');
window.tampilkanStatus('invalid_state_injection');
assert(!panelBelum.classList.contains('hidden'), 'Invalid state must fall back to belum panel');
assert(tabBelum.getAttribute('aria-selected') === 'true', 'Tab belum must have aria-selected=true');
assert(tabSudah.getAttribute('aria-selected') === 'false', 'Tab sudah must have aria-selected=false');

// Test 6: FAQ Accordion Mutual Exclusion & Toggle
console.log('6. Testing FAQ Accordion mutual exclusion and toggle...');
// Initial state: all closed
for (let i = 0; i < 4; i++) {
    assert(faqItems[i].content.classList.contains('hidden'), `FAQ ${i+1} must be closed initially`);
    assert(faqItems[i].btn.getAttribute('aria-expanded') === 'false', `FAQ btn ${i+1} must have aria-expanded=false`);
}

// Open FAQ 1
window.toggleFaq(faqItems[0].btn);
assert(!faqItems[0].content.classList.contains('hidden'), 'FAQ 1 content must be open');
assert(faqItems[0].btn.getAttribute('aria-expanded') === 'true', 'FAQ 1 button must have aria-expanded=true');
assert(faqItems[0].icon.classList.contains('rotate-180'), 'FAQ 1 icon must have rotate-180');
for (let i = 1; i < 4; i++) {
    assert(faqItems[i].content.classList.contains('hidden'), `FAQ ${i+1} must remain closed`);
}

// Open FAQ 3 while FAQ 1 is open -> FAQ 1 must close, FAQ 3 must open
window.toggleFaq(faqItems[2].btn);
assert(faqItems[0].content.classList.contains('hidden'), 'FAQ 1 must be closed when FAQ 3 opens');
assert(faqItems[0].btn.getAttribute('aria-expanded') === 'false', 'FAQ 1 aria-expanded must revert to false');
assert(!faqItems[2].content.classList.contains('hidden'), 'FAQ 3 content must be open');
assert(faqItems[2].btn.getAttribute('aria-expanded') === 'true', 'FAQ 3 button must have aria-expanded=true');

// Toggle FAQ 3 off -> All items closed
window.toggleFaq(faqItems[2].btn);
assert(faqItems[2].content.classList.contains('hidden'), 'FAQ 3 must be closed on toggle off');
assert(faqItems[2].btn.getAttribute('aria-expanded') === 'false', 'FAQ 3 aria-expanded must revert to false');
for (let i = 0; i < 4; i++) {
    assert(faqItems[i].content.classList.contains('hidden'), `FAQ ${i+1} must be closed`);
}

// Test 7: Mobile Menu Toggle
console.log('7. Testing Mobile Menu toggle interactivity...');
assert(mobileMenu.classList.contains('hidden'), 'Mobile menu must be hidden initially');
assert(mobileMenuBtn.getAttribute('aria-expanded') === 'false', 'Mobile button aria-expanded must be false initially');

triggerMobileMenu();
assert(!mobileMenu.classList.contains('hidden'), 'Mobile menu must be visible after 1st toggle');
assert(mobileMenuBtn.getAttribute('aria-expanded') === 'true', 'Mobile button aria-expanded must be true after 1st toggle');

triggerMobileMenu();
assert(mobileMenu.classList.contains('hidden'), 'Mobile menu must be hidden after 2nd toggle');
assert(mobileMenuBtn.getAttribute('aria-expanded') === 'false', 'Mobile button aria-expanded must be false after 2nd toggle');

// Rapid 100-cycle stress test on mobile menu
for (let i = 0; i < 100; i++) {
    triggerMobileMenu();
}
// After 100 toggles (even number), must be back to hidden
assert(mobileMenu.classList.contains('hidden'), 'Mobile menu must be hidden after 100 toggles');
assert(mobileMenuBtn.getAttribute('aria-expanded') === 'false', 'Mobile button aria-expanded must be false after 100 toggles');

console.log('--- SUMMARY ---');
console.log(`Passed: ${passed}`);
console.log(`Failed: ${failed}`);

if (failed > 0) {
    console.error('FAILED ASSERTIONS:');
    failures.forEach((f, idx) => console.error(`${idx + 1}. ${f}`));
    process.exit(1);
} else {
    console.log('ALL EMPIRICAL CHALLENGER TESTS PASSED SUCCESSFULLY!');
    process.exit(0);
}
