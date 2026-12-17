<?php
/**
 * Plugin Name: Madly Contenu
 * Description: Tarifs, options, FAQ, photos et coordonnées, modifiables sans toucher à la mise en page.
 * Version: 0.1.0
 * Requires PHP: 8.0
 * Author: Madly Factory
 */

defined('ABSPATH') || exit;

define('MF_VERSION', '0.1.0');
define('MF_DOSSIER', plugin_dir_path(__FILE__));
define('MF_URL', plugin_dir_url(__FILE__));

require MF_DOSSIER . 'includes/format.php';
require MF_DOSSIER . 'includes/roles.php';
require MF_DOSSIER . 'includes/contenus.php';
require MF_DOSSIER . 'includes/infos.php';
require MF_DOSSIER . 'includes/affichage.php';
require MF_DOSSIER . 'includes/carte.php';
require MF_DOSSIER . 'includes/devis.php';
require MF_DOSSIER . 'includes/donnees-structurees.php';
require MF_DOSSIER . 'includes/cache.php';

register_activation_hook(__FILE__, 'mf_installer_roles');
