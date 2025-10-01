<?php
/**
 * Admin Settings Class
 *
 * Handles admin settings page and configuration.
 *
 * @package FootballData
 * @since 1.0.0
 */

namespace FootballData\Admin;

use FootballData\Api_Client;
use FootballData\Cache_Manager;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin_Settings
 *
 * Manages plugin settings in WordPress admin.
 */
class Admin_Settings {

	/**
	 * Single instance of the class.
	 *
	 * @var Admin_Settings|null
	 */
	private static $instance = null;

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	private $page_slug = 'football-data-settings';

	/**
	 * Private constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'wp_ajax_football_data_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_football_data_clear_cache', array( $this, 'ajax_clear_cache' ) );
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Admin_Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Add admin menu item.
	 *
	 * @return void
	 */
	public function add_admin_menu() {
		add_options_page(
			__( 'Football Data Settings', 'football-data' ),
			__( 'Football Data', 'football-data' ),
			'manage_options',
			$this->page_slug,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		// Register settings.
		register_setting(
			'football_data_settings',
			'football_data_api_key',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);

		register_setting(
			'football_data_settings',
			'football_data_delete_page_on_uninstall',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);


		// Add settings section.
		add_settings_section(
			'football_data_api_section',
			__( 'API Configuration', 'football-data' ),
			array( $this, 'render_api_section' ),
			$this->page_slug
		);

		add_settings_section(
			'football_data_cache_section',
			__( 'Cache Management', 'football-data' ),
			array( $this, 'render_cache_section' ),
			$this->page_slug
		);

		add_settings_section(
			'football_data_advanced_section',
			__( 'Advanced Settings', 'football-data' ),
			array( $this, 'render_advanced_section' ),
			$this->page_slug
		);

		// Add settings fields.
		add_settings_field(
			'football_data_api_key',
			__( 'API Key', 'football-data' ),
			array( $this, 'render_api_key_field' ),
			$this->page_slug,
			'football_data_api_section'
		);

		add_settings_field(
			'football_data_delete_page',
			__( 'Delete Page on Uninstall', 'football-data' ),
			array( $this, 'render_delete_page_field' ),
			$this->page_slug,
			'football_data_advanced_section'
		);
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'settings_page_' . $this->page_slug !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'football-data-admin',
			FOOTBALL_DATA_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			FOOTBALL_DATA_VERSION
		);

		wp_enqueue_script(
			'football-data-admin',
			FOOTBALL_DATA_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			FOOTBALL_DATA_VERSION,
			true
		);

		wp_localize_script(
			'football-data-admin',
			'footballDataAdmin',
			array(
				'ajaxUrl'             => admin_url( 'admin-ajax.php' ),
				'nonce'               => wp_create_nonce( 'football_data_admin' ),
				'testingConnection'   => __( 'Testing connection...', 'football-data' ),
				'connectionSuccess'   => __( 'Connection successful!', 'football-data' ),
				'connectionFailed'    => __( 'Connection failed: ', 'football-data' ),
				'clearingCache'       => __( 'Clearing cache...', 'football-data' ),
				'cacheCleared'        => __( 'Cache cleared successfully!', 'football-data' ),
				'cacheClearFailed'    => __( 'Failed to clear cache.', 'football-data' ),
			)
		);
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Check if settings were saved.
		if ( isset( $_GET['settings-updated'] ) ) {
			add_settings_error(
				'football_data_messages',
				'football_data_message',
				__( 'Settings saved successfully.', 'football-data' ),
				'success'
			);
		}

		settings_errors( 'football_data_messages' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'football_data_settings' );
				do_settings_sections( $this->page_slug );
				submit_button( __( 'Save Settings', 'football-data' ) );
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render API section description.
	 *
	 * @return void
	 */
	public function render_api_section() {
		?>
		<p>
			<?php
			printf(
				/* translators: %s: Link to football-data.org */
				esc_html__( 'Enter your Football Data API key. You can get a free API key by registering at %s.', 'football-data' ),
				'<a href="https://www.football-data.org/client/register" target="_blank">football-data.org</a>'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Render cache section description.
	 *
	 * @return void
	 */
	public function render_cache_section() {
		$cache_stats = Cache_Manager::get_instance()->get_cache_stats();
		?>
		<p><?php esc_html_e( 'Manage cached API data to improve performance.', 'football-data' ); ?></p>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Cache Statistics', 'football-data' ); ?></th>
				<td>
					<p>
						<?php
						printf(
							/* translators: %d: Number of cached entries */
							esc_html__( 'Cached entries: %d', 'football-data' ),
							$cache_stats['count']
						);
						?>
					</p>
					<p>
						<?php
						printf(
							/* translators: %s: Cache size in KB */
							esc_html__( 'Cache size: %s KB', 'football-data' ),
							number_format( $cache_stats['size'] / 1024, 2 )
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Clear Cache', 'football-data' ); ?></th>
				<td>
					<button type="button" class="button" id="football-data-clear-cache">
						<?php esc_html_e( 'Clear All Cache', 'football-data' ); ?>
					</button>
					<p class="description">
						<?php esc_html_e( 'Clear all cached API data. New data will be fetched on next request.', 'football-data' ); ?>
					</p>
					<div id="cache-clear-message"></div>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Render advanced section description.
	 *
	 * @return void
	 */
	public function render_advanced_section() {
		?>
		<p><?php esc_html_e( 'Advanced plugin settings.', 'football-data' ); ?></p>
		<?php
	}

	/**
	 * Render API key field.
	 *
	 * @return void
	 */
	public function render_api_key_field() {
		$api_key = get_option( 'football_data_api_key', '' );
		?>
		<input
			type="text"
			name="football_data_api_key"
			id="football_data_api_key"
			value="<?php echo esc_attr( $api_key ); ?>"
			class="regular-text"
			placeholder="<?php esc_attr_e( 'Enter your API key', 'football-data' ); ?>"
		/>
		<button type="button" class="button" id="football-data-test-connection">
			<?php esc_html_e( 'Test Connection', 'football-data' ); ?>
		</button>
		<p class="description">
			<?php esc_html_e( 'Your Football Data API key (free tier: 10 requests/minute).', 'football-data' ); ?>
		</p>
		<div id="connection-test-message"></div>
		<?php
	}

	/**
	 * Render delete page field.
	 *
	 * @return void
	 */
	public function render_delete_page_field() {
		$delete_page = get_option( 'football_data_delete_page_on_uninstall', false );
		?>
		<label>
			<input
				type="checkbox"
				name="football_data_delete_page_on_uninstall"
				value="1"
				<?php checked( $delete_page, true ); ?>
			/>
			<?php esc_html_e( 'Delete the auto-created "Football Matches" page when uninstalling the plugin', 'football-data' ); ?>
		</label>
		<?php
	}

	/**
	 * AJAX handler for testing API connection.
	 *
	 * @return void
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'football_data_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'football-data' ) ) );
		}

		// Get API key from POST or saved option.
		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

		if ( empty( $api_key ) ) {
			$api_key = get_option( 'football_data_api_key', '' );
		}

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'API key is empty.', 'football-data' ) ) );
		}

		// Temporarily update API key for testing.
		$old_key = get_option( 'football_data_api_key', '' );
		update_option( 'football_data_api_key', $api_key );

		// Test connection with force reload to get new key.
		$api_client = Api_Client::get_instance( true );
		$result = $api_client->test_connection();

		// Restore old key if test failed.
		if ( is_wp_error( $result ) ) {
			update_option( 'football_data_api_key', $old_key );
			// Reload old key back into singleton.
			Api_Client::get_instance( true );
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'API connection successful!', 'football-data' ) ) );
	}

	/**
	 * AJAX handler for clearing cache.
	 *
	 * @return void
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'football_data_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'football-data' ) ) );
		}

		$cache_manager = Cache_Manager::get_instance();
		$deleted = $cache_manager->clear_all_cache();

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: Number of cache entries deleted */
					__( 'Successfully cleared %d cache entries.', 'football-data' ),
					$deleted
				),
			)
		);
	}
}
