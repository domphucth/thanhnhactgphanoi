<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_tn_load_table', 'tn_ajax_load_table');
add_action('wp_ajax_nopriv_tn_load_table', 'tn_ajax_load_table');

function tn_ajax_load_table() {
    check_ajax_referer('tn_frontend_nonce', 'nonce');

    $post_type = isset($_POST['post_type']) ? sanitize_key($_POST['post_type']) : 'thanhca';
    $paged     = isset($_POST['paged']) ? max(1, intval($_POST['paged'])) : 1;

    $params = [
        'tn_search'        => sanitize_text_field($_POST['tn_search'] ?? ''),
        'tacgia'           => intval($_POST['tacgia'] ?? ($_POST['author'] ?? 0)),
        'danhmuc_thanhca'  => intval($_POST['danhmuc_thanhca'] ?? 0),
        'danhmuc_goiytc'   => intval($_POST['danhmuc_goiytc'] ?? 0),
        'danhmuc_tailieu'  => intval($_POST['danhmuc_tailieu'] ?? 0),
        'ngay_le'          => intval($_POST['ngay_le'] ?? 0),
        'mua_phung_vu'     => intval($_POST['mua_phung_vu'] ?? 0),
        'nam_phung_vu'     => intval($_POST['nam_phung_vu'] ?? 0),
        'context'  => sanitize_key($_POST['context'] ?? ''),
        'taxonomy' => sanitize_key($_POST['taxonomy'] ?? ''),
        'term'     => intval($_POST['term'] ?? 0),
    ];

    if (!function_exists('tn_render_table_content')) {
        wp_send_json_error([
            'message' => 'Table renderer chưa được load.'
        ]);
    }

    $html = tn_render_table_content($post_type, $paged, $params);

    wp_send_json_success([
        'html'  => $html,
        'paged' => $paged,
    ]);
}

add_action('wp_ajax_tn_load_table_filters', 'tn_ajax_load_table_filters');
add_action('wp_ajax_nopriv_tn_load_table_filters', 'tn_ajax_load_table_filters');

function tn_ajax_load_table_filters() {
    check_ajax_referer('tn_frontend_nonce', 'nonce');

    $post_type = isset($_POST['post_type']) ? sanitize_key($_POST['post_type']) : 'thanhca';
    $context   = isset($_POST['context']) ? sanitize_key($_POST['context']) : 'default';

    if (!function_exists('tn_render_table_filters')) {
        wp_send_json_error([
            'message' => 'Filter renderer chưa được load.'
        ]);
    }

    wp_send_json_success([
        'html' => tn_render_table_filters($post_type, $context),
    ]);
}