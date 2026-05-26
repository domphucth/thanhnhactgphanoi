<?php
if (!defined('ABSPATH')) exit;

add_shortcode('tn_diagnostics', function() {
    if (!current_user_can('manage_options')) {
        return '';
    }

    $checks = [
        'TN_PATH' => defined('TN_PATH') ? TN_PATH : 'missing',
        'TN_URL'  => defined('TN_URL') ? TN_URL : 'missing',
        'Cache version' => function_exists('tn_cache_version') ? tn_cache_version() : 'missing',
        'AJAX URL' => admin_url('admin-ajax.php'),
        'PHP memory' => ini_get('memory_limit'),
        'WP debug' => defined('WP_DEBUG') && WP_DEBUG ? 'ON' : 'OFF',
        'LiteSpeed action' => has_action('litespeed_purge_all') ? 'available' : 'not detected',
    ];

    ob_start();

    echo '<div class="tn-diagnostics">';
    echo '<h3>TN Diagnostics</h3>';
    echo '<table>';

    foreach ($checks as $label => $value) {
        echo '<tr>';
        echo '<th style="text-align:left;padding:6px 10px;border-bottom:1px solid #eee;">' . esc_html($label) . '</th>';
        echo '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . esc_html((string) $value) . '</td>';
        echo '</tr>';
    }

    echo '</table>';
    echo '</div>';

    return ob_get_clean();
});