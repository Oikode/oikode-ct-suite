<?php
/**
 * Partial: Dienste-Auswahl (Sektion ?section=dienste).
 * Aufgerufen aus admin/views/daten.php – nutzt $ok_sec_url, $ok_conn, $ok_have.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Sync\ServiceGroupsRepository;
use Oikode\CtSuite\Sync\ServicesRepository;

defined( 'ABSPATH' ) || exit;

$ok_groups      = $ok_have['services'] ? ( new ServiceGroupsRepository() )->all() : [];
$ok_services    = $ok_have['services'] ? ( new ServicesRepository() )->all() : [];
$ok_group_names = [];
foreach ( $ok_groups as $ok_g ) {
	$ok_group_names[ (string) $ok_g->service_group_id ] = $ok_g->name;
}
?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
		<h3><?php esc_html_e( 'Dienst-Gruppen & Dienste', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( empty( $ok_groups ) && empty( $ok_services ) ) : ?>
			<p class="ok-card-detail">
				<?php esc_html_e( 'Noch keine Dienste vorhanden. Unter „Synchronisation" die Gruppen und Dienste von ChurchTools laden.', 'oikode-ct-suite' ); ?>
			</p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_dienste" />
				<input type="hidden" name="okcts_do" value="save_selection" />
				<input type="hidden" name="okcts_section" value="dienste" />
				<?php wp_nonce_field( 'okcts_dienste' ); ?>

				<?php if ( ! empty( $ok_groups ) ) : ?>
					<h4><?php esc_html_e( 'Dienst-Gruppen', 'oikode-ct-suite' ); ?></h4>
					<p class="ok-form-description">
						<?php esc_html_e( 'Ausgewählte Gruppen steuern, welche Dienste überhaupt importiert werden.', 'oikode-ct-suite' ); ?>
					</p>
					<table class="ok-table">
						<thead>
							<tr>
								<th style="width:48px;"></th>
								<th><?php esc_html_e( 'Gruppe', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'CT-ID', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'Alle sichtbar', 'oikode-ct-suite' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $ok_groups as $ok_group ) : ?>
								<?php $ok_gid = (string) $ok_group->service_group_id; ?>
								<tr>
									<td>
										<input type="checkbox" name="service_group_ids[]" value="<?php echo esc_attr( $ok_gid ); ?>" <?php checked( (int) $ok_group->is_selected ); ?> aria-label="<?php echo esc_attr( $ok_group->name ); ?>">
									</td>
									<td><strong><?php echo esc_html( $ok_group->name ); ?></strong></td>
									<td><code><?php echo esc_html( $ok_gid ); ?></code></td>
									<td><?php echo ! empty( $ok_group->view_all ) ? esc_html__( 'Ja', 'oikode-ct-suite' ) : esc_html__( 'Nein', 'oikode-ct-suite' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<?php if ( ! empty( $ok_services ) ) : ?>
					<h4><?php esc_html_e( 'Dienste', 'oikode-ct-suite' ); ?></h4>
					<p class="ok-form-description">
						<?php esc_html_e( 'Nur ausgewählte Dienste werden den Terminen zugeordnet.', 'oikode-ct-suite' ); ?>
					</p>
					<table class="ok-table">
						<thead>
							<tr>
								<th style="width:48px;"></th>
								<th><?php esc_html_e( 'Dienst', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'Gruppe', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'CT-ID', 'oikode-ct-suite' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $ok_services as $ok_service ) : ?>
								<?php $ok_sid = (string) $ok_service->service_id; ?>
								<tr>
									<td>
										<input type="checkbox" name="service_ids[]" value="<?php echo esc_attr( $ok_sid ); ?>" <?php checked( (int) $ok_service->is_selected ); ?> aria-label="<?php echo esc_attr( $ok_service->name ); ?>">
									</td>
									<td>
										<strong><?php echo esc_html( $ok_service->name ); ?></strong>
										<?php if ( ! empty( $ok_service->name_translated ) && $ok_service->name_translated !== $ok_service->name ) : ?>
											<br><span class="ok-form-description"><?php echo esc_html( $ok_service->name_translated ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $ok_group_names[ (string) ( $ok_service->service_group_id ?? '' ) ] ?? '—' ); ?></td>
									<td><code><?php echo esc_html( $ok_sid ); ?></code></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<div style="margin:16px 0;padding:12px;border:1px solid #e5e7eb;border-radius:8px;">
					<label style="display:inline-flex;align-items:center;gap:8px;">
						<input type="checkbox" name="services_persons_enabled" value="1" <?php checked( ! empty( \Oikode\CtSuite\Api\Connection::instance()->get( 'services_persons_enabled', false ) ) ); ?> />
						<strong><?php esc_html_e( 'Personendetails bei Diensten anzeigen', 'oikode-ct-suite' ); ?></strong>
					</label>
					<p class="ok-form-description" style="margin:6px 0 0 26px;">
						<?php esc_html_e( 'Speichert Personen-ID und importiert das ChurchTools-Foto der zugewiesenen Person. Im Frontend erscheint der Name dann als Hover-Karte mit Foto und Dienst (nur bei ausgewählten Diensten). Deaktiviert = nur der Name wird gespeichert.', 'oikode-ct-suite' ); ?>
					</p>
				</div>

				<div class="ok-submit">
					<button type="submit" class="ok-button ok-button-primary">
						<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Auswahl speichern', 'oikode-ct-suite' ); ?>
					</button>
				</div>
			</form>
		<?php endif; ?>
	</div>
	<div class="ok-card-footer">
		<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( $ok_sec_url( 'sync' ) ); ?>">
			<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
			<?php esc_html_e( 'Zum Sync', 'oikode-ct-suite' ); ?>
		</a>
	</div>
</div>
