<?php
if (!defined('ABSPATH')) exit;

/**
 * TN Stats System
 */

/* =========================
   SESSION COOKIE
========================= */

add_action('init', function() {
    if (is_admin() || wp_doing_ajax()) return;

    if (empty($_COOKIE['tn_session'])) {
        $session = wp_generate_uuid4();

        setcookie(
            'tn_session',
            $session,
            time() + DAY_IN_SECONDS,
            COOKIEPATH,
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );

        $_COOKIE['tn_session'] = $session;
    }
});


/* =========================
   ONLINE TRACKING AJAX
========================= */

add_action('wp_ajax_tn_track_online', 'tn_track_online_callback');
add_action('wp_ajax_nopriv_tn_track_online', 'tn_track_online_callback');

function tn_track_online_callback() {
    $session = sanitize_text_field($_COOKIE['tn_session'] ?? '');

    if (!$session) {
        wp_send_json_error();
    }

    $now = time();

    $users = get_option('tn_online_users', []);
    if (!is_array($users)) {
        $users = [];
    }

    $users[$session] = $now;

    /**
     * Ghi DB tối đa mỗi 20s.
     */
    if (!get_transient('tn_online_db_throttle')) {
        $users = array_filter($users, function($last_seen) use ($now) {
            return $last_seen >= ($now - 300);
        });

        update_option('tn_online_users', $users, false);
        set_transient('tn_online_db_throttle', 1, 20);
    }

    wp_send_json_success([
        'count' => count($users),
    ]);
}


/* =========================
   FRONTEND PING
========================= */

add_action('wp_footer', function() {
    if (is_admin()) return;
    ?>
    <script>
    (function () {
        const url = '<?php echo esc_url(admin_url('admin-ajax.php?action=tn_track_online')); ?>';

        function ping() {
            fetch(url, { credentials: 'same-origin' }).catch(function () {});
        }

        setTimeout(ping, 2000);
        setInterval(ping, 45000);
    })();
    </script>
    <?php
}, 99);


/* =========================
   GET ONLINE COUNT
========================= */

function tn_get_online_count() {
    $users = get_option('tn_online_users', []);

    if (!is_array($users)) {
        return 0;
    }

    $now = time();

    $users = array_filter($users, function($last_seen) use ($now) {
        return $last_seen >= ($now - 300);
    });

    return count($users);
}


/* =========================
   POST VIEW COUNT
========================= */

add_action('template_redirect', function() {
    if (!is_singular(['thanhca', 'dapca', 'alleluia', 'goiytc', 'tailieu'])) {
        return;
    }

    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if (!$ua || preg_match('/bot|crawl|slurp|spider|mediapartners/i', $ua)) {
        return;
    }

    $post_id = get_the_ID();
    if (!$post_id) return;

    $cookie = 'tn_v_' . $post_id;

    if (!empty($_COOKIE[$cookie])) {
        return;
    }

    $views = (int) get_post_meta($post_id, 'tn_post_views', true);
    update_post_meta($post_id, 'tn_post_views', $views + 1);

    setcookie(
        $cookie,
        '1',
        time() + HOUR_IN_SECONDS,
        COOKIEPATH,
        COOKIE_DOMAIN,
        is_ssl(),
        true
    );

    global $wpdb;

    $wpdb->query("
        DELETE FROM {$wpdb->options}
        WHERE option_name LIKE '_transient_tn_top_posts_cache_%'
        OR option_name LIKE '_transient_timeout_tn_top_posts_cache_%'
    ");
});


/* =========================
   TOP POSTS
========================= */

function tn_get_top_posts($limit = 10) {
    $limit = max(1, intval($limit));

    $cache_key = 'tn_top_posts_cache_' . $limit;
    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    $ids = get_posts([
        'post_type'      => ['thanhca', 'dapca', 'alleluia', 'goiytc', 'tailieu'],
        'posts_per_page' => $limit,
        'post_status'    => 'publish',
        'meta_key'       => 'tn_post_views',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);

    set_transient($cache_key, $ids, 10 * MINUTE_IN_SECONDS);

    return $ids;
}


/* =========================
   DASHBOARD WIDGET
========================= */

add_action('wp_dashboard_setup', function() {
    if (!current_user_can('edit_posts')) return;

    wp_add_dashboard_widget(
        'tn_dashboard_stats',
        '📊 Thống kê TN',
        'tn_dashboard_stats_widget'
    );
});

function tn_dashboard_stats_widget() {
    $online = tn_get_online_count();
    $top_ids = tn_get_top_posts(10);
    ?>

    <div class="tn-admin-stats">
        <div class="tn-admin-card">
            <div class="tn-admin-card-title">Đang truy cập</div>
            <div class="tn-admin-card-value" id="tn-admin-online-val">
                <?php echo esc_html(number_format_i18n($online)); ?>
            </div>
        </div>

        <div class="tn-admin-card">
            <div class="tn-admin-card-title">🔥 Xem nhiều nhất</div>

            <?php if ($top_ids): ?>
                <ul class="tn-admin-top-list">
                    <?php foreach ($top_ids as $post_id): ?>
                        <li>
                            <a href="<?php echo esc_url(get_edit_post_link($post_id)); ?>">
                                <?php echo esc_html(get_the_title($post_id)); ?>
                            </a>

                            <span>
                                <?php echo esc_html(number_format_i18n((int) get_post_meta($post_id, 'tn_post_views', true))); ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Chưa có dữ liệu.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
    jQuery(function ($) {
        setInterval(function () {
            $.getJSON(ajaxurl + '?action=tn_track_online', function (res) {
                if (res && res.success && res.data && typeof res.data.count !== 'undefined') {
                    $('#tn-admin-online-val').text(res.data.count);
                }
            });
        }, 15000);
    });
    </script>

    <?php
}


/* =========================
   ADMIN COLUMN VIEWS
========================= */

add_action('admin_init', function() {
    foreach (['thanhca', 'dapca', 'alleluia', 'goiytc', 'tailieu'] as $pt) {
        add_filter("manage_{$pt}_posts_columns", 'tn_add_views_column');
        add_action("manage_{$pt}_posts_custom_column", 'tn_render_views_column', 10, 2);
        add_filter("manage_edit-{$pt}_sortable_columns", 'tn_views_sortable_column');
    }
});

function tn_add_views_column($columns) {
    $columns['tn_post_views'] = 'Lượt xem';
    return $columns;
}

function tn_render_views_column($column, $post_id) {
    if ($column !== 'tn_post_views') return;

    echo esc_html(number_format_i18n((int) get_post_meta($post_id, 'tn_post_views', true)));
}

function tn_views_sortable_column($columns) {
    $columns['tn_post_views'] = 'tn_post_views';
    return $columns;
}

add_action('pre_get_posts', function($query) {
    if (!is_admin() || !$query->is_main_query()) return;

    if ($query->get('orderby') === 'tn_post_views') {
        $query->set('meta_key', 'tn_post_views');
        $query->set('orderby', 'meta_value_num');
    }
});


add_action('admin_enqueue_scripts', function() {
    wp_enqueue_style(
        'tn-stats-admin',
        TN_URL . '/app/modules/stats/stats-admin.css',
        [],
        tn_asset_version('/app/modules/stats/stats-admin.css')
    );
});