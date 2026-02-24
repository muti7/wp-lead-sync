<?php
/**
 * Plugin Name: WP Lead Sync
 * Description: Captures lead submissions and syncs them to an external API.
 * Version: 1.0.0
 * Author: Muti
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('WPLS_VERSION', '1.0.0');
define('WPLS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPLS_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load main plugin class
require_once WPLS_PLUGIN_DIR . 'includes/class-plugin.php';

// Initialize plugin
add_action('plugins_loaded', function() {
    \WPLS\Plugin::get_instance();
});