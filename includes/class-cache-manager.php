<?php
/**
 * Cache Manager Class
 *
 * Handles caching of API responses using WordPress Transients API.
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
 * Class Cache_Manager
 *
 * Singleton class for cache management.
 */
class Cache_Manager {

	/**
	 * Single instance of the class.
	 *
	 * @var Cache_Manager|null
	 */
	private static $instance = null;

	/**
	 * Cache key prefix.
	 *
	 * @var string
	 */
	private $cache_prefix = 'football_data_';

	/**
	 * Private constructor.
	 */
	private function __construct() {
		// Initialize WP Cron schedules.
		add_filter( 'cron_schedules', array( $this, 'add_custom_cron_intervals' ) );
		add_action( 'football_data_refresh_cache', array( $this, 'refresh_cache_callback' ), 10, 2 );
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Cache_Manager
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Add custom cron intervals.
	 *
	 * @param array $schedules Existing schedules.
	 * @return array Modified schedules.
	 */
	public function add_custom_cron_intervals( $schedules ) {
		if ( ! isset( $schedules['12hourly'] ) ) {
			$schedules['12hourly'] = array(
				'interval' => 12 * HOUR_IN_SECONDS,
				'display'  => __( 'Every 12 Hours', 'football-data' ),
			);
		}
		return $schedules;
	}

	/**
	 * Generate cache key based on parameters.
	 *
	 * @param string $endpoint API endpoint identifier.
	 * @param array  $params Request parameters.
	 * @return string Cache key.
	 */
	public function generate_cache_key( $endpoint, $params = array() ) {
		$key_parts = array( $this->cache_prefix, $endpoint );

		if ( ! empty( $params ) ) {
			ksort( $params );
			$key_parts[] = md5( wp_json_encode( $params ) );
		}

		return implode( '_', $key_parts );
	}

	/**
	 * Get cached data.
	 *
	 * @param string $key Cache key.
	 * @return mixed|false Cached data or false if not found.
	 */
	public function get_cached_data( $key ) {
		return get_transient( $key );
	}

	/**
	 * Set cached data.
	 *
	 * @param string $key Cache key.
	 * @param mixed  $data Data to cache.
	 * @param int    $expiration Expiration time in seconds (default: 12 hours).
	 * @return bool True on success, false on failure.
	 */
	public function set_cached_data( $key, $data, $expiration = null ) {
		if ( null === $expiration ) {
			$expiration = FOOTBALL_DATA_DEFAULT_CACHE_DURATION;
		}

		return set_transient( $key, $data, $expiration );
	}

	/**
	 * Delete cached data.
	 *
	 * @param string $key Cache key.
	 * @return bool True on success, false on failure.
	 */
	public function delete_cached_data( $key ) {
		return delete_transient( $key );
	}

	/**
	 * Clear all plugin cache.
	 *
	 * @return int Number of cache entries deleted.
	 */
	public function clear_all_cache() {
		global $wpdb;

		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $this->cache_prefix ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . $this->cache_prefix ) . '%'
			)
		);

		// Clean up object cache if available.
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'transient' );
		}

		return absint( $deleted );
	}

	/**
	 * Get cache statistics.
	 *
	 * @return array Cache statistics (total entries, total size estimate).
	 */
	public function get_cache_stats() {
		global $wpdb;

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $this->cache_prefix ) . '%'
			)
		);

		$size = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $this->cache_prefix ) . '%'
			)
		);

		return array(
			'count' => absint( $count ),
			'size'  => absint( $size ),
		);
	}

	/**
	 * Schedule cache refresh for a block.
	 *
	 * @param string $block_id Unique block identifier.
	 * @param string $interval Refresh interval (hourly|12hourly|daily).
	 * @param array  $params Block parameters for cache refresh.
	 * @return bool True on success, false on failure.
	 */
	public function schedule_cache_refresh( $block_id, $interval, $params ) {
		$hook = 'football_data_refresh_cache';

		// Unschedule existing event for this block.
		$this->unschedule_cache_refresh( $block_id );

		// Validate interval.
		$valid_intervals = array( 'hourly', '12hourly', 'daily' );
		if ( ! in_array( $interval, $valid_intervals, true ) ) {
			return false;
		}

		// Schedule new event.
		$timestamp = time();
		$args      = array( $block_id, $params );

		return wp_schedule_event( $timestamp, $interval, $hook, $args );
	}

	/**
	 * Unschedule cache refresh for a block.
	 *
	 * @param string $block_id Unique block identifier.
	 * @return bool True on success, false on failure.
	 */
	public function unschedule_cache_refresh( $block_id ) {
		$hook      = 'football_data_refresh_cache';
		$args      = array( $block_id, array() );
		$timestamp = wp_next_scheduled( $hook, $args );

		if ( $timestamp ) {
			return wp_unschedule_event( $timestamp, $hook, $args );
		}

		// Try to find and unschedule any event with this block_id.
		$crons = _get_cron_array();
		if ( is_array( $crons ) ) {
			foreach ( $crons as $time => $cron ) {
				if ( isset( $cron[ $hook ] ) ) {
					foreach ( $cron[ $hook ] as $key => $event ) {
						if ( isset( $event['args'][0] ) && $event['args'][0] === $block_id ) {
							wp_unschedule_event( $time, $hook, $event['args'] );
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Cron callback to refresh cache.
	 *
	 * @param string $block_id Block identifier.
	 * @param array  $params Block parameters.
	 * @return void
	 */
	public function refresh_cache_callback( $block_id, $params ) {
		if ( empty( $params ) || ! isset( $params['displayType'], $params['competitionCode'] ) ) {
			return;
		}

		$api_client = Api_Client::get_instance();
		$display_type = $params['displayType'];
		$competition  = $params['competitionCode'];
		$filters      = isset( $params['dateFilter'] ) ? $params['dateFilter'] : array();

		// Fetch fresh data based on display type.
		$data = null;

		switch ( $display_type ) {
			case 'matches':
				$data = $api_client->get_matches( $competition, $filters );
				break;
			case 'teams':
				$data = $api_client->get_teams( $competition );
				break;
			case 'standings':
				$data = $api_client->get_standings( $competition );
				break;
			case 'scorers':
				$data = $api_client->get_scorers( $competition );
				break;
		}

		// Update cache if data fetched successfully.
		if ( ! is_wp_error( $data ) && ! empty( $data ) ) {
			$cache_key = $this->generate_cache_key( $display_type . '_' . $competition, $filters );
			$expiration = $this->get_expiration_from_interval( $params['autoRefresh'] ?? '12hourly' );
			$this->set_cached_data( $cache_key, $data, $expiration );
		}
	}

	/**
	 * Convert interval name to seconds.
	 *
	 * @param string $interval Interval name.
	 * @return int Expiration time in seconds.
	 */
	private function get_expiration_from_interval( $interval ) {
		$expirations = array(
			'hourly'   => HOUR_IN_SECONDS,
			'12hourly' => 12 * HOUR_IN_SECONDS,
			'daily'    => DAY_IN_SECONDS,
		);

		return isset( $expirations[ $interval ] )
			? $expirations[ $interval ]
			: FOOTBALL_DATA_DEFAULT_CACHE_DURATION;
	}

	/**
	 * Prevent cloning.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing.
	 *
	 * @return void
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton' );
	}
}
