<?php
/**
 * Template: Matches Table
 *
 * Displays list of football matches.
 *
 * @package FootballData
 * @var array $matches Array of match data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="football-table-wrapper">
	<table class="football-table matches-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Date', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Home Team', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Score', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Away Team', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Status', 'football-data' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $matches as $match ) : ?>
				<?php
				$home_team = isset( $match['homeTeam']['name'] ) ? $match['homeTeam']['name'] : __( 'N/A', 'football-data' );
				$away_team = isset( $match['awayTeam']['name'] ) ? $match['awayTeam']['name'] : __( 'N/A', 'football-data' );
				$home_crest = isset( $match['homeTeam']['crest'] ) ? $match['homeTeam']['crest'] : '';
				$away_crest = isset( $match['awayTeam']['crest'] ) ? $match['awayTeam']['crest'] : '';
				$status = isset( $match['status'] ) ? $match['status'] : 'SCHEDULED';
				$utc_date = isset( $match['utcDate'] ) ? $match['utcDate'] : '';

				// Format date
				$formatted_date = '';
				if ( $utc_date ) {
					$timestamp = strtotime( $utc_date );
					$formatted_date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
				}

				// Score
				$score_display = '-';
				if ( 'FINISHED' === $status || 'IN_PLAY' === $status ) {
					$home_score = isset( $match['score']['fullTime']['home'] ) ? $match['score']['fullTime']['home'] : 0;
					$away_score = isset( $match['score']['fullTime']['away'] ) ? $match['score']['fullTime']['away'] : 0;
					$score_display = $home_score . ' : ' . $away_score;
				}

				// Status label
				$status_labels = array(
					'SCHEDULED' => __( 'Scheduled', 'football-data' ),
					'LIVE'      => __( 'Live', 'football-data' ),
					'IN_PLAY'   => __( 'In Play', 'football-data' ),
					'PAUSED'    => __( 'Paused', 'football-data' ),
					'FINISHED'  => __( 'Finished', 'football-data' ),
					'POSTPONED' => __( 'Postponed', 'football-data' ),
					'CANCELLED' => __( 'Cancelled', 'football-data' ),
				);
				$status_label = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : $status;
				?>
				<tr class="match-status-<?php echo esc_attr( strtolower( $status ) ); ?>">
					<td class="match-date"><?php echo esc_html( $formatted_date ); ?></td>
					<td class="team-home">
						<?php if ( $home_crest ) : ?>
							<img src="<?php echo esc_url( $home_crest ); ?>" alt="<?php echo esc_attr( $home_team ); ?>" class="team-crest" loading="lazy" />
						<?php endif; ?>
						<span><?php echo esc_html( $home_team ); ?></span>
					</td>
					<td class="match-score"><?php echo esc_html( $score_display ); ?></td>
					<td class="team-away">
						<?php if ( $away_crest ) : ?>
							<img src="<?php echo esc_url( $away_crest ); ?>" alt="<?php echo esc_attr( $away_team ); ?>" class="team-crest" loading="lazy" />
						<?php endif; ?>
						<span><?php echo esc_html( $away_team ); ?></span>
					</td>
					<td class="match-status">
						<span class="status-badge status-<?php echo esc_attr( strtolower( $status ) ); ?>">
							<?php echo esc_html( $status_label ); ?>
						</span>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
