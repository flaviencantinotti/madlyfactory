<?php
defined('ABSPATH') || exit;

// Sans purge, un tarif modifié resterait ancien dans le cache des pages.

function mf_vider_cache(): void
{
    if (function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
    }
    if (function_exists('w3tc_flush_all')) {
        w3tc_flush_all();
    }
    do_action('litespeed_purge_all');
}

function mf_vider_cache_si_contenu($id): void
{
    if (array_key_exists((string) get_post_type($id), mf_types())) {
        mf_vider_cache();
    }
}

// Priorité 20 : après l'enregistrement des champs.
add_action('save_post', 'mf_vider_cache_si_contenu', 20);
add_action('trashed_post', 'mf_vider_cache_si_contenu');
add_action('untrashed_post', 'mf_vider_cache_si_contenu');
add_action('before_delete_post', 'mf_vider_cache_si_contenu');

function mf_apres_infos(): void
{
    mf_vider_cache();
    wp_clear_scheduled_hook('mf_fin_annonce');

    $fin = mf_info('annonce_fin');
    if ($fin === '') {
        return;
    }
    $lendemain = date_create_immutable($fin . ' 00:00:00', wp_timezone());
    if ($lendemain) {
        $quand = $lendemain->modify('+1 day')->getTimestamp();
        if ($quand > time()) {
            wp_schedule_single_event($quand, 'mf_fin_annonce');
        }
    }
}

add_action('add_option_mf_infos', 'mf_apres_infos');
add_action('update_option_mf_infos', 'mf_apres_infos');
add_action('mf_fin_annonce', 'mf_vider_cache');
