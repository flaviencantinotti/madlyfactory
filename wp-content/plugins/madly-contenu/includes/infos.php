<?php
defined('ABSPATH') || exit;

// Page "Mes informations" : une seule saisie, reprise partout sur le site.

function mf_champs_infos(): array
{
    return [
        'telephone' => ['Téléphone', 'ligne', ''],
        'email' => ['E-mail de contact', 'email', ''],
        'adresse' => ['Adresse', 'texte_long', ''],
        'horaires' => ['Horaires', 'ligne', ''],
        'delai_reponse' => ['Délai de réponse annoncé', 'ligne', 'Exemple : sous 24 h'],
        'livraison' => ['Conditions de livraison', 'texte_long', ''],
        'caution' => ['Caution en euros', 'prix', ''],
        'zones' => ['Villes desservies', 'texte_long', 'Une ville par ligne. Pour ajouter une précision : Ville | précision'],
        'departements' => ['Départements desservis', 'ligne', 'Séparés par une virgule. Exemple : Doubs, Haute-Saône'],
        'facebook' => ['Page Facebook', 'url', 'Adresse complète, commençant par https://'],
        'instagram' => ['Compte Instagram', 'url', 'Adresse complète, commençant par https://'],
        'annonce' => ['Annonce en cours', 'ligne', 'Promotion ou information. Laisser vide pour ne rien afficher.'],
        'annonce_fin' => ["Dernier jour d'affichage de l'annonce", 'date', 'Elle disparaît ensuite toute seule.'],
    ];
}

function mf_info(string $cle): string
{
    $infos = get_option('mf_infos', []);

    return is_array($infos) ? (string) ($infos[$cle] ?? '') : '';
}

function mf_nettoyer_infos($saisie): array
{
    $saisie = is_array($saisie) ? $saisie : [];
    $propre = [];

    foreach (mf_champs_infos() as $cle => [, $genre]) {
        $valeur = (string) ($saisie[$cle] ?? '');
        $propre[$cle] = match ($genre) {
            'email' => sanitize_email($valeur),
            'url' => esc_url_raw($valeur, ['https']),
            'prix' => mf_nettoyer_prix($valeur),
            'texte_long' => sanitize_textarea_field($valeur),
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) ? $valeur : '',
            default => sanitize_text_field($valeur),
        };
    }

    return $propre;
}

add_action('admin_init', function () {
    register_setting('mf_infos', 'mf_infos', ['sanitize_callback' => 'mf_nettoyer_infos']);
});

add_filter('option_page_capability_mf_infos', fn () => 'mf_edit_infos');

add_action('admin_menu', function () {
    add_menu_page('Mes informations', 'Mes informations', 'mf_edit_infos', 'mf-infos', 'mf_page_infos', 'dashicons-id', 24);
});

function mf_page_infos(): void
{
    echo '<div class="wrap"><h1>Mes informations</h1>';
    settings_errors();
    echo '<form method="post" action="options.php">';
    settings_fields('mf_infos');
    echo '<table class="form-table" role="presentation">';

    foreach (mf_champs_infos() as $cle => [$libelle, $genre, $aide]) {
        $valeur = mf_info($cle);
        $id = 'mf_' . $cle;
        $nom = 'mf_infos[' . $cle . ']';

        printf('<tr><th scope="row"><label for="%s">%s</label></th><td>', esc_attr($id), esc_html($libelle));
        if ($genre === 'texte_long') {
            printf('<textarea id="%s" name="%s" rows="4" class="large-text">%s</textarea>', esc_attr($id), esc_attr($nom), esc_textarea($valeur));
        } else {
            $type = ['email' => 'email', 'url' => 'url', 'date' => 'date'][$genre] ?? 'text';
            printf('<input type="%s" id="%s" name="%s" value="%s" class="regular-text">', esc_attr($type), esc_attr($id), esc_attr($nom), esc_attr($valeur));
        }
        if ($aide !== '') {
            printf('<p class="description">%s</p>', esc_html($aide));
        }
        echo '</td></tr>';
    }

    echo '</table>';
    submit_button('Enregistrer');
    echo '</form></div>';
}
