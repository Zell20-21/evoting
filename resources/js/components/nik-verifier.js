/**
 * NIK Verification Widget Client-Side Logic (F3)
 * Target File: resources/js/components/nik-verifier.js
 *
 * Provides:
 * - 16-digit strict numeric validation and input masking
 * - 4 deterministic simulation state switchers (Belum Memilih, Sudah Memilih, Tidak Ditemukan, Sedang Berlangsung)
 * - Accessible state management and diagnostic feedback
 */

(function () {
    'use strict';

    /**
     * Map of valid simulation states
     */
    const VALID_STATES = ['belum', 'sudah', 'tidak', 'proses'];

    /**
     * Displays specified simulated status response panel.
     * @param {'belum'|'sudah'|'tidak'|'proses'} tipe
     */
    window.tampilkanStatus = function (tipe) {
        if (!VALID_STATES.includes(tipe)) {
            tipe = 'belum';
        }

        // 1. Update Tabs Active Styling
        const tabs = document.querySelectorAll('#statusTabs .status-tab-btn');
        tabs.forEach(tab => {
            const state = tab.getAttribute('data-state');
            if (state === tipe) {
                tab.classList.add('bg-primary-fixed', 'text-on-primary-fixed', 'font-bold');
                tab.classList.remove('bg-surface-container-high', 'text-on-surface');
                tab.setAttribute('aria-selected', 'true');
            } else {
                tab.classList.remove('bg-primary-fixed', 'text-on-primary-fixed', 'font-bold');
                tab.classList.add('bg-surface-container-high', 'text-on-surface');
                tab.setAttribute('aria-selected', 'false');
            }
        });

        // 2. Toggle Status Panels Visibility
        const panels = document.querySelectorAll('.status-state-panel');
        panels.forEach(panel => {
            panel.classList.add('hidden');
        });

        const activePanel = document.getElementById(`status-panel-${tipe}`);
        if (activePanel) {
            activePanel.classList.remove('hidden');
        }

        // 3. Dispatch Custom Event for Cross-Component Sync
        window.dispatchEvent(new CustomEvent('nik-status-changed', {
            detail: {
                state: tipe,
                timestamp: new Date().toISOString()
            }
        }));
    };

    /**
     * Simulates form submission and status lookup.
     */
    window.simulasiCekNik = function () {
        const input = document.getElementById('inputNik');
        const feedback = document.getElementById('nikValidationFeedback');
        const feedbackMsg = document.getElementById('nikValidationMessage');

        if (!input) return;

        const nikValue = input.value.trim().replace(/\D/g, '');

        // Validation check
        if (nikValue.length < 16) {
            if (feedback && feedbackMsg) {
                feedbackMsg.textContent = 'Mohon masukkan 16 digit NIK secara lengkap.';
                feedback.classList.remove('hidden');
            } else {
                alert('Mohon masukkan 16 digit NIK secara lengkap.');
            }
            input.focus();
            return;
        }

        // Hide validation feedback on valid input
        if (feedback) {
            feedback.classList.add('hidden');
        }

        // Deterministic routing based on NIK suffix for demo & test suites:
        // - Ending in '00' or '99' or '3' -> 'tidak' (NIK Tidak Ditemukan)
        // - Ending in '02' or '2' -> 'sudah' (Sudah Memilih)
        // - Ending in '04' or '4' -> 'proses' (Sedang Berlangsung)
        // - Otherwise -> 'belum' (Belum Memilih)
        let resolvedState = 'belum';
        if (nikValue.endsWith('00') || nikValue.endsWith('99') || nikValue.endsWith('3')) {
            resolvedState = 'tidak';
        } else if (nikValue.endsWith('02') || nikValue.endsWith('2')) {
            resolvedState = 'sudah';
        } else if (nikValue.endsWith('04') || nikValue.endsWith('4')) {
            resolvedState = 'proses';
        }

        window.tampilkanStatus(resolvedState);

        // Scroll smoothly to response box
        const container = document.getElementById('statusBoxContainer');
        if (container) {
            container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    /**
     * Attach input masking & event listeners upon initialization
     */
    function initNikVerifier() {
        const input = document.getElementById('inputNik');
        if (input) {
            // Numeric-only sanitizer and length limiter
            input.addEventListener('input', function (e) {
                const raw = e.target.value;
                const cleaned = raw.replace(/\D/g, '').slice(0, 16);
                if (raw !== cleaned) {
                    e.target.value = cleaned;
                }

                // Auto-hide feedback once 16 digits are entered
                const feedback = document.getElementById('nikValidationFeedback');
                if (cleaned.length === 16 && feedback) {
                    feedback.classList.add('hidden');
                }
            });

            // Handle Enter keypress
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    window.simulasiCekNik();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNikVerifier);
    } else {
        initNikVerifier();
    }
})();
