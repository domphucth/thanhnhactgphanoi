<?php
if (!defined('ABSPATH')) exit;

function tn_normalize_text($text) {
    $text = (string) $text;
    $text = mb_strtolower($text, 'UTF-8');

    if (class_exists('Normalizer')) {
        $text = Normalizer::normalize($text, Normalizer::FORM_D);
    }

    $text = preg_replace('/\p{Mn}/u', '', $text);
    $text = str_replace(['đ', 'Đ'], 'd', $text);
    $text = preg_replace('/\s+/', ' ', $text);

    return trim($text);
}

function tn_sort_terms_vi(&$terms) {
    if (empty($terms) || !is_array($terms)) return;

    if (class_exists('Collator')) {
        $collator = new Collator('vi_VN');

        usort($terms, function($a, $b) use ($collator) {
            return $collator->compare($a->name, $b->name);
        });

        return;
    }

    usort($terms, function($a, $b) {
        return strcasecmp(tn_normalize_text($a->name), tn_normalize_text($b->name));
    });
}

function tn_get_first_term_name($post_id, $taxonomy, $fallback = 'Đang cập nhật') {
    $terms = get_the_terms($post_id, $taxonomy);

    if (empty($terms) || is_wp_error($terms)) {
        return $fallback;
    }

    return $terms[0]->name;
}


/**
 * Convert title to sortable string.
 */
function tn_build_sort_title($text) {
    $text = tn_normalize_text($text);

    $text = preg_replace_callback('/\d+/', function($m) {
        return str_pad($m[0], 8, '0', STR_PAD_LEFT);
    }, $text);

    return $text;
}