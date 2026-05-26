<?php
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', 'tn_search_enqueue');

function tn_search_enqueue() {
    wp_enqueue_style(
        'tn-search-pro',
        TN_URL . '/app/modules/search/search.css',
        [],
        tn_asset_version('/app/modules/search/search.css')
    );

    wp_enqueue_script(
        'tn-search-pro',
        TN_URL . '/app/modules/search/search.js',
        [],
        tn_asset_version('/app/modules/search/search.js'),
        true
    );
}

/**
 * REST: /wp-json/tn/v1/search-data
 */
add_action('rest_api_init', function() {
    register_rest_route('tn/v1', '/search-data', [
        'methods'  => 'GET',
        'callback' => 'tn_search_data_rest',
        'permission_callback' => '__return_true',
    ]);
});

function tn_search_data_rest() {
    $cache_key = tn_cache_key('search_data', [
        'version' => tn_cache_version(),
    ]);

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) {
        return $cached;
    }

    $ids = get_posts([
        'post_type'      => ['post', 'thanhca', 'dapca', 'alleluia', 'trongken', 'tailieu', 'goiytc'],
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);

    $data = [];

    foreach ($ids as $post_id) {
        $post_type = get_post_type($post_id);

        $lyric = get_post_meta($post_id, 'loi_bai_hat', true);

        if ($lyric) {
            $lyric = wp_strip_all_tags($lyric);
            $lyric = preg_replace('/\s+/', ' ', $lyric);
            $lyric = mb_substr($lyric, 0, 120, 'UTF-8');
        }

        $author_name = '';

        if (in_array($post_type, ['thanhca', 'dapca', 'alleluia', 'tailieu'], true)) {
            $terms = get_the_terms($post_id, 'tacgia');

            if ($terms && !is_wp_error($terms)) {
                $author_name = $terms[0]->name;
            }
        }

        $data[] = [
            'title'  => get_the_title($post_id),
            'lyric'  => $lyric ?: '',
            'author' => $author_name,
            'url'    => get_permalink($post_id),
        ];
    }

    tn_cache_set($cache_key, $data, 12 * HOUR_IN_SECONDS);

    return $data;
}

/**
 * Shortcode desktop: [tn_search_pro]
 */
add_shortcode('tn_search_pro', 'tn_search_pro_shortcode');

function tn_search_pro_shortcode() {
    ob_start();
    ?>
    <form class="xsearch-global" method="get" action="/">
        <div class="xsearch-box">
            <input type="text" name="s" class="xsearch-input" placeholder="Tìm kiếm nhanh..." autocomplete="off">
            <span class="xsearch-clear">×</span>
        </div>
    </form>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode mobile: [tn_search_mobile]
 */
add_shortcode('tn_search_mobile', function() {
    return tn_search_pro_shortcode();
});