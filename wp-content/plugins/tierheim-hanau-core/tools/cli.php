<?php
/**
 * WP-CLI-Kommandos:
 *   wp tierheim import-animals   — /wp-content/uploads/_migration/animals.json → CPT `tier`
 *   wp tierheim import-content   — /wp-content/uploads/_migration/source_site/ → Pages + News
 *   wp tierheim reset-seeded     — löscht alle geseedeten Seiten (Vorsicht!)
 */
if (!defined('ABSPATH')) exit;

/**
 * Importiert Tiere aus animals.json.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Nichts schreiben, nur anzeigen.
 */
WP_CLI::add_command('tierheim import-animals', function ($args, $assoc_args) {
    require_once THC_DIR . 'tools/import-animals.php';
    thc_run_import_animals(!empty($assoc_args['dry-run']));
});

/**
 * Importiert statische Seiten + News aus dem TYPO3-Export.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Nichts schreiben, nur anzeigen.
 */
WP_CLI::add_command('tierheim import-content', function ($args, $assoc_args) {
    require_once THC_DIR . 'tools/import-content.php';
    thc_run_import_content(!empty($assoc_args['dry-run']));
});

/**
 * Löscht alle durch die Plugin-Aktivierung angelegten Seiten.
 */
WP_CLI::add_command('tierheim reset-seeded', function () {
    $slugs = ['startseite','spenden','kontakt','vermittlungsanfrage','verein','helfen',
        'patenschaft','gassi-gehen','mitglied-werden','zuhause-gefunden','termine',
        'impressum','datenschutz','aktuelles'];
    foreach ($slugs as $s) {
        $p = get_page_by_path($s);
        if ($p) { wp_delete_post($p->ID, true); WP_CLI::log("deleted: $s"); }
    }
    WP_CLI::success('done');
});
