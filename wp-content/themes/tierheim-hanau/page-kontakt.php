<?php
/** Template Name: Vermittlungsanfrage */
if (!defined('ABSPATH')) exit;
get_header();

$tier_id = isset($_GET['tier']) ? (int) $_GET['tier'] : 0;
$tier = $tier_id ? get_post($tier_id) : null;

while (have_posts()) : the_post(); ?>
<nav class="breadcrumbs" aria-label="Pfad">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>">Start</a> <span aria-hidden="true">/</span>
    <?php if ($tier) : ?>
      <a href="<?php echo esc_url(get_post_type_archive_link('tier')); ?>">Tiere</a> <span aria-hidden="true">/</span>
      <a href="<?php echo esc_url(get_permalink($tier)); ?>"><?php echo esc_html($tier->post_title); ?></a> <span aria-hidden="true">/</span>
    <?php endif; ?>
    <span aria-current="page"><?php the_title(); ?></span>
  </div>
</nav>
<section class="page-header">
  <div class="inner">
    <span class="eyebrow">Kontakt</span>
    <h1><?php if ($tier) : ?>Möchten Sie <?php echo esc_html($tier->post_title); ?> kennenlernen?<?php else : the_title(); endif; ?></h1>
    <p class="lead">Wir melden uns innerhalb von 2 Werktagen bei Ihnen. Ein Hausbesuch vor der Vermittlung ist für uns Standard — er hilft, die passende Umgebung sicherzustellen.</p>
  </div>
</section>
<section class="editorial">
  <div class="inner">
    <?php the_content(); ?>
    <?php
      // Preferred: Fluent Forms shortcode, editable by staff.
      // Set the form ID in Einstellungen → Tierheim (option `th_contact_form_id`) or
      // hardcode here. Fallback: plain form handled by admin-post.php.
      $form_id = (int) get_option('th_contact_form_id', 0);
      if ($form_id && shortcode_exists('fluentform')) {
          echo do_shortcode('[fluentform id="' . $form_id . '"]');
      } else { ?>
        <form class="form-stack" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:560px; margin-top:32px;">
          <input type="hidden" name="action" value="th_contact">
          <?php if ($tier) : ?><input type="hidden" name="tier_id" value="<?php echo (int) $tier->ID; ?>"><?php endif; ?>
          <?php wp_nonce_field('th_contact', '_thnonce'); ?>
          <div class="form-field"><label>Ihr Name *</label><input type="text" name="name" required></div>
          <div class="form-field"><label>E-Mail *</label><input type="email" name="email" required></div>
          <div class="form-field"><label>Telefon (optional)</label><input type="tel" name="phone"></div>
          <div class="form-field"><label>Nachricht *</label><textarea name="message" rows="5" required></textarea></div>
          <div class="form-field">
            <label style="display:flex; gap:8px; align-items:flex-start; font-weight:400;">
              <input type="checkbox" name="consent" required style="margin-top:4px;">
              <span>Ich habe die <a href="<?php echo esc_url(home_url('/datenschutz/')); ?>">Datenschutzerklärung</a> gelesen.</span>
            </label>
          </div>
          <button class="btn btn-primary btn-lg" type="submit">Anfrage senden</button>
        </form>
    <?php } ?>
  </div>
</section>
<?php endwhile; get_footer();
