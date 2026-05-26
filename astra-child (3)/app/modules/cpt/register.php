<?php
if (!defined('ABSPATH')) exit;

/**
 * Register Custom Post Types.
 */
add_action('init', 'tn_register_post_types', 5);

function tn_register_post_types() {

    $post_types = [
        'thanhca' => [
            'name' => 'Thánh ca',
            'icon' => 'dashicons-format-audio',
        ],
        'dapca' => [
            'name' => 'Đáp ca',
            'icon' => 'dashicons-book-alt',
        ],
        'alleluia' => [
            'name' => 'Alleluia',
            'icon' => 'dashicons-info',
        ],
        'goiytc' => [
            'name' => 'Gợi ý Thánh ca',
            'icon' => 'dashicons-lightbulb',
        ],
        'trongken' => [
            'name' => 'Trống kèn',
            'icon' => 'dashicons-media-spreadsheet',
        ],
        'tailieu' => [
            'name' => 'Tài liệu',
            'icon' => 'dashicons-media-document',
        ],
    ];

    foreach ($post_types as $slug => $data) {

        register_post_type($slug, [
            'labels' => [
                'name' => $data['name'],
                'singular_name' => $data['name'],
                'menu_name' => $data['name'],
                'add_new' => 'Thêm mới',
                'add_new_item' => 'Thêm ' . $data['name'],
                'edit_item' => 'Sửa ' . $data['name'],
                'new_item' => $data['name'] . ' mới',
                'view_item' => 'Xem ' . $data['name'],
                'search_items' => 'Tìm ' . $data['name'],
                'not_found' => 'Không có dữ liệu',
                'not_found_in_trash' => 'Không có trong thùng rác',
            ],
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_rest' => true,
            'has_archive' => true,
            'rewrite' => [
                'slug' => $slug,
                'with_front' => false,
            ],
            'menu_icon' => $data['icon'],
            'menu_position' => 20,
            'supports' => [
                'title',
                'editor',
                'thumbnail',
                'excerpt',
                'revisions',
            ],
        ]);
    }
}

/**
 * Register Taxonomies.
 */
add_action('init', 'tn_register_taxonomies', 6);

function tn_register_taxonomies() {

    $taxonomies = [
        'danhmuc_thanhca' => [
            'name' => 'Danh mục Thánh ca',
            'post_types' => ['thanhca'],
            'slug' => 'danh-muc-thanh-ca',
        ],
        'danhmuc_goiytc' => [
            'name' => 'Danh mục Gợi ý TC',
            'post_types' => ['goiytc'],
            'slug' => 'goi-y-tc',
        ],
        'danhmuc_trongken' => [
            'name' => 'Danh mục Trống kèn',
            'post_types' => ['trongken'],
            'slug' => 'danh-muc-trong-ken',
        ],
        'danhmuc_tailieu' => [
            'name' => 'Danh mục Tài liệu',
            'post_types' => ['tailieu'],
            'slug' => 'danh-muc-tai-lieu',
        ],
        'tacgia' => [
            'name' => 'Tác giả',
            'post_types' => ['thanhca', 'dapca', 'alleluia', 'tailieu'],
            'slug' => 'tac-gia',
        ],
        'ngay_le' => [
            'name' => 'Ngày lễ',
            'post_types' => ['dapca', 'alleluia'],
            'slug' => 'ngay-le',
        ],
        'mua_phung_vu' => [
            'name' => 'Mùa phụng vụ',
            'post_types' => ['dapca', 'alleluia'],
            'slug' => 'mua-phung-vu',
        ],
        'nam_phung_vu' => [
            'name' => 'Năm phụng vụ',
            'post_types' => ['dapca', 'alleluia'],
            'slug' => 'nam-phung-vu',
        ],
    ];

    foreach ($taxonomies as $taxonomy => $data) {

        register_taxonomy($taxonomy, $data['post_types'], [
            'labels' => [
                'name' => $data['name'],
                'singular_name' => $data['name'],
                'menu_name' => $data['name'],
                'search_items' => 'Tìm ' . $data['name'],
                'all_items' => 'Tất cả ' . $data['name'],
                'edit_item' => 'Sửa ' . $data['name'],
                'update_item' => 'Cập nhật ' . $data['name'],
                'add_new_item' => 'Thêm ' . $data['name'],
                'new_item_name' => $data['name'] . ' mới',
            ],
            'public' => true,
            'hierarchical' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'query_var' => true,
            'rewrite' => [
                'slug' => $data['slug'],
                'with_front' => false,
            ],
        ]);
    }
}