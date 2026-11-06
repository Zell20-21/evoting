// challenger_dropdown_stress.js
// Empirical test harness for dropdown.js state machine, keyboard navigation, and ARIA attributes

import { initCustomDropdowns } from './resources/js/components/dropdown.js';

// Minimal DOM implementation for headless Node testing of dropdown.js
class FakeClassList {
    constructor(classes = []) {
        this.classes = new Set(classes);
    }
    add(...cls) { cls.forEach(c => this.classes.add(c)); }
    remove(...cls) { cls.forEach(c => this.classes.delete(c)); }
    contains(c) { return this.classes.has(c); }
    get value() { return Array.from(this.classes).join(' '); }
    toString() { return this.value; }
}

class FakeNode {
    constructor(tagName = 'div') {
        this.tagName = tagName.toUpperCase();
        this.children = [];
        this.parentNode = null;
        this.attributes = new Map();
        this.classList = new FakeClassList();
        this.listeners = new Map();
        this.dataset = {};
        this.id = '';
        this.textContent = '';
        this.disabled = false;
        this.value = '';
        this.selectedIndex = 0;
        this.options = [];
        this.isFocused = false;
    }

    setAttribute(k, v) { this.attributes.set(k, String(v)); }
    getAttribute(k) { return this.attributes.has(k) ? this.attributes.get(k) : null; }
    removeAttribute(k) { this.attributes.delete(k); }
    hasAttribute(k) { return this.attributes.has(k); }

    appendChild(child) {
        child.parentNode = this;
        this.children.push(child);
        return child;
    }

    removeChild(child) {
        const idx = this.children.indexOf(child);
        if (idx !== -1) {
            this.children.splice(idx, 1);
            child.parentNode = null;
        }
    }

    set innerHTML(val) {
        this.children = [];
    }

    addEventListener(event, fn) {
        if (!this.listeners.has(event)) this.listeners.set(event, []);
        this.listeners.get(event).push(fn);
    }

    dispatchEvent(event) {
        event.target = this;
        event.currentTarget = this;
        const list = this.listeners.get(event.type) || [];
        for (const fn of list) {
            fn(event);
            if (event._stopImmediate) break;
        }
        if (event.bubbles && !event._stopped && this.parentNode) {
            this.parentNode.dispatchEvent(event);
        }
        return !event.defaultPrevented;
    }

    contains(node) {
        if (!node) return false;
        if (node === this) return true;
        for (const c of this.children) {
            if (c.contains(node)) return true;
        }
        return false;
    }

    focus() {
        this.isFocused = true;
    }

    scrollIntoView() {}

    querySelector(selector) {
        const all = this.querySelectorAll(selector);
        return all.length ? all[0] : null;
    }

    querySelectorAll(selector) {
        const results = [];
        const check = (node) => {
            let match = false;
            if (selector.startsWith('[data-') && selector.endsWith(']')) {
                const attr = selector.slice(1, -1);
                if (node.hasAttribute(attr)) match = true;
            } else if (selector.startsWith('.')) {
                if (node.classList.contains(selector.slice(1))) match = true;
            } else if (selector === 'select') {
                if (node.tagName === 'SELECT') match = true;
            } else if (selector === 'button[role="combobox"]') {
                if (node.tagName === 'BUTTON' && node.getAttribute('role') === 'combobox') match = true;
            } else if (selector === '[role="listbox"]') {
                if (node.getAttribute('role') === 'listbox') match = true;
            }
            if (match) results.push(node);
            for (const child of node.children) check(child);
        };
        for (const child of this.children) check(child);
        return results;
    }
}

class FakeEvent {
    constructor(type, options = {}) {
        this.type = type;
        this.bubbles = !!options.bubbles;
        this.defaultPrevented = false;
        this._stopImmediate = false;
        this._stopped = false;
    }
    preventDefault() { this.defaultPrevented = true; }
    stopPropagation() { this._stopped = true; }
    stopImmediatePropagation() { this._stopImmediate = true; this._stopped = true; }
}

class FakeKeyboardEvent extends FakeEvent {
    constructor(key, options = {}) {
        super('keydown', { bubbles: true });
        this.key = key;
        this.ctrlKey = !!options.ctrlKey;
        this.altKey = !!options.altKey;
        this.metaKey = !!options.metaKey;
    }
}

class FakeMutationObserver {
    constructor(callback) { this.callback = callback; }
    observe() {}
    disconnect() {}
}

// Setup fake globals
global.document = new FakeNode('DOCUMENT');
global.document.createElement = (tag) => new FakeNode(tag);
global.Event = FakeEvent;
global.KeyboardEvent = FakeKeyboardEvent;
global.MutationObserver = FakeMutationObserver;
global.requestAnimationFrame = (cb) => cb();

function createDropdownFixture({ id = 'test_select', options = [], disabled = false }) {
    const wrapper = new FakeNode('div');
    wrapper.setAttribute('data-custom-dropdown', '');
    wrapper.setAttribute('data-placeholder', 'Pilih...');

    const select = new FakeNode('select');
    select.id = id;
    select.name = id;
    select.disabled = disabled;
    select.setAttribute('data-native-select', '');

    options.forEach((optData, idx) => {
        const opt = new FakeNode('option');
        opt.value = optData.value;
        opt.text = optData.text || '';
        opt.textContent = optData.text || '';
        opt.disabled = !!optData.disabled;
        if (optData.selected) {
            select.selectedIndex = idx;
            select.value = optData.value;
        }
        select.options.push(opt);
        select.appendChild(opt);
    });

    const trigger = new FakeNode('button');
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('data-dropdown-trigger', '');

    const label = new FakeNode('span');
    label.setAttribute('data-dropdown-label', '');
    label.textContent = 'Pilih...';
    trigger.appendChild(label);

    const icon = new FakeNode('svg');
    icon.setAttribute('data-dropdown-icon', '');
    trigger.appendChild(icon);

    const menu = new FakeNode('div');
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('data-dropdown-menu', '');
    menu.classList.add('hidden', 'opacity-0', 'scale-95');

    wrapper.appendChild(select);
    wrapper.appendChild(trigger);
    wrapper.appendChild(menu);

    global.document.appendChild(wrapper);

    initCustomDropdowns(global.document);

    return { wrapper, select, trigger, menu, label, icon };
}

// RUN TESTS
console.log('=== RUNNING EMPIRICAL DROPDOWN JS STRESS HARNESS ===');
let passed = 0;
let failed = 0;

function assert(condition, desc) {
    if (condition) {
        console.log(`  [PASS] ${desc}`);
        passed++;
    } else {
        console.error(`  [FAIL] ${desc}`);
        failed++;
    }
}

// TEST 1: Initial state & ARIA wiring
{
    console.log('\nTest Suite 1: Initial State & ARIA Wiring');
    const { select, trigger, menu } = createDropdownFixture({
        id: 'district',
        options: [
            { value: '', text: 'Pilih Kecamatan...', selected: true },
            { value: 'cibinong', text: 'Cibinong' },
            { value: 'sukaraja', text: 'Sukaraja' },
        ]
    });

    assert(trigger.getAttribute('role') === 'combobox', 'Trigger has role="combobox"');
    assert(trigger.getAttribute('aria-haspopup') === 'listbox', 'Trigger has aria-haspopup="listbox"');
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Trigger has aria-expanded="false" initially');
    assert(trigger.getAttribute('aria-controls') === menu.id, 'Trigger aria-controls matches menu id');
    assert(menu.getAttribute('role') === 'listbox', 'Menu has role="listbox"');
    assert(menu.children.length === 3, 'Menu generated 3 options');
    assert(menu.children[0].getAttribute('role') === 'option', 'Menu items have role="option"');
    assert(menu.children[0].getAttribute('aria-selected') === 'true', 'Selected item has aria-selected="true"');
    assert(menu.children[1].getAttribute('aria-selected') === 'false', 'Unselected item has aria-selected="false"');
}

// TEST 2: Trigger Click & Open/Close State Transitions
{
    console.log('\nTest Suite 2: Trigger Click & Open/Close State Transitions');
    const { trigger, menu } = createDropdownFixture({
        id: 'fase',
        options: [
            { value: 'draft', text: '01 Draft', selected: true },
            { value: 'active', text: '02 Berlangsung' },
        ]
    });

    // 1. Click to open
    trigger.dispatchEvent(new FakeEvent('click', { bubbles: true }));
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Click opens: aria-expanded is "true"');
    assert(!menu.classList.contains('hidden'), 'Click opens: menu "hidden" class removed');
    assert(menu.classList.contains('opacity-100'), 'Click opens: menu "opacity-100" class added');
    assert(trigger.getAttribute('aria-activedescendant') !== null, 'Open sets aria-activedescendant');

    // 2. Click again to close
    trigger.dispatchEvent(new FakeEvent('click', { bubbles: true }));
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Click closes: aria-expanded is "false"');
    assert(trigger.getAttribute('aria-activedescendant') === null, 'Close clears aria-activedescendant');
    assert(trigger.isFocused === true, 'Closing restores focus to trigger');
}

// TEST 3: Keyboard Navigation - Enter and Space Toggle
{
    console.log('\nTest Suite 3: Enter & Space Key Toggling');
    const { trigger, menu } = createDropdownFixture({
        id: 'status',
        options: [
            { value: 'aktif', text: 'Aktif', selected: true },
            { value: 'nonaktif', text: 'Non-Aktif' },
        ]
    });

    // Press Space on closed trigger -> Opens
    trigger.dispatchEvent(new FakeKeyboardEvent(' '));
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Space opens dropdown when closed');

    // Press Space again -> selects current item & closes
    trigger.dispatchEvent(new FakeKeyboardEvent(' '));
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Space on open dropdown selects and closes');
    assert(trigger.isFocused === true, 'Trigger receives focus back after space selection');

    // Press Enter on closed trigger -> Opens
    trigger.dispatchEvent(new FakeKeyboardEvent('Enter'));
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Enter opens dropdown when closed');

    // Press Enter again -> selects & closes
    trigger.dispatchEvent(new FakeKeyboardEvent('Enter'));
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Enter on open dropdown selects and closes');
}

// TEST 4: Arrow Navigation & Skipping Disabled Options
{
    console.log('\nTest Suite 4: ArrowDown/ArrowUp and Disabled Skipping');
    const { select, trigger, menu } = createDropdownFixture({
        id: 'kandidat',
        options: [
            { value: 'opt0', text: 'Option 0', selected: true },
            { value: 'opt1', text: 'Option 1 (Disabled)', disabled: true },
            { value: 'opt2', text: 'Option 2 (Disabled)', disabled: true },
            { value: 'opt3', text: 'Option 3' },
        ]
    });

    // Open dropdown
    trigger.dispatchEvent(new FakeKeyboardEvent('Enter'));
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Dropdown opened');
    assert(trigger.getAttribute('aria-activedescendant') === menu.children[0].id, 'Active item is option 0');

    // ArrowDown should skip disabled opt1 and opt2, landing directly on opt3!
    trigger.dispatchEvent(new FakeKeyboardEvent('ArrowDown'));
    assert(trigger.getAttribute('aria-activedescendant') === menu.children[3].id, 'ArrowDown skipped disabled options 1 and 2, landed on opt3');

    // ArrowDown again should wrap to option 0
    trigger.dispatchEvent(new FakeKeyboardEvent('ArrowDown'));
    assert(trigger.getAttribute('aria-activedescendant') === menu.children[0].id, 'ArrowDown wrapped around to option 0');

    // ArrowUp from 0 should wrap backwards, skip opt2 and opt1, and land on opt3!
    trigger.dispatchEvent(new FakeKeyboardEvent('ArrowUp'));
    assert(trigger.getAttribute('aria-activedescendant') === menu.children[3].id, 'ArrowUp wrapped backwards and skipped disabled options, landed on opt3');

    // Select opt3 with Enter
    let changeFired = false;
    let inputFired = false;
    select.addEventListener('change', () => { changeFired = true; });
    select.addEventListener('input', () => { inputFired = true; });

    trigger.dispatchEvent(new FakeKeyboardEvent('Enter'));
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Enter closed dropdown after selection');
    assert(select.value === 'opt3', 'Native select value updated to "opt3"');
    assert(select.selectedIndex === 3, 'Native select selectedIndex updated to 3');
    assert(menu.children[3].getAttribute('aria-selected') === 'true', 'Option 3 has aria-selected="true"');
    assert(menu.children[0].getAttribute('aria-selected') === 'false', 'Option 0 has aria-selected="false"');
    assert(changeFired === true, 'Bubbling "change" event dispatched on native select');
    assert(inputFired === true, 'Bubbling "input" event dispatched on native select');
}

// TEST 5: Escape Key Closes Popover and Restores Focus
{
    console.log('\nTest Suite 5: Escape Key & Focus Restoration');
    const { trigger, menu } = createDropdownFixture({
        id: 'escape_test',
        options: [
            { value: '1', text: 'Satu' },
            { value: '2', text: 'Dua' },
        ]
    });

    trigger.isFocused = false;
    trigger.dispatchEvent(new FakeKeyboardEvent('ArrowDown')); // opens
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Dropdown opened with ArrowDown');

    const escapeEv = new FakeKeyboardEvent('Escape');
    trigger.dispatchEvent(escapeEv);
    assert(escapeEv.defaultPrevented === true, 'Escape prevented default');
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Escape closed popover');
    assert(trigger.isFocused === true, 'Escape restored focus to trigger button');
}

// TEST 6: Tab Key Closes Popover Without Claiming Focus
{
    console.log('\nTest Suite 6: Tab Key Behavior');
    const { trigger } = createDropdownFixture({
        id: 'tab_test',
        options: [{ value: 'a', text: 'A' }, { value: 'b', text: 'B' }]
    });

    trigger.dispatchEvent(new FakeKeyboardEvent('Enter')); // opens
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Opened');

    trigger.isFocused = false;
    const tabEv = new FakeKeyboardEvent('Tab');
    trigger.dispatchEvent(tabEv);
    assert(tabEv.defaultPrevented === false, 'Tab event default is NOT prevented (allows focus to advance naturally)');
    assert(trigger.getAttribute('aria-expanded') === 'false', 'Tab closed popover');
    assert(trigger.isFocused === false, 'Tab did not force focus back to trigger button');
}

// TEST 7: Outside Click Dismissal
{
    console.log('\nTest Suite 7: Outside Click Dismissal');
    const { wrapper, trigger } = createDropdownFixture({
        id: 'click_outside_test',
        options: [{ value: 'x', text: 'X' }]
    });

    trigger.dispatchEvent(new FakeEvent('click', { bubbles: true }));
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Opened via click');

    // Click outside wrapper
    const outsideNode = new FakeNode('div');
    global.document.appendChild(outsideNode);

    const outsideClick = new FakeEvent('click', { bubbles: true });
    outsideClick.target = outsideNode;
    global.document.dispatchEvent(outsideClick);

    assert(trigger.getAttribute('aria-expanded') === 'false', 'Outside click smoothly closed dropdown');
}

// TEST 8: Stress Case: All Options Disabled
{
    console.log('\nTest Suite 8: Adversarial Edge Case - All Options Disabled');
    const { trigger, menu } = createDropdownFixture({
        id: 'all_disabled',
        options: [
            { value: 'd1', text: 'Disabled 1', disabled: true, selected: true },
            { value: 'd2', text: 'Disabled 2', disabled: true },
        ]
    });

    trigger.dispatchEvent(new FakeKeyboardEvent('Enter')); // opens
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Opened even if options disabled');

    // Press ArrowDown when all options disabled - MUST NOT freeze in infinite loop!
    const startTime = Date.now();
    trigger.dispatchEvent(new FakeKeyboardEvent('ArrowDown'));
    const elapsed = Date.now() - startTime;
    assert(elapsed < 100, `ArrowDown did not hang in infinite loop (took ${elapsed}ms)`);
}

// TEST 9: Typeahead Searching
{
    console.log('\nTest Suite 9: Typeahead Character Navigation');
    const { trigger, menu } = createDropdownFixture({
        id: 'typeahead_test',
        options: [
            { value: 'bogor', text: 'Bogor Barat' },
            { value: 'cibinong', text: 'Cibinong' },
            { value: 'sukaraja', text: 'Sukaraja' },
        ]
    });

    // Press 'c' should find and highlight Cibinong
    trigger.dispatchEvent(new FakeKeyboardEvent('c'));
    assert(trigger.getAttribute('aria-expanded') === 'true', 'Typing "c" opened dropdown');
    assert(trigger.getAttribute('aria-activedescendant') === menu.children[1].id, 'Typing "c" highlighted Cibinong');
}

console.log(`\n=== STRESS HARNESS SUMMARY ===`);
console.log(`Total Passed: ${passed}`);
console.log(`Total Failed: ${failed}`);

if (failed > 0) {
    process.exit(1);
} else {
    process.exit(0);
}
