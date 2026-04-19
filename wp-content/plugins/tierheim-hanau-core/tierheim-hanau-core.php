<?php
/**
 * Plugin Name: Tierheim Hanau — Core
 * Description: Datenstruktur, Seiten-Seeding, Migrations-Tools und Formular-Handler für die Website des Tierheim Hanau. Theme-unabhängig.
 * Version: 0.1.0
 * Author: Tierschutzverein Hanau und Umgebung e.V.
 * Text Domain: tierheim-hanau-core
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('THC_VERSION', '0.1.0');
define('THC_DIR', plugin_dir_path(__FILE__));

/* -------------------------------------------------------------------------
 * Custom Post Type: tier + Taxonomien
 * ------------------------------------------------------------------------- */
add_action('init', function () {
    register_post_type('tier', [
        'labels' => [
            'name' => 'Tiere', 'singular_name' => 'Tier',
            'add_new' => 'Neues Tier', 'add_new_item' => 'Neues Tier anlegen',
            'edit_item' => 'Tier bearbeiten', 'all_items' => 'Alle Tiere',
            'menu_name' => 'Tiere',
        ],
        'public' => true, 'has_archive' => 'tiere',
        'rewrite' => ['slug' => 'tier', 'with_front' => false],
        'menu_icon' => 'dashicons-heart',
        'supports' => ['title','editor','thumbnail','revisions','excerpt'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('tierart', 'tier', [
        'labels' => ['name' => 'Tierarten', 'singular_name' => 'Tierart'],
        'hierarchical' => true, 'show_in_rest' => true,
        'rewrite' => ['slug' => 'tiere', 'with_front' => false],
    ]);
    register_taxonomy('herkunft', 'tier', [
        'labels' => ['name' => 'Herkunft', 'singular_name' => 'Herkunft'],
        'hierarchical' => false, 'show_in_rest' => true,
    ]);
    register_taxonomy('tier_status', 'tier', [
        'labels' => ['name' => 'Tier-Status', 'singular_name' => 'Status'],
        'hierarchical' => false, 'show_in_rest' => true,
    ]);

    foreach (['Hund','Katze','Kaninchen','Kleintier'] as $t)
        if (!term_exists($t, 'tierart')) wp_insert_term($t, 'tierart');
    foreach (['Tierheim','Von Privat','Andere Organisation'] as $t)
        if (!term_exists($t, 'herkunft')) wp_insert_term($t, 'herkunft');
    foreach (['Verfügbar','Pflegestelle','Vermittelt','Im Gedenken'] as $t)
        if (!term_exists($t, 'tier_status')) wp_insert_term($t, 'tier_status');
});

/* -------------------------------------------------------------------------
 * ACF-Feldgruppe (wirkt nur wenn ACF Pro geladen ist)
 * ------------------------------------------------------------------------- */
add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) return;
    acf_add_local_field_group([
        'key' => 'group_tier', 'title' => 'Tier-Daten',
        'location' => [[['param'=>'post_type','operator'=>'==','value'=>'tier']]],
        'fields' => [
            ['key'=>'field_breed','label'=>'Rasse','name'=>'breed','type'=>'text'],
            ['key'=>'field_born','label'=>'Geboren','name'=>'born','type'=>'text'],
            ['key'=>'field_sex','label'=>'Geschlecht','name'=>'sex','type'=>'select','choices'=>['weiblich'=>'weiblich','weiblich_k'=>'weiblich, kastriert','maennlich'=>'männlich','maennlich_k'=>'männlich, kastriert']],
            ['key'=>'field_color','label'=>'Farbe','name'=>'color','type'=>'text'],
            ['key'=>'field_size','label'=>'Größe','name'=>'size','type'=>'text'],
            ['key'=>'field_weight','label'=>'Gewicht','name'=>'weight','type'=>'text'],
            ['key'=>'field_arrived','label'=>'Bei uns seit','name'=>'arrived_at','type'=>'date_picker','display_format'=>'d.m.Y','return_format'=>'d.m.Y'],
            ['key'=>'field_tagline','label'=>'Kurzbeschreibung','name'=>'tagline','type'=>'text'],
            ['key'=>'field_gallery','label'=>'Galerie','name'=>'gallery','type'=>'gallery'],
            ['key'=>'field_traits','label'=>'Eigenschaften','name'=>'traits','type'=>'checkbox','choices'=>[
                'kinderlieb'=>'mit Kindern','mit_hunden'=>'mit Hunden','mit_katzen'=>'mit Katzen',
                'erfahren'=>'Erfahrung nötig','aktiv'=>'aktiv','ruhig'=>'ruhig','sensibel'=>'sensibel',
                'garten'=>'braucht Garten','wohnung'=>'Wohnungshaltung'
            ]],
        ],
    ]);
});

/* -------------------------------------------------------------------------
 * Template-Helper (auch ohne Theme verwendbar)
 * ------------------------------------------------------------------------- */
if (!function_exists('th_animal_facts')) {
    function th_animal_facts($post_id) {
        $get = function ($key) use ($post_id) {
            if (function_exists('get_field')) return get_field($key, $post_id);
            return get_post_meta($post_id, $key, true);
        };
        $f = [
            'Rasse' => $get('breed'),
            'Geboren' => $get('born'),
            'Geschlecht' => $get('sex'),
            'Größe' => $get('size'),
            'Gewicht' => $get('weight'),
            'Farbe' => $get('color'),
        ];
        return array_filter($f);
    }
}

/* -------------------------------------------------------------------------
 * Kontaktformular-Fallback
 * ------------------------------------------------------------------------- */
add_action('admin_post_nopriv_th_contact', 'thc_handle_contact');
add_action('admin_post_th_contact', 'thc_handle_contact');
function thc_handle_contact() {
    if (!isset($_POST['_thnonce']) || !wp_verify_nonce($_POST['_thnonce'], 'th_contact'))
        wp_die('Ungültige Anfrage.');
    if (empty($_POST['consent'])) wp_die('Bitte stimmen Sie der Datenschutzerklärung zu.');

    $name = sanitize_text_field($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $phone = sanitize_text_field($_POST['phone'] ?? '');
    $msg = sanitize_textarea_field($_POST['message'] ?? '');
    $tier = isset($_POST['tier_id']) ? get_post((int) $_POST['tier_id']) : null;
    if (!is_email($email) || !$name || !$msg) wp_die('Bitte Pflichtfelder ausfüllen.');

    $body = "Name: $name\nE-Mail: $email\nTelefon: $phone\n";
    if ($tier) $body .= "Tier: {$tier->post_title} (" . get_permalink($tier) . ")\n";
    $body .= "\n$msg\n";
    wp_mail(get_option('admin_email'),
        '[Vermittlungsanfrage] ' . ($tier ? $tier->post_title : 'Allgemein'),
        $body, ["Reply-To: $name <$email>"]);

    wp_safe_redirect(add_query_arg('th_sent', '1', wp_get_referer() ?: home_url('/')));
    exit;
}
add_filter('the_content', function ($content) {
    if (is_page() && isset($_GET['th_sent']))
        return '<div class="success-note" role="status">✓ Vielen Dank! Wir melden uns innerhalb von 2 Werktagen.</div>' . $content;
    return $content;
});

/* -------------------------------------------------------------------------
 * Block-Patterns
 * ------------------------------------------------------------------------- */
add_action('init', function () {
    if (!function_exists('register_block_pattern')) return;
    register_block_pattern_category('tierheim', ['label' => 'Tierheim Hanau']);

    register_block_pattern('tierheim-hanau/callout', [
        'title' => 'Hinweis-Box (terracotta)', 'categories' => ['tierheim'],
        'content' => '<!-- wp:group {"style":{"color":{"background":"#F4E1D4"},"border":{"radius":"10px"},"spacing":{"padding":{"all":"24px"}}}} --><div class="wp-block-group has-background" style="background-color:#F4E1D4;border-radius:10px;padding:24px"><!-- wp:heading {"level":3} --><h3>Wichtiger Hinweis</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Hier Text einfügen.</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
    ]);
    register_block_pattern('tierheim-hanau/cta-dark', [
        'title' => 'Dunkler Call-to-Action', 'categories' => ['tierheim'],
        'content' => '<!-- wp:group {"style":{"color":{"background":"#224A30","text":"#FBF3EE"},"border":{"radius":"16px"},"spacing":{"padding":{"all":"40px"}}}} --><div class="wp-block-group has-text-color has-background" style="color:#FBF3EE;background-color:#224A30;border-radius:16px;padding:40px"><!-- wp:heading --><h2 style="color:#FBF3EE">Möchten Sie helfen?</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Beschreibung…</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
    ]);
});

/* -------------------------------------------------------------------------
 * Aktivierungs-Setup: Seiten, Menüs, Permalinks, Optionen
 * ------------------------------------------------------------------------- */
register_activation_hook(__FILE__, 'thc_activate');
function thc_activate() {
    // --- Seiten ---
    $pages = [
        ['title'=>'Startseite', 'slug'=>'startseite', 'template'=>''],
        ['title'=>'Spenden', 'slug'=>'spenden', 'template'=>'page-spenden.php'],
        ['title'=>'Kontakt', 'slug'=>'kontakt', 'template'=>'page-kontakt.php'],
        ['title'=>'Vermittlungsanfrage', 'slug'=>'vermittlungsanfrage', 'template'=>'page-kontakt.php'],
        ['title'=>'Verein', 'slug'=>'verein', 'template'=>''],
        ['title'=>'Helfen', 'slug'=>'helfen', 'template'=>''],
        ['title'=>'Patenschaft', 'slug'=>'patenschaft', 'template'=>''],
        ['title'=>'Gassi gehen', 'slug'=>'gassi-gehen', 'template'=>''],
        ['title'=>'Mitglied werden', 'slug'=>'mitglied-werden', 'template'=>''],
        ['title'=>'Zuhause gefunden', 'slug'=>'zuhause-gefunden', 'template'=>''],
        ['title'=>'Termine', 'slug'=>'termine', 'template'=>''],
        ['title'=>'Impressum', 'slug'=>'impressum', 'template'=>''],
        ['title'=>'Datenschutz', 'slug'=>'datenschutz', 'template'=>''],
        ['title'=>'Aktuelles', 'slug'=>'aktuelles', 'template'=>''],
    ];
    $ids = [];
    foreach ($pages as $p) {
        $existing = get_page_by_path($p['slug']);
        if ($existing) { $ids[$p['slug']] = $existing->ID; continue; }
        $id = wp_insert_post(['post_type'=>'page','post_title'=>$p['title'],'post_name'=>$p['slug'],'post_status'=>'publish','post_content'=>'']);
        if (!is_wp_error($id)) {
            if ($p['template']) update_post_meta($id, '_wp_page_template', $p['template']);
            $ids[$p['slug']] = $id;
        }
    }
    if (!empty($ids['startseite'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['startseite']);
    }
    if (!empty($ids['aktuelles'])) update_option('page_for_posts', $ids['aktuelles']);

    // --- Menüs ---
    $menus = [
        'primary' => ['name'=>'Hauptnavigation','items'=>[
            ['title'=>'Tiere','url'=>'/tiere/'], ['title'=>'Aktuelles','url'=>'/aktuelles/'],
            ['title'=>'Verein','url'=>'/verein/'], ['title'=>'Helfen','url'=>'/helfen/'],
            ['title'=>'Kontakt','url'=>'/kontakt/'],
        ]],
        'footer_browse' => ['name'=>'Footer – Entdecken','items'=>[
            ['title'=>'Tiere','url'=>'/tiere/'], ['title'=>'Zuhause gefunden','url'=>'/zuhause-gefunden/'],
            ['title'=>'Aktuelles','url'=>'/aktuelles/'], ['title'=>'Termine','url'=>'/termine/'],
        ]],
        'footer_legal' => ['name'=>'Footer – Rechtliches','items'=>[
            ['title'=>'Impressum','url'=>'/impressum/'], ['title'=>'Datenschutz','url'=>'/datenschutz/'],
            ['title'=>'Kontakt','url'=>'/kontakt/'],
        ]],
    ];
    $locations = get_theme_mod('nav_menu_locations', []);
    foreach ($menus as $loc => $def) {
        $menu = wp_get_nav_menu_object($def['name']);
        if (!$menu) {
            $mid = wp_create_nav_menu($def['name']);
            foreach ($def['items'] as $i)
                wp_update_nav_menu_item($mid, 0, ['menu-item-title'=>$i['title'],'menu-item-url'=>home_url($i['url']),'menu-item-status'=>'publish']);
            $locations[$loc] = $mid;
        } elseif (empty($locations[$loc])) {
            $locations[$loc] = $menu->term_id;
        }
    }
    set_theme_mod('nav_menu_locations', $locations);

    // --- Optionen ---
    if (get_option('permalink_structure') === '') update_option('permalink_structure', '/%postname%/');
    update_option('blogname', 'Tierheim Hanau');
    update_option('blogdescription', 'Tierschutzverein Hanau und Umgebung e.V.');
    update_option('date_format', 'd.m.Y');
    update_option('time_format', 'H:i');
    update_option('start_of_week', 1);
    update_option('timezone_string', 'Europe/Berlin');
    flush_rewrite_rules();

    set_transient('thc_activation_notice', 1, 60);
}

add_action('admin_notices', function () {
    if (!get_transient('thc_activation_notice')) return;
    delete_transient('thc_activation_notice');
    echo '<div class="notice notice-success is-dismissible"><p><strong>Tierheim Hanau Core</strong> aktiviert. Seiten, Menüs, Permalinks und Grundeinstellungen wurden angelegt. Migration-Tools stehen über WP-CLI bereit (<code>wp tierheim import-animals</code> und <code>wp tierheim import-content</code>).</p></div>';
});

/* -------------------------------------------------------------------------
 * WP-CLI-Kommandos
 * ------------------------------------------------------------------------- */
if (defined('WP_CLI') && WP_CLI) {
    require_once THC_DIR . 'tools/cli.php';
}
