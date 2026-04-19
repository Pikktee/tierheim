<?php
/** archive.php — Newsübersicht. */
if (!defined('ABSPATH')) exit;
get_header(); ?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <span aria-current="page">Aktuelles</span>
  </div>
</nav>
<section class="page-header">
  <div class="inner">
    <span class="eyebrow">Aktuelles</span>
    <h1>Was uns bewegt.</h1>
    <p class="lead">Neuigkeiten aus dem Tierheim, Termine, Aufrufe und Geschichten aus dem Alltag.</p>
  </div>
</section>
<section class="news-grid">
  <div class="inner">
    <?php if (have_posts()) : ?>
      <div class="grid">
        <?php $i = 0; while (have_posts()) : the_post(); $i++;
          $cats = get_the_category(); ?>
          <a class="news-card<?php echo $i === 1 ? ' feature' : ''; ?>" href="<?php the_permalink(); ?>">
            <div class="img"><?php if (has_post_thumbnail()) the_post_thumbnail('th-card'); ?></div>
            <div class="body">
              <?php if (!empty($cats)) : ?><span class="cat"><?php echo esc_html($cats[0]->name); ?></span><?php endif; ?>
              <h3><?php the_title(); ?></h3>
              <p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 22)); ?></p>
              <span class="date"><?php echo esc_html(get_the_date()); ?></span>
            </div>
          </a>
        <?php endwhile; ?>
      </div>
      <div class="pagination"><?php the_posts_pagination(); ?></div>
    <?php else : ?>
      <p>Aktuell gibt es keine Nachrichten.</p>
    <?php endif; ?>
  </div>
</section>
<?php get_footer();
