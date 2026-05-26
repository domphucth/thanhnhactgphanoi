<?php
if (!defined('ABSPATH')) exit;

/**
 * [tn_recent type="thanhca" limit="10"]
 */
add_shortcode('tn_recent', 'tn_recent_shortcode');

function tn_recent_shortcode($atts) {
    $atts = shortcode_atts([
        'type'  => 'thanhca',
        'limit' => 10,
    ], $atts);

    $post_type = sanitize_key($atts['type']);
    $limit     = max(1, intval($atts['limit']));

    if (!post_type_exists($post_type)) return '';

    $q = new WP_Query([
        'post_type'              => $post_type,
        'posts_per_page'         => $limit,
        'post_status'            => 'publish',
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
    ]);

    if (!$q->have_posts()) return '<p>Không có dữ liệu.</p>';

    ob_start();
    ?>

    <div class="tn-recent-wrap">
        <table class="tn-recent-table">
            <thead>
                <tr>
                    <th>Tên bài</th>
                    <th>Tác giả</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($q->have_posts()): $q->the_post(); ?>
                    <tr>
                        <td class="tn-recent-title">
                            <a href="<?php the_permalink(); ?>">
                                <?php the_title(); ?>
                            </a>
                        </td>

                        <td class="tn-recent-author">
                            <?php echo tn_shortcode_author_links(get_the_ID()); ?>
                        </td>
                    </tr>
                <?php endwhile; wp_reset_postdata(); ?>
            </tbody>
        </table>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * [tn_related limit="8"]
 */
add_shortcode('tn_related', 'tn_related_shortcode');

function tn_related_shortcode($atts) {
    if (!is_singular()) return '';

    $atts = shortcode_atts([
        'limit' => 8,
    ], $atts);

    $post_id   = get_the_ID();
    $post_type = get_post_type($post_id);
    $limit     = max(1, intval($atts['limit']));

    $tax_query = [];

    foreach (['tacgia', 'danhmuc_thanhca', 'ngay_le', 'mua_phung_vu', 'nam_phung_vu', 'danhmuc_goiytc', 'danhmuc_tailieu'] as $tax) {
        if (!taxonomy_exists($tax)) continue;

        $terms = wp_get_post_terms($post_id, $tax, ['fields' => 'ids']);

        if (!empty($terms) && !is_wp_error($terms)) {
            $tax_query[] = [
                'taxonomy' => $tax,
                'field'    => 'term_id',
                'terms'    => $terms,
            ];
            break;
        }
    }

    if (empty($tax_query)) return '';

    $q = new WP_Query([
        'post_type'           => $post_type,
        'posts_per_page'      => $limit,
        'post_status'         => 'publish',
        'post__not_in'        => [$post_id],
        'tax_query'           => $tax_query,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);

    if (!$q->have_posts()) return '';

    ob_start();
    ?>

    <div class="tn-related-wrap">
        <div class="tn-related-grid">
            <?php while ($q->have_posts()): $q->the_post(); ?>
                <a href="<?php the_permalink(); ?>" class="tn-related-item">
                    <?php the_title(); ?>
                </a>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * [tn_term_description]
 */
add_shortcode('tn_term_description', 'tn_term_description_shortcode');

function tn_term_description_shortcode() {
    if (!is_tax() && !is_category() && !is_tag()) return '';

    $term = get_queried_object();

    if (!$term || is_wp_error($term)) return '';

    $cache_key = tn_cache_key('term_description', [
        'term_id' => $term->term_id,
    ]);

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) return $cached;

    $image = '';
    $content = '';

    if (function_exists('get_field')) {
        $term_key = $term->taxonomy . '_' . $term->term_id;

        $image   = get_field('anh_tac_gia', $term_key);
        $content = get_field('thong_tin_tac_gia', $term_key);

        if (!$image) {
            $image = get_field('anh_tac_gia', $term);
        }

        if (!$content) {
            $content = get_field('thong_tin_tac_gia', $term);
        }
    }

    if (!$content) {
        $content = term_description($term);
    }

    if (!$image && !$content) return '';

    $image_url = '';

    if (is_array($image) && !empty($image['url'])) {
        $image_url = $image['url'];
    } elseif (is_string($image)) {
        $image_url = $image;
    }

    ob_start();
    ?>

    <div class="term-description-container tn-term-description-container">
        <?php if ($image_url): ?>
            <div class="term-description-image tn-term-description-image">
                <img src="<?php echo esc_url($image_url); ?>"
                     alt="<?php echo esc_attr($term->name); ?>"
                     loading="lazy"
                     decoding="async">
            </div>
        <?php endif; ?>

        <?php if ($content): ?>
            <div class="term-description-content tn-term-description-content">
                <?php echo wp_kses_post(wpautop($content)); ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    $html = ob_get_clean();

    tn_cache_set($cache_key, $html, 12 * HOUR_IN_SECONDS);

    return $html;
}

/**
 * [tn_author_name]
 */
add_shortcode('tn_author_name', 'tn_author_name_shortcode');

function tn_author_name_shortcode() {
    if (!is_singular()) return '';

    return esc_html(tn_get_terms_text(get_the_ID(), 'tacgia', ''));
}

/**
 * [tn_ngayle_list]
 */
add_shortcode('tn_ngayle_list', 'tn_ngayle_list_shortcode');

function tn_ngayle_list_shortcode() {
    if (!is_singular()) return '';

    $terms = wp_get_post_terms(get_the_ID(), 'ngay_le');

    if (empty($terms) || is_wp_error($terms)) return '';

    ob_start();

    echo '<div class="ngayle-list tn-ngayle-list">';

    foreach ($terms as $term) {
        echo '<span class="ngayle-item tn-ngayle-item">';
        echo esc_html($term->name);
        echo '</span>';
    }

    echo '</div>';

    return ob_get_clean();
}

/**
 * [tn_post_meta field="field_name"]
 */
add_shortcode('tn_post_meta', 'tn_post_meta_shortcode');

function tn_post_meta_shortcode($atts) {
    if (!is_singular()) return '';

    $atts = shortcode_atts([
        'field' => '',
    ], $atts);

    $field = sanitize_key($atts['field']);

    if (!$field) return '';

    if (function_exists('get_field')) {
        $value = get_field($field);
    } else {
        $value = get_post_meta(get_the_ID(), $field, true);
    }

    if (is_array($value)) {
        $value = implode(', ', array_filter($value));
    }

    return esc_html((string) $value);
}

/**
 * [tn_random type="thanhca" limit="8"]
 */
add_shortcode('tn_random', 'tn_random_shortcode');

function tn_random_shortcode($atts) {
    $atts = shortcode_atts([
        'type'  => 'thanhca',
        'limit' => 8,
    ], $atts);

    $post_type = sanitize_key($atts['type']);
    $limit     = max(1, intval($atts['limit']));

    if (!post_type_exists($post_type)) return '';

    $q = new WP_Query([
        'post_type'           => $post_type,
        'posts_per_page'      => $limit,
        'post_status'         => 'publish',
        'orderby'             => 'rand',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);

    if (!$q->have_posts()) return '';

    ob_start();
    ?>

    <div class="tn-random-grid">
        <?php while ($q->have_posts()): $q->the_post(); ?>
            <a href="<?php the_permalink(); ?>" class="tn-random-item">
                <?php the_title(); ?>
            </a>
        <?php endwhile; wp_reset_postdata(); ?>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * [tn_goiytc_latest limit="16"]
 */
add_shortcode('tn_goiytc_latest', 'tn_goiytc_latest_shortcode');

function tn_goiytc_latest_shortcode($atts) {
    $atts = shortcode_atts([
        'limit' => 16,
    ], $atts);

    $limit = max(1, intval($atts['limit']));

    $q = new WP_Query([
        'post_type'           => 'goiytc',
        'posts_per_page'      => $limit,
        'post_status'         => 'publish',
        'orderby'             => 'date',
        'order'               => 'DESC',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);

    if (!$q->have_posts()) return '<p>Không có dữ liệu.</p>';

    ob_start();

    echo '<div class="tg-table-wrapper tn-table-wrap" data-type="goiytc">';
    echo '<div class="tg-goiytc-grid tn-goiytc-grid">';

    while ($q->have_posts()) {
        $q->the_post();

        $title = get_the_title();
        $class = function_exists('tn_get_goiytc_color_class')
            ? tn_get_goiytc_color_class($title)
            : 'tg-year-general';
        ?>

        <div class="tg-goiytc-item tn-goiytc-item <?php echo esc_attr($class); ?>">
            <a href="<?php the_permalink(); ?>" class="tg-goiytc-link tn-goiytc-link">
                <span class="tg-icon-music tn-icon-music">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
                        <path d="M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6z"/>
                    </svg>
                </span>

                <span class="tg-title tn-title">
                    <?php the_title(); ?>
                </span>
            </a>
        </div>

        <?php
    }

    wp_reset_postdata();

    echo '</div>';
    echo '</div>';

    return ob_get_clean();
}

/**
 * Helper: author links.
 */
function tn_shortcode_author_links($post_id) {
    $terms = get_the_terms($post_id, 'tacgia');

    if (empty($terms) || is_wp_error($terms)) {
        return '<span class="tn-no-author">Đang cập nhật</span>';
    }

    $links = [];

    foreach ($terms as $term) {
        $links[] = '<a href="' . esc_url(get_term_link($term)) . '">' . esc_html($term->name) . '</a>';
    }

    return implode(', ', $links);
}


/**
 * [tn_search_results]
 * Trang kết quả tìm kiếm riêng, thay thế search mặc định WP bằng Elementor.
 */
add_shortcode('tn_search_results', 'tn_search_results_shortcode');

function tn_search_results_shortcode($atts) {
    $atts = shortcode_atts([
        'limit' => 120,
    ], $atts);

    $search_query = '';

    if (!empty($_GET['search'])) {
        $search_query = sanitize_text_field($_GET['search']);
    } elseif (!empty($_GET['s'])) {
        $search_query = sanitize_text_field($_GET['s']);
    }

    if ($search_query === '') {
        return '<p class="tn-search-no-query">Vui lòng nhập từ khóa để tìm kiếm.</p>';
    }

    $limit = max(1, intval($atts['limit']));
    $keyword = tn_normalize_text($search_query);

    $cache_key = tn_cache_key('search_results', [
        'q'     => $keyword,
        'limit' => $limit,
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

    $results = [];

    foreach ($ids as $post_id) {
        $title = get_the_title($post_id);
        $title_norm = tn_normalize_text($title);

        $lyric = get_post_meta($post_id, 'loi_bai_hat', true);
        $lyric_text = wp_strip_all_tags((string) $lyric);
        $lyric_norm = tn_normalize_text($lyric_text);

        $author = tn_get_terms_text($post_id, 'tacgia', '');
        $author_norm = tn_normalize_text($author);

        $score = 0;

        if ($title_norm === $keyword) {
            $score += 300;
        } elseif (str_starts_with($title_norm, $keyword)) {
            $score += 200;
        } elseif (str_contains($title_norm, $keyword)) {
            $score += 100;
        }

        if ($author_norm && str_contains($author_norm, $keyword)) {
            $score += 60;
        }

        if ($lyric_norm && str_contains($lyric_norm, $keyword)) {
            $score += 20;
        }

        if ($score <= 0) {
            continue;
        }

        $post_type = get_post_type($post_id);
        $type_obj = get_post_type_object($post_type);

        $results[] = [
            'id'     => $post_id,
            'title'  => $title,
            'url'    => get_permalink($post_id),
            'author' => $author,
            'type'   => $type_obj ? $type_obj->labels->singular_name : $post_type,
            'score'  => $score,
        ];
    }

    if (empty($results)) {
        return '<p class="tn-search-no-results">Không tìm thấy kết quả phù hợp cho: "' . esc_html($search_query) . '"</p>';
    }

    usort($results, function($a, $b) {
        if ($a['score'] !== $b['score']) {
            return $b['score'] <=> $a['score'];
        }

        return strnatcasecmp($a['title'], $b['title']);
    });

    $results = array_slice($results, 0, $limit);

    ob_start();
    ?>

    <div class="tn-search-container tg-search-container">

        <h3 class="search-title-header tn-search-title-header">
            Kết quả tìm kiếm cho:
            <span class="tg-search-query-highlight tn-search-query-highlight">
                <?php echo esc_html($search_query); ?>
            </span>
        </h3>

        <p class="search-limit-note tn-search-limit-note">
            Hiển thị tối đa <?php echo esc_html(number_format_i18n($limit)); ?> kết quả phù hợp nhất
        </p>

        <div class="tg-list-wrapper tn-list-wrapper">
            <?php foreach ($results as $item): ?>
                <div class="tg-list-item tn-list-item">
                    <a href="<?php echo esc_url($item['url']); ?>" class="tg-item-link tn-item-link">

                        <span class="tg-item-title tn-item-title">
                            <?php echo esc_html($item['title']); ?>
                        </span>

                        <div class="tg-item-badges tn-item-badges">

                            <?php if (!empty($item['author'])): ?>
                                <span class="tg-item-author tn-item-author">
                                    <?php echo esc_html($item['author']); ?>
                                </span>
                            <?php endif; ?>

                            <span class="tg-item-meta tn-item-meta">
                                <?php echo esc_html($item['type']); ?>
                            </span>

                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <?php
    $html = ob_get_clean();

    tn_cache_set($cache_key, $html, HOUR_IN_SECONDS);

    return $html;
}