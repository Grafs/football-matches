<?php
/**
 * Template: Top Scorers Table
 *
 * Displays top scorers list.
 *
 * @package FootballData
 * @var array $scorers Array of scorer data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="football-table-wrapper">
	<table class="football-table scorers-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Rank', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Player', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Team', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Goals', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Assists', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Penalties', 'football-data' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php
			$rank = 1;
			foreach ( $scorers as $scorer ) :
				?>
				<?php
				$player_name = isset( $scorer['player']['name'] ) ? $scorer['player']['name'] : __( 'N/A', 'football-data' );
				$team_name = isset( $scorer['team']['name'] ) ? $scorer['team']['name'] : '-';
				$team_crest = isset( $scorer['team']['crest'] ) ? $scorer['team']['crest'] : '';
				$goals = isset( $scorer['goals'] ) ? $scorer['goals'] : 0;
				$assists = isset( $scorer['assists'] ) ? $scorer['assists'] : 0;
				$penalties = isset( $scorer['penalties'] ) ? $scorer['penalties'] : 0;
				?>
				<tr>
					<td class="scorer-rank"><?php echo esc_html( $rank ); ?></td>
					<td class="player-name">
						<strong><?php echo esc_html( $player_name ); ?></strong>
					</td>
					<td class="team-name">
						<?php if ( $team_crest ) : ?>
							<img src="<?php echo esc_url( $team_crest ); ?>" alt="<?php echo esc_attr( $team_name ); ?>" class="team-crest" loading="lazy" />
						<?php endif; ?>
						<span><?php echo esc_html( $team_name ); ?></span>
					</td>
					<td class="scorer-goals"><strong><?php echo esc_html( $goals ); ?></strong></td>
					<td class="scorer-assists"><?php echo esc_html( $assists ); ?></td>
					<td class="scorer-penalties"><?php echo esc_html( $penalties ); ?></td>
				</tr>
				<?php
				$rank++;
			endforeach;
			?>
		</tbody>
	</table>
</div>
