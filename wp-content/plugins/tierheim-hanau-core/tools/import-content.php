<?php
/**
 * Import statischer TYPO3-Seiten + News in WordPress.
 *
 * Erwartet in /wp-content/uploads/_migration/source_site/:
 *   - HTML-Seiten (index.html, verein.html, …) + Unterordner (verein/, aktuelles/, …)
 *
 * Mapping siehe $PAGE_MAP und $NEWS_SRC.
 *
 * Bilder: alle <img src="fileadmin/…"> werden via media_handle_sideload
 * in die Library geladen (Hash-Cache gegen Duplikate) und src wird ersetzt.
 */
if (!defined('ABSPATH')) exit;

function thc_run_import_content($dry = false) {
    $PAGE_MAP = [
        'verein.html'              => 'verein',
        'tierheim.html'            => 'helfen',
        'stadttauben.html'         => 'stadttauben',
        'moechten-sie-helfen.html' => 'helfen',
        'kontakt.html'             => 'kontakt',
        'termine.html'             => 'termine',
        'impressum.html'           => 'impressum',
        'datenschutz.html'         => 'datenschutz',
        'zuhause-gefunden.html'    => 'zuhause-gefunden',
        'suchmeldungen.html'       => 'suchmeldungen',
        'links.html'               => 'links',
    ];
    $NEWS_DIRS = ['aktuelles'];

    // Root-Erkennung: entweder .../source_site/ (TYPO3-Export),
    // oder direkt .../_migration/ falls HTML-Dateien dort liegen.
    $candidates = [
        WP_CONTENT_DIR . '/uploads/_migration/source_site',
        WP_CONTENT_DIR . '/uploads/_migration',
    ];
    $root = null;
    foreach ($candidates as $c) {
        if (is_dir($c) && (file_exists("$c/verein.html") || is_dir("$c/aktuelles"))) { $root = $c; break; }
    }
    if (!$root) {
        WP_CLI::warning("Kein Quell-Verzeichnis mit HTML-Seiten gefunden. Geprüft: " . implode(', ', $candidates));
        WP_CLI::warning("Inhalte bitte nach /wp-content/uploads/_migration/source_site/ legen (enthält z.B. verein.html, aktuelles/).");
        return;
    }
    WP_CLI::log("Quelle: $root");

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $log = $dry ? null : fopen(WP_CONTENT_DIR . '/uploads/_migration/import-log-content.csv', 'w');
    if ($log) fputcsv($log, ['source','type','post_id','slug','images','words']);

    $stats = ['pages'=>0,'posts'=>0,'images'=>0,'skipped'=>0];
    $img_cache = []; // sha1 → attachment_id (de-duplication)

    // --- Pages ---
    foreach ($PAGE_MAP as $src => $slug) {
        $path = "$root/$src";
        if (!file_exists($path)) { $stats['skipped']++; continue; }
        [$title, $gutenberg, $img_count] = thc_html_to_gutenberg($path, $root, $img_cache, $dry);
        $page = get_page_by_path($slug);
        if (!$page) {
            if ($dry) { WP_CLI::log("+ page: $slug"); continue; }
            $pid = wp_insert_post(['post_type'=>'page','post_title'=>$title ?: $slug,'post_name'=>$slug,'post_status'=>'publish','post_content'=>$gutenberg]);
        } else {
            if ($dry) { WP_CLI::log("~ page: $slug"); continue; }
            wp_update_post(['ID'=>$page->ID,'post_content'=>$gutenberg] + ($title ? ['post_title'=>$title] : []));
            $pid = $page->ID;
        }
        update_post_meta($pid, '_th_source', $src);
        $stats['pages']++; $stats['images'] += $img_count;
        if ($log) fputcsv($log, [$src,'page',$pid,$slug,$img_count,str_word_count(strip_tags($gutenberg))]);
    }

    // --- News ---
    foreach ($NEWS_DIRS as $dir) {
        $full = "$root/$dir";
        if (!is_dir($full)) continue;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->getExtension() !== 'html') continue;
            $slug = sanitize_title(pathinfo($file->getFilename(), PATHINFO_FILENAME));
            $existing = get_page_by_path($slug, OBJECT, 'post');
            [$title, $gutenberg, $img_count] = thc_html_to_gutenberg($file->getPathname(), $root, $img_cache, $dry);
            if ($dry) { WP_CLI::log(($existing ? '~ ' : '+ ') . "post: $slug"); continue; }
            $arr = ['post_type'=>'post','post_title'=>$title ?: $slug,'post_name'=>$slug,'post_status'=>'publish','post_content'=>$gutenberg];
            if ($existing) { $arr['ID'] = $existing->ID; wp_update_post($arr); $pid = $existing->ID; }
            else { $pid = wp_insert_post($arr); }
            wp_set_object_terms($pid, ['Aktuelles'], 'category', true);
            update_post_meta($pid, '_th_source', str_replace($root . '/', '', $file->getPathname()));
            $stats['posts']++; $stats['images'] += $img_count;
            if ($log) fputcsv($log, [str_replace($root.'/','',$file->getPathname()),'post',$pid,$slug,$img_count,0]);
        }
    }

    if ($log) fclose($log);
    WP_CLI::success("Pages:{$stats['pages']} Posts:{$stats['posts']} Images:{$stats['images']} Skipped:{$stats['skipped']}");
}

/** Extrahiert Haupt-Content aus einer TYPO3-HTML-Seite, wandelt ihn in Gutenberg-Markup,
 *  sideloaded verlinkte Bilder.  Rückgabe: [title, gutenberg_content, image_count]. */
function thc_html_to_gutenberg($path, $src_root, &$img_cache, $dry = false) {
    $html = @file_get_contents($path);
    if (!$html) return ['', '', 0];
    libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $doc->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
    libxml_clear_errors();

    // Title aus <h1> oder <title>
    $title = '';
    $h1 = $doc->getElementsByTagName('h1');
    if ($h1->length) $title = trim($h1->item(0)->textContent);
    if (!$title) {
        $t = $doc->getElementsByTagName('title');
        if ($t->length) $title = trim($t->item(0)->textContent);
    }

    // Main content: bevorzugt <main>, sonst <div id="content">, sonst <body>
    $xpath = new DOMXPath($doc);
    $container = $xpath->query('//main')->item(0)
        ?: $xpath->query('//*[@id="content"]')->item(0)
        ?: $xpath->query('//*[contains(@class,"content")]')->item(0)
        ?: $doc->getElementsByTagName('body')->item(0);
    if (!$container) return [$title, '', 0];

    // Strip unwanted elements (nav, aside, footer, script, style)
    foreach (['nav','aside','footer','header','script','style','form'] as $tag) {
        foreach (iterator_to_array($container->getElementsByTagName($tag)) as $el)
            $el->parentNode->removeChild($el);
    }

    $gutenberg = '';
    $img_count = 0;

    foreach ($container->childNodes as $node) {
        $gutenberg .= thc_node_to_block($node, $src_root, $img_cache, $img_count, $dry);
    }
    return [$title, trim($gutenberg), $img_count];
}

function thc_node_to_block($node, $src_root, &$img_cache, &$img_count, $dry) {
    if ($node->nodeType !== XML_ELEMENT_NODE) {
        $t = trim($node->textContent);
        return $t ? "<!-- wp:paragraph --><p>" . esc_html($t) . "</p><!-- /wp:paragraph -->\n" : '';
    }
    $tag = strtolower($node->nodeName);
    $inner = '';
    foreach ($node->childNodes as $c) $inner .= $node->ownerDocument->saveHTML($c);
    $inner_text = trim(strip_tags($inner));

    switch ($tag) {
        case 'h1': case 'h2':
            return $inner_text ? "<!-- wp:heading --><h2>" . esc_html($inner_text) . "</h2><!-- /wp:heading -->\n" : '';
        case 'h3':
            return $inner_text ? "<!-- wp:heading {\"level\":3} --><h3>" . esc_html($inner_text) . "</h3><!-- /wp:heading -->\n" : '';
        case 'h4':
            return $inner_text ? "<!-- wp:heading {\"level\":4} --><h4>" . esc_html($inner_text) . "</h4><!-- /wp:heading -->\n" : '';
        case 'p':
            if (!$inner_text) return '';
            return "<!-- wp:paragraph --><p>" . wp_kses_post($inner) . "</p><!-- /wp:paragraph -->\n";
        case 'ul': case 'ol':
            return "<!-- wp:list --><$tag>" . wp_kses_post($inner) . "</$tag><!-- /wp:list -->\n";
        case 'img':
            $src = $node->getAttribute('src');
            $alt = $node->getAttribute('alt');
            if (!$src) return '';
            $abs = strpos($src, 'http') === 0 ? null : "$src_root/" . ltrim($src, '/');
            if (!$abs || !file_exists($abs)) return '';
            $att_id = thc_import_image($abs, $img_cache, $dry);
            if (!$att_id) return '';
            $img_count++;
            $url = wp_get_attachment_url($att_id);
            return "<!-- wp:image {\"id\":$att_id} --><figure class=\"wp-block-image\"><img src=\"$url\" alt=\"" . esc_attr($alt) . "\"/></figure><!-- /wp:image -->\n";
        case 'div': case 'section': case 'article':
            $out = '';
            foreach ($node->childNodes as $c) $out .= thc_node_to_block($c, $src_root, $img_cache, $img_count, $dry);
            return $out;
        case 'br': case 'hr':
            return $tag === 'hr' ? "<!-- wp:separator --><hr class=\"wp-block-separator\"/><!-- /wp:separator -->\n" : '';
        default:
            // inline content → paragraph
            if ($inner_text) return "<!-- wp:paragraph --><p>" . wp_kses_post($inner) . "</p><!-- /wp:paragraph -->\n";
            return '';
    }
}

function thc_import_image($abs_path, &$cache, $dry) {
    $hash = sha1_file($abs_path);
    if (isset($cache[$hash])) return $cache[$hash];
    if ($dry) { $cache[$hash] = 0; return 0; }
    $tmp = wp_tempnam(basename($abs_path));
    copy($abs_path, $tmp);
    $att_id = media_handle_sideload(['name'=>basename($abs_path),'tmp_name'=>$tmp], 0);
    if (is_wp_error($att_id)) { @unlink($tmp); return 0; }
    $cache[$hash] = $att_id;
    return $att_id;
}
