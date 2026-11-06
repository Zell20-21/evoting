import './components/header.js';
import './components/nik-verifier.js';
import './components/table-filter.js';
import './components/minimap.js';
import './components/landing-backdrop.js';
import { initCustomDropdowns } from './components/dropdown.js';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initCustomDropdowns());
} else {
    initCustomDropdowns();
}
