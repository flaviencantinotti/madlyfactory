<?php
defined('ABSPATH') || exit;

// Données structurées construites à partir des mêmes saisies que les pages.

function mf_retenir_question(?string $question = null, string $reponse = ''): array
{
    static $questions = [];
    if ($question !== null) {
        $questions[$question] = $reponse;
    }

    return $questions;
}

// WordPress encode les apostrophes et guillemets : on rend le texte brut.
function mf_texte_brut(string $texte): string
{
    return html_entity_decode(wp_strip_all_tags($texte), ENT_QUOTES, 'UTF-8');
}

function mf_ecrire_json_ld(array $donnees): void
{
    echo '<script type="application/ld+json">'
        . wp_json_encode($donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)
        . "</script>\n";
}

/** Adresse d'un fichier du thème, ou '' s'il n'existe pas. */
function mf_fichier_theme(string $chemin): string
{
    return file_exists(get_theme_file_path($chemin)) ? get_theme_file_uri($chemin) : '';
}

/** Les informations de l'entreprise, prêtes pour les données structurées. */
function mf_donnees_entreprise(): array
{
    $offres = [];
    $prix_min = null;
    $prix_max = null;
    foreach (mf_elements('mf_formule') as $formule) {
        $prix = mf_meta($formule->ID, 'prix');
        if ($prix === '' || mf_meta($formule->ID, 'sur_devis') === '1') {
            continue;
        }
        $nom = mf_texte_brut(get_the_title($formule));
        $inclus = array_map('mf_texte_brut', mf_lignes(mf_meta($formule->ID, 'inclus')));
        $offres[] = [
            '@type' => 'Offer',
            'name' => $nom,
            'price' => $prix,
            'priceCurrency' => 'EUR',
            'itemOffered' => array_filter([
                '@type' => 'Service',
                'name' => 'Location de borne photo, formule ' . $nom,
                'serviceType' => 'Location de borne photo',
                'description' => implode(', ', $inclus),
            ]),
        ];
        $prix_min = $prix_min === null ? (float) $prix : min($prix_min, (float) $prix);
        $prix_max = $prix_max === null ? (float) $prix : max($prix_max, (float) $prix);
    }

    // Départements puis communes : une zone d'intervention lisible par un moteur de recherche.
    $zone = [];
    foreach (array_filter(array_map('trim', explode(',', mf_info('departements')))) as $departement) {
        $zone[] = ['@type' => 'AdministrativeArea', 'name' => $departement];
    }
    foreach (array_column(mf_zones(mf_info('zones')), 'ville') as $ville) {
        $zone[] = ['@type' => 'City', 'name' => $ville];
    }

    $euros = static fn (float $n): string => (floor($n) === $n ? (string) (int) $n : number_format($n, 2, ',', '')) . ' €';
    $reglages = get_option('autodescription-site-settings', []);
    $description = is_array($reglages) && !empty($reglages['homepage_description']) ? (string) $reglages['homepage_description'] : '';

    return array_filter([
        '@type' => 'LocalBusiness',
        '@id' => home_url('/') . '#/schema/Organization',
        'name' => mf_texte_brut(get_bloginfo('name')),
        'url' => home_url('/'),
        'description' => mf_texte_brut($description),
        'slogan' => mf_texte_brut(get_bloginfo('description')),
        'image' => mf_fichier_theme('assets/img/partage.jpg'),
        'logo' => has_site_icon() ? get_site_icon_url(512) : '',
        'telephone' => mf_info('telephone') !== '' ? mf_telephone_international(mf_info('telephone')) : '',
        'email' => mf_info('email'),
        'address' => mf_info('adresse'),
        'priceRange' => $prix_min === null ? '' : ($prix_min === $prix_max ? $euros($prix_min) : $euros($prix_min) . ' - ' . $euros($prix_max)),
        'areaServed' => $zone,
        'sameAs' => array_values(array_filter([mf_info('facebook'), mf_info('instagram')])),
        'makesOffer' => $offres,
    ]);
}

// L'extension SEO décrit déjà l'entreprise (Organization) dans son bloc : on complète cette entité plutôt que d'en déclarer une seconde.
add_filter('the_seo_framework_schema_graph_data', function ($graphe) {
    if (!is_front_page() || !is_array($graphe)) {
        return $graphe;
    }
    $identifiant = home_url('/') . '#/schema/Organization';
    $donnees = mf_donnees_entreprise();
    foreach ($graphe as $i => $entite) {
        if (is_array($entite) && ($entite['@id'] ?? '') === $identifiant) {
            // Ce que l'extension a déjà (nom, logo…) est gardé, le reste est ajouté.
            $entite['@type'] = 'LocalBusiness';
            $graphe[$i] = $entite + $donnees;

            return $graphe;
        }
    }
    $graphe[] = $donnees;

    return $graphe;
});

// Sans l'extension SEO, l'entreprise est déclarée dans un bloc à part.
add_action('wp_head', function () {
    if (is_front_page() && !function_exists('the_seo_framework')) {
        mf_ecrire_json_ld(['@context' => 'https://schema.org'] + mf_donnees_entreprise());
    }
});
// En pied de page : les questions réellement affichées sont alors connues.
add_action('wp_footer', function () {
    $questions = mf_retenir_question();
    if (!$questions) {
        return;
    }

    $liste = [];
    foreach ($questions as $question => $reponse) {
        $liste[] = [
            '@type' => 'Question',
            'name' => mf_texte_brut((string) $question),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $reponse],
        ];
    }

    mf_ecrire_json_ld(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $liste]);
});
