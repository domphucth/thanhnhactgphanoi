<?php
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', 'tn_enqueue_frontend_assets', 20);

function tn_enqueue_frontend_assets() {

    wp_enqueue_style(
        'astra-parent-style',
        get_template_directory_uri() . '/style.css',
        [],
        tn_asset_version('/style.css')
    );

    wp_enqueue_style(
        'astra-child-style',
        get_stylesheet_uri(),
        ['astra-parent-style'],
        tn_asset_version('/style.css')
    );

    wp_enqueue_style(
        'tn-main',
        TN_URL . '/app/assets/css/tn-main.css',
        ['astra-child-style'],
        tn_asset_version('/app/assets/css/tn-main.css')
    );

    wp_enqueue_script(
        'tn-main',
        TN_URL . '/app/assets/js/tn-main.js',
        [],
        tn_asset_version('/app/assets/js/tn-main.js'),
        true
    );

    wp_localize_script('tn-main', 'tnData', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('tn_frontend_nonce'),
        'version' => tn_cache_version(),
    ]);
}