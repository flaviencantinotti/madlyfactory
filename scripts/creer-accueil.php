<?php
// Construit la page d'accueil dans Elementor :
// wp eval-file scripts/creer-accueil.php <cabine> <mains> <ciseau> <fete> <table> <ville>   (identifiants des photos de la médiathèque, voir creer-accueil.ps1)
// Les contenus qui changent (formules, options, villes, questions, coordonnées) viennent de l'extension.
// Les titres, textes, photos et boutons se modifient ensuite directement dans Elementor.

if (wp_get_environment_type() !== 'local') {
    WP_CLI::error('Réservé au site local : sur le site réel, la page se modifie dans Elementor.');
}
if (!class_exists('\Elementor\Plugin')) {
    WP_CLI::error('Elementor est inactif.');
}
[$cabine, $mains, $ciseau, $fete, $table, $ville] = array_map('intval', array_pad($args, 6, 0));
foreach ([$cabine, $mains, $ciseau, $fete, $table, $ville] as $photo) {
    if (!$photo || !wp_get_attachment_url($photo)) {
        WP_CLI::error('Photo introuvable dans la médiathèque.');
    }
}

$compteur = 0;
$nouvel_id = function () use (&$compteur): string {
    $compteur++;

    return substr(md5('madly-accueil-' . $compteur), 0, 7);
};
// Un conteneur Elementor garde ses classes dans css_classes (les widgets, dans _css_classes).
$conteneur = function (array $enfants, string $classes, array $plus = [], bool $interne = false) use ($nouvel_id): array {
    return ['id' => $nouvel_id(), 'elType' => 'container', 'isInner' => $interne, 'settings' => array_merge(['content_width' => 'full', 'css_classes' => $classes], $plus), 'elements' => $enfants];
};
$widget = function (string $type, array $reglages) use ($nouvel_id): array {
    return ['id' => $nouvel_id(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $reglages, 'elements' => []];
};
$titre = fn (string $texte, string $balise = 'h2', string $classe = '') => $widget('heading', ['title' => $texte, 'header_size' => $balise, '_css_classes' => $classe]);
$texte = fn (string $html, string $classe = '') => $widget('text-editor', ['editor' => $html, '_css_classes' => $classe]);
$bouton = fn (string $libelle, string $lien, string $classe) => $widget('button', ['text' => $libelle, 'link' => ['url' => $lien, 'is_external' => '', 'nofollow' => '', 'custom_attributes' => ''], '_css_classes' => $classe]);
$image = function (int $id, string $classe, string $legende = '') use ($widget): array {
    $reglages = ['image' => ['url' => wp_get_attachment_url($id), 'id' => $id], 'image_size' => 'full', 'link_to' => 'none', '_css_classes' => $classe];
    if ($legende !== '') {
        $reglages += ['caption_source' => 'custom', 'caption' => $legende];
    }

    return $widget('image', $reglages);
};
$code = fn (string $shortcode, string $classe = '') => $widget('shortcode', ['shortcode' => $shortcode, '_css_classes' => $classe]);
$html = fn (string $contenu, string $classe = '') => $widget('html', ['html' => $contenu, '_css_classes' => $classe]);

$trace = 'M 50 340 C 230 340 250 110 470 110 C 690 110 650 330 860 330 C 1010 330 1030 150 1150 90';
$trajet = '<svg viewBox="0 0 1200 440" preserveAspectRatio="xMidYMid meet" focusable="false" aria-hidden="true">'
    . '<path class="mt-chemin-fond" d="' . $trace . '"/><path class="mt-chemin" d="' . $trace . '"/>'
    . '<g class="mt-borne"><g transform="translate(-19 -74)"><rect width="38" height="58" rx="3" fill="#5C3D27"/><rect x="6" y="9" width="26" height="30" fill="#8C9A80"/><circle cx="19" cy="22" r="7" fill="#F3EDE4"/><rect x="9" y="45" width="20" height="7" fill="#F3EDE4"/><rect x="-3" y="58" width="44" height="4" fill="#2B211A"/></g></g></svg>';

$etapes = '<ol>'
    . '<li><strong>Votre demande</strong><p>Vous nous donnez la date, le lieu, la formule et les options qui vous tentent. Nous regardons si la borne est libre et nous vous envoyons un devis sur mesure.</p></li>'
    . '<li><strong>La réservation</strong><p>Le contrat est signé, l\'acompte versé : votre date est réservée. Entre le 1er janvier et le 1er mars 2027, c\'est 10 % de réduction.</p></li>'
    . '<li><strong>Votre cadre photo</strong><p>Votre texte, votre décor, vos couleurs : nous créons un cadre unique, à votre image.</p></li>'
    . '<li><strong>Le retrait</strong><p>Vous venez chercher la borne entre Besançon et Rioz, sur rendez-vous. Une notice et une vidéo vous guident pour l\'installer.</p></li>'
    . '<li><strong>La fête</strong><p>Vos invités posent et repartent avec leurs photos imprimées. Un souci pendant le week-end ? Appelez-nous.</p></li>'
    . '<li><strong>Vos photos</strong><p>Vous nous rapportez la borne en début de semaine. Les photos restent à vous : une galerie privée, protégée par un mot de passe, à revoir et à partager.</p></li>'
    . '</ol>';

// Ce que comprennent toutes les formules (affiché sous les cartes).
$inclus = '<h3>Inclus dans tous les forfaits</h3><ul>'
    . '<li>Photos numériques illimitées</li>'
    . '<li>Cadre photo personnalisé</li>'
    . '<li>Galerie en ligne protégée par mot de passe</li>'
    . '<li>Envoi de tous les fichiers numériques</li>'
    . '<li>Tarifs avantageux sur le livre d\'or audio et le LOVE lumineux</li>'
    . '</ul>';

$sections = [
    // Photo d'ouverture : elle reste fixe pendant que les feuilles montent par-dessus.
    $conteneur([
        $image($cabine, 'mt-hero__fond'),
        $image($mains, 'mt-hero__photo', 'Photo d\'illustration'),
        $conteneur([
            $texte('<p>MADLY FACTORY</p>', 'mt-hero__ligne'),
            $titre('Sublimez vos événements, illuminez chaque instant', 'h1', 'mt-mots'),
            $conteneur([
                $texte('<p>Location de borne photo et de matériel événementiel pour vos mariages, anniversaires et événements d\'entreprise</p>', 'mt-hero__lead'),
                $bouton('Demander un devis', '#devis', 'mt-btn mt-btn--grand'),
            ], 'mt-hero__bas', [], true),
        ], 'mt-hero__contenu', [], true),
    ], 'mt-hero', ['_element_id' => 'haut']),

    // Fabrication : la bande de photos sort de la fente pendant la lecture.
    $conteneur([
        $conteneur([
            $conteneur([
                $conteneur([
                    $conteneur([
                        $image($mains, 'mt-cadre'),
                        $image($ciseau, 'mt-cadre'),
                        $image($cabine, 'mt-cadre'),
                        $image($fete, 'mt-cadre'),
                    ], 'mt-bande-s', [], true),
                ], 'mt-sortie', [], true),
            ], 'mt-stage-b', [], true),
            $conteneur([
                $titre('Un photobooth en bois, fait main dans le Jura', 'h2', 'mt-fill'),
                $texte('<p>Notre borne photo prend vos invités en photo et imprime leur bande en quelques secondes, pour un mariage, un anniversaire ou une soirée d\'entreprise. Le cadre est à vos couleurs, et tous les fichiers numériques vous sont envoyés, avec une galerie en ligne protégée par mot de passe.</p><p>Location dans le Doubs et en Haute-Saône : retrait gratuit entre Besançon et Rioz, ou livraison et installation chez vous. Une notice et une vidéo vous guident, et un souci pendant le week-end ? Appelez-nous, nous répondons.</p>', 'mt-chapo'),
                $bouton('Voir les formules', '#formules', 'mt-btn mt-btn--contour mt-btn--sur-clair'),
            ], 'mt-texte-b', [], true),
        ], 'mt-pin', [], true),
    ], 'mt-feuille mt-f-lin mt-premiere mt-scene-bande', ['_element_id' => 'fabrication']),

    // Formules : un éventail de cartes.
    $conteneur([
        $conteneur([
            $titre('Les formules', 'h2', 'mt-mots'),
            $texte('<p>Le prix dépend du nombre d\'impressions dont vous avez besoin pour la soirée. Le livre d\'or audio et le LOVE lumineux coûtent moins cher avec une formule.</p>', 'mt-chapo'),
        ], 'mt-tete-s', [], true),
        $code('[mf_formules bouton="Demander un devis" lien="#devis"]'),
        $texte($inclus, 'mt-inclus'),
        $code('[mf_annonce]', 'mt-mention'),
    ], 'mt-feuille mt-f-noyer', ['_element_id' => 'formules']),

    // La réservation en six étapes : le trajet de la borne se dessine.
    $conteneur([
        $conteneur([
            $titre('Réserver en six étapes', 'h2', 'mt-mots'),
            $texte('<p>Le retrait est gratuit, entre Besançon et Rioz, sur rendez-vous, à partir du mercredi. Comme nous n\'en avons qu\'une, une date réservée est une date prise : nous fixons ensemble les dates exactes à la réservation.</p>', 'mt-chapo'),
            $html($trajet, 'mt-trajet-zone'),
        ], 'mt-pin-t', [], true),
        $texte($etapes, 'mt-etapes'),
    ], 'mt-feuille mt-f-lin mt-scene-trajet', ['_element_id' => 'semaine']),

    // Options
    $conteneur([
        $conteneur([
            $titre('Les options', 'h2', 'mt-mots'),
            $texte('<p>Vous pouvez les ajouter à n\'importe quelle formule. Nous en parlons au moment du devis.</p>', 'mt-chapo'),
        ], 'mt-tete-s', [], true),
        $image($table, 'mt-ouvre', 'Photo d\'illustration.'),
        $code('[mf_options]'),
    ], 'mt-feuille mt-f-sauge', ['_element_id' => 'options']),

    // Zones
    $conteneur([
        $conteneur([
            $titre('Chez nous, ou chez vous', 'h2', 'mt-mots'),
            $texte('<p>Retrait gratuit entre Besançon et Rioz, ou livraison et installation chez vous, dans le Doubs et en Haute-Saône.</p>', 'mt-chapo'),
        ], 'mt-tete-s', [], true),
        $code('[mf_carte]'),
        $texte('<p>Votre commune n\'est pas sur la carte ? Demandez-nous un devis, nous regarderons.</p>', 'mt-reste'),
    ], 'mt-feuille mt-f-noyer', ['_element_id' => 'zones']),

    // Questions et demande de devis
    $conteneur([
        $conteneur([
            $titre('Avant de réserver', 'h2', 'mt-mots'),
            $code('[mf_faq]'),
        ], 'mt-bloc-q', [], true),
        $conteneur([
            $conteneur([
                $titre('Demander un devis', 'h2', 'mt-mots'),
                $texte('<p>Nous n\'avons qu\'une borne : dites-nous la date, le lieu et la formule qui vous intéresse, et nous vous répondons avec sa disponibilité et le prix, livraison comprise si vous la voulez.</p>', 'mt-chapo'),
                $texte('<p>[mf_info champ="telephone"]</p><p>[mf_info champ="email"]</p><p>[mf_info champ="instagram"]</p>', 'mt-coord'),
            ], 'mt-t', [], true),
            $conteneur([$code('[mf_devis]')], 'mt-formulaire', [], true),
        ], 'mt-devis-k', ['_element_id' => 'devis'], true),
    ], 'mt-feuille mt-f-lin mt-derniere', ['_element_id' => 'questions']),
];

$page_id = (int) get_option('page_on_front');
$page = $page_id ? get_post($page_id) : null;
$reglages = ['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Accueil', 'post_name' => 'accueil', 'post_content' => ''];
$page_id = $page ? wp_update_post($reglages + ['ID' => $page_id]) : wp_insert_post($reglages);

update_post_meta($page_id, '_elementor_edit_mode', 'builder');
update_post_meta($page_id, '_elementor_template_type', 'wp-page');
update_post_meta($page_id, '_elementor_version', ELEMENTOR_VERSION);
update_post_meta($page_id, '_wp_page_template', 'default');
update_post_meta($page_id, '_elementor_data', wp_slash(wp_json_encode($sections)));
update_option('show_on_front', 'page');
update_option('page_on_front', $page_id);

// Chaque formule ouvre sa carte avec une photo d'illustration (image mise en avant de la formule).
$photos_formules = ['mini' => $table, 'maxi' => $fete, 'madly' => $cabine, 'pro' => $ville];
foreach (get_posts(['post_type' => 'mf_formule', 'post_status' => 'publish', 'numberposts' => -1]) as $formule) {
    $cle = sanitize_title(get_the_title($formule));
    if (isset($photos_formules[$cle])) {
        set_post_thumbnail($formule, $photos_formules[$cle]);
    }
}

\Elementor\Plugin::$instance->files_manager->clear_cache();

WP_CLI::success('Accueil construit dans Elementor (page ' . $page_id . ').');
