<?php if (!defined('ABSPATH')) exit; ?>
</main>

<footer class="footer">
  <div class="inner">
    <div class="cols">
      <div>
        <img src="<?php echo esc_url(get_theme_file_uri('assets/logo/logo-horizontal-inverse.svg')); ?>" alt="<?php bloginfo('name'); ?>" style="height:56px; margin-bottom:16px;">
        <p style="color:color-mix(in oklab, var(--cream) 75%, transparent); font-size:14px; max-width:32ch;">Tierschutzverein Hanau und Umgebung e.V. · Im Dienste der Tiere seit 1957.</p>
      </div>
      <div>
        <h4>Kontakt</h4>
        <ul>
          <li>06181 – 45 116</li>
          <li>kontakt@tierheim-hanau.de</li>
          <li>Akazienweg 30<br>63450 Hanau</li>
        </ul>
      </div>
      <div>
        <h4>Entdecken</h4>
        <?php wp_nav_menu(['theme_location'=>'footer_browse','container'=>false,'fallback_cb'=>false]); ?>
      </div>
      <div>
        <h4>Rechtliches</h4>
        <?php wp_nav_menu(['theme_location'=>'footer_legal','container'=>false,'fallback_cb'=>false]); ?>
      </div>
    </div>
    <div class="bottom">
      <span>© <?php echo date('Y'); ?> Tierschutzverein Hanau u.U. e.V.</span>
      <span>Gemeinnützig anerkannt · Mitglied im Deutschen Tierschutzbund</span>
    </div>
  </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
