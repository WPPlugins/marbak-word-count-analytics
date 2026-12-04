<?php
/**
 * Plugin Name: Marbak Word Count Analytics
 * Plugin URI:  https://markobakic.com/plugins/marbak-word-count-analytics/
 * Description: Analyze word counts across post types and taxonomy terms in WordPress.
 * Version:     1.0.2
 * Author:      Marko Bakic
 * Author URI:  https://markobakic.com/
 * Text Domain: marbak-word-count-analytics
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WOCOAN_VERSION' ) ) {
	define( 'WOCOAN_VERSION', '1.0.2' );
}

if ( ! defined( 'WOCOAN_FILE' ) ) {
	define( 'WOCOAN_FILE', __FILE__ );
}

if ( ! defined( 'WOCOAN_PATH' ) ) {
	define( 'WOCOAN_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'WOCOAN_URL' ) ) {
	define( 'WOCOAN_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'WOCOAN_BASENAME' ) ) {
	define( 'WOCOAN_BASENAME', plugin_basename( __FILE__ ) );
}

require_once WOCOAN_PATH . 'includes/class-wocoan-plugin.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-loader.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-activator.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-deactivator.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-admin.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-settings.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-counter.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-query.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-reports.php';
require_once WOCOAN_PATH . 'includes/class-wocoan-export.php';

/**
 * Run plugin.
 *
 * @return void
 */
function wocoan_run_plugin() {
	$plugin = new WOCOAN_Plugin();
	$plugin->run();
}
wocoan_run_plugin();

register_activation_hook( __FILE__, array( 'WOCOAN_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WOCOAN_Deactivator', 'deactivate' ) );