/**
 * ==============================================================================
 * Regional Data Table Interactive Engine (F7 - #sebaran)
 * Target File: resources/js/components/table-filter.js
 * 
 * Provides:
 * - Live case-insensitive search by Kecamatan name
 * - Multi-criteria filter matching: Search text + Dapil filter + Kecamatan select
 * - Dynamic row counter and zero-match state rendering
 * - Bi-directional synchronization with Leaflet minimap (F8)
 * - Accessible keyboard navigation (Enter/Space on rows)
 * - Multi-column sorting (numeric & alphabetic, ascending/descending)
 * ==============================================================================
 */

(function () {
    'use strict';

    // State Variables
    const PAGE_SIZE = 10;
    let currentPage = 1;
    let lastMatchingRows = [];
    let currentSortColumn = null;
    let currentSortAscending = true;

    /**
     * Updates the pagination controls and page range text.
     * @param {number} totalMatching
     */
    function updatePaginationUi(totalMatching) {
        const currentEl = document.getElementById('tableCurrentPage');
        const totalEl = document.getElementById('tableTotalPages');
        const rangeEl = document.getElementById('tablePageRange');
        const prevBtn = document.getElementById('tablePrevPage');
        const nextBtn = document.getElementById('tableNextPage');
        const totalPages = Math.max(1, Math.ceil(totalMatching / PAGE_SIZE));

        if (currentEl) currentEl.textContent = currentPage;
        if (totalEl) totalEl.textContent = totalPages;

        const start = totalMatching === 0 ? 0 : (currentPage - 1) * PAGE_SIZE + 1;
        const end = Math.min(currentPage * PAGE_SIZE, totalMatching);
        if (rangeEl) rangeEl.textContent = totalMatching === 0 ? '0' : start + '-' + end;

        document.querySelectorAll('#tablePageButtons [data-page]').forEach(btn => {
            const page = parseInt(btn.getAttribute('data-page'), 10);
            const isActive = page === currentPage;

            btn.classList.toggle('hidden', page > totalPages);
            btn.classList.toggle('bg-primary-container', isActive);
            btn.classList.toggle('text-on-primary', isActive);
            btn.classList.toggle('bg-surface-container-lowest', !isActive);
            btn.classList.toggle('text-on-surface-variant', !isActive);
            btn.classList.toggle('border', !isActive);
            btn.classList.toggle('border-outline-variant', !isActive);

            if (isActive) {
                btn.setAttribute('aria-current', 'page');
            } else {
                btn.removeAttribute('aria-current');
            }
        });

        if (prevBtn) {
            prevBtn.disabled = currentPage <= 1;
        }
        if (nextBtn) {
            nextBtn.disabled = currentPage >= totalPages;
        }
    }

    /**
     * Moves the table to a specific page without resetting filters.
     * @param {number} page
     */
    window.goToTablePage = function (page) {
        const totalPages = Math.max(1, Math.ceil(lastMatchingRows.length / PAGE_SIZE));
        const target = parseInt(page, 10) || 1;
        currentPage = Math.min(Math.max(target, 1), totalPages);
        window.applyTableFilters(false);

        const wrapper = document.getElementById('regional-table-wrapper');
        if (wrapper && typeof wrapper.scrollIntoView === 'function') {
            wrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    /**
     * Navigates to the page containing a specific row.
     * @param {HTMLElement} row
     * @returns {boolean} true when the row is part of the current filtered set
     */
    function goToRowPage(row) {
        const index = lastMatchingRows.indexOf(row);
        if (index < 0) {
            return false;
        }

        const page = Math.floor(index / PAGE_SIZE) + 1;
        if (page !== currentPage) {
            currentPage = page;
            window.applyTableFilters(false);
        }

        return true;
    }

    /**
     * Executes multi-criteria filtering across all data rows in #tabelRekapitulasi.
     * @param {boolean} resetPage
     */
    window.applyTableFilters = function (resetPage = true) {
        const searchInput = document.getElementById('searchKecamatan');
        const dapilSelect = document.getElementById('dapilFilter');
        const kecSelect = document.getElementById('kecamatanFilter');
        const clearBtn = document.getElementById('btnClearSearch');
        const resetBtn = document.getElementById('btnResetTableFilter');
        const countSpan = document.getElementById('visibleKecamatanCount');
        const filterBadge = document.getElementById('activeFilterBadge');
        const noMatchRow = document.getElementById('noMatchRow');

        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        // <x-dropdown-select placeholder> prepends <option value=""> so the native
        // select loads as "" on first paint; treat it as "all" (minimap.js does the
        // same via !val) or the table renders zero matches on initial load.
        const selectedDapil = dapilSelect ? (dapilSelect.value || 'all') : 'all';
        const selectedKec = kecSelect ? (kecSelect.value || 'all') : 'all';

        // Toggle clear search button
        if (clearBtn) {
            if (query.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
        }

        // Determine if any filter is active
        const hasActiveFilter = query !== '' || selectedDapil !== 'all' || selectedKec !== 'all';
        if (resetBtn) {
            if (hasActiveFilter) {
                resetBtn.classList.remove('hidden');
            } else {
                resetBtn.classList.add('hidden');
            }
        }
        if (filterBadge) {
            if (hasActiveFilter) {
                filterBadge.classList.remove('hidden');
            } else {
                filterBadge.classList.add('hidden');
            }
        }

        const rows = document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row');
        const matchingRows = [];

        rows.forEach(row => {
            const nama = (row.dataset.nama || '').toLowerCase();
            const dapil = row.dataset.dapil || '';

            // 1. Check Search Query
            const matchesSearch = query === '' || nama.includes(query);

            // 2. Check Dapil Filter
            const matchesDapil = selectedDapil === 'all' || dapil === selectedDapil;

            // 3. Check Kecamatan Dropdown Filter
            const matchesKec = selectedKec === 'all' || nama === selectedKec.toLowerCase();

            if (matchesSearch && matchesDapil && matchesKec) {
                matchingRows.push(row);
            }
        });

        if (resetPage) {
            currentPage = 1;
        }

        const totalPages = Math.max(1, Math.ceil(matchingRows.length / PAGE_SIZE));
        currentPage = Math.min(Math.max(currentPage, 1), totalPages);
        lastMatchingRows = matchingRows;

        const startIndex = (currentPage - 1) * PAGE_SIZE;
        const pageRows = matchingRows.slice(startIndex, startIndex + PAGE_SIZE);

        rows.forEach(row => {
            row.style.display = pageRows.includes(row) ? '' : 'none';
        });

        // Update Visible Count Indicator
        if (countSpan) {
            countSpan.textContent = matchingRows.length;
        }

        updatePaginationUi(matchingRows.length);

        // Toggle Empty Match Feedback Row
        if (noMatchRow) {
            if (matchingRows.length === 0 && rows.length > 0) {
                noMatchRow.classList.remove('hidden');
            } else {
                noMatchRow.classList.add('hidden');
            }
        }
    };

    /**
     * Backward-compatible global function matching Stitch specification:
     * onkeyup="window.filterTableKecamatan(this.value)"
     * @param {string} query
     */
    window.filterTableKecamatan = function (query) {
        const searchInput = document.getElementById('searchKecamatan');
        if (searchInput && searchInput.value !== query) {
            searchInput.value = query;
        }
        window.applyTableFilters();
    };

    /**
     * Resets all search and filter dropdowns to their initial state.
     * @param {Object} [options={ resetMap: true }] Options for resetting table filters
     * @param {boolean} [options.resetMap=true] Whether to reset minimap bounds & highlight
     */
    window.resetTableFilters = function (options = { resetMap: true }) {
        const searchInput = document.getElementById('searchKecamatan');
        const dapilSelect = document.getElementById('dapilFilter');
        const kecSelect = document.getElementById('kecamatanFilter');

        if (searchInput) searchInput.value = '';
        if (dapilSelect) dapilSelect.value = 'all';
        if (kecSelect) kecSelect.value = 'all';

        // Sync custom dropdown trigger labels without dispatching 'change':
        // a change event on #kecamatanFilter would trigger BogorMinimap.resetBounds()
        // even on resetMap: false paths (minimap-marker-clicked recovery).
        [dapilSelect, kecSelect].forEach(select => {
            if (select) {
                select.dispatchEvent(new CustomEvent('dropdown-sync', { bubbles: true }));
            }
        });

        window.applyTableFilters();

        if (options.resetMap !== false && window.BogorMinimap && typeof window.BogorMinimap.resetBounds === 'function') {
            window.BogorMinimap.resetBounds();
        }
    };

    /**
     * Selects and highlights a specific kecamatan row, dispatching sync event to the minimap.
     * @param {HTMLElement|string} targetRowOrName
     */
    window.selectKecamatanRow = function (targetRowOrName) {
        let row = null;
        if (typeof targetRowOrName === 'string') {
            const cleanName = targetRowOrName.trim().toLowerCase();
            const rows = document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row');
            for (let r of rows) {
                if ((r.dataset.nama || '').toLowerCase() === cleanName) {
                    row = r;
                    break;
                }
            }
        } else if (targetRowOrName instanceof HTMLElement) {
            row = targetRowOrName;
        }

        if (!row) return;

        goToRowPage(row);

        // 1. Remove highlight from all rows
        document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row').forEach(r => {
            r.classList.remove('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');
        });

        // 2. Add visual highlight to selected row
        row.classList.add('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');

        // 3. Extract metadata
        const nama = row.dataset.nama;
        const dapil = row.dataset.dapil;
        const lat = parseFloat(row.dataset.lat);
        const lng = parseFloat(row.dataset.lng);
        const tps = parseInt(row.dataset.tps, 10);
        const suara = parseInt(row.dataset.suara, 10);
        const persen = parseFloat(row.dataset.persen);
        const status = row.dataset.status;

        // 4. Dispatch standard DOM event for Leaflet Minimap integration (F8)
        window.dispatchEvent(new CustomEvent('kecamatan-selected', {
            detail: {
                nama: nama,
                dapil: dapil,
                lat: lat,
                lng: lng,
                tps: tps,
                suara: suara,
                persentase: persen,
                status: status,
                source: 'table-row-click'
            }
        }));

        // 5. Direct invocation if minimap global handler exists
        if (window.BogorMinimap && typeof window.BogorMinimap.focusKecamatan === 'function') {
            window.BogorMinimap.focusKecamatan(nama);
        } else if (typeof window.focusKecamatanMarker === 'function') {
            window.focusKecamatanMarker(nama, lat, lng);
        }
    };

    /**
     * Explicit "Sorot di Tabel" action from the minimap panel.
     * Navigates to the row's page, resets filters only when needed,
     * highlights the row, and scrolls the page to the table.
     * Never dispatches 'kecamatan-selected' (no map focus loop).
     * @param {string} nama
     */
    window.focusTableRow = function (nama) {
        const cleanName = (nama || '').trim().toLowerCase();
        const rows = document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row');
        let row = null;

        rows.forEach((r) => {
            if ((r.dataset.nama || '').toLowerCase() === cleanName) {
                row = r;
            }
        });

        if (!row) {
            return;
        }

        if (!goToRowPage(row)) {
            window.resetTableFilters({ resetMap: false });
            goToRowPage(row);
        }

        rows.forEach((r) => {
            r.classList.remove(
                'bg-primary-fixed/30',
                'bg-primary-fixed/40',
                'ring-2',
                'ring-primary-container',
                'font-semibold',
                'shadow-sm'
            );
        });

        row.classList.add('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    /**
     * Interactive table column sorter.
     * @param {string} colKey
     */
    window.sortTableByColumn = function (colKey) {
        const tbody = document.querySelector('#tabelRekapitulasi tbody');
        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('tr.data-row'));
        if (rows.length === 0) return;

        // Toggle sort direction
        if (currentSortColumn === colKey) {
            currentSortAscending = !currentSortAscending;
        } else {
            currentSortColumn = colKey;
            // Default numeric columns (persentase, suara, dpt, tps) to descending first
            currentSortAscending = !['persentase', 'suara', 'dpt', 'tps'].includes(colKey);
        }

        // Sort comparator
        rows.sort((a, b) => {
            let valA, valB;

            switch (colKey) {
                case 'no':
                    valA = parseInt(a.dataset.index, 10) || 0;
                    valB = parseInt(b.dataset.index, 10) || 0;
                    return currentSortAscending ? valA - valB : valB - valA;

                case 'nama':
                    valA = (a.dataset.nama || '').toLowerCase();
                    valB = (b.dataset.nama || '').toLowerCase();
                    return currentSortAscending ? valA.localeCompare(valB) : valB.localeCompare(valA);

                case 'dapil':
                    valA = (a.dataset.dapil || '').toLowerCase();
                    valB = (b.dataset.dapil || '').toLowerCase();
                    return currentSortAscending ? valA.localeCompare(valB) : valB.localeCompare(valA);

                case 'dpt':
                    valA = parseInt(a.dataset.dpt, 10) || 0;
                    valB = parseInt(b.dataset.dpt, 10) || 0;
                    return currentSortAscending ? valA - valB : valB - valA;

                case 'tps':
                    valA = parseInt(a.dataset.tps, 10) || 0;
                    valB = parseInt(b.dataset.tps, 10) || 0;
                    return currentSortAscending ? valA - valB : valB - valA;

                case 'suara':
                    valA = parseInt(a.dataset.suara, 10) || 0;
                    valB = parseInt(b.dataset.suara, 10) || 0;
                    return currentSortAscending ? valA - valB : valB - valA;

                case 'persentase':
                    valA = parseFloat(a.dataset.persen) || 0.0;
                    valB = parseFloat(b.dataset.persen) || 0.0;
                    return currentSortAscending ? valA - valB : valB - valA;

                case 'status':
                    valA = (a.dataset.status || '').toLowerCase();
                    valB = (b.dataset.status || '').toLowerCase();
                    return currentSortAscending ? valA.localeCompare(valB) : valB.localeCompare(valA);

                default:
                    return 0;
            }
        });

        // Re-append rows in sorted order before #noMatchRow
        const noMatchRow = document.getElementById('noMatchRow');
        rows.forEach(row => {
            if (noMatchRow) {
                tbody.insertBefore(row, noMatchRow);
            } else {
                tbody.appendChild(row);
            }
        });

        // Re-apply pagination to the newly sorted order
        window.applyTableFilters(false);

        // Update column header icons
        document.querySelectorAll('#tabelRekapitulasi thead th[data-sort]').forEach(th => {
            const icon = th.querySelector('.sort-icon');
            if (!icon) return;

            if (th.getAttribute('data-sort') === colKey) {
                icon.textContent = currentSortAscending ? 'arrow_upward' : 'arrow_downward';
                icon.classList.remove('opacity-70');
                icon.classList.add('opacity-100', 'text-secondary-fixed');
            } else {
                icon.textContent = 'unfold_more';
                icon.classList.add('opacity-70');
                icon.classList.remove('opacity-100', 'text-secondary-fixed');
            }
        });
    };

    /**
     * Initializes all event listeners when DOM is ready.
     */
    function initRegionalTable() {
        const searchInput = document.getElementById('searchKecamatan');
        const dapilSelect = document.getElementById('dapilFilter');
        const kecSelect = document.getElementById('kecamatanFilter');
        const clearBtn = document.getElementById('btnClearSearch');
        const resetBtn = document.getElementById('btnResetTableFilter');

        // 1. Live Search Input Listener
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.applyTableFilters();
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    window.applyTableFilters();
                }
            });
        }

        // 2. Clear Search Button
        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                searchInput.focus();
                window.applyTableFilters();
            });
        }

        // 3. Dapil Dropdown Listener
        if (dapilSelect) {
            dapilSelect.addEventListener('change', function () {
                window.applyTableFilters();
            });
        }

        // 4. Kecamatan Dropdown Listener
        if (kecSelect) {
            kecSelect.addEventListener('change', function () {
                window.applyTableFilters();
            });
        }

        // 5. Reset Filter Button Listener
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                window.resetTableFilters();
            });
        }

        // 6. Header Column Sort Listeners
        document.querySelectorAll('#tabelRekapitulasi thead th[data-sort]').forEach(th => {
            th.addEventListener('click', function () {
                const sortKey = this.getAttribute('data-sort');
                if (sortKey) {
                    window.sortTableByColumn(sortKey);
                }
            });
        });

        // 7. Clickable Table Rows with Keyboard Accessibility
        document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row').forEach(row => {
            row.addEventListener('click', function () {
                window.selectKecamatanRow(this);
            });
            row.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    window.selectKecamatanRow(this);
                }
            });
        });

        // 8. Pagination controls
        const prevBtn = document.getElementById('tablePrevPage');
        const nextBtn = document.getElementById('tableNextPage');

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                window.goToTablePage(currentPage - 1);
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                window.goToTablePage(currentPage + 1);
            });
        }

        document.querySelectorAll('#tablePageButtons [data-page]').forEach(btn => {
            btn.addEventListener('click', function () {
                window.goToTablePage(parseInt(this.getAttribute('data-page'), 10));
            });
        });

        // 9. Inverse Synchronization: Listen for marker click from Leaflet Minimap
        window.addEventListener('minimap-marker-clicked', function (e) {
            if (e.detail && e.detail.nama) {
                const targetName = e.detail.nama.trim().toLowerCase();
                const row = document.querySelector(`#tabelRekapitulasi tbody tr.data-row[data-nama="${e.detail.nama}"]`) ||
                            Array.from(document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row')).find(r => (r.dataset.nama || '').toLowerCase() === targetName);

                if (row) {
                    // A row can be hidden by filters or by pagination. Only
                    // reset filters when it is genuinely filtered out.
                    if (!goToRowPage(row)) {
                        window.resetTableFilters({ resetMap: false });
                        goToRowPage(row);
                    }

                    // Highlight without re-dispatching minimap focus and
                    // without scrolling: the user is interacting with the map.
                    document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row').forEach(r => {
                        r.classList.remove('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');
                    });
                    row.classList.add('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');
                }
            }
        });

        // 10. Paginate the initial view
        window.applyTableFilters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegionalTable);
    } else {
        initRegionalTable();
    }
})();
