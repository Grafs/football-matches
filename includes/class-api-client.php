<?php
/**
 * API Client Class
 *
 * Handles all interactions with Football Data API v4.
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
 * Class Api_Client
 *
 * Singleton class for API communication.
 */
class Api_Client {

	/**
	 * Single instance of the class.
	 *
	 * @var Api_Client|null
	 */
	private static $instance = null;

	/**
	 * API base URL.
	 *
	 * @var string
	 */
	private $api_base_url;

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Rate limit counter.
	 *
	 * @var array
	 */
	private $rate_limit_counter = array();

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->api_base_url = FOOTBALL_DATA_API_BASE_URL;
		$this->api_key      = get_option( 'football_data_api_key', '' );
	}

	/**
	 * Get singleton instance.
	 *
	 * @param bool $force_reload Force reload of API key from database.
	 * @return Api_Client
	 */
	public static function get_instance( $force_reload = false ) {
		if ( null === self::$instance ) {
			self::$instance = new self();
		} elseif ( $force_reload ) {
			// Reload API key from database.
			self::$instance->api_key = get_option( 'football_data_api_key', '' );
		}
		return self::$instance;
	}

	/**
	 * Check rate limiting (10 calls per minute).
	 *
	 * @return bool True if rate limit allows request, false otherwise.
	 */
	private function check_rate_limit() {
		$current_minute = gmdate( 'Y-m-d H:i' );

		if ( ! isset( $this->rate_limit_counter[ $current_minute ] ) ) {
			// Clean old entries.
			$this->rate_limit_counter = array( $current_minute => 0 );
		}

		if ( $this->rate_limit_counter[ $current_minute ] >= FOOTBALL_DATA_API_RATE_LIMIT ) {
			return false;
		}

		$this->rate_limit_counter[ $current_minute ]++;
		return true;
	}

	/**
	 * Make API request.
	 *
	 * @param string $endpoint API endpoint path.
	 * @param array  $args Optional query arguments.
	 * @return array|\WP_Error Response data or WP_Error on failure.
	 */
	private function make_request( $endpoint, $args = array() ) {
		// Check API key.
		if ( empty( $this->api_key ) ) {
			return new \WP_Error(
				'no_api_key',
				__( 'API key is not configured. Please add your API key in plugin settings.', 'football-data' )
			);
		}

		// Check rate limit.
		if ( ! $this->check_rate_limit() ) {
			return new \WP_Error(
				'rate_limit_exceeded',
				__( 'API rate limit exceeded (10 requests per minute). Please try again later.', 'football-data' )
			);
		}

		// Build URL.
		$url = $this->api_base_url . ltrim( $endpoint, '/' );
		if ( ! empty( $args ) ) {
			$url = add_query_arg( $args, $url );
		}

		// Prepare request headers.
		$headers = array(
			'X-Auth-Token' => $this->api_key,
		);

		// Make request.
		$response = wp_remote_get(
			$url,
			array(
				'headers' => $headers,
				'timeout' => 15,
			)
		);

		// Check for errors.
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		// Handle HTTP errors.
		if ( $response_code !== 200 ) {
			$error_message = $this->get_error_message( $response_code, $response_body );
			return new \WP_Error( 'api_error', $error_message, array( 'status' => $response_code ) );
		}

		// Decode JSON.
		$data = json_decode( $response_body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new \WP_Error(
				'json_decode_error',
				__( 'Failed to decode API response.', 'football-data' )
			);
		}

		return $data;
	}

	/**
	 * Get user-friendly error message based on HTTP status code.
	 *
	 * @param int    $code HTTP status code.
	 * @param string $body Response body.
	 * @return string Error message.
	 */
	private function get_error_message( $code, $body ) {
		$messages = array(
			400 => __( 'Bad request. Please check your parameters.', 'football-data' ),
			401 => __( 'Invalid API key. Please check your API key in plugin settings.', 'football-data' ),
			403 => __( 'Access forbidden. This resource may not be available on your API plan.', 'football-data' ),
			404 => __( 'Resource not found.', 'football-data' ),
			429 => __( 'Too many requests. Please try again later.', 'football-data' ),
			500 => __( 'API server error. Please try again later.', 'football-data' ),
		);

		$message = isset( $messages[ $code ] )
			? $messages[ $code ]
			: sprintf(
				/* translators: %d: HTTP status code */
				__( 'API request failed with status code %d.', 'football-data' ),
				$code
			);

		// Try to extract error message from response body.
		$data = json_decode( $body, true );
		if ( isset( $data['message'] ) ) {
			$message .= ' ' . sanitize_text_field( $data['message'] );
		}

		return $message;
	}

	/**
	 * Get list of competitions.
	 *
	 * @return array|\WP_Error Competitions data or error.
	 */
	public function get_competitions() {
		return $this->make_request( 'competitions' );
	}

	/**
	 * Get competition details.
	 *
	 * @param string $code Competition code (e.g., 'PL', 'CL').
	 * @return array|\WP_Error Competition data or error.
	 */
	public function get_competition( $code ) {
		return $this->make_request( "competitions/{$code}" );
	}

	/**
	 * Get matches for a competition.
	 *
	 * @param string $competition Competition code.
	 * @param array  $filters Optional filters (dateFrom, dateTo, status).
	 * @return array|\WP_Error Matches data or error.
	 */
	public function get_matches( $competition, $filters = array() ) {
		$endpoint = "competitions/{$competition}/matches";
		return $this->make_request( $endpoint, $filters );
	}

	/**
	 * Get team details.
	 *
	 * @param int $team_id Team ID.
	 * @return array|\WP_Error Team data or error.
	 */
	public function get_team( $team_id ) {
		return $this->make_request( "teams/{$team_id}" );
	}

	/**
	 * Get teams for a competition.
	 *
	 * @param string $competition Competition code.
	 * @return array|\WP_Error Teams data or error.
	 */
	public function get_teams( $competition ) {
		$endpoint = "competitions/{$competition}/teams";
		return $this->make_request( $endpoint );
	}

	/**
	 * Get standings (league table) for a competition.
	 *
	 * @param string $competition Competition code.
	 * @return array|\WP_Error Standings data or error.
	 */
	public function get_standings( $competition ) {
		$endpoint = "competitions/{$competition}/standings";
		return $this->make_request( $endpoint );
	}

	/**
	 * Get top scorers for a competition.
	 *
	 * @param string $competition Competition code.
	 * @param int    $limit Optional limit (default 10).
	 * @return array|\WP_Error Scorers data or error.
	 */
	public function get_scorers( $competition, $limit = 10 ) {
		$endpoint = "competitions/{$competition}/scorers";
		return $this->make_request( $endpoint, array( 'limit' => $limit ) );
	}

	/**
	 * Test API connection with current key.
	 *
	 * @return bool|\WP_Error True on success, WP_Error on failure.
	 */
	public function test_connection() {
		$result = $this->get_competitions();

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return true;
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
