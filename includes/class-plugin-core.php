<?php
/**
 * Main Plugin Core Class
 *
 * Handles the initialization and coordination of all plugin components.
 *
 * @package FootballData
 * @since 1.0.0
 */

namespace FootballData;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin_Core
 *
 * Main plugin class using singleton pattern.
 */
class Plugin_Core {

	/**
	 * Single instance of the class.
	 *
	 * @var Plugin_Core|null
	 */
	private static $instance = null;

	/**
	 * API Client instance.
	 *
	 * @var Api_Client|null
	 */
	private $api_client = null;

	/**
	 * Cache Manager instance.
	 *
	 * @var Cache_Manager|null
	 */
	private $cache_manager = null;

	/**
	 * Private constructor to prevent direct instantiation.
	 */
	private function __construct() {
		$this->init_hooks();
		$this->init_components();
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Plugin_Core
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize WordPress hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );
	}

	/**
	 * Initialize plugin components.
	 *
	 * @return void
	 */
	private function init_components() {
		// Initialize API Client.
		$this->api_client = Api_Client::get_instance();

		// Initialize Cache Manager.
		$this->cache_manager = Cache_Manager::get_instance();

		// Initialize Admin components.
		if ( is_admin() ) {
			Admin\Admin_Settings::get_instance();
		}

		// Initialize Block Registration.
		Blocks\Block_Registration::get_instance();
	}

	/**
	 * Register Gutenberg block.
	 *
	 * @return void
	 */
	public function register_block() {
		// Block registration is handled by Block_Registration class.
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		// Admin menu registration is handled by Admin_Settings class.
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		// Settings registration is handled by Admin_Settings class.
	}

	/**
	 * Show admin notices.
	 *
	 * @return void
	 */
	public function show_admin_notices() {
		// Check if API key is set.
		$api_key = get_option( 'football_data_api_key', '' );

		if ( empty( $api_key ) && current_user_can( 'manage_options' ) ) {
			$settings_url = admin_url( 'options-general.php?page=football-data-settings' );
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Football Data plugin requires an API key to function.', 'football-data' ),
				esc_url( $settings_url ),
				esc_html__( 'Configure settings', 'football-data' )
			);
		}
	}

	/**
	 * Get API Client instance.
	 *
	 * @return Api_Client
	 */
	public function get_api_client() {
		return $this->api_client;
	}

	/**
	 * Get Cache Manager instance.
	 *
	 * @return Cache_Manager
	 */
	public function get_cache_manager() {
		return $this->cache_manager;
	}

	/**
	 * Prevent cloning of the instance.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing of the instance.
	 *
	 * @return void
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton' );
	}
}
