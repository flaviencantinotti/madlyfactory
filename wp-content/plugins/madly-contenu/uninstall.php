<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

// Les contenus saisis par le client sont conservés.
require __DIR__ . '/includes/roles.php';

remove_role(MF_ROLE);

$admin = get_role('administrator');
if ($admin) {
    foreach (mf_droits() as $droit) {
        $admin->remove_cap($droit);
    }
}
wp_clear_scheduled_hook('mf_fin_annonce');
