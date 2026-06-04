# PlataEgala Plugin — Ghid

Documentație pentru administratorii site-ului și dezvoltatori.

---

## Cuprins

1. [Ce face plugin-ul](#1-ce-face-plugin-ul)
2. [Meniu admin](#2-meniu-admin)
3. [Calculator salarial — import funcții](#3-calculator-salarial--import-funcții)
4. [Setări calculator salarial (ACF)](#4-setări-calculator-salarial-acf)
5. [Cookie banner & consimțământ](#5-cookie-banner--consimțământ)
6. [Dashboard widget — Analiză](#6-dashboard-widget--analiză)
7. [Registru consimțământ (audit GDPR)](#7-registru-consimțământ-audit-gdpr)
8. [Traduceri (RO / EN / RU)](#8-traduceri-ro--en--ru)
9. [Întrebări frecvente](#9-întrebări-frecvente)
10. [Structura fișierelor (devs)](#10-structura-fișierelor-devs)

---

## 1. Ce face plugin-ul

Plugin-ul `plataegala-plugin` extinde tema `plataegala-egov` cu următoarele funcționalități:

- **CPT „Activități Economice"** — pentru pagina Statistici (categoriile NACE, 20 entries)
- **Calculator salarial** — partea de date (clasificatorul CORM, 5716 funcții × 3 limbi în tabele DB separate)
- **Pagina admin „PlataEgala Date"** — import funcții (CSV/XLSX/XML), descriere modalitate de calcul
- **Cookie banner** GDPR-conform (egov design system) cu integrare Google Site Kit Consent Mode v2
- **Anti-spam CF7** — honeypot, fast-fill detection, rate-limit per IP
- **Stats tracker** — analitice locale (consent decisions, calculator funnel, spam, lang views)
- **Dashboard widget** cu 4 KPI + sparklines
- **Registru consimțământ** dedicat pentru audit GDPR (proof of consent)
- **Branding admin** — schema culori egov, login screen, dashboard curățat

---

## 2. Meniu admin

În sidebar, sub iconița calculator:

```
Calculator salarial            (parent, doar label — fără click)
├── Lista profesiilor          (PlataEgala Date — 3 tab-uri RO/EN/RU)
├── Setări calculator salarial (ACF Options sub-page)
└── Registru cookie            (Audit GDPR)
```

Separat:
- **Activități Economice** (CPT) — listă entries pentru pagina Statistici

---

## 3. Calculator salarial — import funcții

Admin → **Calculator salarial → Lista profesiilor**

### Format fișier acceptat
CSV, XLSX sau XML cu 2 coloane: **ID** și **Nume**.

- Prima linie = headere (ignorate)
- ID-urile duplicate sunt automat omise la re-import

### Procedură import
1. Selectează tab-ul limbii (Română / English / Русский)
2. Click „Choose File" → alege fișierul
3. Click „Salvează modificările"
4. Notificare verde apare cu numărul de funcții importate + omise

### Verificare
Sub „Vezi funcțiile disponibile" apare un grid cu toate funcțiile (4 coloane, live search, sortate după ID).

### Locație în DB
- RO: `wp_plataegala_public_functions`
- EN: `wp_plataegala_public_functions_en`
- RU: `wp_plataegala_public_functions_ru`

---

## 4. Setări calculator salarial (ACF)

Admin → **Calculator salarial → Setări calculator salarial**

Conține câmpurile ACF (Options Page) pentru:
- Intro paginare
- Pașii 1–4: titlu + subtitlu + accordion title + accordion repeater
- Câmpul `description_editor_example` (pasul 4) — exemplul de calcul afișat în step 3

### Cum se traduce
Sus dreapta în WP Admin → comutator limbă → editează versiunea EN sau RU → Save.

ACFML stochează automat valorile per limbă în chei `options_en_*` / `options_ru_*`. Frontend-ul (`get_field(..., 'option')`) returnează versiunea corectă în funcție de limba paginii.

---

## 5. Cookie banner & consimțământ

### Cum apare bannerul
- Vizitator nou → modal centrat cu overlay full-screen (blochează interacțiunea)
- 3 butoane: **Gestionează cookie-urile** / **Doar cele necesare** / **Permite tot**
- View granular: 3 categorii (Necesare obligatoriu, Funcționale, Statistici)

### Cum se redeschide bannerul
Buton floating albastru rotund cu icon cookie, jos-dreapta — vizibil după ce userul a decis.

### Cum se editează textele
WP Admin → **WPML → String Translation** → filter context: `plataegala` → editează versiunea EN / RU.

Modificările apar imediat (filtrul gettext custom citește live din DB).

### Integrare Google Analytics
Pe live e activ plugin-ul **Google Site Kit** care setează Consent Mode v2 cu default „denied" pentru toate categoriile. Bannerul nostru emite `gtag('consent', 'update', ...)` la fiecare alegere. Site Kit / GTM / GA fac restul automat.

---

## 6. Dashboard widget — Analiză

Admin → **Panou control** → widget „PlataEgala — Analiză"

### 4 carduri KPI
1. **Consimțământ cookie** — decizii totale, breakdown Acceptat/Refuzat/Parțial
2. **Funnel calculator salarial** — câți utilizatori au ajuns la fiecare pas + rata de finalizare
3. **Spam blocat (CF7)** — honeypot + umplere prea rapidă + rate limit
4. **Trafic frontend pe limbi** — distribuția RO/EN/RU

### Period selector
Sus în widget: butoane **7 / 30 / 90 zile** — comută perioada de agregare. Alegerea se salvează per utilizator în user-meta.

### Sparklines
Fiecare card afișează o sparkline SVG cu trend-ul ultimelor 7 zile.

### Reset stats
Pentru a reseta toate counterele:
```bash
wp option delete plataegala_stats
```

---

## 7. Registru consimțământ (audit GDPR)

Admin → **Calculator salarial → Registru cookie**

### Ce conține
O înregistrare per decizie de consimțământ:
- Timestamp UTC
- Decizie (accepted_all / rejected_all / partial)
- Categorii acceptate
- Limba la momentul deciziei
- **Hash SHA256 al IP-ului** (nu IP-ul brut — GDPR-friendly)
- URL-ul paginii unde a fost prezentat bannerul

### Filtre disponibile
- După decizie
- După limbă

### Export CSV
Buton „Export CSV" sus → descarcă log-ul filtrat în format CSV (UTF-8 cu BOM, deschide corect în Excel).

### Retenție
Înregistrările mai vechi de **400 zile (~13 luni)** se șterg automat (proces rolling pe 1 din 50 inserari).

### Locație în DB
Tabel: `wp_plataegala_consent_log`

---

## 8. Traduceri (RO / EN / RU)

Stack-ul WPML + filtru gettext custom face ca tot textul plugin-ului să fie editabil per limbă din WP Admin.

### Pentru texte hardcodate în plugin/temă
WP Admin → **WPML → String Translation** → context: `plataegala`

Modificări apar imediat — filtrul citește live din DB.

### Pentru câmpuri ACF
Comută limba din top bar → editează ACF → Save. ACFML stochează separat.

### Pentru pagini WP normale
WP Admin → **WPML → Translation Management** sau direct la pagină → meniul WPML din sidebar.

---

## 9. Întrebări frecvente

### Cum dezactivez bannerul cookie?
Dezactivează plugin-ul. Sau, pentru un singur vizitator, șterge cookie-ul `plataegala_cookie_consent` din browser.

### Cum schimb categoriile de cookie afișate?
Editează `wp-content/plugins/plataegala-plugin/includes/cookie-banner.php` → array `$categories`. Apoi adaugă/șterge logica corespunzătoare în `cookie-banner.js`.

### Counter-ele cresc la fiecare refresh când sunt logat ca admin
Nu. Tracking-ul skipează user-ii logați (vezi `stats-tracker.php` linia ~92).

### Cum schimb culoarea primary?
1. Editează `--pe-color-primary` în:
   - `admin/css/admin-pages.css`
   - `admin/css/admin-global.css`
   - `public/css/cookie-banner.css`
2. Pentru cookie banner JS — `cookie-banner.js` (rgba hardcodate)

### Cum reset-ez rate-limit-ul CF7 pentru un IP testat
```bash
wp transient delete-all
```
Sau șterge tranzientele care încep cu `pe_cf7_rate_*`.

### CSS nu se actualizează după edit
Browser cache. Hard refresh (Cmd+Shift+R) — cache busting e prin `filemtime()`, deci după modificare URL-ul CSS se schimbă automat.

---

## 10. Structura fișierelor (devs)

```
wp-content/plugins/plataegala-plugin/
├── plataegala-plugin.php           Bootstrap + constante
├── uninstall.php                   Cleanup la dezinstalare
├── index.php                       (deny direct access)
├── HOWTO.md                        Acest fișier
│
├── includes/
│   ├── class-plataegala-plugin.php Core loader
│   ├── class-loader.php            Hooks dispatcher
│   ├── class-activator.php         Activare
│   ├── class-deactivator.php       Dezactivare
│   ├── file-importer-handlers.php  Import CSV/XLSX/XML
│   ├── SimpleXLSX.php              Lib XLSX (Shuchkin)
│   ├── disable-comments.php        Disable comments site-wide
│   ├── cf7-bot-protection.php      Honeypot + fast-fill + rate-limit CF7
│   ├── stats-tracker.php           Counter store (option-based)
│   ├── cookie-banner.php           Banner render + helpers WPML-aware
│   ├── consent-log.php             Registru consimțământ + UI admin
│   ├── dashboard-widget.php        Widget cu 4 KPI + sparklines
│   └── admin-branding.php          Phase 1+2+3 admin theming
│
├── admin/
│   ├── class-admin.php             CPT + meniu top-level
│   ├── options-page.php            Pagina „Lista profesiilor" (3 tab-uri)
│   └── css/
│       ├── admin-color-scheme.css  Schema culori sidebar/admin bar
│       ├── admin-global.css        Theming subtil pe tot admin-ul (Phase 3)
│       └── admin-pages.css         Reskin paginile noastre (Phase 2)
│
└── public/
    ├── class-public.php            AJAX search funcții + gettext override WPML
    ├── css/
    │   ├── public.css              (placeholder)
    │   └── cookie-banner.css       Stilul bannerului
    └── js/
        ├── public.js               (placeholder)
        └── cookie-banner.js        Logica bannerului + Site Kit
```

### Hooks importante

| Hook | Locație | Ce face |
|------|---------|---------|
| `gettext` (priority 20) | `class-public.php` | Override traduceri din WPML DB |
| `admin_menu` | `class-admin.php`, `consent-log.php` | Înregistrare meniu |
| `wp_footer` | `cookie-banner.php` | Render banner + FAB |
| `template_redirect` | `stats-tracker.php` | Counter limbă |
| `wpcf7_spam` | `cf7-bot-protection.php` | Anti-spam |
| `wp_dashboard_setup` | `dashboard-widget.php` | Înregistrare widget |
| `admin_init` | `consent-log.php` | Create table + CSV export |

### Constante

```php
PLATAEGALA_PLUGIN_VERSION       // '1.0.0' — bumpează la release
PLATAEGALA_PLUGIN_PATH           // plugin dir path
PLATAEGALA_PLUGIN_URL            // plugin dir URL

PLATAEGALA_CONSENT_COOKIE        // 'plataegala_cookie_consent'
PLATAEGALA_CONSENT_TTL           // 1 year
PLATAEGALA_CONSENT_LOG_TABLE     // 'plataegala_consent_log'
PLATAEGALA_CONSENT_LOG_RETAIN    // 400 days
PLATAEGALA_STATS_OPTION          // 'plataegala_stats'
PLATAEGALA_STATS_RETAIN          // 60 days
PLATAEGALA_LANG_VIEW_TTL         // 30 minutes (dedupe cookie)
PLATAEGALA_CF7_RATE_LIMIT_MAX    // 5 submissions
PLATAEGALA_CF7_RATE_LIMIT_WINDOW // 1 hour
```

---

**Întrebări?** Întreabă echipa de dev sau consultă comentariile inline din fișiere — toate sunt documentate cu context.
