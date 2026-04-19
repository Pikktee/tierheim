<?php
/**
 * archive-tier.php — Tierübersicht mit Filter.
 * Entspricht ui_kits/website/templates/template-liste.html
 */
if (!defined('ABSPATH')) exit;
get_header();

$current_art = isset($_GET['art']) ? sanitize_text_field($_GET['art']) : '';
$args = [
  'post_type' => 'tier',
  'posts_per_page' => 24,
  'meta_query' => [],
];
if ($current_art) {
  $args['tax_query'] = [[
    'taxonomy' => 'tierart',
    'field' => 'slug',
    'terms' => $current_art,
  ]];
}
$query = new WP_Query($args);
$all_arten = get_terms(['taxonomy' => 'tierart', 'hide_empty' => false]);
?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <span aria-current="page">Tiere</span>
  </div>
</nav>

<section class="page-header">
  <div class="inner">
    <span class="eyebrow">Unsere Schützlinge</span>
    <h1>Tiere, die ein Zuhause suchen</h1>
    <p class="lead">Jeder unserer Schützlinge hat seine eigene Geschichte — und eine klare Vorstellung davon, wo er oder sie glücklich werden kann.</p>
  </div>
</section>

<section class="filter-bar" aria-label="Filter">
  <div class="inner">
    <div class="filter-group">
      <span class="filter-label">Art</span>
      <div class="chips">
        <a class="chip<?php echo !$current_art ? ' chip-active' : ''; ?>" href="<?php echo esc_url(get_post_type_archive_link('tier')); ?>" aria-pressed="<?php echo !$current_art ? 'true' : 'false'; ?>">Alle</a>
        <?php foreach ($all_arten as $art) : ?>
          <a class="chip<?php echo $current_art === $art->slug ? ' chip-active' : ''; ?>"
             href="<?php echo esc_url(add_query_arg('art', $art->slug, get_post_type_archive_link('tier'))); ?>"
             aria-pressed="<?php echo $current_art === $art->slug ? 'true' : 'false'; ?>"><?php echo esc_html($art->name); ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="filter-spacer"></div>
    <div class="result-count" aria-live="polite"><strong><?php echo (int) $query->found_posts; ?></strong> Tiere suchen ein Zuhause</div>
  </div>
</section>

<section class="section section-grid">
  <div class="inner">
    <?php if ($query->have_posts()) : ?>
      <div class="animal-grid">
        <?php while ($query->have_posts()) : $query->the_post();
          $breed = get_field('breed');
          $arrived = get_field('arrived_at');
          $sex = get_field('sex');
        ?>
          <a class="animal-card" href="<?php the_permalink(); ?>">
            <div class="photo">
              <?php if (has_post_thumbnail()) the_post_thumbnail('th-card'); ?>
            </div>
            <div class="body">
              <h3><?php the_title(); ?></h3>
              <div class="meta"><?php echo esc_html($breed ?: 'Mischling'); ?><?php if ($arrived) echo ' · seit ' . esc_html($arrived); ?></div>
              <?php if ($sex) : ?><div class="traits"><span class="trait"><?php echo esc_html($sex); ?></span></div><?php endif; ?>
            </div>
          </a>
        <?php endwhile; ?>
      </div>
      <div class="pagination"><?php echo paginate_links(['total' => $query->max_num_pages]); ?></div>
    <?php else : ?>
      <p>Aktuell sind keine Tiere in dieser Kategorie eingetragen.</p>
    <?php endif; wp_reset_postdata(); ?>
  </div>
</section>

<aside class="help-strip">
  <div class="inner">
    <div>
      <h2>Nicht das Richtige dabei?</h2>
      <p>Wir haben zusätzlich viele Tiere, die nicht online stehen. Kommen Sie zu unseren Öffnungszeiten vorbei.</p>
    </div>
    <div class="actions">
      <a href="<?php echo esc_url(home_url('/vermittlungsanfrage/')); ?>" class="btn btn-secondary">Vermittlung anfragen</a>
    </div>
  </div>
</aside>
<?php get_footer();
