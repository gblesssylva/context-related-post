<?php
/**
 * Plugin Name: Context Related Post
 * Description: Recommends related posts with inline and end-of-post display variants.
 * Version: 0.1.0
 * Author: Kush API Dev
 * License: GPL-2.0+
 * Text Domain: context-related-post
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if (!defined('ABSPATH')) {
	exit;
}

define('CRP_VERSION', '0.1.0');
define('CRP_FILE', __FILE__);
define('CRP_PATH', plugin_dir_path(__FILE__));
define('CRP_URL', plugin_dir_url(__FILE__));
define('CRP_OPTION_KEY', 'crp_settings');

require_once CRP_PATH . 'includes/class-crp-settings.php';
require_once CRP_PATH . 'includes/class-crp-settings-page.php';
require_once CRP_PATH . 'includes/class-crp-rest-settings.php';
require_once CRP_PATH . 'includes/class-crp-related-query.php';
require_once CRP_PATH . 'includes/class-crp-render.php';
require_once CRP_PATH . 'includes/class-crp-content-injection.php';
require_once CRP_PATH . 'includes/class-crp-plugin.php';

function crp_init() {
	static $initialized = false;
	if ($initialized) {
		return;
	}
	$initialized = true;

	$plugin = new CRP_Plugin();
	$plugin->init();
}

add_action('plugins_loaded', 'crp_init');
