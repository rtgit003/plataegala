# PlataEgala

Platformă WordPress e-gov pentru informații salariale, Republica Moldova.

- **URL producție:** https://plataegala.md
- **Limbi:** RO (sursă), RU, EN — prin WPML

## Structura repository

```
wp-content/
├── themes/plataegala-egov/      Tema activă — vezi CLAUDE.md în interior
└── plugins/plataegala-plugin/   Plugin companion — CPT, cookie banner, calculator, dashboard widget, audit GDPR
```

WP core, alte plugin-uri terțe (ACF Pro, WPML, Site Kit, CF7), uploads și
`wp-config.php` **nu** sunt versionate în acest repo — sunt gestionate
separat pe fiecare mediu (dev / demo / live).

## Documentație detaliată

- [`wp-content/plugins/plataegala-plugin/HOWTO.md`](wp-content/plugins/plataegala-plugin/HOWTO.md) — Ghid complet plugin (admin, banner, calculator, audit GDPR)
- [`wp-content/themes/plataegala-egov/CLAUDE.md`](wp-content/themes/plataegala-egov/CLAUDE.md) — Arhitectură temă (build SCSS, page templates, calculator JS)

## Funcționalități cheie

### Plugin (`plataegala-plugin`)
- CPT `activitati_economice` pentru pagina Statistici
- Tabele DB separate per limbă pentru clasificatorul CORM (~5,716 funcții × 3 limbi)
- Cookie banner egov design system + integrare Google Site Kit Consent Mode v2
- Anti-spam CF7 (honeypot + min-fill-time + rate-limit per IP)
- Dashboard widget cu 4 KPI + sparklines + period selector
- Registru consimțământ GDPR (proof of consent cu hash IP)
- Branding admin (color scheme, login screen, footer)

### Temă (`plataegala-egov`)
- Bazată pe `_s` + Bootstrap 5
- 4-step salary calculator (shortcode `[salary_calculator]`)
- Chart.js pentru pagina Statistici
- Footer cu 3 coloane (copyright | linkuri legale | dev attribution)
- 404 page cu search egov + linkuri rapide

## Deploy

Vezi [`deploy-files.sh`](deploy-files.sh) pentru deploy parțial de fișiere
prin SSH pe demo. Pe live se uploadează manual.

---

© RT Design Studio
