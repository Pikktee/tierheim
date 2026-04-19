<?php
/** page.php — redaktionelle Standardseite (editorial). */
if (!defined('ABSPATH')) exit;
get_header();
while (have_posts()) : the_post(); ?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <span aria-current="page"><?php the_title(); ?></span>
  </div>
</nav>
<article class="editorial">
  <div class="inner">
    <h1><?php the_title(); ?></h1>
    <?php the_content(); ?>
  </div>
</article>
<?php endwhile; get_footer();
