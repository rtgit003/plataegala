# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**PlataEGALA** is a WordPress theme (`plataegala-egov`) for a government e-platform publishing salary equality information for the Republic of Moldova. The theme is based on _s (underscores) starter theme, uses Bootstrap 5, and is paired with a companion plugin (`plataegala-plugin`).

- **Local dev**: MAMP at `https://plataegala.md`
- **Language**: Romanian (primary), Russian, English via WPML

---

## Development Commands

All commands run from the theme root: `wp-content/themes/plataegala-egov/`

```bash
# CSS: compile SASS once
npm run compile:css

# CSS: watch SASS changes during development
npm run watch

# Lint SCSS
npm run lint:scss

# Lint JS
npm run lint:js

# PHP: coding standards (WPCS)
composer lint:wpcs

# PHP: syntax check
composer lint:php

# Create distribution zip (excludes dev files)
npm run bundle
```

> **Note**: `enqueue.php` has a comment mentioning Vite, but the actual build pipeline is plain SASS compilation. There is no `vite.config.js`.

---

## Architecture

### Theme Constants (defined in `inc/setup.php`)

```php
THEME_DOMAIN  // 'plataegala' — text domain for __() calls
THEME_VERSION // '1.0.0'
ASSETS_PATH   // get_template_directory_uri() . '/assets/'
```

### Asset Pipeline

- SASS source: `sass/main.scss` → compiled to `assets/css/main.min.css`
- SASS structure: `sass/variables/`, `sass/base/`, `sass/components/`, `sass/templates/`, `sass/plugins/`
- Each page template has its own SASS partial in `sass/templates/`
- JS files are hand-authored in `assets/js/` (no bundler)
- Scripts loaded in `inc/enqueue.php` via `wp_enqueue_script()`

### Page Templates (`templates/`)

All templates follow the same pattern:
1. `get_header()`
2. Determine heading variant (`content-page-heading-media.php` or `content-page-heading-simple.php`)
3. Retrieve ACF fields via `plataegala_get_cached_acf_fields()` (wrapper caching ACF `get_field()` calls)
4. Render content from ACF field values

Available templates: `about.php`, `contacts.php`, `employee.php`, `employer.php`, `faq.php`, `resources.php`, `statistics.php`

### Salary Calculator

The most complex feature — a 4-step wizard rendered as a WordPress shortcode.

- **PHP**: `inc/salary-calculator-shortcode.php` (~240KB)
- **JS**: `assets/js/salary-calculator.js` — `SalaryCalculator` object
- **SASS**: `sass/templates/_salary-calculator.scss`

**JS architecture** (`SalaryCalculator`):
- `currentStep`: 1–4, `totalSteps`: 4
- State persisted in cookies: prefix `salary_calc_`, expires 1 day
- `init()`: binds events, restores step 1 from cookies, updates progress indicator
- `bindEvents()`: handles `.btn-next`, `.btn-back`, `.btn-add-row`, `.btn-remove-row`, `.group-level` and `.education-level` changes

**PDF Download**: fully client-side via `jsPDF` + `html2canvas` (CDN, enqueued in `salary-calculator-shortcode.php`). No backend endpoint needed.

**ACF fields per step** (Theme Options):
- `step_N_title`, `step_N_subtitle`, `step_N_accordion_title`, `step_N_accordion` (N = 1–4)
- `intro_paginare` — intro text above the wizard

**Select2 styling** (`sass/templates/_salary-calculator.scss`):
- Normal state: `$border-color` (#D9D9D9), `border-radius` 8px, height 50px
- Focus/open state: `$blue` (#0058D2) border 2px
- Dropdown: `border-radius` 8px, subtle box-shadow
- Selected option: `$blue` text, `$gray-200` background, checkmark SVG dreapta
- Hover: `$gray-200` background
- Toate culorile folosesc variabile din `sass/variables/_colors.scss` (fără hardcode)

**Pending — JS validation** (în curs de planificare):
- Duplicate funcții în Step 1
- Valori absurde în Step 3 (0 angajați + salariu > 0)
- Cookie corupt (JSON invalid la restore)

### Statistics Page

Uses Chart.js (`assets/js/chart.umd.min.js`) loaded only on `templates/statistics.php`. Chart data is provided via `wp_localize_script()` from `plataegala_get_activities_chart_data()`. Two additional JS files handle the chart rendering and data table: `activity-chart.js` and `activity-data-table.js`.

### Navigation & Pagination

Custom Bootstrap 5 walkers in `inc/`:
- `bs5navwalker.php` — nav menus rendered with Bootstrap 5 classes
- `bs5pagination.php` — pagination with Bootstrap 5 classes

Menus registered: `main-menu`, `footer-menu`

---

## Plugin: `plataegala-plugin`

Located at `wp-content/plugins/plataegala-plugin/`. Extends theme functionality.

### What the plugin does

- Registers CPT `activitati_economice` (economic activities)
- Creates 3 language-specific DB tables on `admin_init` (RO, RU, EN) for economic activity data
- Admin options page (`admin/options-page.php`)
- File importer (`includes/file-importer-handlers.php`): accepts CSV, XML, XLSX uploads; imports into DB tables. XLSX parsed via `includes/SimpleXLSX.php` (Shuchkin library)

### Plugin constants

```php
PLATAEGALA_PLUGIN_VERSION // '1.0.0'
PLATAEGALA_PLUGIN_PATH    // plugin_dir_path(__FILE__)
PLATAEGALA_PLUGIN_URL     // plugin_dir_url(__FILE__)
```

### Hook registration pattern

Uses a Loader class (`includes/class-loader.php`). All hooks registered via `$this->loader->add_action()` / `$this->loader->add_filter()` in `includes/class-plataegala-plugin.php`, then executed by `$loader->run()`.

---

## Key Integrations

- **ACF Pro** — all dynamic content in page templates comes from ACF fields; Theme Options page stores global settings
- **WPML** — multilingual (RO/RU/EN); file importer handles language-specific DB tables separately
- **Bootstrap 5** — loaded from `assets/js/bootstrap.bundle.min.js` (not npm, bundled manually)

---

## SVG Handling

SVG uploads are enabled and sanitized in `inc/enqueue.php`:
- Dangerous tags (`script`, `embed`, `object`, `iframe`, etc.) stripped via regex
- Dangerous event attributes (`onload`, `onerror`, etc.) stripped
- File validated as well-formed XML after sanitization
