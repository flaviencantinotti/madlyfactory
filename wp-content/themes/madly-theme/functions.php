<?php
defined('ABSPATH') || exit;

define('MT_VERSION', '0.2.0');

add_action('after_setup_theme', function () {
    register_nav_menus(['principal' => 'Menu principal']);
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
}, 20);

/** Vrai sur l'accueil du site. */
function mt_accueil(): bool
{
    return is_front_page();
}

/** Vrai dans l'éditeur Elementor et dans son aperçu : les effets et le pop-up n'y sont pas actifs. */
function mt_editeur(): bool
{
    if (!class_exists('\Elementor\Plugin')) {
        return false;
    }
    $elementor = \Elementor\Plugin::$instance;

    return ($elementor->editor && $elementor->editor->is_edit_mode()) || ($elementor->preview && $elementor->preview->is_preview_mode());
}

/** Vrai quand les mouvements de l'accueil doivent être actifs : jamais dans l'éditeur Elementor. */
function mt_anime(): bool
{
    return mt_accueil() && !mt_editeur();
}

/** Numéro de version d'un fichier du thème : sa date de modification, pour que le navigateur recharge dès qu'il change. */
function mt_ver(string $fichier): string
{
    $chemin = get_theme_file_path($fichier);

    return is_readable($chemin) ? (string) filemtime($chemin) : MT_VERSION;
}

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('madly-theme', get_stylesheet_uri(), [], mt_ver('style.css'));
    wp_enqueue_script('madly-theme', get_theme_file_uri('assets/theme.js'), [], mt_ver('assets/theme.js'), ['strategy' => 'defer', 'in_footer' => true]);
    if (mt_anime()) {
        wp_enqueue_script('madly-accueil', get_theme_file_uri('assets/accueil.js'), [], mt_ver('assets/accueil.js'), ['strategy' => 'defer', 'in_footer' => true]);
    }
}, 20);

/* Légèreté ---------------------------------------------------------------- */

/** Vrai quand la page est faite uniquement de blocs Elementor sans JavaScript : titres, textes, images, codes courts, boutons. */
function mt_elementor_sans_js(): bool
{
    if (is_admin() || !is_singular() || mt_editeur()) {
        return false;
    }
    $donnees = (string) get_post_meta(get_queried_object_id(), '_elementor_data', true);
    if ($donnees === '') {
        return false;
    }
    // Une animation d'entrée, un effet de mouvement, un fond en image ou en vidéo demandent le JavaScript d'Elementor.
    if (preg_match('/"(_animation|animation|_transform_[a-z_]+|sticky|background_image|background_video_link|background_slideshow_gallery)"|motion_fx/', $donnees)) {
        return false;
    }
    preg_match_all('/"widgetType":"([a-z0-9-]+)"/', $donnees, $types);
    $sans = ['heading', 'text-editor', 'image', 'shortcode', 'html', 'spacer', 'divider', 'button', 'icon', 'icon-list', 'image-box', 'icon-box'];

    return !array_diff(array_unique($types[1]), $sans);
}

/**
 * Sur l'accueil, deux feuilles du thème parent (thème, en-tête et pied de page) mettent en forme un en-tête et un pied de page que ce thème remplace,
 * et les styles globaux de WordPress préparent un éditeur de blocs que le site n'utilise pas. La feuille de réinitialisation du parent reste chargée :
 * sans elle, tous les éléments passent en `content-box`, les liens se soulignent et les boutons et champs de formulaire perdent leur mise en forme.
 * Les autres pages gardent le style du thème parent tant qu'elles ne sont pas refaites.
 */
function mt_retirer_styles_inutiles(): void
{
    if (!mt_anime()) {
        return;
    }
    foreach (['hello-elementor-theme-style', 'hello-elementor-header-footer', 'global-styles'] as $poignee) {
        wp_dequeue_style($poignee);
    }
}
add_action('wp_enqueue_scripts', 'mt_retirer_styles_inutiles', 100);

// Elementor et jQuery pèsent environ 270 Ko de JavaScript : inutiles quand la page n'utilise aucun bloc qui en a besoin.
function mt_retirer_js_elementor(): void
{
    if (mt_elementor_sans_js()) {
        wp_dequeue_script('elementor-frontend');
    }
}
// Elementor place son script tard : on le retire aussi juste avant l'impression des scripts.
add_action('wp_enqueue_scripts', 'mt_retirer_js_elementor', 100);
add_action('wp_print_scripts', 'mt_retirer_js_elementor', 1);
add_action('wp_print_footer_scripts', 'mt_retirer_js_elementor', 1);

// jQuery Migrate rend de vieux scripts compatibles : aucun script du site n'en a besoin.
add_action('wp_default_scripts', function ($scripts) {
    if (is_admin() || isset($_GET['elementor-preview']) || !isset($scripts->registered['jquery'])) {
        return;
    }
    $scripts->registered['jquery']->deps = array_values(array_diff($scripts->registered['jquery']->deps, ['jquery-migrate']));
});

// Images d'Elementor : la photo d'ouverture est chargée en priorité, toutes les autres seulement quand on s'en approche.
add_filter('elementor/widget/render_content', function ($html, $widget) {
    if ($widget->get_name() !== 'image') {
        return $html;
    }
    $attribut = str_contains((string) $widget->get_settings('_css_classes'), 'mt-hero__fond') ? 'fetchpriority="high"' : 'loading="lazy"';

    return preg_replace('/<img\b(?![^>]*\b(?:loading|fetchpriority)=)/', '<img ' . $attribut, $html, 1) ?? $html;
}, 10, 2);

/** Pop-up de l'offre de lancement : le texte vient du champ « Annonce » de « Mes informations ». Accueil seulement. */
add_action('wp_footer', function () {
    if (!mt_anime() || !function_exists('mf_annonce_active') || !function_exists('mf_info')) {
        return;
    }
    $texte = mf_info('annonce');
    if (!mf_annonce_active($texte, mf_info('annonce_fin'), current_time('Y-m-d'))) {
        return;
    }
    // Le pourcentage du texte devient le grand chiffre du panneau, pour qu'il suive toujours ce que le client a écrit.
    $chiffre = '';
    if (preg_match('/(\d{1,3})\s?%/u', $texte, $m)) {
        $moins = preg_match('/réduction|remise/iu', $texte) ? '&minus;' : '';
        $chiffre = $moins . esc_html($m[1]) . '<small>%</small>';
    }
    ?>
<div class="mt-pop" id="mt-pop" role="dialog" aria-modal="true" aria-labelledby="mt-pop-t" hidden>
  <div class="mt-pop__voile" data-fermer></div>
  <div class="mt-pop__boite" tabindex="-1">
    <div class="mt-pop__cote" aria-hidden="true">
      <?php if ($chiffre !== '') : ?><span class="mt-pop__chiffre"><?php echo $chiffre; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
      <img class="mt-pop__mono" src="<?php echo esc_url(get_theme_file_uri('assets/img/monogramme-lin.svg')); ?>" alt="" width="96" height="96">
    </div>
    <div class="mt-pop__corps">
      <button class="mt-pop__x" type="button" data-fermer aria-label="Fermer"><i></i><i></i></button>
      <h2 class="mt-pop__titre" id="mt-pop-t">Offre d'ouverture</h2>
      <p class="mt-pop__texte"><?php echo esc_html($texte); ?></p>
      <div class="mt-pop__actions">
        <a class="mt-btn mt-btn--noyer" href="#devis" data-fermer><span class="mt-btn__t">Demander un devis</span></a>
        <button class="mt-pop__plus-tard" type="button" data-fermer>Plus tard</button>
      </div>
    </div>
  </div>
</div>
    <?php
}, 5);

// Les deux polices du premier écran sont chargées en avance.
add_action('wp_head', function () {
    foreach (['cormorant-garamond-latin-500-normal', 'jost-latin-400-normal'] as $police) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
            esc_url(get_theme_file_uri('assets/fonts/' . $police . '.woff2'))
        );
    }
}, 1);

// Dès le chargement : on sait si les mouvements s'appliquent, pour que la page ne saute pas quand le script arrive.
// Si le script de l'accueil n'arrive jamais, le rideau s'ouvre quand même.
add_action('wp_head', function () {
    if (!mt_anime()) {
        return;
    }
    ?>
<script>
(function () {
  var r = document.documentElement;
  r.classList.add('js');
  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduit && window.matchMedia('(min-width: 900px)').matches) r.classList.add('mt-anime');
  setTimeout(function () { r.classList.add('mt-ouvert'); }, 3600);
  setTimeout(function () { r.classList.add('mt-fini'); }, 5400);
})();
</script>
    <?php
}, 2);

// Le titre de la page n'est pas répété : chaque page a son propre titre dans son contenu.
add_filter('hello_elementor_page_title', '__return_false');

add_filter('body_class', function ($classes) {
    if (mt_accueil()) {
        $classes[] = 'mt-accueil';
    }
    // À l'arrivée sur l'accueil, seul le bouton de l'ouverture propose le devis ; celui de l'en-tête se montre plus bas (voir accueil.js).
    if (mt_anime()) {
        $classes[] = 'mt-cta-solo';
    }

    return $classes;
});

/** Menu principal : celui du back-office s'il existe, sinon les rubriques de l'accueil. */
function mt_menu(string $classe = 'mt-menu'): void
{
    if (has_nav_menu('principal')) {
        wp_nav_menu(['theme_location' => 'principal', 'container' => false, 'menu_class' => $classe, 'depth' => 1, 'fallback_cb' => false]);

        return;
    }

    $rubriques = ['formules' => 'Formules', 'semaine' => 'Réservation', 'options' => 'Options', 'zones' => 'Zones'];
    echo '<ul class="' . esc_attr($classe) . '">';
    foreach ($rubriques as $ancre => $nom) {
        printf('<li><a href="%s">%s</a></li>', esc_url(home_url('/#' . $ancre)), esc_html($nom));
    }
    echo '</ul>';
}

/** Une coordonnée saisie dans « Mes informations », vide si l'extension est absente. */
function mt_info(string $champ): string
{
    return function_exists('mf_info') ? mf_info($champ) : '';
}
