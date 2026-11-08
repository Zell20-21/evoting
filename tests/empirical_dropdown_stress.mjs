/**
 * Empirical Stress & Contract Test Harness for Custom Dropdown Component
 * Tests WAI-ARIA 1.2 Combobox/Listbox semantics, dual-layer synchronization,
 * event bubbling, and dynamic MutationObserver option rebuilding.
 */

import { initCustomDropdowns } from '../resources/js/components/dropdown.js';

// Minimal W3C DOM Environment Mock for Node.js
class ClassList {
    constructor() {
        this.classes = new Set();
    }
    add(...names) {
        names.forEach(n => n.split(/\s+/).forEach(c => c && this.classes.add(c)));
    }
    remove(...names) {
        names.forEach(n => n.split(/\s+/).forEach(c => c && this.classes.delete(c)));
    }
    contains(name) {
        return this.classes.has(name);
    }
    toString() {
        return Array.from(this.classes).join(' ');
    }
}

class DOMEvent {
    constructor(type, init = {}) {
        this.type = type;
        this.bubbles = !!init.bubbles;
        this.cancelable = !!init.cancelable;
        this.defaultPrevented = false;
        this.target = null;
        this.currentTarget = null;
        this._stopped = false;
    }
    preventDefault() {
        this.defaultPrevented = true;
    }
    stopPropagation() {
        this._stopped = true;
    }
}

class DOMElement {
    constructor(tagName) {
        this.tagName = tagName.toUpperCase();
        this.attributes = new Map();
        this.classList = new ClassList();
        this.children = [];
        this.parentNode = null;
        this.listeners = new Map();
        this.dataset = {};
        this.style = {};
        this.id = '';
        this._disabled = false;
        this._value = '';
        this.selectedIndex = 0;
        this.options = [];
    }

    get className() {
        return this.classList.toString();
    }
    set className(val) {
        this.classList = new ClassList();
        this.classList.add(val);
    }

    get disabled() {
        return this._disabled;
    }
    set disabled(val) {
        const oldVal = this._disabled;
        this._disabled = !!val;
        if (oldVal !== this._disabled) {
            MockMutationObserver.notify(this, {
                type: 'attributes',
                attributeName: 'disabled',
                target: this
            });
        }
    }

    get value() {
        if (this.tagName === 'SELECT') {
            const opt = this.options[this.selectedIndex];
            return opt ? opt.value : this._value;
        }
        return this._value;
    }
    set value(val) {
        this._value = val;
        if (this.tagName === 'SELECT') {
            const idx = this.options.findIndex(o => o.value === String(val));
            if (idx !== -1) {
                this.selectedIndex = idx;
                this.options.forEach((o, i) => o.selected = (i === idx));
            }
        }
    }

    get text() {
        return this.textContent;
    }
    set text(val) {
        this.textContent = val;
    }

    get textContent() {
        if (this._textContent !== undefined) return this._textContent;
        return this.children.map(c => c.textContent).join('');
    }
    set textContent(val) {
        this._textContent = String(val);
        this.children = [];
    }

    get innerHTML() {
        return this._innerHTML || '';
    }
    set innerHTML(html) {
        this._innerHTML = html;
        const prevChildren = [...this.children];
        this.children = [];
        this.options = [];
        this._textContent = '';

        if (this.tagName === 'SELECT') {
            this.selectedIndex = 0;
            // Parse simple <option value="X">Y</option>
            const optionRegex = /<option\s*(?:value=["'](.*?)["'])?\s*(selected)?\s*(disabled)?[^>]*>(.*?)<\/option>/gi;
            let match;
            while ((match = optionRegex.exec(html)) !== null) {
                const opt = new DOMElement('option');
                opt.value = match[1] !== undefined ? match[1] : match[4];
                opt.textContent = match[4];
                opt.text = match[4];
                opt.selected = !!match[2];
                opt.disabled = !!match[3];
                this.appendChild(opt);
            }
        }

        MockMutationObserver.notify(this, {
            type: 'childList',
            target: this,
            addedNodes: this.children,
            removedNodes: prevChildren
        });
    }

    setAttribute(name, val) {
        this.attributes.set(name, String(val));
        if (name === 'id') this.id = String(val);
    }
    getAttribute(name) {
        return this.attributes.get(name) || null;
    }
    removeAttribute(name) {
        this.attributes.delete(name);
    }
    hasAttribute(name) {
        return this.attributes.has(name);
    }

    appendChild(child) {
        child.parentNode = this;
        this.children.push(child);
        if (this.tagName === 'SELECT' && child.tagName === 'OPTION') {
            this.options.push(child);
            if (child.selected) {
                this.selectedIndex = this.options.length - 1;
            }
        }
        MockMutationObserver.notify(this, {
            type: 'childList',
            target: this,
            addedNodes: [child],
            removedNodes: []
        });
        return child;
    }

    addEventListener(type, callback) {
        if (!this.listeners.has(type)) {
            this.listeners.set(type, []);
        }
        this.listeners.get(type).push(callback);
    }

    dispatchEvent(evt) {
        evt.target = this;
        let cur = this;
        while (cur) {
            evt.currentTarget = cur;
            const handlers = cur.listeners.get(evt.type) || [];
            for (const h of handlers) {
                h.call(cur, evt);
                if (evt._stopped) break;
            }
            if (evt._stopped || !evt.bubbles) break;
            cur = cur.parentNode;
        }
        return !evt.defaultPrevented;
    }

    querySelector(selector) {
        return this.querySelectorAll(selector)[0] || null;
    }

    querySelectorAll(selector) {
        const results = [];
        const match = (el) => {
            if (selector.startsWith('[') && selector.endsWith(']')) {
                const attr = selector.slice(1, -1);
                if (el.hasAttribute(attr)) return true;
            }
            if (selector.startsWith('.')) {
                if (el.classList.contains(selector.slice(1))) return true;
            }
            if (selector.toLowerCase() === el.tagName.toLowerCase()) return true;
            if (selector === 'button[role="combobox"]' && el.tagName === 'BUTTON' && el.getAttribute('role') === 'combobox') return true;
            if (selector === '[role="listbox"]' && el.getAttribute('role') === 'listbox') return true;
            return false;
        };

        const traverse = (node) => {
            for (const child of node.children) {
                if (match(child)) results.push(child);
                traverse(child);
            }
        };
        traverse(this);
        return results;
    }

    contains(other) {
        let cur = other;
        while (cur) {
            if (cur === this) return true;
            cur = cur.parentNode;
        }
        return false;
    }

    focus() {
        this._isFocused = true;
    }
    scrollIntoView() {}
}

class MockMutationObserver {
    static observers = [];

    constructor(callback) {
        this.callback = callback;
        MockMutationObserver.observers.push(this);
    }

    observe(target, options) {
        this.target = target;
        this.options = options;
    }

    disconnect() {
        const idx = MockMutationObserver.observers.indexOf(this);
        if (idx !== -1) MockMutationObserver.observers.splice(idx, 1);
    }

    static notify(target, record) {
        this.observers.forEach(obs => {
            if (obs.target === target || (obs.options.subtree && obs.target.contains(target))) {
                obs.callback([record]);
            }
        });
    }
}

// Set up globals
globalThis.Event = DOMEvent;
globalThis.MutationObserver = MockMutationObserver;
globalThis.requestAnimationFrame = (cb) => cb();

const mockDocument = new DOMElement('document');
mockDocument.createElement = (tag) => new DOMElement(tag);
mockDocument.addEventListener = (type, cb) => {
    if (!mockDocument.listeners.has(type)) mockDocument.listeners.set(type, []);
    mockDocument.listeners.get(type).push(cb);
};
globalThis.document = mockDocument;

// Helper to construct a custom dropdown DOM tree mimicking Blade output
function createDropdownFixture({ id, name, options = [], selected = '', placeholder = 'Pilih...', disabled = false }) {
    const wrapper = new DOMElement('div');
    wrapper.setAttribute('data-custom-dropdown', '');
    wrapper.dataset.placeholder = placeholder;

    const select = new DOMElement('select');
    select.id = id;
    select.name = name;
    select.setAttribute('data-native-select', '');
    select.disabled = disabled;
    wrapper.appendChild(select);

    options.forEach(opt => {
        const optEl = new DOMElement('option');
        optEl.value = opt.value;
        optEl.textContent = opt.label;
        optEl.text = opt.label;
        optEl.disabled = !!opt.disabled;
        if (opt.value === selected) {
            optEl.selected = true;
        }
        select.appendChild(optEl);
    });

    const trigger = new DOMElement('button');
    trigger.setAttribute('type', 'button');
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('data-dropdown-trigger', '');
    wrapper.appendChild(trigger);

    const label = new DOMElement('span');
    label.setAttribute('data-dropdown-label', '');
    trigger.appendChild(label);

    const icon = new DOMElement('svg');
    icon.setAttribute('data-dropdown-icon', '');
    trigger.appendChild(icon);

    const menu = new DOMElement('div');
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('data-dropdown-menu', '');
    menu.classList.add('hidden', 'opacity-0', 'scale-95');
    wrapper.appendChild(menu);

    mockDocument.appendChild(wrapper);

    return { wrapper, select, trigger, label, menu, icon };
}

// EMPIRICAL TESTS
let passedCount = 0;
let totalCount = 0;

function assert(condition, message) {
    totalCount++;
    if (!condition) {
        console.error(`[FAIL] ${message}`);
        throw new Error(`Assertion failed: ${message}`);
    }
    passedCount++;
    console.log(`[PASS] ${message}`);
}

console.log('=== START EMPIRICAL STRESS TESTS FOR CUSTOM DROPDOWN ===\n');

// TEST 1: Initial Setup & Form Contract
{
    console.log('--- Test 1: Initial Setup, WAI-ARIA & Dual-Layer Contract ---');
    const fixture = createDropdownFixture({
        id: 'test_dapil',
        name: 'dapil',
        placeholder: 'Semua Dapil',
        selected: 'Dapil 1',
        options: [
            { value: '', label: 'Semua Dapil' },
            { value: 'Dapil 1', label: 'Dapil 1' },
            { value: 'Dapil 2', label: 'Dapil 2' },
        ]
    });

    initCustomDropdowns(mockDocument);

    assert(fixture.trigger.getAttribute('role') === 'combobox', 'Trigger has role="combobox"');
    assert(fixture.trigger.getAttribute('aria-expanded') === 'false', 'Trigger aria-expanded="false" initially');
    assert(fixture.trigger.getAttribute('aria-controls') === fixture.menu.id, 'Trigger aria-controls points to menu id');
    assert(fixture.label.textContent === 'Dapil 1', 'Trigger label displays selected option text');
    assert(fixture.menu.children.length === 3, 'Menu generated exact 3 custom options');
    assert(fixture.menu.children[1].getAttribute('aria-selected') === 'true', 'Selected option has aria-selected="true"');
    assert(fixture.menu.children[0].getAttribute('aria-selected') === 'false', 'Unselected option has aria-selected="false"');
}

// TEST 2: Option Selection & Event Dispatching (Input & Change)
{
    console.log('\n--- Test 2: Custom Option Selection & Dual Event Dispatch (Input & Change) ---');
    const fixture = createDropdownFixture({
        id: 'test_phase',
        name: 'current_phase',
        selected: 'Draft',
        options: [
            { value: 'Draft', label: 'Fase 1: Draft' },
            { value: 'Berlangsung', label: 'Fase 2: Berlangsung' },
            { value: 'Selesai', label: 'Fase 3: Selesai' },
        ]
    });

    let inputDispatched = 0;
    let changeDispatched = 0;
    let receivedValue = null;

    fixture.select.addEventListener('input', (e) => {
        inputDispatched++;
        assert(e.bubbles === true, 'Input event must bubble');
    });

    fixture.select.addEventListener('change', (e) => {
        changeDispatched++;
        receivedValue = e.target.value;
        assert(e.bubbles === true, 'Change event must bubble');
    });

    initCustomDropdowns(mockDocument);

    // User clicks custom option 1 ('Berlangsung')
    const optBerlangsung = fixture.menu.children[1];
    optBerlangsung.dispatchEvent(new DOMEvent('click', { bubbles: true }));

    assert(fixture.select.value === 'Berlangsung', 'nativeSelect.value updated to "Berlangsung"');
    assert(fixture.select.selectedIndex === 1, 'nativeSelect.selectedIndex updated to 1');
    assert(inputDispatched === 1, 'input event dispatched exactly once');
    assert(changeDispatched === 1, 'change event dispatched exactly once');
    assert(receivedValue === 'Berlangsung', 'change event listener received updated value');
    assert(fixture.label.textContent === 'Fase 2: Berlangsung', 'Trigger label updated to selected option text');
    assert(optBerlangsung.getAttribute('aria-selected') === 'true', 'Clicked option marked aria-selected="true"');
    assert(fixture.menu.children[0].getAttribute('aria-selected') === 'false', 'Old option aria-selected flipped to "false"');
}

// TEST 3: External Script Synchronization (e.g. resetTableFilters())
{
    console.log('\n--- Test 3: External Script Sync (Form Reset) ---');
    const fixture = createDropdownFixture({
        id: 'test_filter',
        name: 'status',
        selected: 'Selesai',
        options: [
            { value: '', label: 'Semua Status' },
            { value: 'Selesai', label: 'Selesai' },
        ]
    });

    initCustomDropdowns(mockDocument);
    assert(fixture.label.textContent === 'Selesai', 'Initially label is "Selesai"');

    // External reset function executes: select.value = ''; select.dispatchEvent(new Event('change'))
    fixture.select.value = '';
    fixture.select.dispatchEvent(new DOMEvent('change', { bubbles: true }));

    assert(fixture.label.textContent === 'Semua Status', 'External change reset trigger label to "Semua Status"');
    assert(fixture.menu.children[0].getAttribute('aria-selected') === 'true', 'Reset option marked aria-selected="true"');
    assert(fixture.menu.children[1].getAttribute('aria-selected') === 'false', 'Previous option aria-selected="false"');
}

// TEST 4: Dynamic MutationObserver & Cascading Dropdown (District -> Village)
{
    console.log('\n--- Test 4: Dynamic MutationObserver & Cascading Dropdown Rebuilding ---');
    const fixture = createDropdownFixture({
        id: 'filterVillage',
        name: 'filterVillage',
        disabled: true,
        placeholder: '— Pilih Kecamatan Terlebih Dahulu —',
        options: [
            { value: '', label: '— Pilih Kecamatan Terlebih Dahulu —' }
        ]
    });

    initCustomDropdowns(mockDocument);

    assert(fixture.trigger.disabled === true, 'Initially trigger is disabled');
    assert(fixture.trigger.getAttribute('aria-disabled') === 'true', 'Initially trigger has aria-disabled="true"');
    assert(fixture.menu.children.length === 1, 'Initially only 1 placeholder option in custom listbox');

    // Emulate cascading update from AJAX/API:
    // User selects Kecamatan Cibinong -> district changes -> village options injected via innerHTML
    fixture.select.innerHTML = `
        <option value="">— Pilih Kelurahan / Desa —</option>
        <option value="101">Cibinong</option>
        <option value="102">Cirimekar</option>
        <option value="103">Ciriung</option>
        <option value="104">Pakansari</option>
    `;
    fixture.select.disabled = false;

    // Verify MutationObserver immediately rebuilt the custom listbox
    assert(fixture.menu.children.length === 5, 'MutationObserver dynamically rebuilt 5 custom options');
    assert(fixture.trigger.disabled === false, 'Trigger enabled dynamically when select.disabled became false');
    assert(fixture.trigger.hasAttribute('aria-disabled') === false, 'aria-disabled removed from trigger');
    assert(fixture.menu.children[1].textContent.includes('Cibinong'), 'Option 1 text is "Cibinong"');
    assert(fixture.menu.children[4].textContent.includes('Pakansari'), 'Option 4 text is "Pakansari"');

    // Select a newly injected option
    fixture.menu.children[4].dispatchEvent(new DOMEvent('click', { bubbles: true }));
    assert(fixture.select.value === '104', 'Selecting injected option updates nativeSelect.value to 104');
    assert(fixture.label.textContent === 'Pakansari', 'Trigger label updated to "Pakansari"');

    // Emulate resetting district:
    fixture.select.innerHTML = '<option value="">— Tidak ada desa terdaftar —</option>';
    fixture.select.disabled = true;

    assert(fixture.menu.children.length === 1, 'MutationObserver rebuilt 1 placeholder option on clear');
    assert(fixture.trigger.disabled === true, 'Trigger disabled again');
    assert(fixture.label.textContent === '— Tidak ada desa terdaftar —', 'Label updated to new placeholder');
}

// TEST 5: Keyboard Navigation (Arrows, Enter, Escape, Type-ahead)
{
    console.log('\n--- Test 5: Keyboard Navigation & ARIA Focus State ---');
    const fixture = createDropdownFixture({
        id: 'test_kbd',
        name: 'kbd_select',
        selected: 'apple',
        options: [
            { value: 'apple', label: 'Apple' },
            { value: 'banana', label: 'Banana' },
            { value: 'cherry', label: 'Cherry', disabled: true },
            { value: 'date', label: 'Date' },
        ]
    });

    initCustomDropdowns(mockDocument);

    // Press ArrowDown to open menu
    const arrowDownEvt = new DOMEvent('keydown');
    arrowDownEvt.key = 'ArrowDown';
    fixture.trigger.dispatchEvent(arrowDownEvt);

    assert(fixture.trigger.getAttribute('aria-expanded') === 'true', 'ArrowDown opens dropdown (aria-expanded="true")');
    assert(fixture.trigger.hasAttribute('aria-activedescendant'), 'aria-activedescendant set on trigger');

    // ArrowDown again: moves to Banana (index 1)
    fixture.trigger.dispatchEvent(arrowDownEvt);
    // ArrowDown again: skips Cherry (index 2 disabled) -> moves to Date (index 3)
    fixture.trigger.dispatchEvent(arrowDownEvt);

    // Press Enter to select
    const enterEvt = new DOMEvent('keydown');
    enterEvt.key = 'Enter';
    fixture.trigger.dispatchEvent(enterEvt);

    assert(fixture.select.value === 'date', 'Enter key selected "date" (skipping disabled "cherry")');
    assert(fixture.trigger.getAttribute('aria-expanded') === 'false', 'Enter key closed dropdown');
}

// TEST 6: High Volume Stress Test (500 options & 100 rapid mutations)
{
    console.log('\n--- Test 6: Stress Test (500 Options & 100 Rapid Dynamic Mutations) ---');
    const bigOptions = [];
    for (let i = 0; i < 500; i++) {
        bigOptions.push({ value: `v_${i}`, label: `Wilayah Khusus ${i}` });
    }

    const fixture = createDropdownFixture({
        id: 'stress_dropdown',
        name: 'stress_select',
        options: bigOptions,
        selected: 'v_250'
    });

    initCustomDropdowns(mockDocument);

    assert(fixture.menu.children.length === 500, 'Handled 500 options without memory or indexing failure');
    assert(fixture.label.textContent === 'Wilayah Khusus 250', 'Correctly selected option 250');

    // 100 Rapid Dynamic Mutations
    const startTime = Date.now();
    for (let m = 0; m < 100; m++) {
        const optCount = (m % 10) + 1;
        let html = '';
        for (let k = 0; k < optCount; k++) {
            html += `<option value="opt_${m}_${k}">Mutation ${m} Item ${k}</option>`;
        }
        fixture.select.innerHTML = html;
    }
    const elapsed = Date.now() - startTime;

    assert(fixture.menu.children.length === 10, `Completed 100 rapid mutations in ${elapsed}ms; final count matches`);
}

// TEST 7: Silent External Sync via 'dropdown-sync' (resetTableFilters contract)
{
    console.log('\n--- Test 7: Silent External Sync (dropdown-sync, no change event) ---');
    const fixture = createDropdownFixture({
        id: 'test_sync',
        name: 'dapil_filter',
        selected: 'Dapil 2',
        options: [
            { value: 'all', label: 'Semua Dapil' },
            { value: 'Dapil 1', label: 'Dapil 1' },
            { value: 'Dapil 2', label: 'Dapil 2' },
        ]
    });

    initCustomDropdowns(mockDocument);
    assert(fixture.label.textContent === 'Dapil 2', 'Initially label is "Dapil 2"');

    let changeDispatched = 0;
    fixture.select.addEventListener('change', () => changeDispatched++);

    // External reset (e.g. resetTableFilters) sets value and fires 'dropdown-sync'
    fixture.select.value = 'all';
    fixture.select.dispatchEvent(new DOMEvent('dropdown-sync', { bubbles: true }));

    assert(fixture.label.textContent === 'Semua Dapil', 'dropdown-sync re-syncs trigger label to "Semua Dapil"');
    assert(fixture.menu.children[0].getAttribute('aria-selected') === 'true', 'dropdown-sync marks "all" option aria-selected="true"');
    assert(fixture.menu.children[2].getAttribute('aria-selected') === 'false', 'dropdown-sync unmarks previous option');
    assert(changeDispatched === 0, 'dropdown-sync must NOT dispatch a change event (minimap resetBounds safety)');
}

console.log(`\n======================================================`);
console.log(`ALL TESTS PASSED! (${passedCount}/${totalCount} assertions)`);
console.log(`======================================================\n`);
