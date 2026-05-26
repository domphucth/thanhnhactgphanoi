<?php
if (!defined('ABSPATH')) exit;

function tn_query_posts($args = []) {
    $defaults = [
        'post_type'              => 'thanhca',
        'post_status'            => 'publish',
        'posts_per_page'         => 50,
        'paged'                  => 1,
        'meta_key'               => '_tn_sort_title',
        'orderby'                => 'meta_value',
        'order'                  => 'ASC',
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
        'no_found_rows'          => false,
    ];

    return new WP_Query(wp_parse_args($args, $defaults));
}

function tn_query_posts_cached($args = [], $ttl = HOUR_IN_SECONDS) {
    $key = tn_cache_key('query', $args);
    $cached = tn_cache_get($key);

    if ($cached !== false && is_array($cached)) {
        $query = new WP_Query();
        $query->init();

        $query->query_vars = wp_parse_args($args, $query->query_vars);
        $query->posts = $cached['posts'] ?? [];
        $query->post_count = count($query->posts);
        $query->found_posts = (int) ($cached['found_posts'] ?? 0);
        $query->max_num_pages = (int) ($cached['max_num_pages'] ?? 0);

        return $query;
    }

    $query = tn_query_posts($args);

    tn_cache_set($key, [
        'posts'         => $query->posts,
        'found_posts'   => $query->found_posts,
        'max_num_pages' => $query->max_num_pages,
    ], $ttl);

    return $query;
}