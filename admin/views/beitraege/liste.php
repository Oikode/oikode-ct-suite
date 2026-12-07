<?php
/**
 * Partial: Importierte Beiträge (Beiträge ▸ Importierte Beiträge).
 *
 * Liste der CT-↔-WP-Zuordnungen mit Status, Ablaufdatum und Links
 * zum WordPress-Beitrag (Bearbeiten/Anschauen).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Sync\CtPostsRepository;
use Oikode\CtSuite\Sync\GroupsRepository;

defined( 'ABSPATH' ) || exit;

$ok_rows   = ( new CtPostsRepository() )->all();
$ok_groups = [];
foreach ( ( new GroupsRepository() )->all() as $ok_g ) {
	$ok_groups[ (int) $ok_g->group_id ] = (string) $ok_g->name;
}
?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></span>
		<h3><?php esc_html_e( 'Importierte Beiträge', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( ! $ok_rows ) : ?>
			<p class="ok-form-description"><?php esc_html_e( 'Noch keine Beiträge importiert.', 'oikode-ct-suite' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="margin-top:6px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Beitrag', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'CT-Gruppe', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Veröffentlicht', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Ablauf', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Status', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Aktionen', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ok_rows as $ok_row ) : ?>
						<?php
						$ok_post   = $ok_row->wp_post_id ? get_post( (int) $ok_row->wp_post_id ) : null;
						$ok_status = $ok_post ? $ok_post->post_status : 'missing';
						$ok_status_labels = [
							'publish' => [ __( 'veröffentlicht', 'oikode-ct-suite' ), '#15803d' ],
							'draft'   => [ __( 'zurückgezogen', 'oikode-ct-suite' ), '#b45309' ],
							'trash'   => [ __( 'Papierkorb', 'oikode-ct-suite' ), '#b91c1c' ],
							'missing' => [ __( 'WP-Beitrag fehlt', 'oikode-ct-suite' ), '#b91c1c' ],
						];
						[ $ok_st_label, $ok_st_color ] = $ok_status_labels[ $ok_status ] ?? [ $ok_status, '#64748b' ];
						$ok_expired = $ok_row->expiration_date && '0000-00-00 00:00:00' !== $ok_row->expiration_date && strtotime( (string) $ok_row->expiration_date ) < time();
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $ok_post ? $ok_post->post_title : __( '(kein Titel)', 'oikode-ct-suite' ) ); ?></strong>
								<br><span class="ok-form-description">CT #<?php echo (int) $ok_row->ct_post_id; ?> · WP #<?php echo (int) $ok_row->wp_post_id; ?></span>
							</td>
							<td><?php echo esc_html( $ok_groups[ (int) $ok_row->ct_group_id ] ?? '#' . $ok_row->ct_group_id ); ?></td>
							<td><?php echo esc_html( $ok_row->published_date ? wp_date( 'd.m.Y H:i', strtotime( (string) $ok_row->published_date ) ) : '–' ); ?></td>
							<td>
								<?php if ( $ok_row->expiration_date && '0000-00-00 00:00:00' !== $ok_row->expiration_date ) : ?>
									<span style="<?php echo $ok_expired ? 'color:#b91c1c;font-weight:600;' : ''; ?>">
										<?php echo esc_html( wp_date( 'd.m.Y', strtotime( (string) $ok_row->expiration_date ) ) ); ?>
										<?php echo $ok_expired ? esc_html__( '(abgelaufen)', 'oikode-ct-suite' ) : ''; ?>
									</span>
								<?php else : ?>
									–
								<?php endif; ?>
							</td>
							<td><span style="color:<?php echo esc_attr( $ok_st_color ); ?>;font-weight:600;"><?php echo esc_html( $ok_st_label ); ?></span></td>
							<td>
								<?php if ( $ok_post ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( (int) $ok_row->wp_post_id ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'oikode-ct-suite' ); ?></a>
									<?php if ( 'publish' === $ok_status ) : ?>
										· <a href="<?php echo esc_url( get_permalink( (int) $ok_row->wp_post_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ansehen', 'oikode-ct-suite' ); ?></a>
									<?php endif; ?>
								<?php else : ?>
									–
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="ok-form-description" style="margin-top:10px;">
				<?php esc_html_e( 'Hinweis: Beiträge werden beim Sync überschrieben, solange sie in ChurchTools geändert werden. Manuelle Bearbeitungen in WordPress gehen beim nächsten Update des CT-Beitrags verloren.', 'oikode-ct-suite' ); ?>
			</p>
		<?php endif; ?>
	</div>
</div>
