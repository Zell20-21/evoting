# TEST_INFRA: E2E Testing Infrastructure & Methodology

## 1. Overview & Testing Philosophy

This document defines the automated End-to-End (E2E) testing infrastructure for the **E-Voting Kabupaten Bogor Landing Page** application.

The testing strategy follows a **strict, requirements-driven opaque-box testing methodology**:
- **Opaque-Box:** Tests treat the application as a black box via HTTP requests, HTTP response headers, rendered Blade DOM elements, client contract data payloads, and environment configuration. Tests make zero assumptions about internal private helper implementations.
- **Requirement-Driven:** Every assertion directly traces to:
  1. `ORIGINAL_REQUEST.md` (R1 Landing Page UI, R2 Kabupaten Bogor Minimap, R3 Automated Verification)
  2. `PROJECT.md` Feature Inventory (F1 through F14)
  3. Stitch Design System and Survey Report (`cc974ef15e4a492286aa1dfc08e8e2f2`)
- **Progressive Testability:** Tests are designed to provide clear, diagnostic pass/fail signals as milestones progress from M1 (Environment Foundation) to M2 (Core UI & NIK Widget), M3 (Minimap & Regional Statistics), and finally M4 (100% Pass & Hardening).
- **Test Integrity:** Zero facade tests. Every test executes meaningful assertions against DOM elements, HTTP status codes, data bindings, regex patterns, or configuration parameters.

---

## 2. Environment & Test Runner Configuration

### 2.1 Execution Environment
- **Framework**: Laravel 13.x Feature Testing (`Illuminate\Foundation\Testing\TestCase`)
- **PHP Version**: PHP 8.3.36 (CLI `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`)
- **Runner**: PHPUnit 11.x via `php artisan test`
- **Database**: In-memory SQLite (`:memory:`) configured in `phpunit.xml`
- **Session / Cache**: In-memory array drivers (`SESSION_DRIVER=array`, `CACHE_STORE=array`)
- **Asset Mode**: Testing environment with simulated or compiled Vite manifests

### 2.2 In-Memory Configuration in `phpunit.xml`
```xml
<php>
    <env name="APP_ENV" value="testing"/>
    <env name="DB_CONNECTION" value="sqlite"/>
    <env name="DB_DATABASE" value=":memory:"/>
    <env name="SESSION_DRIVER" value="array"/>
    <env name="CACHE_STORE" value="array"/>
    <env name="QUEUE_CONNECTION" value="sync"/>
</php>
```

---

## 3. Test Architecture & Tier Breakdown

The test suite is organized into 4 distinct tiers under `tests/Feature/E2E/`:

```
tests/Feature/E2E/
├── Tier1FeatureCoverageTest.php       (70 tests: >= 5 tests per feature for F1-F14)
├── Tier2BoundaryEdgeCaseTest.php      (70 tests: >= 5 edge/boundary tests per feature for F1-F14)
├── Tier3CrossFeatureTest.php          (14 tests: pairwise cross-feature integration flows)
└── Tier4RealWorldScenarioTest.php     (7 tests: complete end-to-end civic voting journeys)
```

**Total Target:** >= 161 test cases.

---

## 4. Feature-to-Tier Mapping Matrix

| Feature | Feature Name | Tier 1 (Coverage) | Tier 2 (Boundary/Edge) | Tier 3 (Cross-Feature) | Tier 4 (Scenario) | Total Tests |
|---|---|:---:|:---:|:---:|:---:|:---:|
| **F1** | Institutional Header & Navbar | 5 | 5 | 1 | 1 | 12 |
| **F2** | Hero Section | 5 | 5 | 2 | 1 | 13 |
| **F3** | Interactive NIK Verification Widget | 5 | 5 | 3 | 3 | 16 |
| **F4** | 4-Phase Schedule Timeline | 5 | 5 | 1 | 1 | 12 |
| **F5** | 4-Step Voting Instructions | 5 | 5 | 2 | 2 | 14 |
| **F6** | Real-time Participation Statistics | 5 | 5 | 1 | 1 | 12 |
| **F7** | Sebaran Wilayah Data Table | 5 | 5 | 2 | 1 | 13 |
| **F8** | Kabupaten Bogor Minimap Section (R2) | 5 | 5 | 2 | 1 | 13 |
| **F9** | Map Provider & Env Configuration (R2)| 5 | 5 | 1 | 1 | 12 |
| **F10**| Security Pillars & Guarantees | 5 | 5 | 1 | 1 | 12 |
| **F11**| FAQ Accordion & Helpdesk | 5 | 5 | 2 | 1 | 13 |
| **F12**| Institutional Footer | 5 | 5 | 2 | 1 | 13 |
| **F13**| Responsive UX & Accessibility | 5 | 5 | 1 | 1 | 12 |
| **F14**| Automated Verification Suite (R3) | 5 | 5 | 1 | 1 | 12 |
| **Totals** | | **70** | **70** | **14** | **7** | **161** |

---

## 5. Tier Specifications

### Tier 1: Feature Coverage (70 tests)
Verifies the existence, rendering, essential semantic markup, and expected content of every individual feature (F1 through F14) in isolation.
- **F1 (Header)**: Header element, emblem logo, anchor navigation links, officer login CTA, portal subtitle.
- **F2 (Hero)**: Section `#beranda`, verified badge, main headline, dual CTAs, live gateway card with territorial silhouette.
- **F3 (NIK Widget)**: Section `#cek-status`, 16-digit input field, submit button, 4 simulation tabs, feedback container.
- **F4 (Timeline)**: Section `#tahapan`, Phase 1 (Pemutakhiran), Phase 2 (Voting Day active), Phase 3 (Penghitungan), Phase 4 (Pengumuman).
- **F5 (Voting Guide)**: Section `#cara-memilih`, Step 1 (NIK), Step 2 (Cek Status), Step 3 (Bilik), Step 4 (Konfirmasi).
- **F6 (Statistics)**: Section `#partisipasi`, Total DPT KPI, Suara Masuk KPI, Persentase Partisipasi KPI, Cakupan Wilayah KPI.
- **F7 (Regional Table)**: Section `#sebaran`, table headers, kecamatan rows, live search input, filter dropdown.
- **F8 (Minimap)**: Container `#bogor-minimap` / `#bogor-map`, Bogor coordinates, Leaflet assets, markers dataset, legend indicators.
- **F9 (Map Config)**: `config/map.php`, default `osm` provider, tile URL template, API key support, bounds coordinates.
- **F10 (Security)**: Section `#keamanan`, Pillar 1 (Satu NIK), Pillar 2 (IP Tracking), Pillar 3 (Enkripsi), Pillar 4 (Audit Trail).
- **F11 (FAQ)**: Section `#faq`, 4 accordion questions, account-free explanation, NIK missing guidance, 1500-xxx Helpdesk banner.
- **F12 (Footer)**: `<footer>`, Pemkab branding, quick section links, Tegar Beriman address, Diskominfo copyright.
- **F13 (UX/A11y)**: Viewport meta tag, Plus Jakarta Sans font, Material Symbols icon font, mobile container classes, `<html lang="id">`.
- **F14 (Verification)**: Route `GET /` returns 200, renders correct view, passes view data payload, valid HTML structure, no raw Blade directive leaks.

### Tier 2: Boundary & Edge Cases (70 tests)
Verifies resilience against boundary conditions, input constraints, accessibility compliance, extreme viewports, and invalid states:
- Input constraints: strictly 16 digits, numeric inputmode, required attribute.
- Viewport boundaries: mobile-first stacking, overflow protection, responsive hiding of desktop menus.
- Data edge cases: empty kecamatan lists, null configuration values, extreme percentage bounding (0-100%).
- Security & privacy boundaries: HTTPS tile URLs, non-leaking stack traces, accessible mailto links.

### Tier 3: Cross-Feature Interactions (14 tests)
Verifies pairwise synergy and navigation between features:
1. Header navigation anchors link to Hero, Guide, NIK, Statistics, and FAQ section IDs.
2. Hero Primary CTA links to `#cek-status`.
3. Hero Secondary CTA links to `#cara-memilih`.
4. NIK Widget State 1 CTA links to `#cara-memilih`.
5. NIK Widget State 3 CTA links to `#faq`.
6. Statistics DPT aggregation corresponds to regional kecamatan data.
7. Regional table kecamatan coordinates correspond with minimap bounding box.
8. Minimap center marker corresponds to Cibinong administrative center in table.
9. Security pillar "Satu NIK Satu Suara" echoes NIK widget verification disclaimer.
10. Voting guide Step 2 references NIK status verification widget.
11. FAQ Q1 reinforces account-free voting model stated in Hero.
12. Footer quick links comprehensively cover all 5 primary page sections.
13. Footer official contact details match FAQ helpdesk banner.
14. Map configuration drives both Hero live gateway card and geospatial minimap.

### Tier 4: Real-World Scenarios (7 tests)
End-to-end holistic civic voting journeys:
1. **New Citizen Discovery Journey**: Header -> Hero -> Voting Guide -> Election Timeline.
2. **Unregistered Voter Journey**: NIK Input -> State 3 (Not Found) -> FAQ Accordion -> Call Center / Helpdesk.
3. **Active Registered Voter Journey**: NIK Input -> State 1 (Belum Memilih) -> Digital Booth Navigation.
4. **Post-Vote Verification Journey**: NIK Input -> State 2 (Sudah Memilih) -> Immutable Cryptographic Receipt.
5. **Election Observer Monitoring Journey**: Real-Time Statistics -> 76% Turnout -> Kecamatan Table Filtering.
6. **Mobile Citizen Accessibility Journey**: Smartphone viewport -> Responsive Layout -> Table Scroll -> Touch Target Sizing.
7. **Institutional Auditor Security Verification Journey**: 4 Security Pillars -> Dukcapil & SHA-256 Badges -> Geospatial Boundary Bounding Box.

---

## 6. How to Run Tests

### Run Full E2E Test Suite
```powershell
& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test tests/Feature/E2E
```

### Run Specific Tiers
```powershell
# Tier 1: Feature Coverage
& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test tests/Feature/E2E/Tier1FeatureCoverageTest.php

# Tier 2: Boundary & Corner Cases
& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test tests/Feature/E2E/Tier2BoundaryEdgeCaseTest.php

# Tier 3: Cross-Feature Interactions
& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test tests/Feature/E2E/Tier3CrossFeatureTest.php

# Tier 4: Real-World Scenarios
& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test tests/Feature/E2E/Tier4RealWorldScenarioTest.php
```

### Run All Tests in Project
```powershell
& "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan test
```
