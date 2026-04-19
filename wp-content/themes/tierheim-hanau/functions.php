<?php
/**
 * Theme functions: presentation only. Daten/CPT/Seeding → Plugin "tierheim-hanau-core".
 */
if (!defined('ABSPATH')) exit;

define('TH_THEME_VERSION', '0.2.0');

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','style','script']);
    add_theme_support('editor-styles');
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');

    register_nav_menus([
        'primary' => __('Hauptnavigation', 'tierheim-hanau'),
        'footer_browse' => __('Footer: Entdecken', 'tierheim-hanau'),
        'footer_legal' => __('Footer: Rechtliches', 'tierheim-hanau'),
    ]);

    add_image_size('th-card', 640, 480, true);
    add_image_size('th-hero', 960, 1200, true);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('th-tokens', get_theme_file_uri('assets/css/tokens.css'), [], TH_THEME_VERSION);
    wp_enqueue_style('th-app',    get_theme_file_uri('assets/css/app.css'), ['th-tokens'], TH_THEME_VERSION);
    wp_enqueue_style('th-fonts',  'https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&family=Nunito:wght@400;500;600;700&display=swap', [], null);
});

add_action('admin_notices', function () {
    if (is_plugin_active('tierheim-hanau-core/tierheim-hanau-core.php')) return;
    if (!function_exists('is_plugin_active')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if (is_plugin_active('tierheim-hanau-core/tierheim-hanau-core.php')) return;
    echo '<div class="notice notice-warning"><p><strong>Tierheim Hanau:</strong> Bitte zusätzlich das Plugin <em>„Tierheim Hanau — Core"</em> installieren und aktivieren. Ohne das Plugin fehlen CPT, Seiten und Migrations-Tools.</p></div>';
});

// Fallback falls Plugin nicht aktiv ist: kleiner Helper, damit Templates nicht crashen.
if (!function_exists('th_animal_facts')) {
    function th_animal_facts($post_id) { return []; }
}
