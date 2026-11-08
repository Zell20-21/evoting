/**
 * Accessible Custom Dropdown Component
 * WAI-ARIA 1.2 Combobox / Listbox pattern with Dual-Layer Synchronization.
 * Supports native <select> integration, dynamic MutationObserver updates,
 * smooth transitions, and prefers-reduced-motion support.
 */

let activeOpenDropdown = null;

export function initCustomDropdowns(root = document) {
    const wrappers = root.querySelectorAll('[data-custom-dropdown]');
    wrappers.forEach(wrapper => {
        if (wrapper.__dropdownInitialized) return;
        wrapper.__dropdownInitialized = true;
        setupDropdown(wrapper);
    });
}

function setupDropdown(wrapper) {
    const nativeSelect = wrapper.querySelector('[data-native-select]') || wrapper.querySelector('select');
    const trigger = wrapper.querySelector('[data-dropdown-trigger]') || wrapper.querySelector('button[role="combobox"]');
    const menu = wrapper.querySelector('[data-dropdown-menu]') || wrapper.querySelector('[role="listbox"]');
    const label = wrapper.querySelector('[data-dropdown-label]');
    const icon = wrapper.querySelector('[data-dropdown-icon]');

    if (!nativeSelect || !trigger || !menu) {
        return;
    }

    const uniqueId = nativeSelect.id || nativeSelect.name || ('dd_' + Math.random().toString(36).substring(2, 9));
    const listboxId = menu.id || `${uniqueId}_listbox`;
    menu.id = listboxId;
    trigger.setAttribute('aria-controls', listboxId);

    let isOpen = false;
    let activeIndex = -1;
    let customOptionElements = [];
    let searchString = '';
    let searchTimeout = null;

    function buildOptions() {
        menu.innerHTML = '';
        customOptionElements = [];

        const selectOptions = Array.from(nativeSelect.options);
        const selectedValue = nativeSelect.value;
        let selectedFound = false;

        selectOptions.forEach((opt, idx) => {
            const isSelected = opt.selected || (!selectedFound && opt.value === selectedValue);
            if (isSelected) selectedFound = true;

            const optItem = document.createElement('div');
            const optId = `${uniqueId}_opt_${idx}`;
            optItem.id = optId;
            optItem.setAttribute('role', 'option');
            optItem.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            optItem.dataset.value = opt.value;
            optItem.dataset.index = idx;

            if (opt.disabled) {
                optItem.setAttribute('aria-disabled', 'true');
                optItem.className = 'custom-option relative flex items-center justify-between px-3 py-2 rounded-lg text-[13.5px] font-medium text-slate-400 opacity-60 cursor-not-allowed select-none';
            } else {
                optItem.className = 'custom-option relative flex items-center justify-between px-3 py-2 rounded-lg text-[13.5px] font-medium text-slate-700 cursor-pointer select-none transition-colors duration-100 hover:bg-slate-100 hover:text-slate-900 aria-selected:bg-brand-50 aria-selected:text-brand-800 aria-selected:font-semibold';
            }

            const textSpan = document.createElement('span');
            textSpan.className = 'truncate';
            textSpan.textContent = opt.text;
            optItem.appendChild(textSpan);

            const checkSpan = document.createElement('span');
            checkSpan.className = `custom-option-check size-4 text-brand-700 ${isSelected ? 'inline-flex' : 'hidden'} items-center justify-center shrink-0`;
            checkSpan.innerHTML = '<svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>';
            optItem.appendChild(checkSpan);

            if (!opt.disabled) {
                optItem.addEventListener('click', (e) => {
                    e.stopPropagation();
                    selectByIndex(idx);
                });
            }

            menu.appendChild(optItem);
            customOptionElements.push(optItem);
        });

        // Sync Trigger State
        syncTriggerState();
    }

    function syncTriggerState() {
        const selectedOpt = nativeSelect.options[nativeSelect.selectedIndex];
        const selectedText = selectedOpt ? selectedOpt.text : (wrapper.dataset.placeholder || 'Pilih...');

        if (label) {
            label.textContent = selectedText;
            const isPlaceholder = !selectedOpt || selectedOpt.value === '';
            label.dataset.isPlaceholder = isPlaceholder ? 'true' : 'false';
        }

        // Sync disabled state
        trigger.disabled = nativeSelect.disabled;
        if (nativeSelect.disabled) {
            trigger.setAttribute('aria-disabled', 'true');
            trigger.classList.add('cursor-not-allowed', 'opacity-60', 'bg-slate-50');
        } else {
            trigger.removeAttribute('aria-disabled');
            trigger.classList.remove('cursor-not-allowed', 'opacity-60', 'bg-slate-50');
        }

        // Sync options aria-selected
        customOptionElements.forEach((el, idx) => {
            const isSelected = idx === nativeSelect.selectedIndex;
            el.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            const check = el.querySelector('.custom-option-check');
            if (check) {
                if (isSelected) {
                    check.classList.remove('hidden');
                    check.classList.add('inline-flex');
                } else {
                    check.classList.remove('inline-flex');
                    check.classList.add('hidden');
                }
            }
        });
    }

    function open() {
        if (trigger.disabled || nativeSelect.disabled) return;
        if (isOpen) return;

        // Close any currently active dropdown
        if (activeOpenDropdown && activeOpenDropdown !== close) {
            activeOpenDropdown(false);
        }

        isOpen = true;
        activeOpenDropdown = close;
        trigger.setAttribute('aria-expanded', 'true');
        menu.classList.remove('hidden');

        // Animation transition
        requestAnimationFrame(() => {
            menu.classList.remove('opacity-0', 'scale-95');
            menu.classList.add('opacity-100', 'scale-100');
            if (icon) icon.classList.add('rotate-180');
        });

        const selectedIndex = nativeSelect.selectedIndex >= 0 ? nativeSelect.selectedIndex : 0;
        highlight(selectedIndex);
    }

    function close(returnFocus = true) {
        if (!isOpen) return;
        isOpen = false;
        if (activeOpenDropdown === close) {
            activeOpenDropdown = null;
        }

        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');

        menu.classList.remove('opacity-100', 'scale-100');
        menu.classList.add('opacity-0', 'scale-95');
        if (icon) icon.classList.remove('rotate-180');

        setTimeout(() => {
            if (!isOpen) {
                menu.classList.add('hidden');
            }
        }, 150);

        if (returnFocus) {
            trigger.focus();
        }
    }

    function highlight(index) {
        if (!customOptionElements.length) return;
        const validIndex = Math.max(0, Math.min(index, customOptionElements.length - 1));
        activeIndex = validIndex;

        customOptionElements.forEach((el, idx) => {
            if (idx === validIndex) {
                el.classList.add('bg-slate-100', 'text-slate-900');
                trigger.setAttribute('aria-activedescendant', el.id);
                el.scrollIntoView({ block: 'nearest' });
            } else {
                el.classList.remove('bg-slate-100', 'text-slate-900');
            }
        });
    }

    function selectByIndex(index) {
        if (index < 0 || index >= nativeSelect.options.length) return;
        const opt = nativeSelect.options[index];
        if (opt.disabled) return;

        nativeSelect.selectedIndex = index;
        nativeSelect.value = opt.value;

        syncTriggerState();

        // Dispatch synthetic change and input events with bubbling
        nativeSelect.dispatchEvent(new Event('input', { bubbles: true }));
        nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));

        close(true);
    }

    // Trigger Click
    trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        isOpen ? close(true) : open();
    });

    // Keyboard Navigation
    trigger.addEventListener('keydown', (e) => {
        if (trigger.disabled || nativeSelect.disabled) return;

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) {
                open();
            } else {
                const dir = e.key === 'ArrowDown' ? 1 : -1;
                let next = activeIndex + dir;
                if (next >= customOptionElements.length) next = 0;
                if (next < 0) next = customOptionElements.length - 1;

                // Skip disabled options
                while (next >= 0 && next < customOptionElements.length && nativeSelect.options[next]?.disabled) {
                    next += dir;
                    if (next >= customOptionElements.length) next = 0;
                    if (next < 0) next = customOptionElements.length - 1;
                    if (next === activeIndex) break;
                }

                highlight(next);
            }
        } else if (e.key === 'Home') {
            if (isOpen) {
                e.preventDefault();
                highlight(0);
            }
        } else if (e.key === 'End') {
            if (isOpen) {
                e.preventDefault();
                highlight(customOptionElements.length - 1);
            }
        } else if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            if (!isOpen) {
                open();
            } else if (activeIndex >= 0 && activeIndex < customOptionElements.length) {
                selectByIndex(activeIndex);
            }
        } else if (e.key === 'Escape') {
            if (isOpen) {
                e.preventDefault();
                close(true);
            }
        } else if (e.key === 'Tab') {
            if (isOpen) {
                close(false);
            }
        } else if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            // Type-ahead search
            clearTimeout(searchTimeout);
            searchString += e.key.toLowerCase();
            searchTimeout = setTimeout(() => { searchString = ''; }, 600);

            const matchIndex = Array.from(nativeSelect.options).findIndex(opt =>
                !opt.disabled && opt.text.trim().toLowerCase().startsWith(searchString)
            );

            if (matchIndex !== -1) {
                if (!isOpen) open();
                highlight(matchIndex);
            }
        }
    });

    // Native Select Change Listener (external script updates e.g. resetTableFilters)
    nativeSelect.addEventListener('change', () => {
        syncTriggerState();
    });

    // Silent sync listener for external scripts that must not fire 'change'
    // (change on filter selects would re-trigger minimap resetBounds/focus)
    nativeSelect.addEventListener('dropdown-sync', () => {
        syncTriggerState();
    });

    // MutationObserver to watch option additions/removals and disabled toggles
    const observer = new MutationObserver((mutations) => {
        let optionsChanged = false;
        let disabledChanged = false;

        mutations.forEach(mutation => {
            if (mutation.type === 'childList') {
                optionsChanged = true;
            } else if (mutation.type === 'attributes' && mutation.attributeName === 'disabled') {
                disabledChanged = true;
            }
        });

        if (optionsChanged) {
            buildOptions();
        } else if (disabledChanged) {
            syncTriggerState();
        }
    });

    observer.observe(nativeSelect, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['disabled', 'selected'],
    });

    // Initial build
    buildOptions();

    // Outside click handler
    document.addEventListener('click', (e) => {
        if (isOpen && !wrapper.contains(e.target)) {
            close(false);
        }
    });
}

// Global initialization
if (typeof window !== 'undefined') {
    window.initCustomDropdowns = initCustomDropdowns;
}
