<?php
/**
 * Plugin Uninstaller
 *
 * Handles plugin uninstallation tasks.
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
 * Class Uninstaller
 *
 * Handles plugin uninstallation logic.
 */
class Uninstaller {

	/**
	 * Uninstall callback.
	 *
	 * Removes plugin data on uninstallation.
	 *
	 * @return void
	 */
	public static function uninstall() {
		// Remove plugin options.
		delete_option( 'football_data_api_key' );
		delete_option( 'football_data_cache_duration' );
		delete_option( 'football_data_page_id' );
		delete_option( 'football_data_delete_page_on_uninstall' );

		// Clear all transient cache.
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_football_data_' ) . '%'
			)
		);
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_timeout_football_data_' ) . '%'
			)
		);

		// Optionally delete created page.
		$delete_page = get_option( 'football_data_delete_page_on_uninstall', false );
		if ( $delete_page ) {
			$page_id = get_option( 'football_data_page_id' );
			if ( $page_id ) {
				wp_delete_post( $page_id, true );
			}
		}
	}
}
