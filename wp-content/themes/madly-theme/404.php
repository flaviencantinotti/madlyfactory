<?php
defined('ABSPATH') || exit;

get_header();
?>
<main id="content" class="mt-404">
  <p class="mt-404__code">Erreur 404</p>
  <h1>Cette page n'existe pas</h1>
  <p>Elle a peut-être été déplacée, ou l'adresse contient une faute. Vous pouvez revenir à l'accueil ou nous écrire directement.</p>
  <p class="mt-404__actions">
    <a class="mt-btn mt-btn--noyer" href="<?php echo esc_url(home_url('/')); ?>"><span class="mt-btn__t">Retour à l'accueil</span></a>
    <a class="mt-btn mt-btn--contour mt-btn--sur-clair" href="<?php echo esc_url(home_url('/#devis')); ?>"><span class="mt-btn__t">Demander un devis</span></a>
  </p>
</main>
<?php get_footer(); ?>