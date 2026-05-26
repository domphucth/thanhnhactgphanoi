<?php
if (!defined('ABSPATH')) exit;

/**
 * Allowed post types for TN table.
 */
function tn_table_allowed_post_types() {
    return ['thanhca', 'dapca', 'alleluia', 'goiytc', 'tailieu'];
}

/**
 * Taxonomies by post type.
 */
function tn_table_taxonomies_by_type($post_type, $context = 'default') {
    $map = [
        'thanhca' => ['tacgia', 'danhmuc_thanhca'],
        'dapca'   => ['tacgia', 'ngay_le', 'mua_phung_vu', 'nam_phung_vu'],
        'alleluia'=> ['tacgia', 'ngay_le', 'mua_phung_vu', 'nam_phung_vu'],
        'goiytc'  => ['danhmuc_goiytc'],
        'tailieu' => ['tacgia', 'danhmuc_tailieu'],
    ];

    $taxonomies = $map[$post_type] ?? [];

    if ($context === 'author') {
        $taxonomies = array_values(array_diff($taxonomies, ['tacgia']));
    }

    return $taxonomies;
}

/**
 * Human label for taxonomy.
 */
function tn_table_tax_label($taxonomy) {
    $labels = [
        'tacgia'           => 'Tác giả',
        'danhmuc_thanhca'  => 'Danh mục',
        'danhmuc_goiytc'   => 'Danh mục',
        'danhmuc_tailieu'  => 'Danh mục',
        'ngay_le'          => 'Ngày lễ',
        'mua_phung_vu'     => 'Mùa phụng vụ',
        'nam_phung_vu'     => 'Năm phụng vụ',
    ];

    return $labels[$taxonomy] ?? $taxonomy;
}

/**
 * Get terms for filter select.
 */
function tn_table_get_terms_for_filter($taxonomy, $post_type) {
    $key = tn_cache_key('terms_' . $taxonomy . '_' . $post_type);

    $cached = tn_cache_get($key);
    if ($cached !== false) {
        return $cached;
    }

    $post_ids = get_posts([
        'post_type'      => $post_type,
        'post_status'    => 'publish',
        'fields'         => 'ids',
        'numberposts'    => -1,
        'no_found_rows'  => true,
    ]);

    if (empty($post_ids)) {
        return [];
    }

    $terms = get_terms([
        'taxonomy'   => $taxonomy,
        'object_ids' => $post_ids,
        'hide_empty' => true,
    ]);

    if (empty($terms) || is_wp_error($terms)) {
        return [];
    }

    tn_sort_terms_vi($terms);

    tn_cache_set($key, $terms, 12 * HOUR_IN_SECONDS);

    return $terms;
}

/**
 * Render filter form.
 */
function tn_render_table_filters($post_type) {
    $context = func_num_args() > 1 ? func_get_arg(1) : 'default';
    $taxonomies = tn_table_taxonomies_by_type($post_type, $context);

    ob_start();
    ?>

    <form class="tn-table-filter" method="get">
        <div class="tn-search-box">
            <input
                type="text"
                name="tn_search"
                class="tn-search-input"
                placeholder="Tìm bài..."
                value="<?php echo esc_attr($_GET['tn_search'] ?? ''); ?>"
                autocomplete="off"
            >

            <button
                type="button"
                class="tn-search-clear"
                aria-label="Xóa tìm kiếm"
                <?php echo empty($_GET['tn_search']) ? 'hidden' : ''; ?>
            >
                ×
            </button>
        </div>

        <?php foreach ($taxonomies as $taxonomy): ?>
            <?php
            $terms = tn_table_get_terms_for_filter($taxonomy, $post_type);
            if (empty($terms)) continue;

            $current = isset($_GET[$taxonomy]) ? sanitize_text_field($_GET[$taxonomy]) : '';
            ?>

            <select name="<?php echo esc_attr($taxonomy); ?>" class="tn-filter-select">
                <option value="">-- <?php echo esc_html(tn_table_tax_label($taxonomy)); ?> --</option>

                <?php foreach ($terms as $term): ?>
                    <option
                        value="<?php echo esc_attr($term->term_id); ?>"
                        <?php selected((string) $current, (string) $term->term_id); ?>
                    >
                        <?php echo esc_html($term->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
    </form>

    <?php
    return ob_get_clean();
}

/**
 * Clean lyric/excerpt text.
 */
function tn_clean_excerpt($text) {
    if (!$text) {
        return 'Đang cập nhật';
    }

    $text = wp_strip_all_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/[\r\n\t]+/', ' ', $text);
    $text = trim(preg_replace('/\s+/', ' ', $text));

    $patterns = [
        '/^(đk|pk)\s*[\.\:\-\)]*\s*/iu',
        '/^(câu\s*\d+)\s*[\.\:\-\)]*\s*/iu',
        '/^\d+\s*[\.\:\-\)]\s*/u',
    ];

    for ($i = 0; $i < 5; $i++) {
        $before = $text;

        foreach ($patterns as $pattern) {
            $text = preg_replace($pattern, '', $text);
        }

        $text = trim($text);

        if ($before === $text) {
            break;
        }
    }

    if (mb_strlen($text, 'UTF-8') > 120) {
        return mb_substr($text, 0, 120, 'UTF-8') . '...';
    }

    return $text;
}

/**
 * Get taxonomy terms as text.
 */
function tn_get_terms_text($post_id, $taxonomy, $fallback = 'Đang cập nhật') {
    $terms = get_the_terms($post_id, $taxonomy);

    if (empty($terms) || is_wp_error($terms)) {
        return $fallback;
    }

    return implode(', ', wp_list_pluck($terms, 'name'));
}

/**
 * Get table headers by post type.
 */
function tn_table_headers($post_type) {
    if ($post_type === 'thanhca') {
        return [
            'title' => 'Tên bài',
            'col2'  => 'Tác giả',
            'col3'  => 'Lời câu đầu',
        ];
    }

    if (in_array($post_type, ['dapca', 'alleluia'], true)) {
        return [
            'title' => 'Tên bài',
            'col2'  => 'Tác giả',
            'col3'  => 'Dùng cho ngày lễ',
        ];
    }

    if ($post_type === 'goiytc') {
        return [
            'title' => 'Tên bộ lễ',
            'col2'  => 'Danh mục',
            'col3'  => 'Thông tin',
        ];
    }

    if ($post_type === 'tailieu') {
        return [
            'title' => 'Tên tài liệu',
            'col2'  => 'Tác giả',
            'col3'  => 'Danh mục',
        ];
    }

    return [
        'title' => 'Tên bài',
        'col2'  => 'Tác giả',
        'col3'  => 'Thông tin',
    ];
}

/**
 * Get table row data.
 */
function tn_get_table_row_data($post_id, $post_type) {
    $title = get_the_title($post_id);
    $link  = get_permalink($post_id);

    if ($post_type === 'thanhca') {
        return [
            'title' => $title,
            'link'  => $link,
            'col2'  => tn_get_terms_text($post_id, 'tacgia'),
            'col3'  => tn_clean_excerpt(get_post_meta($post_id, 'loi_bai_hat', true)),
        ];
    }

    if (in_array($post_type, ['dapca', 'alleluia'], true)) {
        return [
            'title' => $title,
            'link'  => $link,
            'col2'  => tn_get_terms_text($post_id, 'tacgia'),
            'col3'  => tn_get_terms_text($post_id, 'ngay_le'),
        ];
    }

    if ($post_type === 'goiytc') {
        return [
            'title' => $title,
            'link'  => $link,
            'col2'  => tn_get_terms_text($post_id, 'danhmuc_goiytc', ''),
            'col3'  => '',
        ];
    }

    if ($post_type === 'tailieu') {
        return [
            'title' => $title,
            'link'  => $link,
            'col2'  => tn_get_terms_text($post_id, 'tacgia'),
            'col3'  => tn_get_terms_text($post_id, 'danhmuc_tailieu', ''),
        ];
    }

    return [
        'title' => $title,
        'link'  => $link,
        'col2'  => tn_get_terms_text($post_id, 'tacgia'),
        'col3'  => '',
    ];
}

/**
 * Render table rows.
 */
function tn_render_table_rows($query, $post_type = 'thanhca') {
    ob_start();

    if ($query->have_posts()) {

        while ($query->have_posts()) {
            $query->the_post();

            $post_id = get_the_ID();
            $row = tn_get_table_row_data($post_id, $post_type);
            ?>

            <tr>
                <td class="tn-col-title">
                    <a href="<?php echo esc_url($row['link']); ?>">
                        <?php echo esc_html($row['title']); ?>
                    </a>
                </td>

                <td class="tn-col-2">
                    <?php echo esc_html($row['col2']); ?>
                </td>

                <td class="tn-col-3">
                    <?php echo esc_html($row['col3']); ?>
                </td>
            </tr>

            <?php
        }

    } else {
        echo '<tr><td colspan="3">Không có dữ liệu.</td></tr>';
    }

    wp_reset_postdata();

    return ob_get_clean();
}

/**
 * Build query args from current request.
 */
function tn_build_table_query_args($post_type = 'thanhca', $paged = 1) {
    $post_type = sanitize_key($post_type);

    if (!in_array($post_type, tn_table_allowed_post_types(), true)) {
        $post_type = 'thanhca';
    }

    $args = [
        'post_type'      => $post_type,
        'posts_per_page' => 50,
        'paged'          => max(1, (int) $paged),
        'meta_key'       => '_tn_sort_title',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
    ];

    $search = isset($_GET['tn_search']) ? sanitize_text_field($_GET['tn_search']) : '';

    if ($search !== '') {
        $args['s'] = $search;
    }

    $tax_query = [];

    foreach (tn_table_taxonomies_by_type($post_type) as $taxonomy) {
        if (empty($_GET[$taxonomy])) continue;

        $tax_query[] = [
            'taxonomy' => sanitize_key($taxonomy),
            'field'    => 'term_id',
            'terms'    => [(int) $_GET[$taxonomy]],
        ];
    }

    if (!empty($tax_query)) {
        $args['tax_query'] = array_merge(['relation' => 'AND'], $tax_query);
    }

    return $args;
}

/**
 * Render full table.
 */
function tn_render_table($post_type = 'thanhca', $paged = 1) {
    $post_type = sanitize_key($post_type);

    if (!in_array($post_type, tn_table_allowed_post_types(), true)) {
        $post_type = 'thanhca';
    }

    $paged = isset($_GET['tn_paged']) ? max(1, intval($_GET['tn_paged'])) : max(1, intval($paged));

    ob_start();
    ?>

    <div class="tn-table-wrap" data-type="<?php echo esc_attr($post_type); ?>">
        <?php echo tn_render_table_filters($post_type); ?>

        <div class="tn-table-content">
            <?php echo tn_render_table_content($post_type, $paged); ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
}


/**
 * Render only table content for AJAX.
 */
function tn_render_table_content($post_type = 'thanhca', $paged = 1, $params = []) {
    $post_type = sanitize_key($post_type);

    if (!in_array($post_type, tn_table_allowed_post_types(), true)) {
        $post_type = 'thanhca';
    }

    $args = tn_build_table_query_args_from_params($post_type, $paged, $params);

    $query = tn_query_posts_cached($args, 30 * MINUTE_IN_SECONDS);

    $headers = tn_table_headers($post_type);
    
    $context = sanitize_key($params['context'] ?? '');
    
    if ($context === 'goiytc_grid' && $post_type === 'goiytc') {
        ob_start();

        echo tn_render_goiytc_grid($query, $params['tn_search'] ?? '');
        echo tn_render_pagination($query->max_num_pages, $paged);

        return ob_get_clean();
    }

    if ($context === 'tailieu_archive' && $post_type === 'tailieu') {
        ob_start();

        echo tn_render_tailieu_grid($query);
        echo tn_render_pagination($query->max_num_pages, $paged);

        return ob_get_clean();
    }
    
    $context = sanitize_key($params['context'] ?? '');

    if ($context === 'author' && $post_type === 'dapca') {
        ob_start();

        echo tn_render_dapca_author_grid($query);
        echo tn_render_pagination($query->max_num_pages, $paged);

        return ob_get_clean();
    }

    ob_start();
    ?>

    <table class="tn-table">
        <thead>
            <tr>
                <th class="tn-col-title"><?php echo esc_html($headers['title']); ?></th>
                <th class="tn-col-2"><?php echo esc_html($headers['col2']); ?></th>
                <th class="tn-col-3"><?php echo esc_html($headers['col3']); ?></th>
            </tr>
        </thead>

        <tbody>
            <?php echo tn_render_table_rows($query, $post_type); ?>
        </tbody>
    </table>

    <?php echo tn_render_pagination($query->max_num_pages, $paged); ?>

    <?php
    return ob_get_clean();
}

/**
 * Build query args from AJAX/GET params.
 */
function tn_build_table_query_args_from_params($post_type = 'thanhca', $paged = 1, $params = []) {
    $post_type = sanitize_key($post_type);

    if (!in_array($post_type, tn_table_allowed_post_types(), true)) {
        $post_type = 'thanhca';
    }

    $context  = sanitize_key($params['context'] ?? ($_GET['context'] ?? ''));
    $taxonomy = sanitize_key($params['taxonomy'] ?? ($_GET['taxonomy'] ?? ''));
    $term     = intval($params['term'] ?? ($_GET['term'] ?? 0));

    $args = [
        'post_type'              => $post_type,
        'posts_per_page'         => ($post_type === 'tailieu') ? 25 : 50,
        'paged'                  => max(1, (int) $paged),
        'post_status'            => 'publish',
        'meta_key'               => '_tn_sort_title',
        'orderby'                => 'meta_value',
        'order'                  => 'ASC',
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
        'lazy_load_term_meta'    => true,
        'tn_ajax'                => true,
    ];

    $search = sanitize_text_field($params['tn_search'] ?? ($_GET['tn_search'] ?? ''));

    if ($search !== '') {
        $args['s'] = $search;
    }

    $tax_query = [];

    if ($taxonomy && $term > 0) {
        $tax_query[] = [
            'taxonomy'         => $taxonomy,
            'field'            => 'term_id',
            'terms'            => [$term],
            'include_children' => true,
        ];
    }

    foreach (tn_table_taxonomies_by_type($post_type, $context) as $filter_taxonomy) {
        $filter_taxonomy = sanitize_key($filter_taxonomy);
        $value = $params[$filter_taxonomy] ?? ($_GET[$filter_taxonomy] ?? '');

        /**
         * FIX QUAN TRỌNG:
         * AJAX gửi select rỗng thành 0.
         * Nếu không skip 0, query sẽ thêm term_id = 0 → Không có dữ liệu.
         */
        if (empty($value) || intval($value) <= 0) {
            continue;
        }

        $tax_query[] = [
            'taxonomy'         => $filter_taxonomy,
            'field'            => 'term_id',
            'terms'            => [intval($value)],
            'include_children' => false,
        ];
    }

    if (!empty($params['tacgia']) && intval($params['tacgia']) > 0) {
        $tax_query[] = [
            'taxonomy'         => 'tacgia',
            'field'            => 'term_id',
            'terms'            => [intval($params['tacgia'])],
            'include_children' => false,
        ];
    }

    if (!empty($tax_query)) {
        $args['tax_query'] = array_merge(['relation' => 'AND'], $tax_query);
    }

    return $args;
}

/**
 * Pagination.
 */
function tn_render_pagination($total_pages, $current_page = 1) {
    $total_pages  = (int) $total_pages;
    $current_page = max(1, (int) $current_page);

    if ($total_pages <= 1) return '';

    ob_start();

    echo '<nav class="tn-pagination" aria-label="Phân trang">';

    if ($current_page > 1) {
        echo '<a href="#" class="tn-page-link tn-page-prev" data-page="' . esc_attr($current_page - 1) . '">←</a>';
    }

    $range = 2;
    $start = max(1, $current_page - $range);
    $end   = min($total_pages, $current_page + $range);

    for ($i = $start; $i <= $end; $i++) {
        if ($i === $current_page) {
            echo '<span class="tn-page-link is-active" data-page="' . esc_attr($i) . '">' . esc_html($i) . '</span>';
        } else {
            echo '<a href="#" class="tn-page-link" data-page="' . esc_attr($i) . '">' . esc_html($i) . '</a>';
        }
    }

    if ($current_page < $total_pages) {
        echo '<a href="#" class="tn-page-link tn-page-next" data-page="' . esc_attr($current_page + 1) . '">→</a>';
    }

    echo '</nav>';

    return ob_get_clean();
}

function tn_render_dapca_author_grid($query) {
    ob_start();

    if (!$query->have_posts()) {
        return '<p>Không có dữ liệu.</p>';
    }

    echo '<div class="tn-dapca-grid">';

    while ($query->have_posts()) {
        $query->the_post();

        $post_id = get_the_ID();
        $title   = get_the_title($post_id);
        $link    = get_permalink($post_id);
        $ngayle  = tn_get_terms_text($post_id, 'ngay_le', '');
        ?>

        <article class="tn-dapca-card">
            <a href="<?php echo esc_url($link); ?>" class="tn-dapca-title">
                <?php echo esc_html($title); ?>
            </a>

            <?php if ($ngayle): ?>
                <div class="tn-dapca-meta">
                    <span class="tn-pdf-icon">
                        <i class="fas fa-file-pdf"></i>
                    </span>

                    <span><?php echo esc_html($ngayle); ?></span>
                </div>
            <?php endif; ?>
        </article>

        <?php
    }

    echo '</div>';

    wp_reset_postdata();

    return ob_get_clean();
}


function tn_render_tailieu_grid($query) {
    ob_start();

    if (!$query->have_posts()) {
        return '<p>Không có tài liệu.</p>';
    }

    echo '<div class="tn-tailieu-grid">';

    while ($query->have_posts()) {
        $query->the_post();

        $post_id = get_the_ID();
        $thumb = get_the_post_thumbnail_url($post_id, 'medium');

        if (!$thumb) {
            $thumb = home_url('/wp-content/uploads/2026/04/Tai-Lieu-TN.webp');
        }

        $author = tn_get_terms_text($post_id, 'tacgia', '');
        ?>
        <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="tn-tailieu-card">
            <div class="tn-tailieu-thumb">
                <img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr(get_the_title($post_id)); ?>" loading="lazy">

                <?php if ($author): ?>
                    <div class="tn-tailieu-author"><?php echo esc_html($author); ?></div>
                <?php endif; ?>
            </div>

            <div class="tn-tailieu-name">
                <?php echo esc_html(get_the_title($post_id)); ?>
            </div>
        </a>
        <?php
    }

    echo '</div>';

    wp_reset_postdata();

    return ob_get_clean();
}

function tn_render_goiytc_grid($query, $search = '') {
    ob_start();

    echo '<div class="tg-goiytc-grid tn-goiytc-grid">';

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();

            $title = get_the_title();
            $link  = get_permalink();
            $color_class = tn_get_goiytc_color_class($title);
            ?>

            <div class="tg-goiytc-item tn-goiytc-item <?php echo esc_attr($color_class); ?>">
                <a href="<?php echo esc_url($link); ?>" class="tg-goiytc-link tn-goiytc-link">
                    <span class="tg-icon-music tn-icon-music" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
                            <path d="M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6z"/>
                        </svg>
                    </span>

                    <span class="tg-title tn-title">
                        <?php echo esc_html($title); ?>
                    </span>
                </a>
            </div>

            <?php
        }
    } else {
        echo '<p>Không có dữ liệu.</p>';
    }

    echo '</div>';

    wp_reset_postdata();

    return ob_get_clean();
}