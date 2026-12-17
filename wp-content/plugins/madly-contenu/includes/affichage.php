<?php
defined('ABSPATH') || exit;

// Codes courts à placer dans Elementor avec le widget "Code court".

function mf_elements(string $type, int $nombre = -1): array
{
    return get_posts([
        'post_type' => $type,
        'post_status' => 'publish',
        'numberposts' => $nombre,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
    ]);
}

function mf_meta(int $id, string $cle): string
{
    return (string) get_post_meta($id, '_mf_' . $cle, true);
}

/** Bouton arrondi avec sa flèche. Les styles viennent du thème (classes « mt-btn »). */
function mf_bouton(string $libelle, string $lien, string $classes = ''): string
{
    return '<a class="mt-btn ' . esc_attr($classes) . '" href="' . esc_url($lien) . '"><span class="mt-btn__t">' . esc_html($libelle) . '</span></a>';
}

/** Numéro de version d'un fichier de l'extension : sa date de modification, pour que le navigateur recharge dès qu'il change. */
function mf_ver(string $fichier): string
{
    $chemin = MF_DOSSIER . $fichier;

    return is_readable($chemin) ? (string) filemtime($chemin) : MF_VERSION;
}

// Vignette des cartes de formules : 640 x 300, bien plus légère que la taille moyenne de WordPress.
add_image_size('mf-vignette', 640, 300, true);

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('madly-contenu',MF_URL . 'assets/madly-contenu.css', [], mf_ver('assets/madly-contenu.css'));
});

add_shortcode('mf_formules', function ($attributs) {
    $a = shortcode_atts(['bouton' => '', 'lien' => ''], $attributs);
    $cartes = '';
    $depart = -1;
    $rang = 0;

    foreach (mf_elements('mf_formule') as $formule) {
        $id = $formule->ID;
        $vedette = mf_meta($id, 'mise_en_avant') === '1';
        $sur_devis = mf_meta($id, 'sur_devis') === '1';
        if ($vedette && $depart < 0) {
            $depart = $rang;
        }
        $rang++;

        $classe = 'mf-carte' . ($vedette ? ' mf-carte--vedette' : '') . ($sur_devis ? ' mf-carte--devis' : '');
        $cartes .= '<article class="' . esc_attr($classe) . '">';

        // La photo de la formule (image mise en avant), si elle en a une, ouvre la carte.
        $photo = (int) get_post_thumbnail_id($formule);
        if ($photo) {
            $cartes .= '<div class="mf-carte__vignette">' . wp_get_attachment_image($photo, 'mf-vignette', false, ['alt' => '', 'loading' => 'lazy']) . '</div>';
        }
        if (mf_meta($id, 'etiquette') !== '') {
            $cartes .= '<span class="mf-carte__etiquette">' . esc_html(mf_meta($id, 'etiquette')) . '</span>';
        }
        $cartes .= '<h3>' . esc_html(get_the_title($formule)) . '</h3>';

        $prix = mf_formater_prix(mf_meta($id, 'prix'));
        if ($sur_devis) {
            $cartes .= '<p class="mf-carte__prix mf-carte__prix--texte">Sur devis</p>';
        } elseif ($prix !== '') {
            $avant = mf_meta($id, 'a_partir_de') === '1' ? '<span class="mf-carte__avant">à partir de</span> ' : '';
            $cartes .= '<p class="mf-carte__prix">' . $avant . esc_html(str_replace("\u{00A0}€", '', $prix)) . '<small>€</small></p>';
        }

        $lignes = mf_lignes(mf_meta($id, 'inclus'));
        if ($lignes) {
            $cartes .= '<ul>';
            foreach ($lignes as $ligne) {
                $cartes .= '<li>' . esc_html($ligne) . '</li>';
            }
            $cartes .= '</ul>';
        }
        if (mf_meta($id, 'note') !== '') {
            $cartes .= '<p class="mf-carte__note">' . esc_html(mf_meta($id, 'note')) . '</p>';
        }
        if ($a['bouton'] !== '' && $a['lien'] !== '') {
            $cartes .= mf_bouton($a['bouton'], $a['lien'], 'mt-btn--petit' . ($sur_devis ? '' : ' mt-btn--noyer'));
        }
        $cartes .= '</article>';
    }

    if ($cartes === '') {
        return '';
    }

    wp_enqueue_script('madly-eventail', MF_URL . 'assets/mf-fan.js', [], mf_ver('assets/mf-fan.js'), ['strategy' => 'defer', 'in_footer' => true]);

    $fleche = static fn (string $trace): string => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $trace . '"/></svg>';

    // Sans le script, les cartes forment une bande qu'on fait défiler au doigt ou à la molette.
    return '<div class="mf-eventail">'
        . '<div class="mf-fan" role="region" aria-label="Les formules, à faire défiler" tabindex="0" data-depart="' . max(0, $depart) . '"><div class="mf-fan__piste">' . $cartes . '</div></div>'
        . '<div class="mf-fan__cmd" hidden>'
        . '<button class="mf-fan__fl" type="button" data-sens="-1" aria-label="Formule précédente">' . $fleche('M15 5l-7 7 7 7') . '</button>'
        . '<span class="mf-fan__compteur" aria-live="polite"></span>'
        . '<button class="mf-fan__fl" type="button" data-sens="1" aria-label="Formule suivante">' . $fleche('M9 5l7 7-7 7') . '</button>'
        . '</div></div>';
});

add_shortcode('mf_options', function () {
    $html = '';
    foreach (mf_elements('mf_option') as $option) {
        $id = $option->ID;
        $prix = mf_formater_prix(mf_meta($id, 'prix'));
        if ($prix !== '' && mf_meta($id, 'a_partir_de') === '1') {
            $prix = 'dès ' . $prix;
        }
        $html .= '<li class="mf-option"><span class="mf-option__nom">' . esc_html(get_the_title($option)) . '</span>'
            . '<span class="mf-option__prix">' . esc_html($prix !== '' ? $prix : 'Sur demande') . '</span>';
        if (mf_meta($id, 'description') !== '') {
            $html .= '<p class="mf-option__texte">' . esc_html(mf_meta($id, 'description')) . '</p>';
        }
        $html .= '</li>';
    }

    return $html === '' ? '' : '<ul class="mf-options">' . $html . '</ul>';
});

add_shortcode('mf_faq', function () {
    $html = '';
    foreach (mf_elements('mf_question') as $question) {
        $reponse = mf_meta($question->ID, 'reponse');
        if ($reponse === '') {
            continue;
        }
        $titre = get_the_title($question);
        mf_retenir_question($titre, $reponse);
        $html .= '<details><summary>' . esc_html($titre) . '</summary>' . wpautop(esc_html($reponse)) . '</details>';
    }

    return $html === '' ? '' : '<div class="mf-faq">' . $html . '</div>';
});

add_shortcode('mf_photos', function ($attributs) {
    $a = shortcode_atts(['nombre' => 8], $attributs);
    $html = '';

    foreach (mf_elements('mf_realisation', max(1, (int) $a['nombre'])) as $photo) {
        $vignette = get_post_thumbnail_id($photo);
        if (!$vignette) {
            continue;
        }
        $titre = get_the_title($photo);
        $image = wp_get_attachment_image($vignette, 'medium_large', false, ['alt' => $titre, 'loading' => 'lazy']);
        $html .= '<figure>' . $image . '<figcaption>' . esc_html($titre) . '</figcaption></figure>';
    }

    return $html === '' ? '' : '<div class="mf-photos">' . $html . '</div>';
});

add_shortcode('mf_info', function ($attributs) {
    $a = shortcode_atts(['champ' => ''], $attributs);
    $valeur = mf_info($a['champ']);
    if ($valeur === '') {
        return '';
    }

    return match ($a['champ']) {
        'telephone' => '<a href="' . esc_url(mf_lien_telephone($valeur), ['tel']) . '">' . esc_html($valeur) . '</a>',
        'email' => '<a href="mailto:' . esc_attr(antispambot($valeur)) . '">' . esc_html(antispambot($valeur)) . '</a>',
        'facebook' => '<a href="' . esc_url($valeur) . '" rel="noopener" target="_blank">Facebook</a>',
        'instagram' => '<a href="' . esc_url($valeur) . '" rel="noopener" target="_blank">' . esc_html(mf_pseudo_instagram($valeur)) . '</a>',
        'caution' => esc_html(mf_formater_prix($valeur)),
        default => nl2br(esc_html($valeur)),
    };
});

add_shortcode('mf_zones', function () {
    $html = '';
    foreach (mf_zones(mf_info('zones')) as $zone) {
        $html .= '<li><b>' . esc_html($zone['ville']) . '</b>' . ($zone['precision'] !== '' ? '<span>' . esc_html($zone['precision']) . '</span>' : '') . '</li>';
    }

    return $html === '' ? '' : '<ul class="mf-zones">' . $html . '</ul>';
});

add_shortcode('mf_annonce', function () {
    $texte = mf_info('annonce');
    if (!mf_annonce_active($texte, mf_info('annonce_fin'), current_time('Y-m-d'))) {
        return '';
    }

    return '<p class="mf-annonce">' . esc_html($texte) . '</p>';
});
