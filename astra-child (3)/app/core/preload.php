<?php
if (!defined('ABSPATH')) exit;

/* =====================================================
   TN PRELOAD ENGINE
===================================================== */

function tn_preload_registry() {
    return [
        'table_cache',
        'search_data',
        'goiytc_map',
        'liturgy_cache',
    ];
}

function tn_run_full_preload($force = false) {
    if (!$force && get_transient('tn_preload_running')) {
        return false;
    }

    set_transient('tn_preload_running', 1, 10 * MINUTE_IN_SECONDS);

    foreach (tn_preload_registry() as $task) {
        switch ($task) {
            case 'table_cache':
                tn_preload_table_cache();
                break;

            case 'search_data':
                tn_preload_search_data();
                break;

            case 'goiytc_map':
                tn_preload_goiytc_map();
                break;

            case 'liturgy_cache':
                tn_preload_liturgy_cache();
                break;
        }
    }

    update_option('tn_last_preload', current_time('mysql'), false);
    delete_transient('tn_preload_running');

    return true;
}

function tn_preload_table_cache() {
    foreach (['thanhca', 'dapca', 'alleluia', 'trongken', 'tailieu', 'goiytc'] as $type) {
        $pages = 3;

        for ($page = 1; $page <= $pages; $page++) {
            if (function_exists('tn_render_table_content')) {
                tn_render_table_content($type, $page, []);
            }
        }
    }
}

function tn_preload_search_data() {
    $cache_key = tn_cache_key('search_preload');

    if (tn_cache_get($cache_key) !== false) {
        return;
    }

    $ids = get_posts([
        'post_type'      => ['post', 'thanhca', 'dapca', 'alleluia', 'trongken', 'tailieu', 'goiytc'],
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);

    $data = [];

    foreach ($ids as $id) {
        $lyric = get_post_meta($id, 'loi_bai_hat', true);

        if ($lyric) {
            $lyric = wp_strip_all_tags($lyric);
            $lyric = preg_replace('/\s+/', ' ', $lyric);
            $lyric = mb_substr($lyric, 0, 120, 'UTF-8');
        }

        $data[] = [
            'id'     => $id,
            'title'  => get_the_title($id),
            'lyric'  => $lyric ?: '',
            'author' => tn_get_terms_text($id, 'tacgia', ''),
            'url'    => get_permalink($id),
            'type'   => get_post_type($id),
        ];
    }

    tn_cache_set($cache_key, $data, DAY_IN_SECONDS);
}

function tn_preload_goiytc_map() {
    if (function_exists('tn_get_goiytc_song_data_map')) {
        tn_get_goiytc_song_data_map();
    }
}

function tn_preload_liturgy_cache() {
    $cache_key = tn_cache_key('liturgy_preload');

    if (tn_cache_get($cache_key) !== false) {
        return;
    }

    $ids = get_posts([
        'post_type'      => ['dapca', 'alleluia'],
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);

    $data = [];

    foreach ($ids as $id) {
        $data[$id] = [
            'title'  => get_the_title($id),
            'slug'   => get_post_field('post_name', $id),
            'years'  => wp_get_post_terms($id, 'nam_phung_vu', ['fields' => 'slugs']),
            'feasts' => wp_get_post_terms($id, 'ngay_le', ['fields' => 'slugs']),
            'season' => wp_get_post_terms($id, 'mua_phung_vu', ['fields' => 'slugs']),
        ];
    }

    tn_cache_set($cache_key, $data, DAY_IN_SECONDS);
}

/**
 * Daily preload.
 */
add_action('init', function() {
    if (wp_doing_ajax() || is_admin()) return;

    if (get_transient('tn_daily_preload_done')) return;

    set_transient('tn_daily_preload_done', 1, DAY_IN_SECONDS);

    if (!wp_next_scheduled('tn_daily_preload_event')) {
        wp_schedule_single_event(time() + 15, 'tn_daily_preload_event');
    }
});

add_action('tn_daily_preload_event', function() {
    tn_run_full_preload(false);
});

/**
 * Manual preload.
 */
add_action('admin_init', function() {
    if (!current_user_can('manage_options')) return;
    if (empty($_GET['tn_preload'])) return;

    tn_run_full_preload(true);

    wp_die('<h1>TN Preload OK</h1><p>Cache đã preload thành công.</p>');
});

/**
 * Manual clear.
 */
add_action('admin_init', function() {
    if (!current_user_can('manage_options')) return;
    if (empty($_GET['tn_clear_cache'])) return;

    tn_clear_all_cache();

    wp_die('<h1>TN Cache Cleared</h1><p>Đã clear toàn bộ cache TN.</p>');
});