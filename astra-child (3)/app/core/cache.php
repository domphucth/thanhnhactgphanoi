<?php
if (!defined('ABSPATH')) exit;

function tn_cache_version() {
    return (int) get_option('tn_cache_version', 1);
}

function tn_bump_cache_version() {
    $version = tn_cache_version() + 1;

    update_option('tn_cache_version', $version, false);

    if (has_action('litespeed_purge_all')) {
        do_action('litespeed_purge_all');
    }

    return $version;
}

function tn_asset_version($relative_path = '') {
    $file = $relative_path ? TN_PATH . $relative_path : '';
    $file_time = ($file && file_exists($file)) ? filemtime($file) : 0;

    return tn_cache_version() . '.' . $file_time;
}

function tn_cache_key($group, $data = []) {
    return 'tn_' . sanitize_key($group) . '_v' . tn_cache_version() . '_' . md5(wp_json_encode($data));
}

function tn_cache_get($key) {
    return get_transient($key);
}

function tn_cache_set($key, $value, $ttl = HOUR_IN_SECONDS) {
    if ($value === null || $value === '') return false;

    return set_transient($key, $value, $ttl);
}

function tn_delete_transients_like($prefix) {
    global $wpdb;

    $prefix = sanitize_key($prefix);

    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE %s
             OR option_name LIKE %s",
            '_transient_' . $prefix . '%',
            '_transient_timeout_' . $prefix . '%'
        )
    );
}

function tn_clear_all_cache() {
    tn_delete_transients_like('tn_');
    tn_bump_cache_version();
}

function tn_should_watch_post_type($post_type) {
    return in_array($post_type, [
        'post',
        'page',
        'thanhca',
        'dapca',
        'alleluia',
        'goiytc',
        'trongken',
        'tailieu',
    ], true);
}

add_action('save_post', function($post_id) {
    if (wp_is_post_revision($post_id)) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    if (!tn_should_watch_post_type(get_post_type($post_id))) return;

    tn_clear_all_cache();
}, 20);

add_action('before_delete_post', function($post_id) {
    if (!tn_should_watch_post_type(get_post_type($post_id))) return;

    tn_clear_all_cache();
}, 20);

add_action('created_term', 'tn_clear_all_cache', 20);
add_action('edited_term', 'tn_clear_all_cache', 20);
add_action('delete_term', 'tn_clear_all_cache', 20);