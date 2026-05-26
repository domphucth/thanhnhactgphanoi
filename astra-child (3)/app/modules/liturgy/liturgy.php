<?php
if (!defined('ABSPATH')) exit;

add_shortcode('tn_liturgy', 'tn_liturgy_shortcode');

function tn_liturgy_shortcode($atts) {
    $atts = shortcode_atts([
        'cpt'     => 'dapca',
        'mua'     => '',
        'ngay_le' => '',
    ], $atts);

    $cpt = sanitize_key($atts['cpt']);
    $mua = sanitize_title($atts['mua']);
    $ngay_le = sanitize_text_field($atts['ngay_le']);

    if (!$ngay_le) return '';

    $cache_key = tn_cache_key('liturgy', [
        'cpt'     => $cpt,
        'mua'     => $mua,
        'ngay_le' => $ngay_le,
    ]);

    $cached = tn_cache_get($cache_key);
    if ($cached !== false) return $cached;

    $le_slugs = array_filter(array_map('trim', explode(',', $ngay_le)));

    $years = [
        'nam-a' => 'NĂM A',
        'nam-b' => 'NĂM B',
        'nam-c' => 'NĂM C',
    ];

    ob_start();

    echo '<div class="tg-liturgy-container tn-liturgy-container ' . esc_attr($mua) . '">';

    foreach ($le_slugs as $le_slug) {
        $term_le = get_term_by('slug', $le_slug, 'ngay_le');

        if (!$term_le) continue;

        $tax_query = [
            [
                'taxonomy' => 'ngay_le',
                'field'    => 'slug',
                'terms'    => $le_slug,
            ],
        ];

        if ($mua) {
            $tax_query[] = [
                'taxonomy' => 'mua_phung_vu',
                'field'    => 'slug',
                'terms'    => $mua,
            ];
        }

        $posts = get_posts([
            'post_type'      => $cpt,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        if (!$posts) continue;

        tn_liturgy_sort_posts($posts);

        $has_year_data = false;
        $posts_by_year = [
            'nam-a' => [],
            'nam-b' => [],
            'nam-c' => [],
        ];
        $posts_general = [];

        foreach ($posts as $post) {
            $matched = false;

            $mappings = function_exists('get_field')
                ? get_field('mapping_phung_vu_repeater', $post->ID)
                : null;

            if ($mappings) {
                foreach ($mappings as $row) {
                    $m_le_obj = $row['ngay_le_select'] ?? null;
                    $m_le_slug = '';

                    if (is_object($m_le_obj) && !empty($m_le_obj->slug)) {
                        $m_le_slug = $m_le_obj->slug;
                    } elseif (is_array($m_le_obj) && !empty($m_le_obj['slug'])) {
                        $m_le_slug = $m_le_obj['slug'];
                    } elseif (is_string($m_le_obj)) {
                        $m_le_slug = $m_le_obj;
                    }

                    if ($m_le_slug !== $le_slug) continue;

                    $m_years = $row['nam_phung_vu_select'] ?? '';

                    if ($m_years && $m_years !== 'chung') {
                        foreach ((array) $m_years as $year_item) {
                            $year_slug = '';

                            if (is_object($year_item) && !empty($year_item->slug)) {
                                $year_slug = $year_item->slug;
                            } elseif (is_array($year_item) && !empty($year_item['slug'])) {
                                $year_slug = $year_item['slug'];
                            } else {
                                $year_slug = (string) $year_item;
                            }
                            if (isset($posts_by_year[$year_slug])) {
                                $posts_by_year[$year_slug][$post->ID] = $post;
                                $has_year_data = true;
                            }
                        }
                    } else {
                        $posts_general[$post->ID] = $post;
                    }

                    $matched = true;
                }
            }

            if (!$matched) {
                $post_years = get_the_terms($post->ID, 'nam_phung_vu');

                if ($post_years && !is_wp_error($post_years)) {
                    foreach ($post_years as $yr) {
                        if (isset($posts_by_year[$yr->slug])) {
                            $posts_by_year[$yr->slug][$post->ID] = $post;
                            $has_year_data = true;
                        }
                    }
                } else {
                    $posts_general[$post->ID] = $post;
                }
            }
        }

        foreach ($posts_by_year as $year => $arr) {
            $posts_by_year[$year] = array_values($arr);
            tn_liturgy_sort_posts($posts_by_year[$year]);
        }

        $posts_general = array_values($posts_general);
        tn_liturgy_sort_posts($posts_general);

        echo '<div class="tg-feast-box tn-feast-box">';
        echo '<div class="tg-feast-title tn-feast-title">' . esc_html($term_le->name) . '</div>';

        if ($has_year_data) {
            echo '<div class="tg-year-grid tn-year-grid">';

            foreach ($years as $year_slug => $year_name) {
                echo '<div class="tg-year-col tn-year-col">';
                echo '<div class="tg-year-header tn-year-header">' . esc_html($year_name) . '</div>';
                echo '<ul class="tg-song-list tn-liturgy-song-list">';

                if (!empty($posts_by_year[$year_slug])) {
                    foreach ($posts_by_year[$year_slug] as $song) {
                        echo tn_liturgy_song_li($song);
                    }
                }

                if (!empty($posts_general)) {
                    foreach ($posts_general as $song) {
                        echo tn_liturgy_song_li($song);
                    }
                }

                if (empty($posts_by_year[$year_slug]) && empty($posts_general)) {
                    echo '<li class="tg-empty tn-empty">---</li>';
                }

                echo '</ul>';
                echo '</div>';
            }

            echo '</div>';
        } else {
            echo '<div class="tg-general-list tn-general-list">';
            echo '<ul class="tg-song-list tn-liturgy-song-list">';

            foreach ($posts_general as $song) {
                echo tn_liturgy_song_li($song);
            }

            echo '</ul>';
            echo '</div>';
        }

        echo '</div>';
    }

    echo '</div>';

    $html = ob_get_clean();

    tn_cache_set($cache_key, $html, DAY_IN_SECONDS);

    return $html;
}

function tn_liturgy_song_li($post) {
    $display = tn_liturgy_clean_display_title($post->post_title);

    $author = tn_get_terms_text($post->ID, 'tacgia', '');

    ob_start();
    ?>

    <li>
        <a href="<?php echo esc_url(get_permalink($post->ID)); ?>">
            <span class="tg-pdf-icon tn-pdf-icon">
                <i class="fas fa-file-pdf"></i>
            </span>

            <?php echo esc_html($display . ($author ? ' - ' . $author : '')); ?>
        </a>
    </li>

    <?php
    return ob_get_clean();
}

function tn_liturgy_sort_posts(&$posts) {
    if (empty($posts)) return;

    usort($posts, function($a, $b) {
        $title_a = tn_liturgy_clean_display_title($a->post_title);
        $title_b = tn_liturgy_clean_display_title($b->post_title);

        $num_a = tn_liturgy_extract_number($title_a);
        $num_b = tn_liturgy_extract_number($title_b);

        if ($num_a !== $num_b) {
            return $num_a <=> $num_b;
        }

        $sort_title_a = tn_build_sort_title($title_a);
        $sort_title_b = tn_build_sort_title($title_b);

        if ($sort_title_a !== $sort_title_b) {
            return strcmp($sort_title_a, $sort_title_b);
        }

        /**
         * Nếu title sau khi cắt giống nhau:
         * sort tiếp theo tên tác giả.
         */
        $author_a = tn_liturgy_first_author_name($a->ID);
        $author_b = tn_liturgy_first_author_name($b->ID);

        $sort_author_a = tn_build_sort_title($author_a);
        $sort_author_b = tn_build_sort_title($author_b);

        if ($sort_author_a !== $sort_author_b) {
            return strcmp($sort_author_a, $sort_author_b);
        }

        return (int) $a->ID <=> (int) $b->ID;
    });
}

function tn_liturgy_clean_display_title($title) {
    $title = str_replace(['–', '—'], '-', (string) $title);

    if (strpos($title, '-') !== false) {
        $title = trim(explode('-', $title)[0]);
    }

    return trim($title);
}

function tn_liturgy_extract_number($title) {
    if (preg_match('/\d+/', (string) $title, $m)) {
        return intval($m[0]);
    }

    return 0;
}

function tn_liturgy_first_author_name($post_id) {
    $terms = get_the_terms($post_id, 'tacgia');

    if (empty($terms) || is_wp_error($terms)) {
        return '';
    }

    $terms = array_values($terms);

    return $terms[0]->name ?? '';
}