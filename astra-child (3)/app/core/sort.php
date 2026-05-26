<?php
if (!defined('ABSPATH')) exit;

/**
 * Save normalized sortable title.
 */
add_action('save_post', 'tn_save_sort_title', 20);

function tn_save_sort_title($post_id) {

    if (wp_is_post_revision($post_id)) return;

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    $post_type = get_post_type($post_id);

    $allowed = [
        'thanhca',
        'dapca',
        'alleluia',
        'goiytc',
        'tailieu',
        'trongken',
    ];

    if (!in_array($post_type, $allowed, true)) {
        return;
    }

    $title = get_the_title($post_id);

    if (!$title) return;

    update_post_meta(
        $post_id,
        '_tn_sort_title',
        tn_build_sort_title($title)
    );
}