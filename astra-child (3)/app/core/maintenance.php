<?php
if (!defined('ABSPATH')) exit;

add_action('admin_init', function() {

    if (!current_user_can('manage_options')) return;
    if (empty($_GET['tn_backfill_sort'])) return;

    $ids = get_posts([
        'post_type'      => ['thanhca', 'dapca', 'alleluia', 'goiytc', 'tailieu', 'trongken'],
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($ids as $post_id) {
        update_post_meta(
            $post_id,
            '_tn_sort_title',
            tn_build_sort_title(get_the_title($post_id))
        );
    }

    tn_clear_all_cache();

    wp_die('Đã cập nhật sort title cho ' . count($ids) . ' bài.');
});