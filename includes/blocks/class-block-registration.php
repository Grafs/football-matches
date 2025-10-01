<?php
/**
 * Block Registration Class
 *
 * Handles registration and rendering of Gutenberg blocks.
 *
 * @package FootballData
 * @since 1.0.0
 */

namespace FootballData\Blocks;

use FootballData\Api_Client;
use FootballData\Cache_Manager;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Block_Registration
 *
 * Manages Gutenberg block registration.
 */
class Block_Registration {

	/**
	 * Single instance of the class.
	 *
	 * @var Block_Registration|null
	 */
	private static $instance = null;

	/**
	 * Private constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
		add_filter( 'block_editor_settings_all', array( $this, 'add_editor_styles' ), 10, 2 );
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Block_Registration
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register Gutenberg block.
	 *
	 * @return void
	 */
	public function register_block() {
		// Register block type.
		register_block_type(
			FOOTBALL_DATA_PLUGIN_DIR . 'includes/blocks/football-block',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Enqueue block editor assets.
	 *
	 * @return void
	 */
	public function enqueue_editor_assets() {
		// Enqueue editor-specific styles.
		wp_enqueue_style(
			'football-data-editor',
			FOOTBALL_DATA_PLUGIN_URL . 'assets/css/editor.css',
			array( 'wp-edit-blocks' ),
			FOOTBALL_DATA_VERSION
		);
	}

	/**
	 * Add frontend styles directly to editor settings.
	 * This ensures styles work properly in the iframed editor (WP 6.3+).
	 *
	 * @param array  $editor_settings Editor settings.
	 * @param object $editor_context Editor context.
	 * @return array Modified editor settings.
	 */
	public function add_editor_styles( $editor_settings, $editor_context ) {
		// Get frontend CSS content.
		$css_file = FOOTBALL_DATA_PLUGIN_DIR . 'assets/css/frontend.css';

		if ( file_exists( $css_file ) ) {
			$css_content = file_get_contents( $css_file );

			// Add to editor styles array.
			if ( ! isset( $editor_settings['styles'] ) ) {
				$editor_settings['styles'] = array();
			}

			$editor_settings['styles'][] = array(
				'css' => $css_content,
			);
		}

		return $editor_settings;
	}

	/**
	 * Render block callback.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content Block content.
	 * @return string Rendered HTML.
	 */
	public function render_block( $attributes, $content ) {
		// Get block attributes with defaults.
		$display_type     = isset( $attributes['displayType'] ) ? $attributes['displayType'] : 'matches';
		$competition_code = isset( $attributes['competitionCode'] ) ? $attributes['competitionCode'] : 'PL';
		$style_preset     = isset( $attributes['stylePreset'] ) ? $attributes['stylePreset'] : 'modern';
		$auto_refresh     = isset( $attributes['autoRefresh'] ) ? $attributes['autoRefresh'] : 'none';

		// Get items per page from block settings with default of 10.
		$items_per_page = isset( $attributes['itemsPerPage'] ) ? absint( $attributes['itemsPerPage'] ) : 10;

		// Ensure minimum value.
		if ( $items_per_page < 5 ) {
			$items_per_page = 10;
		}

		$date_filter        = isset( $attributes['dateFilter'] ) ? $attributes['dateFilter'] : array();
		$show_only_upcoming = isset( $attributes['showOnlyUpcoming'] ) ? (bool) $attributes['showOnlyUpcoming'] : false;
		$color_settings     = isset( $attributes['colorSettings'] ) ? $attributes['colorSettings'] : array();
		$header_text_size   = isset( $attributes['headerTextSize'] ) ? absint( $attributes['headerTextSize'] ) : 12;
		$text_size          = isset( $attributes['textSize'] ) ? absint( $attributes['textSize'] ) : 14;
		$cell_padding       = isset( $attributes['cellPadding'] ) ? absint( $attributes['cellPadding'] ) : 12;
		$border_radius      = isset( $attributes['borderRadius'] ) ? absint( $attributes['borderRadius'] ) : 0;
		$custom_css         = isset( $attributes['customCSS'] ) ? $attributes['customCSS'] : '';

		// Apply default date logic if only one date is set.
		// API limitation: maximum period is 750 days.
		if ( ! empty( $date_filter['dateFrom'] ) && empty( $date_filter['dateTo'] ) ) {
			// If only dateFrom is set, add 750 days to dateTo.
			$date_from_obj = new \DateTime( $date_filter['dateFrom'] );
			$date_to_obj = clone $date_from_obj;
			$date_to_obj->modify( '+750 days' );
			$date_filter['dateTo'] = $date_to_obj->format( 'Y-m-d' );
		} elseif ( empty( $date_filter['dateFrom'] ) && ! empty( $date_filter['dateTo'] ) ) {
			// If only dateTo is set, use today for dateFrom.
			$date_filter['dateFrom'] = gmdate( 'Y-m-d' );
		}

		// Get unique block ID.
		$block_id = isset( $attributes['blockId'] ) ? $attributes['blockId'] : uniqid( 'football_block_' );

		// Handle cron scheduling.
		$this->handle_cron_schedule( $block_id, $auto_refresh, $attributes );

		// Fetch data.
		$data = $this->fetch_data( $display_type, $competition_code, $date_filter );

		if ( is_wp_error( $data ) ) {
			return $this->render_error( $data->get_error_message() );
		}

		// Enqueue frontend assets.
		$this->enqueue_frontend_assets();

		// Generate wrapper classes.
		$wrapper_classes = array(
			'football-data-block',
			'style-' . sanitize_html_class( $style_preset ),
			'type-' . sanitize_html_class( $display_type ),
		);

		// Generate custom styles.
		$custom_styles = $this->generate_custom_styles( $block_id, $style_preset, $color_settings, $header_text_size, $text_size, $cell_padding, $border_radius, $custom_css );

		// Start output buffering.
		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>" data-block-id="<?php echo esc_attr( $block_id ); ?>">
			<?php if ( ! empty( $custom_styles ) ) : ?>
				<style><?php echo wp_kses_post( $custom_styles ); ?></style>
			<?php endif; ?>

			<?php
			switch ( $display_type ) {
				case 'matches':
					$this->render_matches_table( $data, $items_per_page, $show_only_upcoming );
					break;
				case 'teams':
					$this->render_teams_table( $data, $items_per_page );
					break;
				case 'standings':
					$this->render_standings_table( $data, $items_per_page );
					break;
				case 'scorers':
					$this->render_scorers_table( $data, $items_per_page );
					break;
				default:
					echo '<p>' . esc_html__( 'Invalid display type.', 'football-data' ) . '</p>';
			}
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Handle cron scheduling for auto-refresh.
	 *
	 * @param string $block_id Block ID.
	 * @param string $auto_refresh Auto-refresh interval.
	 * @param array  $attributes Block attributes.
	 * @return void
	 */
	private function handle_cron_schedule( $block_id, $auto_refresh, $attributes ) {
		$cache_manager = Cache_Manager::get_instance();

		if ( 'none' === $auto_refresh ) {
			$cache_manager->unschedule_cache_refresh( $block_id );
		} else {
			$cache_manager->schedule_cache_refresh( $block_id, $auto_refresh, $attributes );
		}
	}

	/**
	 * Fetch data from API or cache.
	 *
	 * @param string $display_type Display type.
	 * @param string $competition Competition code.
	 * @param array  $filters Date filters.
	 * @return array|\WP_Error Data or error.
	 */
	private function fetch_data( $display_type, $competition, $filters ) {
		$cache_manager = Cache_Manager::get_instance();
		$api_client    = Api_Client::get_instance();

		// Generate cache key.
		$cache_key = $cache_manager->generate_cache_key( $display_type . '_' . $competition, $filters );

		// Try to get from cache.
		$cached_data = $cache_manager->get_cached_data( $cache_key );
		if ( false !== $cached_data ) {
			return $cached_data;
		}

		// Fetch fresh data.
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

		// Cache the data if successful.
		if ( ! is_wp_error( $data ) ) {
			$cache_manager->set_cached_data( $cache_key, $data );
		}

		return $data;
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	private function enqueue_frontend_assets() {
		wp_enqueue_style(
			'football-data-frontend',
			FOOTBALL_DATA_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			FOOTBALL_DATA_VERSION
		);

		wp_enqueue_script(
			'football-data-frontend',
			FOOTBALL_DATA_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			FOOTBALL_DATA_VERSION,
			true
		);
	}

	/**
	 * Generate custom styles for block.
	 *
	 * @param string $block_id Block ID.
	 * @param string $style_preset Style preset.
	 * @param array  $color_settings Color settings.
	 * @param int    $header_text_size Header text size.
	 * @param int    $text_size Text size.
	 * @param int    $cell_padding Cell padding.
	 * @param int    $border_radius Border radius.
	 * @param string $custom_css Custom CSS.
	 * @return string CSS styles.
	 */
	private function generate_custom_styles( $block_id, $style_preset, $color_settings, $header_text_size, $text_size, $cell_padding, $border_radius, $custom_css ) {
		$styles = array();
		$selector = '.football-data-block.style-' . sanitize_html_class( $style_preset ) . '[data-block-id="' . esc_attr( $block_id ) . '"]';

		// Helper function to sanitize color values.
		$sanitize_color = function( $color ) {
			if ( empty( $color ) ) {
				return null;
			}
			// Try hex color first.
			$hex = sanitize_hex_color( $color );
			if ( $hex ) {
				return $hex;
			}
			// If not hex, sanitize as text (for rgb, rgba, hsl, etc.).
			return esc_attr( $color );
		};

		// Header background.
		if ( ! empty( $color_settings['headerBackground'] ) ) {
			$color = $sanitize_color( $color_settings['headerBackground'] );
			if ( $color ) {
				$styles[] = "$selector .football-table thead th { background-color: $color !important; }";
				$styles[] = "$selector .football-table thead { background-color: $color !important; }";
			}
		}

		if ( ! empty( $color_settings['headerText'] ) ) {
			$color = $sanitize_color( $color_settings['headerText'] );
			if ( $color ) {
				$styles[] = "$selector .football-table thead th { color: $color !important; }";
			}
		}

		if ( ! empty( $color_settings['rowBackground'] ) ) {
			$color = $sanitize_color( $color_settings['rowBackground'] );
			if ( $color ) {
				$styles[] = "$selector .football-table tbody tr { background-color: $color !important; }";
			}
		}

		if ( ! empty( $color_settings['rowBackgroundAlt'] ) ) {
			$color = $sanitize_color( $color_settings['rowBackgroundAlt'] );
			if ( $color ) {
				$styles[] = "$selector .football-table tbody tr:nth-child(even) { background-color: $color !important; }";
			}
		}

		if ( ! empty( $color_settings['borderColor'] ) ) {
			$color = $sanitize_color( $color_settings['borderColor'] );
			if ( $color ) {
				$styles[] = "$selector .football-table { border-color: $color !important; }";
				$styles[] = "$selector .football-table td, $selector .football-table th { border-color: $color !important; }";
				$styles[] = "$selector .football-pagination .page-link { border-color: $color !important; }";
			}
		}

		if ( ! empty( $color_settings['textColor'] ) ) {
			$color = $sanitize_color( $color_settings['textColor'] );
			if ( $color ) {
				$styles[] = "$selector .football-table { color: $color !important; }";
				$styles[] = "$selector .football-pagination .page-link { color: $color !important; }";
			}
		}

		// Pagination colors.
		if ( ! empty( $color_settings['paginationBackground'] ) ) {
			$color = $sanitize_color( $color_settings['paginationBackground'] );
			if ( $color ) {
				$styles[] = "$selector .football-pagination .page-link { background-color: $color !important; }";
			}
		}

		if ( ! empty( $color_settings['paginationActiveBackground'] ) ) {
			$color = $sanitize_color( $color_settings['paginationActiveBackground'] );
			if ( $color ) {
				$styles[] = "$selector .football-pagination .page-link.active { background-color: $color !important; }";
			}
		}

		// Typography settings.
		if ( ! empty( $header_text_size ) && $header_text_size !== 12 ) {
			$size = absint( $header_text_size );
			$styles[] = "$selector .football-table thead th { font-size: {$size}px !important; }";
		}

		if ( ! empty( $text_size ) && $text_size !== 14 ) {
			$size = absint( $text_size );
			$styles[] = "$selector .football-table { font-size: {$size}px !important; }";
			$styles[] = "$selector .football-pagination .page-link { font-size: {$size}px !important; }";
		}

		if ( ! empty( $cell_padding ) && $cell_padding !== 12 ) {
			$padding = absint( $cell_padding );
			$padding_horizontal = $padding * 2;
			$styles[] = "$selector .football-table th, $selector .football-table td { padding: {$padding}px !important; }";
			$styles[] = "$selector .football-pagination .page-link { padding: {$padding}px {$padding_horizontal}px !important; min-width: auto !important; height: auto !important; line-height: normal !important; }";
		}

		// Determine preset default border radius.
		$preset_defaults = array(
			'classic' => 0,
			'modern'  => 12,
			'compact' => 0,
		);
		$preset_default_radius = isset( $preset_defaults[ $style_preset ] ) ? $preset_defaults[ $style_preset ] : 0;

		// Only generate custom border-radius styles if value differs from preset default.
		if ( ( ! empty( $border_radius ) || $border_radius === 0 ) && $border_radius !== $preset_default_radius ) {
			$radius = absint( $border_radius );
			$styles[] = "$selector .football-table { border-radius: {$radius}px !important; border-collapse: separate !important; border-spacing: 0 !important; }";
			$styles[] = "$selector .football-table thead tr:first-child th:first-child { border-top-left-radius: {$radius}px !important; }";
			$styles[] = "$selector .football-table thead tr:first-child th:last-child { border-top-right-radius: {$radius}px !important; }";
			$styles[] = "$selector .football-table tbody tr:last-child td:first-child { border-bottom-left-radius: {$radius}px !important; }";
			$styles[] = "$selector .football-table tbody tr:last-child td:last-child { border-bottom-right-radius: {$radius}px !important; }";
			$styles[] = "$selector .football-pagination .page-link { border-radius: {$radius}px !important; }";
		}

		// Add custom CSS (sanitized).
		if ( ! empty( $custom_css ) ) {
			$styles[] = wp_strip_all_tags( $custom_css );
		}

		return implode( "\n", $styles );
	}

	/**
	 * Render error message.
	 *
	 * @param string $message Error message.
	 * @return string HTML error message.
	 */
	private function render_error( $message ) {
		return sprintf(
			'<div class="football-data-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	/**
	 * Render matches table.
	 *
	 * @param array $data API data.
	 * @param int   $items_per_page Items per page.
	 * @param bool  $show_only_upcoming Filter only upcoming matches.
	 * @return void
	 */
	private function render_matches_table( $data, $items_per_page, $show_only_upcoming = false ) {
		if ( empty( $data['matches'] ) ) {
			echo '<p>' . esc_html__( 'No matches found.', 'football-data' ) . '</p>';
			return;
		}

		$all_matches = $data['matches'];

		// Filter only upcoming matches if flag is set.
		if ( $show_only_upcoming ) {
			$today = gmdate( 'Y-m-d\TH:i:s\Z' );
			$all_matches = array_filter(
				$all_matches,
				function( $match ) use ( $today ) {
					return isset( $match['utcDate'] ) && $match['utcDate'] >= $today;
				}
			);
			$all_matches = array_values( $all_matches ); // Re-index array.
		}

		$total_items = count( $all_matches );
		$current_page = isset( $_GET['fd_page'] ) ? max( 1, absint( $_GET['fd_page'] ) ) : 1;
		$offset = ( $current_page - 1 ) * $items_per_page;
		$matches = array_slice( $all_matches, $offset, $items_per_page );

		require FOOTBALL_DATA_PLUGIN_DIR . 'templates/matches-table.php';

		$this->render_pagination( $total_items, $items_per_page, $current_page );
	}

	/**
	 * Render teams table.
	 *
	 * @param array $data API data.
	 * @param int   $items_per_page Items per page.
	 * @return void
	 */
	private function render_teams_table( $data, $items_per_page ) {
		if ( empty( $data['teams'] ) ) {
			echo '<p>' . esc_html__( 'No teams found.', 'football-data' ) . '</p>';
			return;
		}

		$all_teams = $data['teams'];
		$total_items = count( $all_teams );
		$current_page = isset( $_GET['fd_page'] ) ? max( 1, absint( $_GET['fd_page'] ) ) : 1;
		$offset = ( $current_page - 1 ) * $items_per_page;
		$teams = array_slice( $all_teams, $offset, $items_per_page );

		require FOOTBALL_DATA_PLUGIN_DIR . 'templates/teams-table.php';

		$this->render_pagination( $total_items, $items_per_page, $current_page );
	}

	/**
	 * Render standings table.
	 *
	 * @param array $data API data.
	 * @param int   $items_per_page Items per page.
	 * @return void
	 */
	private function render_standings_table( $data, $items_per_page ) {
		if ( empty( $data['standings'] ) ) {
			echo '<p>' . esc_html__( 'No standings found.', 'football-data' ) . '</p>';
			return;
		}

		$all_standings = $data['standings'][0]['table'] ?? array();
		$total_items   = count( $all_standings );
		$current_page  = isset( $_GET['fd_page'] ) ? max( 1, absint( $_GET['fd_page'] ) ) : 1;
		$offset        = ( $current_page - 1 ) * $items_per_page;
		$standings     = array_slice( $all_standings, $offset, $items_per_page );

		require FOOTBALL_DATA_PLUGIN_DIR . 'templates/standings-table.php';

		$this->render_pagination( $total_items, $items_per_page, $current_page );
	}

	/**
	 * Render scorers table.
	 *
	 * @param array $data API data.
	 * @param int   $items_per_page Items per page.
	 * @return void
	 */
	private function render_scorers_table( $data, $items_per_page ) {
		if ( empty( $data['scorers'] ) ) {
			echo '<p>' . esc_html__( 'No scorers found.', 'football-data' ) . '</p>';
			return;
		}

		$all_scorers = $data['scorers'];
		$total_items = count( $all_scorers );
		$current_page = isset( $_GET['fd_page'] ) ? max( 1, absint( $_GET['fd_page'] ) ) : 1;
		$offset = ( $current_page - 1 ) * $items_per_page;
		$scorers = array_slice( $all_scorers, $offset, $items_per_page );

		require FOOTBALL_DATA_PLUGIN_DIR . 'templates/scorers-table.php';

		$this->render_pagination( $total_items, $items_per_page, $current_page );
	}

	/**
	 * Render pagination controls.
	 *
	 * @param int $total_items Total number of items.
	 * @param int $items_per_page Items per page.
	 * @param int $current_page Current page number.
	 * @return void
	 */
	private function render_pagination( $total_items, $items_per_page, $current_page ) {
		$total_pages = ceil( $total_items / $items_per_page );

		// Don't show pagination if only 1 page.
		if ( $total_pages <= 1 ) {
			return;
		}

		// Get current URL.
		$current_url = remove_query_arg( 'fd_page' );

		echo '<div class="football-pagination">';

		// Previous button.
		if ( $current_page > 1 ) {
			$prev_url = add_query_arg( 'fd_page', $current_page - 1, $current_url );
			printf(
				'<a href="%s" class="page-link prev-link">&laquo;</a>',
				esc_url( $prev_url )
			);
		} else {
			echo '<span class="page-link prev-link disabled">&laquo;</span>';
		}

		// Page numbers - adjust range based on screen size via CSS classes.
		$range = 2; // Show 2 pages before and after current (desktop).
		// On mobile, JavaScript or CSS will hide extra buttons.
		$show_dots_start = false;
		$show_dots_end = false;

		for ( $i = 1; $i <= $total_pages; $i++ ) {
			// Always show first page, last page, current page and neighbors.
			if (
				$i === 1 ||
				$i === $total_pages ||
				( $i >= $current_page - $range && $i <= $current_page + $range )
			) {
				$page_url = add_query_arg( 'fd_page', $i, $current_url );
				$active_class = ( $i === $current_page ) ? ' active' : '';
				printf(
					'<a href="%s" class="page-link%s">%d</a>',
					esc_url( $page_url ),
					esc_attr( $active_class ),
					$i
				);
				$show_dots_start = false;
				$show_dots_end = false;
			} else {
				// Show dots for skipped pages.
				if ( $i < $current_page && ! $show_dots_start ) {
					echo '<span class="page-link dots">...</span>';
					$show_dots_start = true;
				} elseif ( $i > $current_page && ! $show_dots_end ) {
					echo '<span class="page-link dots">...</span>';
					$show_dots_end = true;
				}
			}
		}

		// Next button.
		if ( $current_page < $total_pages ) {
			$next_url = add_query_arg( 'fd_page', $current_page + 1, $current_url );
			printf(
				'<a href="%s" class="page-link next-link">&raquo;</a>',
				esc_url( $next_url )
			);
		} else {
			echo '<span class="page-link next-link disabled">&raquo;</span>';
		}

		echo '</div>';
	}
}
