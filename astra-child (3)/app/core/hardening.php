<?php
if (!defined('ABSPATH')) exit;

/* =====================================================
   TN PRODUCTION HARDENING
===================================================== */

/**
 * Không để frontend filter ảnh hưởng admin list.
 */
add_action('pre_get_posts', function($query) {
    if (!is_admin() || !$query->is_main_query()) return;

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;

    if (!$screen || $screen->base !== 'edit') return;

    /**
     * Nếu admin chưa tự sort cột nào,
     * trả về mặc định theo ngày mới nhất.
     */
    if (!isset($_GET['orderby'])) {
        $query->set('meta_key', '');
        $query->set('orderby', 'date');
        $query->set('order', 'DESC');
    }
}, 999);


/**
 * Tắt comment toàn site.
 */
add_action('admin_init', function() {
    global $pagenow;

    if ($pagenow === 'edit-comments.php') {
        wp_safe_redirect(admin_url());
        exit;
    }

    remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');

    foreach (get_post_types() as $post_type) {
        if (post_type_supports($post_type, 'comments')) {
            remove_post_type_support($post_type, 'comments');
            remove_post_type_support($post_type, 'trackbacks');
        }
    }
});

add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);

add_filter('comments_array', function() {
    return [];
}, 10, 2);

add_action('admin_menu', function() {
    remove_menu_page('edit-comments.php');
});


/**
 * Tắt emoji để giảm request JS/CSS thừa.
 */
add_action('init', function() {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
});


/**
 * Defer script TN không chặn render.
 */
add_filter('script_loader_tag', function($tag, $handle, $src) {
    $defer_handles = [
        'tn-main',
        'tn-search-pro',
        'tn-search',
    ];

    if (in_array($handle, $defer_handles, true)) {
        if (strpos($tag, ' defer') === false) {
            $tag = str_replace(' src=', ' defer src=', $tag);
        }
    }

    return $tag;
}, 10, 3);


/**
 * Preconnect Google Drive / YouTube nếu có embed.
 */
add_action('wp_head', function() {
    if (is_admin()) return;

    if (is_singular(['thanhca', 'dapca', 'alleluia', 'tailieu'])) {
        echo '<link rel="preconnect" href="https://drive.google.com" crossorigin>' . "\n";
        echo '<link rel="preconnect" href="https://lh3.googleusercontent.com" crossorigin>' . "\n";
    }
}, 2);


/**
 * Chặn canonical redirect khi có filter TN.
 */
add_filter('redirect_canonical', function($redirect, $request) {
    if (function_exists('tn_request_has_filter') && tn_request_has_filter()) {
        return false;
    }

    return $redirect;
}, 1, 2);


/**
 * Bảo vệ REST search data khỏi cache sai MIME ở một số plugin.
 */
add_filter('rest_pre_serve_request', function($served, $result, $request, $server) {
    $route = $request->get_route();

    if (strpos($route, '/tn/v1/search-data') !== false) {
        header('Cache-Control: public, max-age=3600');
        header('X-TN-REST: search-data');
    }

    return $served;
}, 10, 4);


/**
 * Không preload nếu đang cron/preload chạy rồi.
 */
add_filter('cron_schedules', function($schedules) {
    if (!isset($schedules['tn_hourly'])) {
        $schedules['tn_hourly'] = [
            'interval' => HOUR_IN_SECONDS,
            'display'  => 'TN Hourly',
        ];
    }

    return $schedules;
});


/**
 * Đảm bảo cache version tồn tại.
 */
add_action('init', function() {
    if (get_option('tn_cache_version', null) === null) {
        add_option('tn_cache_version', 1, '', false);
    }
}, 1);


/**
 * Tiny security cleanup.
 */
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');