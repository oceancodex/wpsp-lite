<?php
/**
 * Plugin Name:         WPSP Framework - WordPress Starter Plugin - Lite
 * Description:         WPSP Framework - WordPress Starter Plugin - PHP ^8.3
 * Version:             13.1.89
 * Requires at least:   6.4
 * Requires PHP:        8.3
 * Text Domain:         wpsp-lite
 * Domain Path:         /lang
 * Author:              OceanCodex
 * Plugin URI:          https://oceancodex.com
 * Author URI:          https://oceancodex.com
 * License:             GPL-2.0-or-later
 * License URI:         https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!defined('WPSP_LITE_ARTISAN_START') && !defined('WPSP_LITE_ORIGINAL_WP')) {
	require_once __DIR__ . '/bootstrap/plugin.php';
}