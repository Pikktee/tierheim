<?php
/** Import animals.json → CPT `tier`. Läuft über WP-CLI. Idempotent. */
if (!defined('ABSPATH')) exit;

function thc_run_import_animals($dry = false) {
    $root = WP_CONTENT_DIR . '/uploads/_migration';
    $json = "$root/animals.json";
    if (!file_exists($json)) { WP_CLI::error("Missing $json"); }
    $animals = json_decode(file_get_contents($json), true);
    if (!is_array($animals)) WP_CLI::error("Invalid JSON");

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $log = $dry ? null : fopen("$root/import-log-animals.csv", 'w');
    if ($log) fputcsv($log, ['slug','action','post_id','title','images']);

    $c = $u = $s = $img_total = $img_missing = 0;
    foreach ($animals as $a) {
        $slug = sanitize_title($a['slug'] ?? $a['name'] ?? '');
        if (!$slug) { $s++; continue; }

        $existing = get_posts(['post_type'=>'tier','meta_key'=>'th_source_slug','meta_value'=>$slug,'posts_per_page'=>1,'post_status'=>'any']);
        $postarr = [
            'post_type'=>'tier','post_status'=>'publish',
            'post_title'=>wp_strip_all_tags($a['name'] ?? $slug),
            'post_name'=>$slug,'post_content'=>wp_kses_post($a['description'] ?? ''),
        ];
        if ($dry) {
            WP_CLI::log(($existing ? '~ ' : '+ ') . $slug);
            continue;
        }
        if ($existing) { $postarr['ID'] = $existing[0]->ID; $post_id = wp_update_post($postarr); $u++; $action='update'; }
        else { $post_id = wp_insert_post($postarr); $c++; $action='create'; }

        update_post_meta($post_id, 'th_source_slug', $slug);
        foreach (['breed','born','sex','color','size','weight','arrived_at','tagline'] as $k)
            if (!empty($a[$k])) update_field($k, $a[$k], $post_id);
        if (!empty($a['species'])) wp_set_object_terms($post_id, $a['species'], 'tierart', false);
        wp_set_object_terms($post_id, $a['status'] ?? 'Verfügbar', 'tier_status', false);
        if (!empty($a['traits'])) update_field('traits', $a['traits'], $post_id);

        $gallery = [];
        foreach (($a['images'] ?? []) as $i => $rel) {
            // Pfad normalisieren: "../fileadmin/..." → "fileadmin/..."
            $rel = preg_replace('#^(\.\./)+#', '', $rel);
            $rel = ltrim($rel, '/');
            // Mehrere Kandidaten durchsuchen
            $candidates = [
                "$root/$rel",
                WP_CONTENT_DIR . "/uploads/_migration/$rel",
                WP_CONTENT_DIR . "/uploads/_migration/source_site/$rel",
            ];
            $src = null;
            foreach ($candidates as $c_path) if (file_exists($c_path)) { $src = $c_path; break; }
            if (!$src) { $img_missing++; continue; }
            $tmp = wp_tempnam(basename($src));
            copy($src, $tmp);
            $att = media_handle_sideload(['name'=>basename($src),'tmp_name'=>$tmp], $post_id);
            if (is_wp_error($att)) { @unlink($tmp); continue; }
            $gallery[] = $att;
            if ($i === 0) set_post_thumbnail($post_id, $att);
        }
        if ($gallery) update_field('gallery', $gallery, $post_id);
        $img_total += count($gallery);
        fputcsv($log, [$slug,$action,$post_id,$a['name'] ?? '',count($gallery)]);
    }
    if ($log) fclose($log);
    if ($img_missing) WP_CLI::warning("$img_missing Bilder nicht gefunden — liegen die fileadmin/-Dateien unter /wp-content/uploads/_migration/fileadmin/…?");
    WP_CLI::success("Created:$c Updated:$u Skipped:$s Images:$img_total Missing:$img_missing");
}
