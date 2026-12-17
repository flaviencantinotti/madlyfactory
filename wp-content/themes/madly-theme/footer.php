<?php
defined('ABSPATH') || exit;

// Les pages légales ne sont liées que si elles existent et sont publiées.
$legales = [];
foreach (['conditions-generales-de-location' => 'Conditions générales de location', 'mentions-legales' => 'Mentions légales', 'confidentialite' => 'Confidentialité'] as $adresse => $nom) {
    $page = get_page_by_path($adresse);
    if ($page && $page->post_status === 'publish') {
        $legales[] = '<a href="' . esc_url(get_permalink($page)) . '">' . esc_html($nom) . '</a>';
    }
}
$slogan = get_bloginfo('description');

// Réseaux sociaux : seuls ceux dont l'adresse est saisie dans « Mes informations » apparaissent.
$reseaux = [];
if (mt_info('instagram') !== '') {
    $reseaux[] = [
        'nom' => 'Instagram',
        'url' => mt_info('instagram'),
        'icone' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor"/></svg>',
    ];
}
if (mt_info('facebook') !== '') {
    $reseaux[] = [
        'nom' => 'Facebook',
        'url' => mt_info('facebook'),
        'icone' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M13.5 21v-8h2.7l.4-3.2h-3.1V7.8c0-.9.3-1.5 1.6-1.5h1.7V3.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1v2.4H7.7V13h2.7v8h3.1z"/></svg>',
    ];
}
?>
<footer class="mt-pied">
  <div class="mt-pied__haut">
    <div>
      <p class="mt-pied__mot"><?php echo esc_html(get_bloginfo('name')); ?></p>
      <?php if ($slogan !== '') : ?>
      <p class="mt-pied__slogan"><?php echo esc_html($slogan); ?></p>
      <?php endif; ?>
    </div>
    <a class="mt-btn" href="<?php echo esc_url(home_url('/#devis')); ?>"><span class="mt-btn__t">Demander un devis</span></a>
  </div>
  <div class="mt-pied__cols">
    <nav aria-label="Pied de page">
      <p class="mt-pied__t">Explorer</p>
      <?php mt_menu('mt-pied__liste'); ?>
    </nav>
    <div>
      <p class="mt-pied__t">Nous joindre</p>
      <ul class="mt-pied__liste">
        <?php if (mt_info('telephone') !== '') { echo '<li>' . do_shortcode('[mf_info champ="telephone"]') . '</li>'; } ?>
        <?php if (mt_info('email') !== '') { echo '<li>' . do_shortcode('[mf_info champ="email"]') . '</li>'; } ?>
        <?php if (mt_info('delai_reponse') !== '') { echo '<li class="mt-pied__fin">Réponse ' . esc_html(lcfirst(mt_info('delai_reponse'))) . '</li>'; } ?>
      </ul>
    </div>
    <div>
      <p class="mt-pied__t">Où nous trouver</p>
      <ul class="mt-pied__liste">
        <li>Location de borne photo et de matériel événementiel</li>
        <li class="mt-pied__fin">Doubs et Haute-Saône</li>
      </ul>
    </div>
    <?php if ($reseaux) : ?>
    <div>
      <p class="mt-pied__t">Nous suivre</p>
      <ul class="mt-pied__reseaux">
        <?php foreach ($reseaux as $r) : ?>
        <li><a href="<?php echo esc_url($r['url']); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr($r['nom']); ?> (nouvel onglet)" title="<?php echo esc_attr($r['nom']); ?>"><?php echo $r['icone']; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
  <div class="mt-pied__bas">
    <span>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>, fait main dans le Jura</span>
    <?php if ($legales) : ?>
    <span><?php echo implode(' &middot; ', $legales); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
    <?php endif; ?>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
