# Tierheim Hanau — Core (Plugin)

Datenstruktur, Seiten-Seeding und Migration für die Tierheim-Hanau-Website. **Theme-unabhängig.**

## Was das Plugin tut

Beim Aktivieren:
- Legt CPT `tier` + Taxonomien (`tierart`, `herkunft`, `tier_status`) an, mit Standard-Terms
- Registriert ACF-Feldgruppe (Rasse, Geboren, Geschlecht, Galerie, Eigenschaften, …)
- Legt 14 Seiten an (Startseite, Spenden, Kontakt, Verein, Helfen, Impressum, …)
- Konfiguriert statische Startseite + `/aktuelles/` als News-Archiv
- Legt 3 Menüs an und weist sie den Positionen zu
- Setzt Permalinks auf `/%postname%/`, Datum-Format, Zeitzone, Sprache
- Registriert Block-Patterns

Laufend:
- Stellt Formular-Handler für Vermittlungs­anfragen bereit (Fallback ohne Fluent Forms)
- Bietet WP-CLI-Kommandos für die Daten-Migration

## Installation

1. Ordner nach `wp-content/plugins/tierheim-hanau-core/` hochladen
2. WP-Admin → Plugins → Aktivieren
3. ACF Pro installieren (separates Plugin, lizenzpflichtig)
4. Theme „Tierheim Hanau" aktivieren

## Migration über WP-CLI

Voraussetzung: SSH-Zugang (bei Raidboxes in der Box-Übersicht verfügbar).

### 1. Dateien hochladen

```
/wp-content/uploads/_migration/
├── animals.json              ← aus migration/ im Repo
├── fileadmin/                ← Original-Bilder aus TYPO3
└── source_site/              ← TYPO3-HTML-Export
```

### 2. Import ausführen

```bash
# Dry-Run (keine Änderungen, nur Log)
wp tierheim import-animals --dry-run
wp tierheim import-content --dry-run

# Tatsächlicher Import
wp tierheim import-animals
wp tierheim import-content
```

**Beide Skripte sind idempotent.** Re-Runs aktualisieren bestehende Einträge statt zu duplizieren.

**Logs** (CSV) werden in `wp-content/uploads/_migration/` abgelegt:
- `import-log-animals.csv` — Tier-Slug, Aktion, Post-ID, Bilderzahl
- `import-log-content.csv` — Quelldatei, Typ, Post-ID, Bilderzahl, Wortzahl

### 3. Zurücksetzen (nur zum Testen!)

```bash
wp tierheim reset-seeded   # löscht alle 14 geseedeten Seiten
```

## Was `import-content` tut

Für jede HTML-Datei aus dem TYPO3-Export:
1. Liest mit `DOMDocument` den Haupt-Content (ohne Nav/Footer/Sidebar)
2. Wandelt `<h1>`/`<h2>`/`<h3>`, `<p>`, `<ul>`, `<ol>`, `<img>`, `<hr>` in Gutenberg-Blocks
3. Erkennt `<img src="fileadmin/…">` → sideload in Media Library
4. **De-dupliziert Bilder** per SHA-1-Hash (gleiches Bild nur einmal in der Library)
5. Ersetzt `src` durch WordPress-URL

**Grenzen:**
- Verschachtelte TYPO3-Konstrukte (Slider, Accordions) werden linearisiert
- Fehlende Alt-Texte werden nicht erfunden — Redaktion muss nachpflegen
- PDFs werden nicht automatisch verlinkt

## Dateien

```
tierheim-hanau-core/
├── tierheim-hanau-core.php    Hauptdatei: CPT, Seeding, Patterns, Formular
├── tools/
│   ├── cli.php                WP-CLI-Command-Registrierung
│   ├── import-animals.php     animals.json → CPT `tier`
│   └── import-content.php     source_site/ → Pages + News + Bilder
└── README.md
```
