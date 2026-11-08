import './components/header.js';
import './components/nik-verifier.js';
import './components/table-filter.js';
import './components/minimap.js';
import './components/landing-backdrop.js';
import './components/scroll-reveal.js';
import { initCustomDropdowns } from './components/dropdown.js';
import { initCitizenReportSound } from './components/citizen-report-sound.js';

const initializeComponents = () => {
    initCustomDropdowns();
    initCitizenReportSound();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeComponents);
} else {
    initializeComponents();
}
