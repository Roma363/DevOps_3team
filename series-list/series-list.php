<?php
/**
 * Plugin Name: Series List
 * Description: Top TV series catalog and personal watchlist
 * Version: 1.3.0
 * Requires PHP: 7.4
 * Text Domain: series-list
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SL_VER', '1.3.0');
define('SL_DIR', plugin_dir_path(__FILE__));
define('SL_URL', plugin_dir_url(__FILE__));

//shared
require_once SL_DIR . 'includes/helpers.php';
require_once SL_DIR . 'includes/activation.php';
require_once SL_DIR . 'includes/post-type.php';

//frontend
require_once SL_DIR . 'includes/rest.php';
require_once SL_DIR . 'includes/components.php';
require_once SL_DIR . 'includes/shortcodes.php';
require_once SL_DIR . 'includes/frontend.php';
require_once SL_DIR . 'includes/register.php';

//data providers
require_once SL_DIR . 'providers/tvmaze.php';

//admin
require_once SL_DIR . 'admin/import.php';
require_once SL_DIR . 'admin/posters.php';

register_activation_hook(__FILE__, 'sl_activate');
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');
