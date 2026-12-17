<?php
defined('ABSPATH') || exit;

// Demande de devis : [mf_devis]. Chaque demande est enregistrée dans « Demandes de devis »
// (rien n'est perdu si l'e-mail n'arrive pas), puis envoyée par e-mail à l'adresse de « Mes informations ».

add_action('init', function () {
    register_post_type('mf_demande', [
        'labels' => [
            'name' => 'Demandes de devis',
            'singular_name' => 'demande de devis',
            'edit_item' => 'Demande de devis',
            'not_found' => 'Aucune demande pour le moment.',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => false,
        'menu_icon' => 'dashicons-email-alt',
        'menu_position' => 23,
        'supports' => ['title'],
        'capability_type' => ['mf_contenu', 'mf_contenus'],
        'map_meta_cap' => true,
        'capabilities' => ['create_posts' => 'do_not_allow'],
    ]);
});

function mf_secret_devis(): string
{
    return wp_salt('nonce');
}

add_shortcode('mf_devis', function () {
    $etat = isset($_GET['devis']) ? sanitize_key(wp_unslash($_GET['devis'])) : '';
    $formules = array_map('get_the_title', mf_elements('mf_formule'));

    ob_start();
    if ($etat === 'ok') {
        $delai = mf_info('delai_reponse');
        echo '<p class="mf-devis-message" role="status">Merci, votre demande est bien arrivée. ' . ($delai !== '' ? 'Nous vous répondons ' . esc_html($delai) . '.' : 'Nous vous répondons rapidement.') . '</p>';

        return (string) ob_get_clean();
    }
    if ($etat === 'erreur') {
        echo '<p class="mf-devis-message mf-devis-message--erreur" role="alert">Votre demande n\'a pas pu être envoyée : le nom, une adresse e-mail valide et la case d\'accord sont nécessaires. Vous pouvez aussi nous écrire ou nous appeler.</p>';
    } elseif ($etat === 'attente') {
        echo '<p class="mf-devis-message mf-devis-message--erreur" role="alert">Trop de demandes envoyées en peu de temps. Réessayez dans une heure, ou appelez-nous.</p>';
    }
    ?>
    <form class="mf-devis" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="mf_devis">
      <input type="hidden" name="mf_jeton" value="<?php echo esc_attr(mf_jeton_devis(time(), mf_secret_devis())); ?>">
      <input type="hidden" name="retour" value="<?php echo esc_url(get_permalink() ?: home_url('/')); ?>">
      <div class="mf-devis__piege" aria-hidden="true"><label>Ne pas remplir<input type="text" name="mf_site" tabindex="-1" autocomplete="off"></label></div>
      <div class="mf-devis__champs">
        <div><label for="mf-nom">Nom et prénom</label><input id="mf-nom" name="nom" required maxlength="100" autocomplete="name"></div>
        <div><label for="mf-mail">Adresse e-mail</label><input id="mf-mail" name="mail" type="email" required maxlength="150" autocomplete="email"></div>
        <div><label for="mf-date">Date de l'événement</label><input id="mf-date" name="date" type="date"></div>
        <div><label for="mf-lieu">Commune du lieu</label><input id="mf-lieu" name="lieu" maxlength="100"></div>
        <div class="mf-devis__large"><label for="mf-formule">Formule envisagée</label>
          <select id="mf-formule" name="formule">
            <option value="">Je ne sais pas encore</option>
            <?php foreach ($formules as $titre) : ?><option><?php echo esc_html($titre); ?></option><?php endforeach; ?>
          </select></div>
        <div class="mf-devis__large"><label for="mf-message">Parlez-nous de votre fête</label><textarea id="mf-message" name="message" maxlength="2000" rows="5"></textarea></div>
      </div>
      <p class="mf-devis__accord"><label><input type="checkbox" name="accord" value="1" required> J'accepte que ces informations soient utilisées pour me répondre.</label></p>
      <p class="mf-devis__envoi"><button class="mt-btn mt-btn--noyer mt-btn--grand" type="submit"><span class="mt-btn__t">Envoyer la demande</span></button></p>
      <p class="mf-devis__mention">Ces informations servent uniquement à répondre à votre demande. Elles ne sont ni revendues ni transmises.</p>
    </form>
    <?php

    return (string) ob_get_clean();
});

function mf_retour_devis(string $etat, string $retour): void
{
    $base = wp_validate_redirect($retour, home_url('/'));
    wp_safe_redirect(add_query_arg('devis', $etat, $base) . '#devis');
    exit;
}

function mf_traiter_devis(): void
{
    $retour = isset($_POST['retour']) ? esc_url_raw(wp_unslash($_POST['retour'])) : home_url('/');

    // Robots : champ piège rempli, jeton absent, falsifié, trop rapide ou périmé.
    $piege = isset($_POST['mf_site']) ? (string) wp_unslash($_POST['mf_site']) : '';
    $jeton = isset($_POST['mf_jeton']) && is_string($_POST['mf_jeton']) ? wp_unslash($_POST['mf_jeton']) : '';
    if ($piege !== '' || !mf_jeton_devis_valide($jeton, time(), mf_secret_devis())) {
        mf_retour_devis('erreur', $retour);
    }

    // Trois demandes par heure et par adresse.
    $cle = 'mf_devis_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $envois = (int) get_transient($cle);
    if ($envois >= 3) {
        mf_retour_devis('attente', $retour);
    }

    $resultat = mf_valider_devis(wp_unslash($_POST));
    if ($resultat['erreurs']) {
        mf_retour_devis('erreur', $retour);
    }
    $v = $resultat['valeurs'];
    set_transient($cle, $envois + 1, HOUR_IN_SECONDS);

    $titre = $v['nom'] . ($v['date'] !== '' ? ', ' . $v['date'] : '');
    $id = wp_insert_post(['post_type' => 'mf_demande', 'post_status' => 'publish', 'post_title' => $titre]);
    if ($id && !is_wp_error($id)) {
        foreach ($v as $champ => $valeur) {
            update_post_meta($id, '_mf_' . $champ, $valeur);
        }
    }

    $destinataire = mf_info('email') !== '' ? mf_info('email') : get_option('admin_email');
    $corps = "Nouvelle demande de devis.\n\n"
        . 'Nom : ' . $v['nom'] . "\n"
        . 'E-mail : ' . $v['mail'] . "\n"
        . 'Date : ' . ($v['date'] ?: 'non précisée') . "\n"
        . 'Lieu : ' . ($v['lieu'] ?: 'non précisé') . "\n"
        . 'Formule : ' . ($v['formule'] ?: 'à définir') . "\n\n"
        . ($v['message'] ?: '(pas de message)') . "\n";
    wp_mail($destinataire, 'Demande de devis : ' . $titre, $corps, ['Reply-To: ' . $v['nom'] . ' <' . $v['mail'] . '>']);

    mf_retour_devis('ok', $retour);
}
add_action('admin_post_nopriv_mf_devis', 'mf_traiter_devis');
add_action('admin_post_mf_devis', 'mf_traiter_devis');

// Liste et fiche en lecture : le client voit la demande, il ne la modifie pas.
add_filter('manage_mf_demande_posts_columns', function () {
    return ['title' => 'Demande', 'mf_date' => "Date de l'événement", 'mf_formule' => 'Formule', 'mf_mail' => 'E-mail', 'mf_recue' => 'Reçue le'];
});
add_action('manage_mf_demande_posts_custom_column', function ($colonne, $id) {
    $valeur = match ($colonne) {
        'mf_date' => get_post_meta($id, '_mf_date', true),
        'mf_formule' => get_post_meta($id, '_mf_formule', true),
        'mf_mail' => get_post_meta($id, '_mf_mail', true),
        'mf_recue' => get_the_date('j F Y, H:i', $id),
        default => '',
    };
    echo esc_html((string) $valeur);
}, 10, 2);

add_action('add_meta_boxes_mf_demande', function () {
    add_meta_box('mf_demande', 'La demande', function (WP_Post $post) {
        $lignes = ['nom' => 'Nom', 'mail' => 'E-mail', 'date' => "Date de l'événement", 'lieu' => 'Commune', 'formule' => 'Formule', 'message' => 'Message'];
        echo '<table class="form-table" role="presentation">';
        foreach ($lignes as $cle => $libelle) {
            $valeur = (string) get_post_meta($post->ID, '_mf_' . $cle, true);
            echo '<tr><th scope="row">' . esc_html($libelle) . '</th><td>' . nl2br(esc_html($valeur !== '' ? $valeur : 'Non précisé')) . '</td></tr>';
        }
        echo '</table>';
    }, 'mf_demande', 'normal', 'high');
});
