<?php
if (!defined('ABSPATH')) exit;

/**
 * Extract Google Drive file ID.
 */
function tn_drive_file_id($url) {
    if (!$url) return '';

    if (is_array($url)) {
        $url = $url['url'] ?? '';
    }

    if (is_numeric($url)) {
        $url = wp_get_attachment_url((int) $url);
    }

    preg_match('#[-\w]{25,}#', (string) $url, $match);

    return $match[0] ?? '';
}

/**
 * Get Drive ID from ACF field.
 */
function tn_get_drive_id_from_field($field) {
    if (!function_exists('get_field')) return '';

    $value = get_field($field);

    return tn_drive_file_id($value);
}

/**
 * Shortcode: [tn_pdf]
 * Options:
 * [tn_pdf field="link_pdf" height="1100"]
 */
add_shortcode('tn_pdf', 'tn_pdf_shortcode');

function tn_pdf_shortcode($atts) {
    $atts = shortcode_atts([
        'field'  => 'link_pdf',
        'height' => 1100,
    ], $atts);

    $field = sanitize_key($atts['field']);
    $id    = tn_get_drive_id_from_field($field);

    if (!$id) {
        $fallback = $field === 'link_pdf' ? 'link_nhac_ken' : 'link_pdf';
        $id = tn_get_drive_id_from_field($fallback);
    }

    if (!$id) return '';

    $embed = 'https://drive.google.com/file/d/' . rawurlencode($id) . '/preview';

    ob_start();
    ?>

    <div class="tn-pdf-wrap" style="--tn-pdf-height: <?php echo esc_attr((int) $atts['height']); ?>px;">
        <iframe
            src="<?php echo esc_url($embed); ?>"
            loading="lazy"
            allow="autoplay">
        </iframe>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Shortcode: [tn_files]
 */
add_shortcode('tn_files', 'tn_files_shortcode');

function tn_files_shortcode() {
    if (!function_exists('get_field')) return '';

    $fields = [
        'link_nhac_ken'   => [
            'label' => 'PDF',
            'icon'  => 'PDF.svg',
            'class' => 'tn-file-pdf',
        ],
        'link_pdf'        => [
            'label' => 'PDF',
            'icon'  => 'PDF.svg',
            'class' => 'tn-file-pdf',
        ],
        'link_powerpoint' => [
            'label' => 'PowerPoint',
            'icon'  => 'Powerpoint.svg',
            'class' => 'tn-file-powerpoint',
        ],
        'link_sibelius'   => [
            'label' => 'Sibelius',
            'icon'  => 'Sibelius.svg',
            'class' => 'tn-file-sibelius',
        ],
        'link_encore'     => [
            'label' => 'Encore',
            'icon'  => 'Encore.svg',
            'class' => 'tn-file-encore',
        ],
    ];

    $base_icon = home_url('/wp-content/uploads/icons/');

    $items = [];

    foreach ($fields as $field => $data) {
        $value = get_field($field);
        $id = tn_drive_file_id($value);

        if (!$id) continue;

        $items[] = [
            'field' => $field,
            'label' => $data['label'],
            'icon'  => $base_icon . $data['icon'],
            'class' => $data['class'],
            'url'   => 'https://drive.google.com/uc?export=download&id=' . rawurlencode($id),
        ];
    }

    if (empty($items)) return '';

    ob_start();
    ?>

    <div class="tn-file-wrap">
        <div class="tn-file-title">Tải xuống</div>

        <div class="tn-file-icons">
            <?php foreach ($items as $item): ?>
                <a href="<?php echo esc_url($item['url']); ?>"
                   class="tn-file <?php echo esc_attr($item['class']); ?>"
                   target="_blank"
                   rel="noopener"
                   title="<?php echo esc_attr($item['label']); ?>">

                    <img src="<?php echo esc_url($item['icon']); ?>"
                         alt="<?php echo esc_attr($item['label']); ?>"
                         loading="lazy"
                         decoding="async">
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
}