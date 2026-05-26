<?php
if (!defined('ABSPATH')) exit;

add_shortcode('tn_table', function($atts) {

    $atts = shortcode_atts([
        'type' => 'thanhca',
    ], $atts);

    return tn_render_table($atts['type'], 1);
});

add_shortcode('tn_thanhca_table', function() {
    return tn_render_table('thanhca', 1);
});

add_shortcode('tn_dapca_table', function() {
    return tn_render_table('dapca', 1);
});

add_shortcode('tn_alleluia_table', function() {
    return tn_render_table('alleluia', 1);
});