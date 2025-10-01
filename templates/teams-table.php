<?php
/**
 * Template: Teams Table
 *
 * Displays list of teams.
 *
 * @package FootballData
 * @var array $teams Array of team data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="football-table-wrapper">
	<table class="football-table teams-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Team', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Founded', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Venue', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Website', 'football-data' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $teams as $team ) : ?>
				<?php
				$name = isset( $team['name'] ) ? $team['name'] : __( 'N/A', 'football-data' );
				$short_name = isset( $team['shortName'] ) ? $team['shortName'] : $name;
				$crest = isset( $team['crest'] ) ? $team['crest'] : '';
				$founded = isset( $team['founded'] ) ? $team['founded'] : '-';
				$venue = isset( $team['venue'] ) ? $team['venue'] : '-';
				$website = isset( $team['website'] ) ? $team['website'] : '';
				?>
				<tr>
					<td class="team-name" data-label="<?php esc_attr_e( 'Team', 'football-data' ); ?>">
						<?php if ( $crest ) : ?>
							<img src="<?php echo esc_url( $crest ); ?>" alt="<?php echo esc_attr( $name ); ?>" class="team-crest" loading="lazy" />
						<?php endif; ?>
						<span class="name-full"><?php echo esc_html( $name ); ?></span>
					</td>
					<td class="team-founded" data-label="<?php esc_attr_e( 'Founded', 'football-data' ); ?>"><?php echo esc_html( $founded ); ?></td>
					<td class="team-venue" data-label="<?php esc_attr_e( 'Venue', 'football-data' ); ?>"><?php echo esc_html( $venue ); ?></td>
					<td class="team-website" data-label="<?php esc_attr_e( 'Website', 'football-data' ); ?>">
						<?php if ( $website ) : ?>
							<a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Visit', 'football-data' ); ?>
							</a>
						<?php else : ?>
							-
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
