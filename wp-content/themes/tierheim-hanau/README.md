# Theme ist komplett installationsbereit

## Schnell-Installation (Raidboxes oder andere)

1. **Ordner `theme/tierheim-hanau/`** per SFTP nach `wp-content/themes/tierheim-hanau/` hochladen.
2. WP-Admin → **Design → Themes** → „Tierheim Hanau" aktivieren.
   → Menüs werden automatisch angelegt (Hauptnavigation, Footer-Entdecken, Footer-Rechtliches).
3. Plugins installieren (alle über WP-Admin → Plugins → Installieren):
   - **Advanced Custom Fields Pro** (lizenzpflichtig — lädt die Feldgruppe automatisch aus `functions.php`)
   - **Fluent Forms** (optional — für komfortable Kontaktformulare; ohne es läuft der eingebaute Fallback)
   - **Redirection** (für 301-Redirects alter TYPO3-URLs)
   - **UpdraftPlus** (Backup)
   - **Wordfence** (Security)
   - **Yoast SEO**

## Seiten anlegen

WP-Admin → **Seiten → Neu**. Für jede dieser Seiten Titel + Inhalt + Template wählen:

| Titel | Slug | Template | Inhalt |
|---|---|---|---|
| Startseite | — | Standard | leer — `front-page.php` übernimmt |
| Spenden | `/spenden/` | **Spendenseite** | Fließtext zur Spendenaktion |
| Kontakt | `/kontakt/` | **Vermittlungsanfrage** | Einleitung, Formular wird automatisch angehängt |
| Vermittlungsanfrage | `/vermittlungsanfrage/` | **Vermittlungsanfrage** | (dieselbe Vorlage — für Deep-Links aus Tier-Details) |
| Verein | `/verein/` | Standard | Editorial-Text |
| Helfen | `/helfen/` | Standard | Overview der Hilfswege |
| Impressum | `/impressum/` | Standard | rechtl. Text |
| Datenschutz | `/datenschutz/` | Standard | rechtl. Text |

Dann **Einstellungen → Lesen** → „Startseite zeigt: Eine statische Seite" → Startseite = „Startseite".

## Custom Post Type & Taxonomien

Sind aktiv, sobald das Theme aktiv ist:
- CPT **Tier** (`/tier/<slug>/`, Archiv `/tiere/`)
- Taxonomien: **Tierart** (Hund/Katze/Kaninchen/Kleintier), **Herkunft**, **Tier-Status** (Verfügbar/Pflegestelle/Vermittelt/Im Gedenken)
- ACF-Felder: Rasse, Geboren, Geschlecht, Farbe, Größe, Gewicht, Bei uns seit, Kurzbeschreibung, Galerie, Eigenschaften

## Migration der 119 Tiere

1. `migration/animals.json` aus diesem Repo sowie relevante `fileadmin/`-Bilder per SFTP nach `wp-content/uploads/_migration/` hochladen
2. WP-CLI auf dem Server (bei Raidboxes über SSH verfügbar):
   ```
   wp eval-file wp-content/themes/tierheim-hanau/tools/import.php
   ```
3. Log in `wp-content/uploads/_migration/import-log.csv` prüfen

Das Skript ist **idempotent** — Wiederholung aktualisiert bestehende Posts (Match über `meta_key = th_source_slug`).

## Dateistruktur

```
tierheim-hanau/
├── style.css                  Theme-Header
├── functions.php              CPT, Taxonomien, ACF, Menüs, Form-Handler, Patterns
├── header.php / footer.php
├── index.php / front-page.php
├── single-tier.php            Tier-Detail
├── archive-tier.php           Tierliste mit Filter
├── page.php                   Editorial-Standard
├── page-spenden.php           Template: Spendenseite
├── page-kontakt.php           Template: Vermittlungsanfrage
├── single.php / archive.php   News
├── assets/
│   ├── css/tokens.css
│   ├── css/app.css
│   └── logo/
└── tools/import.php           animals.json → WP-CPT
```

## Weiterführende Doku im Repo

- `HOSTING.md` — Hoster-Empfehlung + Kostenplan
- `MIGRATION.md` — detaillierter Migrations-Ablauf
- `ACCESSIBILITY.md` — WCAG-Checkliste für die Redaktion
- `CMS_DECISION.md` — Memo: warum WordPress
