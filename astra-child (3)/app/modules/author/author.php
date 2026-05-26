<?php
if (!defined('ABSPATH')) exit;

function tn_get_current_author_term() {
    $term = get_queried_object();

    if ($term instanceof WP_Term && $term->taxonomy === 'tacgia') {
        return $term;
    }

    $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $parts = explode('/', $path);

    $index = array_search('tac-gia', $parts, true);

    if ($index === false || empty($parts[$index + 1])) {
        return null;
    }

    $slug = sanitize_title($parts[$index + 1]);
    $term = get_term_by('slug', $slug, 'tacgia');

    return ($term && !is_wp_error($term)) ? $term : null;
}

/**
 * Shortcode: [tn_author_page]
 */
add_shortcode('tn_author_page', 'tn_render_author_page');

function tn_render_author_page() {
    $term = tn_get_current_author_term();

    if (!$term) {
        return '';
    }

    $counts = tn_get_author_post_counts($term->term_id);

    $available = array_filter($counts);

    if (empty($available)) {
        return '<p>Không có dữ liệu.</p>';
    }

    $current_type = isset($_GET['tn_type'])
        ? sanitize_key($_GET['tn_type'])
        : (isset($_GET['post_type']) ? sanitize_key($_GET['post_type']) : '');

    if (!$current_type || empty($available[$current_type])) {
        $current_type = array_key_first($available);
    }

    ob_start();
    ?>

    <div class="tn-author-page"
         data-author-id="<?php echo esc_attr($term->term_id); ?>"
         data-author-name="<?php echo esc_attr($term->name); ?>">

        <?php echo tn_render_author_profile($term); ?>

        <?php echo tn_render_author_tabs($available, $current_type); ?>

        <?php echo tn_render_author_count($term, $current_type, $counts[$current_type]); ?>

        <?php echo tn_render_author_table($term, $current_type); ?>

    </div>

    <?php
    return ob_get_clean();
}

/**
 * Count author posts by CPT.
 */
function tn_get_author_post_counts($term_id) {
    $cache_key = tn_cache_key('author_counts', [
        'term_id' => $term_id,
    ]);

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) {
        return $cached;
    }

    $types = [
        'thanhca'  => 'Thánh ca',
        'dapca'    => 'Đáp ca',
    ];

    $counts = [];

    foreach ($types as $type => $label) {
        $query = tn_query_posts_cached([
            'post_type'      => $type,
            'posts_per_page' => 1,
            'tax_query'      => [
                [
                    'taxonomy' => 'tacgia',
                    'field'    => 'term_id',
                    'terms'    => [(int) $term_id],
                ],
            ],
            'no_found_rows' => false,
        ], 30 * MINUTE_IN_SECONDS);

        $counts[$type] = (int) $query->found_posts;
    }

    tn_cache_set($cache_key, $counts, 12 * HOUR_IN_SECONDS);

    return $counts;
}

/**
 * Author profile block.
 */
function tn_render_author_profile($term) {
    $image = '';
    $bio   = '';

    if (function_exists('get_field')) {
        $term_key = $term->taxonomy . '_' . $term->term_id;

        $image = get_field('anh_tac_gia', $term_key);
        $bio   = get_field('thong_tin_tac_gia', $term_key);

        if (!$image) {
            $image = get_field('anh_tac_gia', $term);
        }

        if (!$bio) {
            $bio = get_field('thong_tin_tac_gia', $term);
        }
    }

    if (empty($image) && empty($bio) && empty($term->description)) {
        return '';
    }

    $image_url = '';

    if (is_array($image) && !empty($image['url'])) {
        $image_url = $image['url'];
    } elseif (is_string($image)) {
        $image_url = $image;
    }

    $content = $bio ?: $term->description;

    ob_start();
    ?>

    <div class="tn-author-profile">
        <?php if ($image_url): ?>
            <div class="tn-author-image">
                <img src="<?php echo esc_url($image_url); ?>"
                     alt="<?php echo esc_attr($term->name); ?>"
                     loading="lazy"
                     decoding="async">
            </div>
        <?php endif; ?>

        <?php if ($content): ?>
            <div class="tn-author-bio">
                <?php echo wp_kses_post(wpautop($content)); ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Author tabs.
 */
function tn_render_author_tabs($available, $current_type) {
    $labels = [
        'thanhca'  => 'Thánh ca',
        'dapca'    => 'Đáp ca',
    ];

    if (count($available) <= 1) {
        return '';
    }

    ob_start();
    ?>

    <div class="tn-author-tabs">
        <?php foreach ($available as $type => $count): ?>
            <button type="button"
                    class="tn-author-tab <?php echo $type === $current_type ? 'is-active' : ''; ?>"
                    data-type="<?php echo esc_attr($type); ?>"
                    data-count="<?php echo esc_attr($count); ?>">
                <?php echo esc_html($labels[$type] ?? $type); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Author count line.
 */
function tn_render_author_count($term, $post_type, $count) {
    $labels = [
        'thanhca'  => 'Thánh ca',
        'dapca'    => 'Đáp ca',
    ];

    ob_start();
    ?>

    <div class="tn-author-count">
        Tác giả
        <span class="tn-author-count-name"><?php echo esc_html($term->name); ?></span>
        có
        <strong class="tn-author-count-number"><?php echo esc_html(number_format_i18n($count)); ?></strong>
        bài
        <span class="tn-author-count-type"><?php echo esc_html($labels[$post_type] ?? $post_type); ?></span>
        trong thư viện
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Author table.
 */
function tn_render_author_table($term, $post_type) {
    ob_start();
    ?>

    <div class="tn-author-table">
        <div class="tn-table-wrap"
             data-type="<?php echo esc_attr($post_type); ?>"
             data-author="<?php echo esc_attr($term->term_id); ?>"
             data-context="author">

            <?php echo tn_render_table_filters($post_type, 'author'); ?>

            <div class="tn-table-content">
                <?php
                echo tn_render_table_content($post_type, 1, [
                    'tacgia'  => $term->term_id,
                    'context' => 'author',
                ]);
                ?>
            </div>
        </div>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Shortcode: [tn_author_grid]
 * Dùng cho trang /tac-gia/
 */
add_shortcode('tn_author_grid', 'tn_render_author_grid');

function tn_author_first_letter($name) {
    $name = tn_normalize_text($name);
    $first = mb_substr($name, 0, 1, 'UTF-8');

    return strtoupper($first);
}

function tn_render_author_grid() {
    $terms = get_terms([
        'taxonomy'   => 'tacgia',
        'hide_empty' => true,
        'number'     => 2000,
    ]);

    if (empty($terms) || is_wp_error($terms)) {
        return '<p>Không có tác giả.</p>';
    }

    tn_sort_terms_vi($terms);

    $groups = [];

    foreach ($terms as $term) {
        $letter = tn_author_first_letter($term->name);
        $groups[$letter][] = $term;
    }

    ksort($groups);

    ob_start();
    ?>

    <div class="tn-author-grid-wrap">
        <div class="tn-author-search">
            <input type="text"
                   class="tn-author-search-input"
                   placeholder="Tìm tác giả..."
                   autocomplete="off">

            <button type="button"
                    class="tn-author-search-clear"
                    aria-label="Xóa tìm kiếm"
                    hidden>×</button>
        </div>

        <div class="tn-author-search-result"></div>

        <div class="tn-author-groups">
            <?php foreach ($groups as $letter => $items): ?>
                <section class="tn-author-group">
                    <h3 class="tn-author-letter"><?php echo esc_html($letter); ?></h3>

                    <div class="tn-author-row">
                        <?php foreach ($items as $term): ?>
                            <a class="tn-author-card"
                               href="<?php echo esc_url(get_term_link($term)); ?>"
                               data-name="<?php echo esc_attr(tn_normalize_text($term->name)); ?>">
                                <?php echo esc_html($term->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
}