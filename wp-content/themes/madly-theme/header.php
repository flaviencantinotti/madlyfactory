<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<noscript><style>body.mt-cta-solo .mt-tete > a.mt-btn{opacity:1;visibility:visible;translate:none}</style></noscript>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#content">Aller au contenu</a>
<?php if (mt_anime()) : ?>
<div class="mt-rideau" aria-hidden="true"><i class="g"></i><i class="d"></i><img src="<?php echo esc_url(get_theme_file_uri('assets/img/monogramme-lin.svg')); ?>" alt="" width="220" height="220"></div>
<?php endif; ?>
<header class="mt-tete" id="mt-tete">
  <a class="mt-tete__logo" href="<?php echo esc_url(home_url('/')); ?>">
    <img src="<?php echo esc_url(get_theme_file_uri('assets/img/logo-lin.svg')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" width="150" height="102">
  </a>
  <nav aria-label="Principal"><?php mt_menu(); ?></nav>
  <a class="mt-btn mt-btn--petit" href="<?php echo esc_url(home_url('/#devis')); ?>"><span class="mt-btn__t"><span class="long">Demander un devis</span><span class="court">Devis</span></span></a>
  <span class="mt-progres" id="mt-progres"></span>
</header>
