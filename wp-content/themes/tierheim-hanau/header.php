<?php if (!defined('ABSPATH')) exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a href="#main" class="skip-link">Zum Inhalt springen</a>

<div class="emergency">
  <div class="inner">
    <span><strong>Notfall außerhalb der Öffnungszeiten:</strong> <a href="tel:+4915150948935">0151 – 50 94 89 35</a></span>
    <span class="sep" aria-hidden="true">·</span>
    <span>Mo / Mi / Fr / Sa · 7 – 19 Uhr</span>
  </div>
</div>

<header class="header">
  <div class="inner">
    <a href="<?php echo esc_url(home_url('/')); ?>" class="logo" aria-label="Startseite">
      <img src="<?php echo esc_url(get_theme_file_uri('assets/logo/logo-horizontal.svg')); ?>" alt="<?php bloginfo('name'); ?>">
    </a>
    <nav aria-label="Hauptnavigation">
      <?php wp_nav_menu([
        'theme_location' => 'primary',
        'container' => false,
        'menu_class' => 'primary-menu',
        'fallback_cb' => false,
      ]); ?>
    </nav>
    <div class="cta">
      <a href="<?php echo esc_url(home_url('/spenden/')); ?>" class="btn btn-primary btn-sm">Jetzt spenden</a>
    </div>
  </div>
</header>

<main id="main">
