<?php
/**
 * Plugin Name: Football Data
 * Plugin URI: https://github.com/yourusername/football-data
 * Description: Display football matches, teams, standings, and league information using Football Data API with customizable Gutenberg blocks.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: Oleg Medinskiy
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: football-data
 * Domain Path: /languages
 *
 * @package FootballData
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'FOOTBALL_DATA_VERSION', '1.0.0' );
define( 'FOOTBALL_DATA_PLUGIN_FILE', __FILE__ );
define( 'FOOTBALL_DATA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FOOTBALL_DATA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FOOTBALL_DATA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// API Configuration.
define( 'FOOTBALL_DATA_API_BASE_URL', 'https://api.football-data.org/v4/' );
define( 'FOOTBALL_DATA_API_RATE_LIMIT', 10 ); // Requests per minute for free tier.
define( 'FOOTBALL_DATA_DEFAULT_CACHE_DURATION', 12 * HOUR_IN_SECONDS ); // 12 hours.

// Supported competitions.
define(
	'FOOTBALL_DATA_COMPETITIONS',
	array(
		'PL'  => 'Premier League',
		'PD'  => 'La Liga',
		'BL1' => 'Bundesliga',
		'SA'  => 'Serie A',
		'FL1' => 'Ligue 1',
		'CL'  => 'UEFA Champions League',
		'DED' => 'Eredivisie',
		'PPL' => 'Primeira Liga',
		'ELC' => 'Championship',
	)
);

/**
 * PSR-4 Autoloader for plugin classes.
 *
 * @param string $class The fully-qualified class name.
 * @return void
 */
function football_data_autoloader( $class ) {
	// Project-specific namespace prefix.
	$prefix = 'FootballData\\';

	// Base directory for the namespace prefix.
	$base_dir = FOOTBALL_DATA_PLUGIN_DIR . 'includes/';

	// Does the class use the namespace prefix?
	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	// Get the relative class name.
	$relative_class = substr( $class, $len );

	// Replace namespace separators with directory separators.
	$relative_path = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class );

	// Convert class name parts to lowercase with 'class-' prefix.
	$path_parts = explode( DIRECTORY_SEPARATOR, $relative_path );
	$class_name = array_pop( $path_parts );
	$class_file = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

	// Build full path with subdirectories.
	if ( ! empty( $path_parts ) ) {
		$subdir = strtolower( implode( DIRECTORY_SEPARATOR, $path_parts ) ) . DIRECTORY_SEPARATOR;
		$file = $base_dir . $subdir . $class_file;
	} else {
		$file = $base_dir . $class_file;
	}

	// If the file exists, require it.
	if ( file_exists( $file ) ) {
		require $file;
	}
}

spl_autoload_register( 'football_data_autoloader' );

/**
 * Initialize the plugin.
 *
 * @return void
 */
function football_data_init() {
	// Load text domain for translations.
	load_plugin_textdomain( 'football-data', false, dirname( FOOTBALL_DATA_PLUGIN_BASENAME ) . '/languages' );

	// Initialize the main plugin class.
	\FootballData\Plugin_Core::get_instance();
}
add_action( 'plugins_loaded', 'football_data_init' );

/**
 * Plugin activation hook.
 *
 * @return void
 */
function football_data_activate() {
	require_once FOOTBALL_DATA_PLUGIN_DIR . 'includes/class-activator.php';
	\FootballData\Activator::activate();
}
register_activation_hook( __FILE__, 'football_data_activate' );

/**
 * Plugin deactivation hook.
 *
 * @return void
 */
function football_data_deactivate() {
	require_once FOOTBALL_DATA_PLUGIN_DIR . 'includes/class-deactivator.php';
	\FootballData\Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'football_data_deactivate' );

/**
 * Plugin uninstall hook.
 *
 * @return void
 */
function football_data_uninstall() {
	require_once FOOTBALL_DATA_PLUGIN_DIR . 'includes/class-uninstaller.php';
	\FootballData\Uninstaller::uninstall();
}
register_uninstall_hook( __FILE__, 'football_data_uninstall' );
