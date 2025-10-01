<?php
/**
 * Plugin Deactivator
 *
 * Handles plugin deactivation tasks.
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
 * Class Deactivator
 *
 * Handles plugin deactivation logic.
 */
class Deactivator {

	/**
	 * Deactivation callback.
	 *
	 * Clears scheduled cron jobs on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Clear all scheduled cron jobs for cache refresh.
		$cron_hooks = array(
			'football_data_refresh_cache_hourly',
			'football_data_refresh_cache_12hourly',
			'football_data_refresh_cache_daily',
		);

		foreach ( $cron_hooks as $hook ) {
			$timestamp = wp_next_scheduled( $hook );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $hook );
			}
		}

		// Clear all cron jobs with arguments (per-block schedules).
		$crons = _get_cron_array();
		if ( is_array( $crons ) ) {
			foreach ( $crons as $timestamp => $cron ) {
				foreach ( $cron as $hook => $events ) {
					if ( strpos( $hook, 'football_data_' ) === 0 ) {
						foreach ( $events as $key => $event ) {
							wp_unschedule_event( $timestamp, $hook, $event['args'] );
						}
					}
				}
			}
		}

		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
