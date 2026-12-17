<?php
/**
 * Réglages de référencement du site. Relançable sans risque.
 * Lancé par appliquer-socle.ps1, ou à la main : wp eval-file scripts/regler-seo.php
 *
 * - titre et description de l'accueil, partage (image, titres complets), données structurées
 * - icône du site, image de partage et logo de l'entreprise (importés depuis le thème)
 * - description (texte alternatif) des photos de la médiathèque
 * - suppression de l'article d'exemple de WordPress
 */
if (!defined('ABSPATH')) {
    exit;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/** Importe un fichier du thème dans la médiathèque, une seule fois (reconnu par son rôle et son empreinte). */
function mf_seo_importer(string $chemin_theme, string $role, string $alt, string $titre): int
{
    $fichier = get_theme_file_path($chemin_theme);
    if (!is_file($fichier)) {
        fwrite(STDERR, "Fichier introuvable : $chemin_theme\n");

        return 0;
    }
    $empreinte = md5_file($fichier);

    $existants = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_mf_role', 'meta_value' => $role]);
    foreach ($existants as $ancien) {
        if (get_post_meta($ancien->ID, '_mf_empreinte', true) === $empreinte) {
            update_post_meta($ancien->ID, '_wp_attachment_image_alt', $alt);

            return (int) $ancien->ID;
        }
        wp_delete_attachment($ancien->ID, true);
    }

    $tmp = wp_tempnam(basename($fichier));
    copy($fichier, $tmp);
    // Le nom d'origine est gardé : le socle laisse tel quels les fichiers « partage » et « favicon ».
    $GLOBALS['mfs_garder_format'] = true;
    $id = media_handle_sideload(['name' => basename($fichier), 'tmp_name' => $tmp], 0, $titre);
    unset($GLOBALS['mfs_garder_format']);
    if (is_wp_error($id)) {
        @unlink($tmp);
        fwrite(STDERR, 'Import impossible : ' . $id->get_error_message() . "\n");

        return 0;
    }
    update_post_meta($id, '_mf_role', $role);
    update_post_meta($id, '_mf_empreinte', $empreinte);
    update_post_meta($id, '_wp_attachment_image_alt', $alt);

    return (int) $id;
}

function mf_seo_url(int $id): string
{
    return $id ? (string) wp_get_attachment_url($id) : '';
}

$partage = mf_seo_importer('assets/img/partage.jpg', 'partage', 'Logo Madly Factory à côté d\'une cabine photo en bois à rideau', 'Madly Factory : image de partage');
$icone = mf_seo_importer('assets/img/favicon-512.png', 'icone', 'Monogramme Madly Factory', 'Madly Factory : icône du site');

if ($icone) {
    update_post_meta($icone, '_wp_attachment_context', 'site-icon');
    update_option('site_icon', $icone);
}

// The SEO Framework.
$cle = 'autodescription-site-settings';
$o = get_option($cle, []);
$o = is_array($o) ? $o : [];
$o['homepage_title'] = 'Location de photobooth, Doubs et Haute-Saône';
$o['homepage_title_tagline'] = 'Madly Factory';
$o['homepage_tagline'] = 1;
$o['home_title_location'] = 'right';
$o['homepage_description'] = 'Location de photobooth (borne photo) en bois, fait main dans le Jura, pour mariages, anniversaires et événements d\'entreprise dans le Doubs et en Haute-Saône.';
$o['social_title_rem_additions'] = 0;
$o['ld_json_searchbox'] = 0;
$o['knowledge_name'] = 'Madly Factory';
if ($partage) {
    $o['social_image_fb_url'] = mf_seo_url($partage);
    $o['social_image_fb_id'] = $partage;
    $o['homepage_social_image_url'] = mf_seo_url($partage);
    $o['homepage_social_image_id'] = $partage;
}
if ($icone) {
    $o['knowledge_logo_url'] = mf_seo_url($icone);
    $o['knowledge_logo_id'] = $icone;
}
update_option($cle, $o);

// Texte alternatif des photos : une description de ce qu'on voit, sans bourrage de mots-clés.
$descriptions = [
    'cabine' => 'Cabine photobooth en bois avec un rideau beige et un panneau « Photo Booth »',
    'mains' => 'Fabrication artisanale : des mains rabotent une planche de bois',
    'ciseau' => 'Ciseau à bois posé sur un établi',
    'fete' => 'Invités qui dansent pendant une fête',
    'table' => 'Longue table de réception dressée avec des fleurs et des verres',
    'ville' => 'Façades d\'une ville au bord de l\'eau',
];
foreach ($descriptions as $nom => $alt) {
    $trouves = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'name' => 'photo-accueil-' . $nom]);
    if ($trouves) {
        update_post_meta($trouves[0]->ID, '_wp_attachment_image_alt', $alt);
    }
}

// Article d'exemple de WordPress : sans intérêt, et il figurerait dans le plan du site.
$exemple = get_page_by_path('bonjour-tout-le-monde', OBJECT, 'post');
if ($exemple && stripos($exemple->post_content, 'premier article') !== false) {
    wp_delete_post($exemple->ID, true);
    echo "Article d'exemple supprimé.\n";
}

if (class_exists('\Elementor\Plugin')) {
    \Elementor\Plugin::$instance->files_manager->clear_cache();
}
echo "Réglages de référencement appliqués.\n";
