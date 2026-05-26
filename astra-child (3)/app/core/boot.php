<?php
if (!defined('ABSPATH')) exit;

/**
 * Safe require helper.
 */
function tn_require_file($relative_path) {
    $file = TN_PATH . $relative_path;

    if (file_exists($file)) {
        require_once $file;
    }
}

/**
 * Core files.
 */
tn_require_file('/app/core/helpers.php');
tn_require_file('/app/core/sort.php');
tn_require_file('/app/core/cache.php');
tn_require_file('/app/core/query.php');
tn_require_file('/app/core/routing.php');
tn_require_file('/app/core/preload.php');
tn_require_file('/app/core/hardening.php');
tn_require_file('/app/core/assets.php');
tn_require_file('/app/core/ajax.php');
tn_require_file('/app/core/maintenance.php');
tn_require_file('/app/core/diagnostics.php');

/**
 * Modules.
 */
tn_require_file('/app/modules/cpt/register.php');
tn_require_file('/app/modules/table/table.php');
tn_require_file('/app/modules/table/render.php');
tn_require_file('/app/modules/author/author.php');
tn_require_file('/app/modules/pdf/pdf.php');
tn_require_file('/app/modules/tailieu/tailieu.php');
tn_require_file('/app/modules/search/search.php');
tn_require_file('/app/modules/goiytc/goiytc.php');
tn_require_file('/app/modules/liturgy/liturgy.php');
tn_require_file('/app/modules/shortcodes/shortcodes.php');
tn_require_file('/app/modules/stats/stats.php');