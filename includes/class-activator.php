<?php
/**
 * Plugin Activator
 *
 * Handles plugin activation tasks.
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
 * Class Activator
 *
 * Handles plugin activation logic.
 */
class Activator {

	/**
	 * Activation callback.
	 *
	 * Creates a default page with the football block on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		// Check if page already exists.
		$page_id = get_option( 'football_data_page_id' );

		if ( $page_id && get_post( $page_id ) ) {
			// Page already exists, skip creation.
			return;
		}

		// Create page with default block.
		$page_content = '<!-- wp:football-data/match-display {"displayType":"matches","competitionCode":"PL","stylePreset":"modern","autoRefresh":"12hourly"} /-->';

		$page_data = array(
			'post_title'   => __( 'Football Matches', 'football-data' ),
			'post_content' => $page_content,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_name'    => 'football-matches',
		);

		// Insert the page.
		$new_page_id = wp_insert_post( $page_data, true );

		if ( ! is_wp_error( $new_page_id ) ) {
			// Save page ID for future reference.
			update_option( 'football_data_page_id', $new_page_id );
		}

		// Set default options.
		add_option( 'football_data_api_key', '' );
		add_option( 'football_data_cache_duration', FOOTBALL_DATA_DEFAULT_CACHE_DURATION );

		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
