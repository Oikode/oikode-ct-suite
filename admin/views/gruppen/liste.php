<?php
/**
 * Partial: Synchronisierte Gruppen (Gruppen ▸ Synchronisierte Gruppen).
 *
 * Übersicht aller Gruppen mit Auswahl-Status, Flags und Leitern.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Sync\GroupsRepository;
use Oikode\CtSuite\Sync\GroupPersonsRepository;

defined( 'ABSPATH' ) || exit;

$ok_groups = ( new GroupsRepository() )->all();
$ok_persons_repo = new GroupPersonsRepository();
$ok_weekdays = [
	'0' => __( 'Sun', 'oikode-ct-suite' ), '1' => __( 'Mon', 'oikode-ct-suite' ),
	'2' => __( 'Tue', 'oikode-ct-suite' ), '3' => __( 'Wed', 'oikode-ct-suite' ),
	'4' => __( 'Thu', 'oikode-ct-suite' ), '5' => __( 'Fri', 'oikode-ct-suite' ),
	'6' => __( 'Sat', 'oikode-ct-suite' ), '7' => __( 'Sun', 'oikode-ct-suite' ),
];
?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></span>
		<h3><?php esc_html_e( 'Synced groups', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( ! $ok_groups ) : ?>
			<p class="ok-form-description"><?php esc_html_e( 'No groups synced yet.', 'oikode-ct-suite' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="margin-top:6px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Group', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Meeting time', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Leader', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Flags', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Website', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ok_groups as $ok_g ) : ?>
						<?php
						$ok_leaders = $ok_persons_repo->for_group( (int) $ok_g->group_id );
						$ok_flags   = [];
						if ( ! empty( $ok_g->is_hidden ) ) {
							$ok_flags[] = [ __( 'hidden', 'oikode-ct-suite' ), '#b45309' ];
						}
						if ( ! empty( $ok_g->is_public ) ) {
							$ok_flags[] = [ __( 'public', 'oikode-ct-suite' ), '#15803d' ];
						}
						if ( ! empty( $ok_g->note ) ) {
							$ok_flags[] = [ __( 'Description', 'oikode-ct-suite' ), '#64748b' ];
						}
						if ( ! empty( $ok_g->image_url ) ) {
							$ok_flags[] = [ __( 'Image', 'oikode-ct-suite' ), '#64748b' ];
						}
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $ok_g->name ); ?></strong>
								<br><span class="ok-form-description">CT #<?php echo (int) $ok_g->group_id; ?></span>
							</td>
							<td>
								<?php
								$ok_mt = [];
								if ( null !== $ok_g->weekday && '' !== (string) $ok_g->weekday ) {
									$ok_mt[] = $ok_weekdays[ (string) $ok_g->weekday ] ?? (string) $ok_g->weekday;
								}
								if ( ! empty( $ok_g->meeting_time ) ) {
									$ok_mt[] = (string) $ok_g->meeting_time;
								}
								echo esc_html( $ok_mt ? implode( ' ', $ok_mt ) : '–' );
								?>
							</td>
							<td>
								<?php if ( $ok_leaders ) : ?>
									<?php echo esc_html( implode( ', ', array_map( static fn( $l ) => $l->name, $ok_leaders ) ) ); ?>
								<?php else : ?>
									<span class="ok-form-description">–</span>
								<?php endif; ?>
							</td>
							<td>
								<?php foreach ( $ok_flags as [ $ok_fl, $ok_fc ] ) : ?>
									<span style="color:<?php echo esc_attr( $ok_fc ); ?>;font-size:0.85em;margin-right:6px;"><?php echo esc_html( $ok_fl ); ?></span>
								<?php endforeach; ?>
							</td>
							<td>
								<?php if ( ! empty( $ok_g->is_selected ) ) : ?>
									<span style="color:#15803d;font-weight:600;">✓ <?php esc_html_e( 'selected', 'oikode-ct-suite' ); ?></span>
								<?php else : ?>
									<span class="ok-form-description">–</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
