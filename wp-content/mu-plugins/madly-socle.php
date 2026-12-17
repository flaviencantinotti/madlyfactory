<?php
/**
 * Plugin Name: Madly Socle
 * Description: Durcissement, nettoyage et hygiène de référencement. Toujours actif.
 * Version: 0.1.0
 * Author: Madly Factory
 */

defined('ABSPATH') || exit;

const MFS_ESSAIS_MAX = 5;
const MFS_BLOCAGE = 15 * MINUTE_IN_SECONDS;

/* Connexion : blocage après plusieurs échecs depuis la même adresse. */

function mfs_cle_essais(): string
{
    // Derrière un proxy (Cloudflare...), REMOTE_ADDR doit être restauré par le serveur.
    return 'mfs_essais_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
}

add_filter('authenticate', function ($resultat, $identifiant) {
    if ($identifiant !== '' && (int) get_transient(mfs_cle_essais()) >= MFS_ESSAIS_MAX) {
        return new WP_Error('mfs_bloque', 'Trop de tentatives. Réessayez dans 15 minutes.');
    }

    return $resultat;
}, 100, 2);

add_action('wp_login_failed', function ($identifiant, $erreur = null) {
    if ($erreur instanceof WP_Error && $erreur->get_error_code() === 'mfs_bloque') {
        return;
    }
    $cle = mfs_cle_essais();
    set_transient($cle, (int) get_transient($cle) + 1, MFS_BLOCAGE);
}, 10, 2);

add_action('wp_login', function () {
    delete_transient(mfs_cle_essais());
});

// Le message ne dit pas si c'est l'identifiant ou le mot de passe qui est faux.
add_filter('login_errors', function ($message) {
    global $errors;
    $connus = ['invalid_username', 'invalid_email', 'incorrect_password'];
    if ($errors instanceof WP_Error && array_intersect($connus, $errors->get_error_codes())) {
        return 'Identifiant ou mot de passe incorrect.';
    }

    return $message;
});

/* Surfaces inutiles sur un site vitrine. */

add_filter('xmlrpc_enabled', '__return_false');
add_filter('xmlrpc_methods', '__return_empty_array');
add_filter('wp_is_application_passwords_available', '__return_false');
add_filter('wp_headers', function ($entetes) {
    unset($entetes['X-Pingback']);

    return $entetes;
});

add_filter('rest_endpoints', function ($routes) {
    if (!is_user_logged_in()) {
        foreach (array_keys($routes) as $route) {
            if (str_starts_with($route, '/wp/v2/users')) {
                unset($routes[$route]);
            }
        }
    }

    return $routes;
});

// Les pages auteur révèlent les identifiants et n'apportent rien au référencement.
add_action('template_redirect', function () {
    if (is_author() || isset($_GET['author'])) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}, 1);
add_filter('redirect_canonical', fn ($url) => isset($_GET['author']) ? false : $url);

add_filter('oembed_response_data', function ($donnees) {
    unset($donnees['author_name'], $donnees['author_url']);

    return $donnees;
});

add_filter('wp_sitemaps_add_provider', fn ($fournisseur, $nom) => $nom === 'users' ? false : $fournisseur, 10, 2);

/* Commentaires et rétroliens désactivés. */

add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('comments_array', '__return_empty_array', 20);
add_action('admin_menu', function () {
    remove_menu_page('edit-comments.php');
});
add_action('admin_bar_menu', function ($barre) {
    $barre->remove_node('comments');
}, 999);

/* Référencement : un en-tête sans liens inutiles, et pas de flux. */

// Le site n'a pas d'articles : les flux RSS, les liens de découverte (flux, oEmbed, REST) et le lien « JSON » de l'en-tête sont retirés.
add_action('after_setup_theme', function () {
    remove_theme_support('automatic-feed-links');
});
add_action('init', function () {
    remove_action('wp_head', 'feed_links', 2);
    remove_action('wp_head', 'feed_links_extra', 3);
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'wp_oembed_add_host_js');
    remove_action('template_redirect', 'rest_output_link_header', 11);
}, 20);
foreach (['do_feed', 'do_feed_rdf', 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rss2_comments', 'do_feed_atom_comments'] as $mfs_flux) {
    add_action($mfs_flux, function () {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }, 1);
}

// Les modèles d'Elementor et ses boutons flottants ont chacun une adresse publique : pages vides, doublons, inutiles pour Google.
// Seuls les comptes qui modifient le site les voient (aperçu dans l'éditeur).
add_action('template_redirect', function () {
    if (!current_user_can('edit_posts') && (is_singular('elementor_library') || is_singular('e-floating-buttons'))) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}, 1);
// Couleur de la barre d'adresse sur téléphone.
add_action('wp_head', function () {
    echo '<meta name="theme-color" content="#1b1410">' . "\n";
}, 3);
// La méthode de test de Two Factor accepte tout : jamais proposée, même en débogage.
add_filter('two_factor_providers', function ($methodes) {
    unset($methodes['Two_Factor_Dummy']);

    return $methodes;
});

/* Génération de contenu automatique d'Elementor : désactivée et retirée du profil. */

add_filter('get_user_option_elementor_enable_ai', fn () => '0');
add_action('admin_head-profile.php', 'mfs_masquer_option_auto');
add_action('admin_head-user-edit.php', 'mfs_masquer_option_auto');

function mfs_masquer_option_auto(): void
{
    echo '<style>tr:has(#elementor_enable_ai), tr:has(+ tr #elementor_enable_ai) { display: none; }</style>';
}

/* Images : réduites à 1600 px de large, peu compressées et enregistrées en WebP, bien plus légères que le JPEG. */
add_filter('big_image_size_threshold', fn () => 1600);
add_filter('wp_editor_set_quality', fn () => 78);
// Les photos JPEG et PNG envoyées (médiathèque, Elementor, import) sont converties en WebP dès l'envoi : le fichier d'origine n'est pas gardé.
// Icône du site et image de partage : gardées dans leur format (les navigateurs et les réseaux sociaux les attendent en PNG ou JPEG).
function mfs_format_conserve(string $fichier): bool
{
    return (bool) preg_match('/^(favicon|icone|partage|apple-touch)/i', basename($fichier));
}

function mfs_vers_webp(array $envoi): array
{
    if (!in_array($envoi['type'] ?? '', ['image/jpeg', 'image/png'], true) || !wp_image_editor_supports(['mime_type' => 'image/webp'])) {
        return $envoi;
    }
    if (mfs_format_conserve($envoi['file'])) {
        return $envoi;
    }
    $editeur = wp_get_image_editor($envoi['file']);
    if (is_wp_error($editeur)) {
        return $envoi;
    }
    $taille = $editeur->get_size();
    if ($taille['width'] > 1600) {
        $editeur->resize(1600, null, false);
    }
    $editeur->set_quality(78);
    $dossier = dirname($envoi['file']);
    $nom = wp_unique_filename($dossier, preg_replace('/\.(jpe?g|png)$/i', '', basename($envoi['file'])) . '.webp');
    $resultat = $editeur->save($dossier . '/' . $nom, 'image/webp');
    if (is_wp_error($resultat)) {
        return $envoi;
    }
    wp_delete_file($envoi['file']);

    return ['file' => $resultat['path'], 'url' => trailingslashit(dirname($envoi['url'])) . $nom, 'type' => 'image/webp'];
}
add_filter('wp_handle_upload', 'mfs_vers_webp');
add_filter('wp_handle_sideload', 'mfs_vers_webp');
add_filter('image_editor_output_format', function ($formats, $fichier = null) {
    // Les petites tailles sont créées sans nom de fichier : le script d'import l'indique avec ce drapeau.
    if (!empty($GLOBALS['mfs_garder_format']) || (is_string($fichier) && $fichier !== '' && mfs_format_conserve($fichier))) {
        return $formats;
    }
    $formats['image/jpeg'] = 'image/webp';
    $formats['image/png'] = 'image/webp';

    return $formats;
}, 10, 2);

/* En-têtes de sécurité. */

/**
 * Une préproduction (WP_ENVIRONMENT_TYPE = staging) peut être affichée dans un outil de relecture en ligne, qui charge
 * la page dans un cadre. Partout ailleurs, aucun autre site ne peut intégrer le nôtre.
 */
function mfs_cadre_autorise(string $environnement): bool
{
    return $environnement === 'staging';
}

function mfs_entetes(): void
{
    if (headers_sent()) {
        return;
    }
    $cadre = mfs_cadre_autorise(wp_get_environment_type());
    header('X-Content-Type-Options: nosniff');
    if (!$cadre) {
        header('X-Frame-Options: SAMEORIGIN');
    }
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Aucune page n'a besoin de la caméra, du micro ni de la position.
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: frame-ancestors " . ($cadre ? 'https:' : "'self'") . "; base-uri 'self'; object-src 'none'");
    if (is_ssl()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header_remove('X-Powered-By');
}
add_action('send_headers', 'mfs_entetes');
add_action('login_init', 'mfs_entetes');

// L'extension SEO gère la description : le thème ne doit pas en ajouter une seconde.
add_filter('hello_elementor_description_meta_tag', '__return_false');

/* Allègement du code des pages. */

add_action('init', function () {
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
});
add_filter('the_generator', '__return_empty_string');
