# Project: E-Voting Kabupaten Bogor Landing Page

## Architecture
- **Framework**: Laravel 13.x (PHP 8.3+) with Blade templating engine
- **Styling**: Tailwind CSS v4 with custom Modern Institutionalism design tokens (Deep Maroon `#7B0E1E`, Institutional Amber `#D97706`, Slate Charcoal `#0F172A`, Surface `#F7F9FB`) compiled via Vite
- **Mapping Engine**: Leaflet.js v1.9.4 with OpenStreetMap tile provider and environment-configurable tile layer (`config/map.php`), centered on Kabupaten Bogor (`-6.55, 106.8`)
- **Data Flow**:
  - Web route `GET /` -> `LandingPageController@index`
  - Controller loads regional statistics, 40-kecamatan dataset, and map configuration from dedicated service / view-data helper
  - Blade template `resources/views/pages/landing.blade.php` renders modular Blade components extending `resources/views/layouts/app.blade.php`
  - Client-side interactivity (NIK verification simulation, FAQ accordion, table filter/search, Leaflet minimap) managed via lightweight vanilla JS / Alpine components
- **Automated Verification**:
  - PHPUnit Feature tests (`tests/Feature/LandingPageTest.php`, `tests/Feature/MinimapTest.php`) executing against `:memory:` SQLite, asserting HTTP 200, section presence, and map configuration.

---

## Feature Inventory
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| F1 | Institutional Header & Navbar | Fixed header, emblem logo, anchor links, officer login CTA, mobile hamburger menu | M2 | Stitch Screen / survey |
| F2 | Hero Section | Topographic curve background, verified badge, display typography, dual CTAs, trust badges, live gateway minimap card | M2 | Stitch Screen / survey |
| F3 | Interactive NIK Verification Widget | 16-digit NIK input validation with 4 deterministic simulated feedback states (Belum Memilih, Sudah Memilih, Tidak Ditemukan, Sedang Berlangsung) | M2 | Stitch Screen / survey |
| F4 | 4-Phase Schedule Timeline | Chronological milestone cards for Pemutakhiran Data, Pendaftaran Calon, Masa Kampanye, Pemungutan Suara | M2 | Stitch Screen / survey |
| F5 | 4-Step Voting Instructions | Visual cards explaining portal access, NIK verification, ballot casting, and digital receipt | M2 | Stitch Screen / survey |
| F6 | Real-time Participation Statistics | 4 KPI summary cards (Total DPT, Suara Masuk, Persentase Partisipasi, TPS Selesai) with styled progress bars | M3 | Stitch Screen / survey |
| F7 | Sebaran Wilayah Data Table | Searchable, Dapil-filterable rekapitulasi table for 40 kecamatan in Kabupaten Bogor with status indicators | M3 | Stitch Screen / survey |
| F8 | Kabupaten Bogor Minimap Section (R2) | Interactive Leaflet.js map centered on Bogor (-6.55, 106.8), bounding box, kecamatan & command center markers, info popups | M3 | ORIGINAL_REQUEST R2 / survey |
| F9 | Map Provider & Environment Configuration (R2) | `config/map.php` and `.env` settings for provider, keys, center, zoom; automatic fallback to OpenStreetMap if key omitted | M3 | ORIGINAL_REQUEST R2 / survey |
| F10 | Security Pillars & Institutional Guarantees | 4 security guarantee cards (End-to-End Encryption, Anonymized Identity, Immutable Audit Trail, Local Sovereign Infrastructure) | M2 | Stitch Screen / survey |
| F11 | FAQ Accordion & Helpdesk | 4 interactive accordion Q&As, plus 24/7 Call Center & WhatsApp helpdesk contact banner | M2 | Stitch Screen / survey |
| F12 | Institutional Footer | 3-column layout: Pemkab Bogor brand & motto, quick portal navigation, official address & Diskominfo copyright | M2 | Stitch Screen / survey |
| F13 | Responsive UX & Accessibility | Mobile-first responsiveness across all breakpoints, WCAG AAA contrast, keyboard accessible interactive elements | M1, M2, M3 | ORIGINAL_REQUEST R1 / survey |
| F14 | Automated Testing & Verification Suite (R3) | Dual-track comprehensive tests: HTTP 200, Blade rendering, component existence, minimap configuration, negative cases | E2E Testing Track & M4 | ORIGINAL_REQUEST R3 / survey |
| F15 | Bogor Regency & 40 Kecamatan GeoJSON Dataset | Official local GeoJSON boundaries dataset for Kabupaten Bogor & 40 kecamatan without 404/network errors | M5 | ORIGINAL_REQUEST R1 / survey |
| F16 | Geospatial Boundary & Blue Polygon Highlighting | Blue stroke, light blue translucent fill on Leaflet map when a district is selected, with clean clear/reset state | M5 | ORIGINAL_REQUEST R2 / survey |
| F17 | Dark Floating Badge Tooltip | Floating dark badge tooltip with "KECAMATAN [NAMA]" in uppercase high-contrast text above active district | M5 | ORIGINAL_REQUEST R3 / survey |
| F18 | Bi-directional Map & Table/Filter Sync | Click polygon -> updates filter & highlights table row; click table/dropdown -> highlights polygon on map | M5 | ORIGINAL_REQUEST R4 / survey |

---

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| E2E | E2E Testing Suite | Requirements-driven opaque-box test runner and test cases covering Tiers 1-4 for all F1-F14 features; publishes `TEST_READY.md` | none | DONE |
| M1 | Environment & Asset Foundation | Laravel Boost installation per AGENTS.md, `.env` session/db alignment (SQLite/file fallback), Tailwind CSS v4 design tokens in `app.css`, Vite compilation, base Blade layout | none | DONE |
| M2 | Core Landing Page UI & NIK Widget | Header, Hero, Interactive NIK Verification widget, Schedule Timeline, Voting Instructions, Security Pillars, FAQ Accordion, Call Center, Footer | M1 | DONE |
| M3 | Minimap Component & Regional Statistics | `config/map.php` configuration, Leaflet.js minimap with Bogor bounds/markers, 40-kecamatan regional table with search/filter, 4 KPI stats cards | M1 | DONE |
| M4 | Final Milestone: 100% E2E Pass & Hardening | Phase 1: Pass 100% E2E tests (Tiers 1-4). Phase 2: Tier 5 Adversarial Coverage Hardening with Challenger loop | M2, M3, E2E | DONE |
| M5 | Geospatial Polygon Boundary & Bi-directional Sync | R1 GeoJSON dataset integration, R2 blue polygon highlighting, R3 dark badge tooltip, R4 bi-directional sync with table & filter | M3, M4 | DONE |

---

## Interface Contracts

### Controller ↔ Blade View
- **Route**: `GET /` -> `App\Http\Controllers\LandingPageController@index`
- **View**: `resources/views/pages/landing.blade.php`
- **View Data Payload**:
  ```php
  [
      'stats' => [
          'total_dpt' => int, // e.g. 3889441
          'total_dpt_formatted' => string, // '3.889.441'
          'suara_masuk' => int, // e.g. 2917081
          'suara_masuk_formatted' => string, // '2.917.081'
          'persentase_partisipasi' => float, // 75.0
          'tps_selesai' => int, // e.g. 11466
          'total_tps' => int, // e.g. 15288
          'persentase_tps' => float, // 75.0
      ],
      'kecamatanList' => array<int, array{
          'nama' => string,
          'dapil' => string,
          'total_tps' => int,
          'suara_masuk' => int,
          'persentase' => float,
          'status' => 'Selesai'|'Sedang Berlangsung'|'Belum Dimulai',
          'lat' => float,
          'lng' => float
      }>,
      'mapConfig' => [
          'provider' => string, // 'osm' | 'mapbox' | 'stadia'
          'tileUrl' => string,
          'apiKey' => ?string,
          'defaultLat' => float, // -6.5500
          'defaultLng' => float, // 106.8000
          'defaultZoom' => int, // 10
          'bounds' => array<array<float>>, // [[-6.80, 106.45], [-6.30, 107.15]]
      ]
  ]
  ```

### Minimap Component ↔ JavaScript Engine
- **Element**: `<div id="bogor-minimap" data-config="..." data-kecamatan="..."></div>`
- **JS Integration**: Leaflet `L.map('bogor-minimap')` initializing with `mapConfig`, setting tiles, adding center/command center markers and kecamatan circle markers, listening to row click events from the table for panning/focusing.

---

## Code Layout
```
c:\laragon\www\my-app\
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── LandingPageController.php
│   └── Services/
│       └── RegionalDataService.php
├── config/
│   └── map.php
├── resources/
│   ├── css/
│   │   └── app.css (Tailwind CSS v4 @theme tokens for Maroon, Amber, Charcoal)
│   ├── js/
│   │   ├── app.js
│   │   ├── components/
│   │   │   ├── nik-verifier.js
│   │   │   ├── minimap.js
│   │   │   └── table-filter.js
│   └── views/
│       ├── layouts/
│       │   └── app.blade.php
│       ├── pages/
│       │   └── landing.blade.php
│       └── components/
│           ├── header.blade.php
│           ├── hero.blade.php
│           ├── nik-verifier.blade.php
│           ├── timeline.blade.php
│           ├── voting-guide.blade.php
│           ├── statistics.blade.php
│           ├── regional-table.blade.php
│           ├── minimap.blade.php
│           ├── security-pillars.blade.php
│           ├── faq.blade.php
│           └── footer.blade.php
├── routes/
│   └── web.php
└── tests/
    └── Feature/
        ├── LandingPageTest.php
        ├── MinimapTest.php
        └── E2E/
            ├── Tier1FeatureCoverageTest.php
            ├── Tier2BoundaryEdgeCaseTest.php
            ├── Tier3CrossFeatureTest.php
            └── Tier4RealWorldScenarioTest.php
```
