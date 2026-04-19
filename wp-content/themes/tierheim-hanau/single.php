<?php
/** single.php — News-Artikel. */
if (!defined('ABSPATH')) exit;
get_header();
while (have_posts()) : the_post();
  $cats = get_the_category();
?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <a href="<?php echo esc_url(get_post_type_archive_link('post') ?: home_url('/aktuelles/')); ?>">Aktuelles</a> <span aria-hidden="true">/</span>
    <span aria-current="page"><?php the_title(); ?></span>
  </div>
</nav>
<article class="news-article">
  <div class="inner">
    <div class="meta">
      <?php if (!empty($cats)) : ?><span class="cat"><?php echo esc_html($cats[0]->name); ?></span><?php endif; ?>
      <span><?php echo esc_html(get_the_date()); ?></span>
    </div>
    <h1><?php the_title(); ?></h1>
    <?php if (has_excerpt()) : ?><p class="lead"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
    <?php if (has_post_thumbnail()) the_post_thumbnail('large', ['class' => 'feature-img']); ?>
    <?php the_content(); ?>
  </div>
</article>
<?php endwhile; get_footer();
