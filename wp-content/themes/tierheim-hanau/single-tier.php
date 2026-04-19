<?php
/**
 * single-tier.php — Einzelnes Tier.
 * Entspricht der Vorlage ui_kits/website/templates/template-detail.html
 */
if (!defined('ABSPATH')) exit;
get_header();
while (have_posts()) : the_post();
  $gallery = get_field('gallery');
  $facts = th_animal_facts(get_the_ID());
  $arrived = get_field('arrived_at');
  $tagline = get_field('tagline');
?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <a href="<?php echo esc_url(get_post_type_archive_link('tier')); ?>">Tiere</a> <span aria-hidden="true">/</span>
    <span aria-current="page"><?php the_title(); ?></span>
  </div>
</nav>

<section class="detail">
  <div class="inner">
    <div class="gallery">
      <?php if ($gallery && count($gallery)) : ?>
        <img class="main-photo" id="main-photo" src="<?php echo esc_url($gallery[0]['sizes']['large'] ?? $gallery[0]['url']); ?>" alt="<?php echo esc_attr($gallery[0]['alt'] ?: get_the_title()); ?>">
        <div class="thumbs">
          <?php foreach (array_slice($gallery, 0, 4) as $i => $img) : ?>
            <button class="thumb<?php echo $i === 0 ? ' active' : ''; ?>" data-src="<?php echo esc_url($img['sizes']['large'] ?? $img['url']); ?>" aria-label="Bild <?php echo $i + 1; ?>">
              <img src="<?php echo esc_url($img['sizes']['thumbnail'] ?? $img['url']); ?>" alt="">
            </button>
          <?php endforeach; ?>
        </div>
      <?php elseif (has_post_thumbnail()) : ?>
        <?php the_post_thumbnail('large', ['class' => 'main-photo']); ?>
      <?php endif; ?>
    </div>

    <div>
      <div class="detail-info">
        <span class="eyebrow"><?php echo $arrived ? 'Bei uns seit ' . esc_html($arrived) : 'Sucht ein Zuhause'; ?></span>
        <h1><?php the_title(); ?></h1>
        <?php if ($tagline) : ?><p class="tagline"><?php echo esc_html($tagline); ?></p><?php endif; ?>

        <?php if ($facts) : ?>
          <dl class="facts-grid">
            <?php foreach ($facts as $k => $v) : ?>
              <div class="fact"><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div>
            <?php endforeach; ?>
          </dl>
        <?php endif; ?>

        <div class="detail-desc"><?php the_content(); ?></div>
      </div>

      <aside class="contact-card" aria-label="Kontakt">
        <h2>Möchten Sie <?php the_title(); ?> kennenlernen?</h2>
        <p>Rufen Sie uns an oder kommen Sie zu unseren Öffnungszeiten vorbei.</p>
        <div class="line"><div class="ico-wrap">☎</div><div><strong>06181 – 45 116</strong><span>Mo / Mi / Fr / Sa · 7 – 19 Uhr</span></div></div>
        <div class="line"><div class="ico-wrap">✉</div><div><strong>kontakt@tierheim-hanau.de</strong><span>Antwort in 2 Werktagen</span></div></div>
        <a href="<?php echo esc_url(home_url('/vermittlungsanfrage/?tier=' . get_the_ID())); ?>" class="btn btn-primary">Vermittlung anfragen</a>
      </aside>
    </div>
  </div>
</section>

<script>
document.querySelectorAll('.thumb').forEach(t => t.addEventListener('click', () => {
  document.querySelectorAll('.thumb').forEach(x => x.classList.remove('active'));
  t.classList.add('active');
  document.getElementById('main-photo').src = t.dataset.src;
}));
</script>
<?php endwhile; get_footer();
