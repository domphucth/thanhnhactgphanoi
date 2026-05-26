<?php
if (!defined('ABSPATH')) exit;

/**
 * GOIYTC color class like old system.
 */
function tn_get_goiytc_color_class($title) {
    $title_lower = mb_strtolower($title, 'UTF-8');

    if (preg_match('/năm\s+a\b/u', $title_lower)) return 'tg-year-a';
    if (preg_match('/năm\s+b\b/u', $title_lower)) return 'tg-year-b';
    if (preg_match('/năm\s+c\b/u', $title_lower)) return 'tg-year-c';

    return 'tg-year-general';
}

/**
 * Shortcode: [tn_goiytc_archive]
 */
add_shortcode('tn_goiytc_archive', 'tn_goiytc_archive_shortcode');

function tn_goiytc_archive_shortcode() {
    $paged = isset($_GET['tn_paged']) ? max(1, intval($_GET['tn_paged'])) : 1;

    $current_term = get_queried_object();
    $taxonomy = '';
    $term_id  = 0;

    if ($current_term instanceof WP_Term && $current_term->taxonomy === 'danhmuc_goiytc') {
        $taxonomy = $current_term->taxonomy;
        $term_id  = $current_term->term_id;
    }

    ob_start();
    ?>

    <div class="tn-table-wrap tg-table-wrapper tg-goiytc-grid-system"
         data-type="goiytc"
         data-context="goiytc_grid"
         data-taxonomy="<?php echo esc_attr($taxonomy); ?>"
         data-term="<?php echo esc_attr($term_id); ?>">

        <?php echo tn_render_table_filters('goiytc'); ?>

        <div class="tn-table-content">
            <?php
            echo tn_render_table_content('goiytc', $paged, [
                'context'  => 'goiytc_grid',
                'taxonomy' => $taxonomy,
                'term'     => $term_id,
            ]);
            ?>
        </div>

    </div>

    <?php
    return ob_get_clean();
}

/**
 * Shortcode: [tn_goiytc_single]
 */
add_shortcode('tn_goiytc_single', 'tn_goiytc_single_shortcode');

function tn_goiytc_single_shortcode() {
    if (!is_singular('goiytc')) return '';
    if (!function_exists('get_field')) return '';

    $post_id = get_the_ID();

    $cache_key = tn_cache_key('goiytc_single', [
        'post_id' => $post_id,
    ]);

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) return $cached;

    $sections = [
        ['ca_nhap_le',      'nhap_le',  'CA NHẬP LỄ'],
        ['dap_ca_alleluia', 'dap_ca',   'ĐÁP CA - ALLELUIA'],
        ['ca_dang_le',     'dang_le',  'CA DÂNG LỄ'],
        ['ca_hiep_le',     'hiep_le',  'CA HIỆP LỄ'],
        ['ca_ket_le',      'ket_le',   'CA KẾT LỄ'],
    ];

    $seen = [];

    ob_start();

    echo '<div class="tg-single-goiytc tn-single-goiytc">';

    foreach ($sections as $section) {
        [$field, $sub_field, $label] = $section;

        $rows = get_field($field, $post_id);

        if (empty($rows)) continue;

        echo '<div class="tg-song-group tn-song-group">';
        echo '<h4 class="tg-group-title tn-group-title">' . esc_html($label) . '</h4>';
        echo '<div class="tg-group-content tn-group-content">';

        foreach ($rows as $row) {
            $url = $row[$sub_field] ?? '';

            if (!$url) continue;

            $data = tn_get_goiytc_song_data_fast($url);

            if (!$data) continue;

            $is_duplicate = isset($seen[$data['id']]);
            $seen[$data['id']] = true;

            echo tn_render_goiytc_song_item($url, $data, $is_duplicate);
        }

        echo '</div>';
        echo '</div>';
    }

    echo '</div>';

    $html = ob_get_clean();

    tn_cache_set($cache_key, $html, DAY_IN_SECONDS);

    return $html;
}

/**
 * Fast song data map.
 */
function tn_get_goiytc_song_data_map() {
    $cache_key = tn_cache_key('goiytc_song_map');

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) return $cached;

    $ids = get_posts([
        'post_type'      => ['thanhca', 'dapca', 'alleluia'],
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);

    $map = [];

    foreach ($ids as $id) {
        $slug = get_post_field('post_name', $id);
        if (!$slug) continue;

        $author = tn_get_terms_text($id, 'tacgia', '');

        $map[$slug] = [
            'id'     => $id,
            'title'  => get_the_title($id),
            'author' => $author,
            'url'    => get_permalink($id),
        ];
    }

    tn_cache_set($cache_key, $map, DAY_IN_SECONDS);

    return $map;
}

/**
 * Extract song data from old ACF URL.
 */
function tn_get_goiytc_song_data_fast($url) {
    $path = parse_url($url, PHP_URL_PATH);
    if (!$path) return false;

    $parts = explode('/', trim($path, '/'));
    $slug = end($parts);

    if (!$slug) return false;

    $map = tn_get_goiytc_song_data_map();

    return $map[$slug] ?? false;
}

/**
 * Render one song item.
 */
function tn_render_goiytc_song_item($url, $data, $is_duplicate = false) {
    $class = 'tg-song-item tn-song-item';

    if ($is_duplicate) {
        $class .= ' is-duplicate';
    }

    $link = !empty($data['url']) ? $data['url'] : $url;

    ob_start();
    ?>

    <div class="<?php echo esc_attr($class); ?>">
        <a href="<?php echo esc_url($link); ?>" class="tg-song-link tn-song-link">
            <span class="tg-icon-music tn-icon-music" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6z"/>
                </svg>
            </span>

            <span class="tg-song-text tn-song-text">
                <span class="tg-song-title tn-song-title">
                    <?php echo esc_html($data['title']); ?>
                </span>

                <?php if (!empty($data['author'])): ?>
                    <span class="tg-song-author tn-song-author">
                        - <?php echo esc_html($data['author']); ?>
                    </span>
                <?php endif; ?>
            </span>
        </a>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Parse plain song URLs inside goiytc/post content.
 * Old-compatible parser.
 */
add_filter('the_content', 'tn_goiytc_parse_song_links_in_content', 20);

function tn_goiytc_parse_song_links_in_content($content) {
    if (is_admin()) return $content;

    if (!is_singular(['goiytc', 'post'])) {
        return $content;
    }

    if (
        strpos($content, '/thanhca/') === false &&
        strpos($content, '/dapca/') === false &&
        strpos($content, '/alleluia/') === false
    ) {
        return $content;
    }

    $post_id = get_the_ID();

    $cache_key = tn_cache_key('goiytc_parse_content', [
        'post_id' => $post_id,
    ]);

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) {
        return $cached;
    }

    $seen = [];

    /**
     * Match paragraph containing one or more plain internal song URLs.
     */
    $pattern = '#<p>\s*((?:/?(?:thanhca|dapca|alleluia)/[a-z0-9\-]+/?\s*)+)\s*</p>#i';

    $content = preg_replace_callback($pattern, function($matches) use (&$seen) {

        preg_match_all('#/?(?:thanhca|dapca|alleluia)/[a-z0-9\-]+/?#i', $matches[1], $urls);

        if (empty($urls[0])) {
            return $matches[0];
        }

        $html = '<div class="tg-parsed-songs tn-parsed-songs">';

        foreach ($urls[0] as $url) {
            $url = '/' . ltrim(trim($url), '/');

            $data = tn_get_goiytc_song_data_fast($url);

            if (!$data) continue;

            $is_duplicate = isset($seen[$data['id']]);
            $seen[$data['id']] = true;

            echo '';
            $html .= tn_render_goiytc_song_item($url, $data, $is_duplicate);
        }

        $html .= '</div>';

        return $html;

    }, $content);

    tn_cache_set($cache_key, $content, DAY_IN_SECONDS);

    return $content;
}