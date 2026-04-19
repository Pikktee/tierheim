<?php
/** front-page.php — Startseite: Hero + Stats + Tiere + Hilfe + Spenden. */
if (!defined('ABSPATH')) exit;
get_header();

// Latest 6 animals (published `tier` posts, exclude Vermittelt/Gedenken)
$latest = new WP_Query([
    'post_type' => 'tier',
    'posts_per_page' => 6,
    'tax_query' => [[
        'taxonomy' => 'tier_status',
        'field' => 'name',
        'terms' => ['Verfügbar', 'Pflegestelle'],
        'operator' => 'IN',
    ]],
]);

// Tier der Woche — one pinned (meta `tier_der_woche` = 1) or fallback to newest
$tdw_q = new WP_Query([
    'post_type' => 'tier', 'posts_per_page' => 1,
    'meta_key' => 'tier_der_woche', 'meta_value' => '1',
]);
if (!$tdw_q->have_posts()) {
    wp_reset_postdata();
    $tdw_q = new WP_Query(['post_type'=>'tier','posts_per_page'=>1,'orderby'=>'date','order'=>'DESC']);
}
$tdw_q->the_post(); $tdw_id = get_the_ID(); $tdw_title = get_the_title(); $tdw_perma = get_permalink();
$tdw_tag = get_field('tagline') ?: get_the_excerpt();
$tdw_thumb = get_the_post_thumbnail_url($tdw_id, 'th-hero');
wp_reset_postdata();

// Stats — pull counts from options or compute live
$n_available = wp_count_posts('tier')->publish;
?>

<section class="hero" aria-labelledby="hero-heading">
  <div class="inner">
    <div>
      <span class="eyebrow"><span class="dot"></span> Heute warten <?php echo (int) $n_available; ?> Tiere auf ein Zuhause</span>
      <h1 id="hero-heading">Ein Zuhause für <em>jedes Tier</em>.</h1>
      <p class="lead">Das Tierheim Hanau betreut durchschnittlich 30 Hunde, 40 Katzen und 40 Kleintiere. Jedes davon hat eine Geschichte — und sucht Menschen, die ihm ein neues Kapitel schenken.</p>
      <div class="actions">
        <a href="<?php echo esc_url(get_post_type_archive_link('tier')); ?>" class="btn btn-primary btn-lg">Tiere kennenlernen →</a>
        <a href="<?php echo esc_url(home_url('/helfen/')); ?>" class="btn btn-outline btn-lg">So können Sie helfen</a>
      </div>
    </div>
    <a class="hero-card" href="<?php echo esc_url($tdw_perma); ?>" style="<?php if($tdw_thumb) echo 'background-image: linear-gradient(180deg, rgba(0,0,0,0) 45%, rgba(58,27,10,0.6) 100%), url(' . esc_url($tdw_thumb) . '); background-size: cover; background-position: center;'; ?>">
      <div class="caption">
        <span class="tag">Tier der Woche</span>
        <h3><?php echo esc_html($tdw_title); ?></h3>
        <?php if ($tdw_tag) : ?><p><?php echo esc_html(wp_trim_words($tdw_tag, 24)); ?></p><?php endif; ?>
        <span class="btn btn-primary btn-sm" style="pointer-events:none;"><?php echo esc_html($tdw_title); ?> kennenlernen →</span>
      </div>
    </a>
  </div>
</section>

<section class="stats" aria-label="Tierheim in Zahlen">
  <div class="inner">
    <div class="stat"><div class="n">1948</div><div class="l">gegründet</div></div>
    <div class="stat"><div class="n">~1.000</div><div class="l">Vereinsmitglieder</div></div>
    <div class="stat"><div class="n"><?php echo (int) $n_available; ?></div><div class="l">Tiere aktuell</div></div>
    <div class="stat"><div class="n">6</div><div class="l">Ehrenamtlicher Vorstand</div></div>
  </div>
</section>

<section class="section" id="tiere" style="background: var(--bg);" aria-labelledby="animals-heading">
  <div class="inner">
    <div class="section-header">
      <div>
        <span class="eyebrow">Unsere Schützlinge</span>
        <h2 id="animals-heading">Diese Tiere suchen ein Zuhause.</h2>
      </div>
      <p class="lead">Jedes Tier wird vor der Vermittlung tierärztlich untersucht, geimpft und gechippt. Wir beraten Sie persönlich, welches Tier zu Ihnen passt.</p>
    </div>
    <?php if ($latest->have_posts()) : ?>
      <div class="animal-grid">
        <?php while ($latest->have_posts()) : $latest->the_post();
          $breed = get_field('breed'); $sex = get_field('sex'); ?>
          <a class="animal-card" href="<?php the_permalink(); ?>">
            <div class="photo"><?php if (has_post_thumbnail()) the_post_thumbnail('th-card'); ?></div>
            <div class="body">
              <h3><?php the_title(); ?></h3>
              <div class="meta"><?php echo esc_html($breed ?: 'Mischling'); if ($sex) echo ' · ' . esc_html($sex); ?></div>
            </div>
          </a>
        <?php endwhile; wp_reset_postdata(); ?>
      </div>
      <div style="margin-top:32px; text-align:center;">
        <a class="btn btn-outline" href="<?php echo esc_url(get_post_type_archive_link('tier')); ?>">Alle Tiere ansehen →</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="helfen" style="background: var(--bg-muted);" aria-labelledby="help-heading">
  <div class="inner">
    <div class="section-header">
      <div>
        <span class="eyebrow">Möchten Sie helfen?</span>
        <h2 id="help-heading">Viele Wege, Gutes zu tun.</h2>
      </div>
      <p class="lead">Auch ohne Spende können Sie viel bewirken — jede helfende Hand und jeder Euro kommt direkt bei unseren Schützlingen an.</p>
    </div>
    <div class="help-grid">
      <a class="help-card" href="<?php echo esc_url(home_url('/spenden/')); ?>">
        <div class="ico-wrap">€</div>
        <h3>Spenden</h3>
        <p>Jeder Euro geht direkt in Futter, Tierarzt­kosten und unsere Einrichtung.</p>
        <span class="more">Mehr erfahren →</span>
      </a>
      <a class="help-card" href="<?php echo esc_url(home_url('/patenschaft/')); ?>">
        <div class="ico-wrap">♥</div>
        <h3>Patenschaft</h3>
        <p>Übernehmen Sie regelmäßig Verantwortung für ein bestimmtes Tier.</p>
        <span class="more">Mehr erfahren →</span>
      </a>
      <a class="help-card" href="<?php echo esc_url(home_url('/gassi-gehen/')); ?>">
        <div class="ico-wrap">☀</div>
        <h3>Gassi gehen</h3>
        <p>Verbringen Sie Zeit mit unseren Hunden — wir freuen uns über jede Stunde.</p>
        <span class="more">Mehr erfahren →</span>
      </a>
      <a class="help-card" href="<?php echo esc_url(home_url('/mitglied-werden/')); ?>">
        <div class="ico-wrap">★</div>
        <h3>Mitglied werden</h3>
        <p>Ab 30 € / Jahr. Stärken Sie den Verein dauerhaft.</p>
        <span class="more">Mehr erfahren →</span>
      </a>
    </div>
  </div>
</section>

<section class="donate" aria-labelledby="donate-heading">
  <div class="inner">
    <div>
      <span class="eyebrow" style="color: var(--sun-300);">Allgemeines Spendenkonto</span>
      <h2 id="donate-heading">Ihre Spende hilft direkt einem Tier.</h2>
      <p>Für Spenden erhalten Sie auf Wunsch eine Spendenbescheinigung. Bitte auf der Überweisung unter „Verwendungszweck" den Hinweis <em>„Spendenquittung"</em> und Ihre Anschrift angeben.</p>
      <p style="font-size:14px; opacity:0.75;">Bei Beträgen bis 300 € genügt gegenüber dem Finanzamt ein vereinfachter Spendennachweis (Überweisungsbeleg oder Kontoauszug).</p>
    </div>
    <div class="panel">
      <h3>Überweisung · Sparkasse Hanau</h3>
      <div style="display:flex; flex-direction:column; gap:10px;">
        <div>
          <div style="font-size:12px; font-weight:700; color:var(--fg3); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:4px;">IBAN</div>
          <div class="iban">DE71 5065 0023 0000 0303 04</div>
        </div>
        <div>
          <div style="font-size:12px; font-weight:700; color:var(--fg3); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:4px;">BIC</div>
          <div class="iban">HELADEF1HAN</div>
        </div>
      </div>
      <div class="row-btns">
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/spenden/')); ?>">Online spenden →</a>
        <a class="btn btn-outline" href="https://www.paypal.com/donate/?hosted_button_id=…" target="_blank" rel="noopener">PayPal</a>
      </div>
    </div>
  </div>
</section>

<?php get_footer();
