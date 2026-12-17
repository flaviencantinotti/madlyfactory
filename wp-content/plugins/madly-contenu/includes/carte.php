<?php
defined('ABSPATH') || exit;

// Carte des zones : le code court [mf_carte] place sur le Doubs et la Haute-Saône les villes saisies dans « Mes informations ».
// Une ville inconnue de la carte reste dans la liste écrite, sans point.

/** nom, latitude, longitude, grande ville (nom en grand), ancrage de l'étiquette, décalage de l'étiquette (x, y) */
function mf_carte_communes(): array
{
    static $communes = null;
    if ($communes !== null) {
        return $communes;
    }

    $liste = [
        ['Besançon', 47.2378, 6.0241, 1, 'end', -32, 10],
        ['Vesoul', 47.6197, 6.1544, 1, 'start', 32, 10],
        ['Montbéliard', 47.5100, 6.7980, 1, 'end', -32, 12],
        ['Pontarlier', 46.9040, 6.3550, 1, 'start', 32, 10],
        ['Rioz', 47.4217, 6.0792, 0, 'start', 16, 7],
        ['Baume-les-Dames', 47.3500, 6.3590, 0, 'start', 16, 7],
        ['Ornans', 47.1070, 6.1450, 0, 'start', 16, 7],
        ['Marnay', 47.2886, 5.7822, 0, 'end', -14, -8],
        ['Lure', 47.6800, 6.4950, 0, 'start', 16, 7],
        ['Luxeuil-les-Bains', 47.8200, 6.3730, 0, 'start', 16, 7],
        ['Gray', 47.4400, 5.5900, 0, 'start', 16, 7],
        ['Morteau', 47.0640, 6.6020, 0, 'start', 16, 7],
        ['Audincourt', 47.4800, 6.8470, 0, 'start', 16, 20],
        ['Héricourt', 47.5700, 6.7620, 0, 'start', 16, -4],
        ['Villersexel', 47.5456, 6.4334, 0, 'start', 16, 7],
        ['Saint-Vit', 47.1964, 5.8117, 0, 'end', -14, 18],
        ['Valdahon', 47.1500, 6.3500, 0, 'start', 16, 7],
        ['Maîche', 47.2500, 6.8000, 0, 'start', 16, 7],
        ["L'Isle-sur-le-Doubs", 47.4333, 6.5833, 0, 'start', 16, 7],
        ['Roche-lez-Beaupré', 47.2850, 6.1100, 0, 'start', 16, 7],
        ['Champagney', 47.7000, 6.6333, 0, 'start', 16, 7],
        ['Saint-Loup-sur-Semouse', 47.8833, 6.2833, 0, 'start', 16, 7],
    ];

    $communes = [];
    foreach ($liste as $c) {
        $communes[mf_nom_cle($c[0])] = $c;
    }

    return $communes;
}

/** Les villes saisies qui ont une place sur la carte, avec leur position, dans l'ordre de saisie. */
function mf_carte_points(array $zones, array $projection): array
{
    $connues = mf_carte_communes();
    $points = [];

    foreach ($zones as $zone) {
        $cle = mf_nom_cle($zone['ville']);
        if (!isset($connues[$cle]) || isset($points[$cle])) {
            continue;
        }
        [$nom, $lat, $lon, $grande, $ancre, $dx, $dy] = $connues[$cle];
        [$x, $y] = mf_projeter($lat, $lon, $projection);
        $retrait = mf_precision_retrait($zone['precision']);
        $points[$cle] = [
            'nom' => $nom, 'x' => $x, 'y' => $y, 'grande' => (bool) $grande, 'ancre' => $ancre, 'dx' => $dx, 'dy' => $dy,
            'retrait' => $retrait,
            'ligne' => $zone['precision'] !== '' ? mf_majuscule_initiale($zone['precision']) : ($retrait ? 'Retrait gratuit' : 'Livraison sur devis'),
            'texte' => $retrait
                ? "Sur rendez-vous, à partir du mercredi. Nous vous donnons l'adresse exacte à la réservation."
                : 'Nous apportons et installons la borne chez vous.',
        ];
    }

    return $points;
}

add_shortcode('mf_carte', function () {
    $donnees = require MF_DOSSIER . 'includes/carte-contours.php';
    $p = $donnees['projection'];
    $zones = mf_zones(mf_info('zones'));
    $points = mf_carte_points($zones, $p);

    // Aucune ville connue de la carte : on garde la liste simple.
    if (!$points) {
        return do_shortcode('[mf_zones]');
    }

    wp_enqueue_script('madly-carte', MF_URL . 'assets/mf-carte.js', [], mf_ver('assets/mf-carte.js'), ['strategy' => 'defer', 'in_footer' => true]);

    // Le point de départ : Besançon s'il est dans la liste, sinon la première ville.
    $depart = isset($points['besancon']) ? 'besancon' : array_key_first($points);
    $autres = array_diff_key($points, [$depart => 1]);
    uasort($autres, fn ($a, $b) => hypot($a['x'] - $points[$depart]['x'], $a['y'] - $points[$depart]['y']) <=> hypot($b['x'] - $points[$depart]['x'], $b['y'] - $points[$depart]['y']));
    $ordre = array_merge([$depart => $points[$depart]], $autres);

    $largeur = (int) $p['largeur'];
    $hauteur = (int) $p['hauteur'];
    $svg = '<svg class="mf-geo__svg" viewBox="0 0 ' . $largeur . ' ' . $hauteur . '" role="group" aria-label="Carte du Doubs et de la Haute-Saône" focusable="false">';

    // Contours des deux départements.
    $svg .= '<g class="mf-deps" aria-hidden="true">';
    foreach ($donnees['departements'] as $nom => $trace) {
        $svg .= '<path d="' . $trace . '"/>';
    }
    [$dx, $dy] = mf_projeter(46.97, 6.83, $p);
    [$hx, $hy] = mf_projeter(47.95, 5.72, $p);
    $svg .= '<text class="mf-dep-nom" x="' . $dx . '" y="' . $dy . '">DOUBS</text><text class="mf-dep-nom" x="' . $hx . '" y="' . $hy . '">HAUTE-SAÔNE</text></g>';

    // Liens : de la ville de départ vers chacune des autres, la plus proche d'abord.
    $svg .= '<g class="mf-liens" aria-hidden="true">';
    $reste = count($autres);
    $rang = 0;
    $seuils = [$depart => 0.0];
    foreach ($autres as $cle => $pt) {
        $debut = 0.04 + 0.56 * ($reste > 1 ? $rang / ($reste - 1) : 0);
        $fin = $debut + 0.26;
        $seuils[$cle] = $debut + 0.1;
        $d = 'M' . $points[$depart]['x'] . ' ' . $points[$depart]['y'] . 'L' . $pt['x'] . ' ' . $pt['y'];
        $svg .= '<path class="mf-lien' . ($pt['retrait'] ? ' axe' : '') . '" data-a="' . round($debut, 3) . '" data-b="' . round($fin, 3) . '" data-e="' . esc_attr($points[$depart]['nom'] . '|' . $pt['nom']) . '" pathLength="1" d="' . $d . '"/>';
        $rang++;
    }
    $svg .= '</g>';

    // Les villes.
    foreach ($ordre as $cle => $pt) {
        $classe = 'mf-pt' . ($pt['grande'] ? ' grande' : '') . ($pt['retrait'] ? ' retrait' : ' devis');
        $svg .= '<g class="' . $classe . '" data-nom="' . esc_attr($pt['nom']) . '" data-type="' . ($pt['retrait'] ? 'retrait' : 'devis') . '" data-ligne="' . esc_attr($pt['ligne']) . '" data-texte="' . esc_attr($pt['texte']) . '" data-t="' . round($seuils[$cle], 3) . '"'
            . ' tabindex="0" role="button" aria-label="' . esc_attr($pt['nom'] . ', ' . $pt['ligne']) . '" transform="translate(' . $pt['x'] . ' ' . $pt['y'] . ')">'
            . '<circle class="zone" r="30"/><circle class="halo" r="' . ($pt['grande'] ? 19 : 12) . '"/><circle class="d" r="' . ($pt['grande'] ? 7.5 : 4.5) . '"/>'
            . '<text class="nom" x="' . $pt['dx'] . '" y="' . $pt['dy'] . '" text-anchor="' . $pt['ancre'] . '">' . esc_html($pt['nom']) . '</text></g>';
    }
    $svg .= '</svg>';

    $premier = $points[$depart];
    $liste = '';
    foreach ($zones as $zone) {
        $liste .= '<li>' . esc_html($zone['ville']) . '</li>';
    }

    return '<div class="mf-geo">'
        . '<div class="mf-geo__grille">'
        . '<div class="mf-geo__infos">'
        . '<div class="mf-geo__panneau ' . ($premier['retrait'] ? 'retrait' : 'devis') . '" aria-live="polite">'
        . '<p class="mf-geo__nom">' . esc_html($premier['nom']) . '</p>'
        . '<p class="mf-geo__ligne">' . esc_html($premier['ligne']) . '</p>'
        . '<p class="mf-geo__texte">' . esc_html($premier['texte']) . '</p></div>'
        . '<ul class="mf-geo__legende"><li><i class="cle retrait"></i>Retrait gratuit</li><li><i class="cle devis"></i>Livraison sur devis</li></ul>'
        . '</div>'
        . '<figure class="mf-geo__fig">' . $svg . '<figcaption><span class="s-souris">Survolez une ville.</span><span class="s-toucher">Touchez une ville.</span></figcaption></figure>'
        . '</div>'
        . '<ul class="mf-geo__villes" aria-label="Villes desservies">' . $liste . '</ul>'
        . '</div>';
});
