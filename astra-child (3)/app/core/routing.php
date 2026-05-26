<?php
if (!defined('ABSPATH')) exit;

function tn_is_author_path() {
    $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    return preg_match('#(^|/)tac-gia/[^/]+/?$#', $path);
}

function tn_author_slug_from_path() {
    $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $parts = explode('/', $path);
    $i = array_search('tac-gia', $parts, true);

    return ($i !== false && !empty($parts[$i + 1]))
        ? sanitize_title($parts[$i + 1])
        : '';
}

function tn_filter_query_keys() {
    return [
        'tn_type',
        'tn_search',
        'tacgia',
        'danhmuc_thanhca',
        'danhmuc_goiytc',
        'danhmuc_tailieu',
        'ngay_le',
        'mua_phung_vu',
        'nam_phung_vu',
        'tn_paged',
    ];
}

add_filter('query_vars', function($vars) {
    return array_unique(array_merge($vars, tn_filter_query_keys()));
});

/**
 * Chặn post_type làm WP nhảy sang CPT archive khi đang ở /tac-gia/slug/
 */
add_filter('request', function($query_vars) {
    if (tn_is_author_path()) {
        $slug = tn_author_slug_from_path();

        if ($slug) {
            $query_vars['tacgia'] = $slug;
        }

        if (!empty($query_vars['post_type'])) {
            $query_vars['tn_type'] = sanitize_key($query_vars['post_type']);
            unset($query_vars['post_type']);
        }

        if (!empty($_GET['post_type']) && empty($query_vars['tn_type'])) {
            $query_vars['tn_type'] = sanitize_key($_GET['post_type']);
        }
    }

    return $query_vars;
}, 1);

/**
 * Ép main query hiểu đây vẫn là taxonomy tacgia.
 */
add_action('pre_get_posts', function($q) {
    if (is_admin() || !$q->is_main_query()) return;

    if (!tn_is_author_path()) return;

    $slug = tn_author_slug_from_path();
    if (!$slug) return;

    $term = get_term_by('slug', $slug, 'tacgia');
    if (!$term || is_wp_error($term)) return;

    $q->set('taxonomy', 'tacgia');
    $q->set('term', $slug);
    $q->set('tacgia', $slug);
    $q->set('post_type', ['thanhca', 'dapca']);

    $q->is_tax = true;
    $q->is_archive = true;
    $q->is_post_type_archive = false;
    $q->is_404 = false;
}, 1);

function tn_request_has_filter() {
    if (tn_is_author_path()) return true;

    foreach (tn_filter_query_keys() as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            return true;
        }
    }

    if (isset($_GET['post_type']) && $_GET['post_type'] !== '') {
        return true;
    }

    return false;
}

add_filter('pre_handle_404', function($preempt, $wp_query) {
    if (is_admin()) return $preempt;

    if (tn_request_has_filter()) {
        $wp_query->is_404 = false;
        return true;
    }

    return $preempt;
}, 1, 2);

add_filter('redirect_canonical', function($redirect, $request) {
    if (tn_request_has_filter()) {
        return false;
    }

    return $redirect;
}, 1, 2);