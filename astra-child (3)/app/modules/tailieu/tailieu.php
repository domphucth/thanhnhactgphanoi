<?php
if (!defined('ABSPATH')) exit;

add_shortcode('tn_tailieu_archive', 'tn_tailieu_archive_shortcode');

function tn_tailieu_archive_shortcode() {
    $paged = isset($_GET['tn_paged']) ? max(1, intval($_GET['tn_paged'])) : 1;

    ob_start();
    ?>
    <div class="tn-tailieu-archive">
        <div class="tn-table-wrap"
             data-type="tailieu"
             data-context="tailieu_archive">

            <?php echo tn_render_table_filters('tailieu'); ?>

            <div class="tn-table-content">
                <?php
                echo tn_render_table_content('tailieu', $paged, [
                    'context' => 'tailieu_archive',
                ]);
                ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode('tn_tailieu_flipbook', 'tn_tailieu_flipbook_shortcode');

function tn_tailieu_flipbook_shortcode() {
    if (!is_singular('tailieu') || !function_exists('get_field')) return '';

    $pdf = get_field('file_tai_lieu');

    if (is_array($pdf)) {
        $pdf = $pdf['url'] ?? '';
    }

    if (is_numeric($pdf)) {
        $pdf = wp_get_attachment_url($pdf);
    }

    if (!$pdf) return '<p>Không có PDF.</p>';

    return do_shortcode('[dflip source="' . esc_url($pdf) . '"]');
}

add_shortcode('tn_tailieu_download', 'tn_tailieu_download_shortcode');

function tn_tailieu_download_shortcode() {
    if (!is_singular('tailieu') || !function_exists('get_field')) return '';

    $pdf = get_field('file_tai_lieu');

    if (is_array($pdf)) {
        $pdf = $pdf['url'] ?? '';
    }

    if (is_numeric($pdf)) {
        $pdf = wp_get_attachment_url($pdf);
    }

    if (!$pdf) return '';

    return '<a href="' . esc_url($pdf) . '" class="tn-tailieu-download-btn" target="_blank" rel="noopener">📥 Tải tài liệu</a>';
}