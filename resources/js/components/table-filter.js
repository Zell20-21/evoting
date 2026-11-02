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
    let currentSortColumn = null;
    let currentSortAscending = true;

    /**
     * Executes multi-criteria filtering across all data rows in #tabelRekapitulasi.
     */
    window.applyTableFilters = function () {
        const searchInput = document.getElementById('searchKecamatan');
        const dapilSelect = document.getElementById('dapilFilter');
        const kecSelect = document.getElementById('kecamatanFilter');
        const clearBtn = document.getElementById('btnClearSearch');
        const resetBtn = document.getElementById('btnResetTableFilter');
        const countSpan = document.getElementById('visibleKecamatanCount');
        const filterBadge = document.getElementById('activeFilterBadge');
        const noMatchRow = document.getElementById('noMatchRow');

        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const selectedDapil = dapilSelect ? dapilSelect.value : 'all';
        const selectedKec = kecSelect ? kecSelect.value : 'all';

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
        let visibleCount = 0;

        rows.forEach(row => {
            const nama = (row.dataset.nama || '').toLowerCase();
            const dapil = row.dataset.dapil || '';

            // 1. Check Search Query
            const matchesSearch = query === '' || nama.includes(query);

            // 2. Check Dapil Filter
            const matchesDapil = selectedDapil === 'all' || dapil === selectedDapil;

            // 3. Check Kecamatan Dropdown Filter
            const matchesKec = selectedKec === 'all' || nama === selectedKec.toLowerCase();

            // Combined evaluation
            if (matchesSearch && matchesDapil && matchesKec) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Update Visible Count Indicator
        if (countSpan) {
            countSpan.textContent = visibleCount;
        }

        // Toggle Empty Match Feedback Row
        if (noMatchRow) {
            if (visibleCount === 0 && rows.length > 0) {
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
     */
    window.resetTableFilters = function () {
        const searchInput = document.getElementById('searchKecamatan');
        const dapilSelect = document.getElementById('dapilFilter');
        const kecSelect = document.getElementById('kecamatanFilter');

        if (searchInput) searchInput.value = '';
        if (dapilSelect) dapilSelect.value = 'all';
        if (kecSelect) kecSelect.value = 'all';

        window.applyTableFilters();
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

        // 8. Inverse Synchronization: Listen for marker click from Leaflet Minimap
        window.addEventListener('minimap-marker-clicked', function (e) {
            if (e.detail && e.detail.nama) {
                const targetName = e.detail.nama.trim().toLowerCase();
                const row = document.querySelector(`#tabelRekapitulasi tbody tr.data-row[data-nama="${e.detail.nama}"]`) ||
                            Array.from(document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row')).find(r => (r.dataset.nama || '').toLowerCase() === targetName);

                if (row) {
                    // If row is hidden by filter, reset filter so user can see the selected row
                    if (row.style.display === 'none') {
                        window.resetTableFilters();
                    }

                    // Highlight without re-dispatching minimap focus
                    document.querySelectorAll('#tabelRekapitulasi tbody tr.data-row').forEach(r => {
                        r.classList.remove('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');
                    });
                    row.classList.add('bg-primary-fixed/30', 'ring-2', 'ring-primary-container', 'font-semibold');

                    // Smoothly scroll to row
                    row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegionalTable);
    } else {
        initRegionalTable();
    }
})();
