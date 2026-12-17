<?php
defined('ABSPATH') || exit;

const MF_ROLE = 'mf_gestionnaire';

/** Droits du client : ses contenus et les photos, rien d'autre. */
function mf_droits(): array
{
    $droits = ['mf_edit_infos'];
    foreach (['edit', 'edit_others', 'edit_private', 'edit_published', 'publish', 'read_private', 'delete', 'delete_others', 'delete_private', 'delete_published'] as $action) {
        $droits[] = $action . '_mf_contenus';
    }

    return $droits;
}

function mf_installer_roles(): void
{
    $droits = array_merge(['read', 'upload_files'], mf_droits());

    remove_role(MF_ROLE);
    add_role(MF_ROLE, 'Gestionnaire du site', array_fill_keys($droits, true));

    $admin = get_role('administrator');
    if ($admin) {
        foreach (mf_droits() as $droit) {
            $admin->add_cap($droit);
        }
    }
}

// Le client arrive directement sur ses informations après connexion.
add_filter('login_redirect', function ($destination, $demande, $utilisateur) {
    if ($utilisateur instanceof WP_User && in_array(MF_ROLE, $utilisateur->roles, true)) {
        return admin_url('admin.php?page=mf-infos');
    }

    return $destination;
}, 10, 3);
