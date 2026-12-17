<?php
defined('ABSPATH') || exit;

/** Les quatre types de contenu et leurs champs. */
function mf_types(): array
{
    return [
        'mf_formule' => [
            'pluriel' => 'Formules', 'singulier' => 'formule', 'icone' => 'dashicons-money-alt',
            'titre' => 'Nom de la formule',
            'champs' => [
                'prix' => ['Prix en euros', 'prix', 'Exemple : 290'],
                'a_partir_de' => ['Afficher « à partir de »', 'case', ''],
                'sur_devis' => ['Afficher « Sur devis » à la place du prix', 'case', ''],
                'etiquette' => ['Ligne au-dessus du nom', 'texte', 'Exemple : Pour une petite fête'],
                'inclus' => ['Ce qui est inclus', 'texte_long', 'Une ligne par élément'],
                'note' => ['Petite note sous la liste', 'texte', "Exemple : Livre d'or audio en plus : 40 €"],
                'mise_en_avant' => ['Mettre cette formule en avant', 'case', ''],
            ],
        ],
        'mf_option' => [
            'pluriel' => 'Options', 'singulier' => 'option', 'icone' => 'dashicons-plus-alt',
            'titre' => "Nom de l'option",
            'champs' => [
                'prix' => ['Prix en euros', 'prix', 'Laisser vide si le prix est sur demande'],
                'a_partir_de' => ['Afficher « dès » devant le prix', 'case', ''],
                'description' => ['Une phrase de description', 'texte_long', ''],
            ],
        ],
        'mf_question' => [
            'pluriel' => 'Questions fréquentes', 'singulier' => 'question', 'icone' => 'dashicons-editor-help',
            'titre' => 'La question',
            'champs' => [
                'reponse' => ['La réponse', 'texte_long', ''],
            ],
        ],
        'mf_realisation' => [
            'pluriel' => 'Photos', 'singulier' => 'photo', 'icone' => 'dashicons-format-gallery',
            'titre' => 'Description courte (ex. Mariage à Vesoul)',
            'champs' => [],
        ],
    ];
}

add_action('init', function () {
    foreach (mf_types() as $type => $reglage) {
        $supports = ['title', 'page-attributes'];
        if ($type === 'mf_realisation' || $type === 'mf_formule') {
            $supports[] = 'thumbnail';
        }

        // Non publics : pas de page isolée, rien d'indexable en dehors des pages du site.
        register_post_type($type, [
            'labels' => [
                'name' => $reglage['pluriel'],
                'singular_name' => $reglage['singulier'],
                'add_new' => 'Ajouter',
                'add_new_item' => 'Ajouter : ' . $reglage['singulier'],
                'edit_item' => 'Modifier : ' . $reglage['singulier'],
                'not_found' => 'Rien pour le moment.',
                'featured_image' => 'La photo',
                'set_featured_image' => 'Choisir la photo',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => false,
            'menu_icon' => $reglage['icone'],
            'menu_position' => 25,
            'supports' => $supports,
            'capability_type' => ['mf_contenu', 'mf_contenus'],
            'map_meta_cap' => true,
        ]);
    }
});

add_action('after_setup_theme', function () {
    add_theme_support('post-thumbnails');
}, 20);

add_filter('enter_title_here', function ($texte, $post) {
    return mf_types()[$post->post_type]['titre'] ?? $texte;
}, 10, 2);

add_action('add_meta_boxes', function ($type) {
    if (!empty(mf_types()[$type]['champs'])) {
        add_meta_box('mf_champs', 'Détails', 'mf_afficher_champs', $type, 'normal', 'high');
    }
});

function mf_afficher_champs(WP_Post $post): void
{
    wp_nonce_field('mf_champs', 'mf_nonce');

    foreach (mf_types()[$post->post_type]['champs'] as $cle => [$libelle, $genre, $aide]) {
        $valeur = (string) get_post_meta($post->ID, '_mf_' . $cle, true);
        $id = 'mf_' . $cle;

        echo '<p>';
        if ($genre === 'case') {
            printf(
                '<label><input type="checkbox" name="%1$s" id="%1$s" value="1" %2$s> %3$s</label>',
                esc_attr($id),
                checked($valeur, '1', false),
                esc_html($libelle)
            );
        } else {
            printf('<label for="%s"><strong>%s</strong></label><br>', esc_attr($id), esc_html($libelle));
            if ($genre === 'texte_long') {
                printf('<textarea name="%1$s" id="%1$s" rows="6" class="large-text">%2$s</textarea>', esc_attr($id), esc_textarea($valeur));
            } elseif ($genre === 'texte') {
                printf('<input type="text" name="%1$s" id="%1$s" value="%2$s" class="large-text">', esc_attr($id), esc_attr($valeur));
            } else {
                printf('<input type="text" inputmode="decimal" name="%1$s" id="%1$s" value="%2$s">', esc_attr($id), esc_attr($valeur));
            }
        }
        if ($aide !== '') {
            printf('<br><span class="description">%s</span>', esc_html($aide));
        }
        echo '</p>';
    }
}

add_action('save_post', function ($id, $post) {
    $champs = mf_types()[$post->post_type]['champs'] ?? null;
    if (!$champs || wp_is_post_autosave($id) || wp_is_post_revision($id)) {
        return;
    }
    $nonce = isset($_POST['mf_nonce']) ? sanitize_text_field(wp_unslash($_POST['mf_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mf_champs') || !current_user_can('edit_post', $id)) {
        return;
    }

    foreach ($champs as $cle => [, $genre]) {
        $saisie = isset($_POST['mf_' . $cle]) ? (string) wp_unslash($_POST['mf_' . $cle]) : '';
        $valeur = match ($genre) {
            'case' => $saisie === '1' ? '1' : '',
            'prix' => mf_nettoyer_prix($saisie),
            'texte' => sanitize_text_field($saisie),
            default => sanitize_textarea_field($saisie),
        };
        update_post_meta($id, '_mf_' . $cle, $valeur);
    }
}, 10, 2);

// Le prix et la position sont visibles directement dans les listes.
foreach (['mf_formule', 'mf_option'] as $mf_type) {
    add_filter("manage_{$mf_type}_posts_columns", function ($colonnes) {
        unset($colonnes['date']);

        return $colonnes + ['mf_prix' => 'Prix', 'mf_ordre' => 'Position'];
    });
    add_action("manage_{$mf_type}_posts_custom_column", function ($colonne, $id) {
        if ($colonne === 'mf_prix') {
            $sur_devis = get_post_meta($id, '_mf_sur_devis', true) === '1';
            echo esc_html($sur_devis ? 'Sur devis' : (mf_formater_prix((string) get_post_meta($id, '_mf_prix', true)) ?: 'Non renseigné'));
        }
        if ($colonne === 'mf_ordre') {
            echo (int) get_post_field('menu_order', $id);
        }
    }, 10, 2);
}
