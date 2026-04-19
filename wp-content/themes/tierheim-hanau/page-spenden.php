<?php
/** Template Name: Spendenseite */
if (!defined('ABSPATH')) exit;
get_header(); while (have_posts()) : the_post(); ?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <span aria-current="page"><?php the_title(); ?></span>
  </div>
</nav>
<section class="page-header">
  <div class="inner">
    <span class="eyebrow">Ihre Unterstützung</span>
    <h1><?php the_title(); ?></h1>
    <?php if (has_excerpt()) : ?><p class="lead"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
  </div>
</section>
<article class="editorial">
  <div class="inner"><?php the_content(); ?></div>
</article>
<section class="donate" aria-label="Spendenkonto">
  <div class="inner">
    <div>
      <h2 style="color:var(--cream); font-family:var(--font-serif); font-size:36px; margin-bottom:18px;">Spenden Sie per Überweisung</h2>
      <p>Jeder Euro fließt direkt in die Versorgung unserer Schützlinge.<br>Bei Beträgen bis 300 € genügt der Überweisungsbeleg als Nachweis.</p>
    </div>
    <div class="panel">
      <h3>Sparkasse Hanau</h3>
      <div><strong>IBAN</strong><div class="iban">DE71 5065 0023 0000 0303 04</div></div>
      <div style="margin-top:10px;"><strong>BIC</strong><div class="iban">HELADEF1HAN</div></div>
    </div>
  </div>
</section>
<?php endwhile; get_footer();
