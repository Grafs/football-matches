<?php
/**
 * Template: Standings Table
 *
 * Displays league standings/table.
 *
 * @package FootballData
 * @var array $standings Array of standings data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="football-table-wrapper">
	<table class="football-table standings-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Pos', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Team', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'P', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'W', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'D', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'L', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'GF', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'GA', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'GD', 'football-data' ); ?></th>
				<th><?php esc_html_e( 'Pts', 'football-data' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $standings as $entry ) : ?>
				<?php
				$position = isset( $entry['position'] ) ? $entry['position'] : '-';
				$team_name = isset( $entry['team']['name'] ) ? $entry['team']['name'] : __( 'N/A', 'football-data' );
				$crest = isset( $entry['team']['crest'] ) ? $entry['team']['crest'] : '';
				$played = isset( $entry['playedGames'] ) ? $entry['playedGames'] : 0;
				$won = isset( $entry['won'] ) ? $entry['won'] : 0;
				$draw = isset( $entry['draw'] ) ? $entry['draw'] : 0;
				$lost = isset( $entry['lost'] ) ? $entry['lost'] : 0;
				$goals_for = isset( $entry['goalsFor'] ) ? $entry['goalsFor'] : 0;
				$goals_against = isset( $entry['goalsAgainst'] ) ? $entry['goalsAgainst'] : 0;
				$goal_diff = isset( $entry['goalDifference'] ) ? $entry['goalDifference'] : 0;
				$points = isset( $entry['points'] ) ? $entry['points'] : 0;

				// Position classes for highlighting
				$position_class = '';
				if ( $position <= 4 ) {
					$position_class = 'position-champions';
				} elseif ( $position <= 6 ) {
					$position_class = 'position-europa';
				} elseif ( $position >= 18 ) {
					$position_class = 'position-relegation';
				}
				?>
				<tr class="<?php echo esc_attr( $position_class ); ?>">
					<td class="standing-position"><?php echo esc_html( $position ); ?></td>
					<td class="team-name">
						<?php if ( $crest ) : ?>
							<img src="<?php echo esc_url( $crest ); ?>" alt="<?php echo esc_attr( $team_name ); ?>" class="team-crest" loading="lazy" />
						<?php endif; ?>
						<span><?php echo esc_html( $team_name ); ?></span>
					</td>
					<td><?php echo esc_html( $played ); ?></td>
					<td><?php echo esc_html( $won ); ?></td>
					<td><?php echo esc_html( $draw ); ?></td>
					<td><?php echo esc_html( $lost ); ?></td>
					<td><?php echo esc_html( $goals_for ); ?></td>
					<td><?php echo esc_html( $goals_against ); ?></td>
					<td class="goal-diff <?php echo $goal_diff >= 0 ? 'positive' : 'negative'; ?>">
						<?php echo esc_html( $goal_diff >= 0 ? '+' . $goal_diff : $goal_diff ); ?>
					</td>
					<td class="standing-points"><strong><?php echo esc_html( $points ); ?></strong></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
