<?php
/**
 * Partial: Zentrale Synchronisation (Sektion ?section=sync).
 * Status aller Sync-Arten (lesbar, kein Roh-JSON) + manuelle Buttons
 * in fester Reihenfolge; Buttons nur bei erfüllten Voraussetzungen.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Sync\CalendarsRepository;
use Oikode\CtSuite\Sync\ServiceGroupsRepository;
use Oikode\CtSuite\Sync\SyncState;

defined( 'ABSPATH' ) || exit;

// Deutsche Beschriftungen für die Sync-Statistiken (pro Sync-Art).
$ok_stat_labels = [
	'service_groups' => [
		'total'    => __( 'gefunden', 'oikode-ct-suite' ),
		'inserted' => __( 'neu', 'oikode-ct-suite' ),
		'updated'  => __( 'aktualisiert', 'oikode-ct-suite' ),
		'errors'   => __( 'Fehler', 'oikode-ct-suite' ),
	],
	'services' => [
		'total'    => __( 'gefunden', 'oikode-ct-suite' ),
		'inserted' => __( 'neu', 'oikode-ct-suite' ),
		'updated'  => __( 'aktualisiert', 'oikode-ct-suite' ),
		'skipped'  => __( 'übersprungen', 'oikode-ct-suite' ),
		'errors'   => __( 'Fehler', 'oikode-ct-suite' ),
	],
	'calendars' => [
		'total'    => __( 'gefunden', 'oikode-ct-suite' ),
		'inserted' => __( 'neu', 'oikode-ct-suite' ),
		'updated'  => __( 'aktualisiert', 'oikode-ct-suite' ),
		'errors'   => __( 'Fehler', 'oikode-ct-suite' ),
	],
	'events' => [
		'calendars_processed' => __( 'Kalender', 'oikode-ct-suite' ),
		'appointments_found'  => __( 'Termine gefunden', 'oikode-ct-suite' ),
		'events_inserted'     => __( 'neu', 'oikode-ct-suite' ),
		'events_updated'      => __( 'aktualisiert', 'oikode-ct-suite' ),
		'events_skipped'      => __( 'übersprungen', 'oikode-ct-suite' ),
		'services_imported'   => __( 'Dienste zugeordnet', 'oikode-ct-suite' ),
		'errors'              => __( 'Fehler', 'oikode-ct-suite' ),
	],
];

// Sync-Aktionen in empfohlener Reihenfolge: do, Label, Beschreibung,
// Ziel-Sektion für den Redirect, Voraussetzung (null = immer).
$ok_groups_selected = ( new ServiceGroupsRepository() )->count_selected();
$ok_cals_selected   = count( ( new CalendarsRepository() )->selected_ids() );

$ok_sync_actions = [
	'sync_service_groups' => [
		'label'       => __( 'Gruppen synchronisieren', 'oikode-ct-suite' ),
		'description' => __( 'Dienst-Gruppen aus ChurchTools laden.', 'oikode-ct-suite' ),
		'page'        => 'dienste',
		'prereq'      => $ok_conn->is_configured() ? null : __( 'ChurchTools-Verbindung fehlt', 'oikode-ct-suite' ),
	],
	'sync_services' => [
		'label'       => __( 'Dienste synchronisieren', 'oikode-ct-suite' ),
		'description' => __( 'Dienste aus den ausgewählten Gruppen laden.', 'oikode-ct-suite' ),
		'page'        => 'dienste',
		'prereq'      => ! $ok_conn->is_configured()
			? __( 'ChurchTools-Verbindung fehlt', 'oikode-ct-suite' )
			: ( $ok_groups_selected < 1 ? __( 'Zuerst Dienst-Gruppen auswählen', 'oikode-ct-suite' ) : null ),
	],
	'sync_calendars' => [
		'label'       => __( 'Kalender synchronisieren', 'oikode-ct-suite' ),
		'description' => __( 'Kalenderliste aus ChurchTools laden.', 'oikode-ct-suite' ),
		'page'        => 'kalender',
		'prereq'      => $ok_conn->is_configured() ? null : __( 'ChurchTools-Verbindung fehlt', 'oikode-ct-suite' ),
	],
	'sync_events' => [
		'label'       => __( 'Termine synchronisieren', 'oikode-ct-suite' ),
		'description' => __( 'Termine der ausgewählten Kalender laden und Dienste zuordnen.', 'oikode-ct-suite' ),
		'page'        => 'termine',
		'prereq'      => ! $ok_conn->is_configured()
			? __( 'ChurchTools-Verbindung fehlt', 'oikode-ct-suite' )
			: ( $ok_cals_selected < 1 ? __( 'Zuerst Kalender auswählen', 'oikode-ct-suite' ) : null ),
	],
];
?>
<div class="ok-grid ok-grid-2">

	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg></span>
			<h3><?php esc_html_e( 'Letzte Synchronisation', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<table class="ok-form-table">
				<?php foreach ( [
					'service_groups' => __( 'Dienst-Gruppen', 'oikode-ct-suite' ),
					'services'       => __( 'Dienste', 'oikode-ct-suite' ),
					'calendars'      => __( 'Kalender', 'oikode-ct-suite' ),
					'events'         => __( 'Termine', 'oikode-ct-suite' ),
				] as $ok_kind => $ok_label ) : ?>
					<?php
					$ok_last  = SyncState::last_sync( $ok_kind );
					$ok_stats = SyncState::stats( $ok_kind );
					$ok_parts = [];
					if ( is_array( $ok_stats ) ) {
						foreach ( ( $ok_stat_labels[ $ok_kind ] ?? [] ) as $ok_key => $ok_sl ) {
							$ok_val = $ok_stats[ $ok_key ] ?? null;
							if ( null === $ok_val || ( 'errors' !== $ok_key && 0 === (int) $ok_val ) ) {
								continue;
							}
							$ok_parts[] = (int) $ok_val . ' ' . $ok_sl;
						}
					}
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $ok_label ); ?></th>
						<td>
							<?php if ( $ok_last ) : ?>
								<?php echo esc_html( mysql2date( 'd.m.Y H:i', $ok_last ) ); ?>
								<?php if ( $ok_parts ) : ?>
									<span class="ok-form-description">(<?php echo esc_html( implode( ' · ', $ok_parts ) ); ?>)</span>
								<?php endif; ?>
							<?php else : ?>
								<span class="ok-badge ok-badge-secondary"><?php esc_html_e( 'Noch nie synchronisiert', 'oikode-ct-suite' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>
		<div class="ok-card-footer">
			<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=cron' ) ); ?>">
				<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
				<?php esc_html_e( 'Automatische Synchronisation', 'oikode-ct-suite' ); ?>
			</a>
		</div>
	</div>

	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></span>
			<h3><?php esc_html_e( 'Jetzt synchronisieren', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<?php if ( ! $ok_conn->is_configured() ) : ?>
				<p class="ok-card-detail">
					<?php
					printf(
						/* translators: %s: Link zu den Einstellungen */
						esc_html__( 'Bitte zuerst die ChurchTools-Verbindung in den %s konfigurieren.', 'oikode-ct-suite' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=tenant' ) ) . '">' . esc_html__( 'Einstellungen', 'oikode-ct-suite' ) . '</a>'
					);
					?>
				</p>
			<?php else : ?>
				<p class="ok-card-detail">
					<?php esc_html_e( 'Empfohlene Reihenfolge: zuerst Dienst-Gruppen und Dienste laden, dann Kalender auswählen und die Termine synchronisieren – dabei werden die ausgewählten Dienste den Terminen zugeordnet.', 'oikode-ct-suite' ); ?>
				</p>
				<table class="ok-table">
					<tbody>
						<?php foreach ( $ok_sync_actions as $ok_do => $ok_action ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $ok_action['label'] ); ?></strong><br>
									<span class="ok-form-description"><?php echo esc_html( $ok_action['description'] ); ?></span>
								</td>
								<td style="text-align:right;white-space:nowrap;">
									<?php if ( null !== $ok_action['prereq'] ) : ?>
										<span class="ok-form-description"><?php echo esc_html( $ok_action['prereq'] ); ?></span>
									<?php else : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
											<input type="hidden" name="action" value="okcts_sync" />
											<input type="hidden" name="okcts_do" value="<?php echo esc_attr( $ok_do ); ?>" />
											<input type="hidden" name="okcts_page" value="<?php echo esc_attr( $ok_action['page'] ); ?>" />
											<input type="hidden" name="okcts_section" value="sync" />
											<?php wp_nonce_field( 'okcts_sync' ); ?>
											<button type="submit" class="ok-button ok-button-secondary ok-button-small">
												<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
												<?php esc_html_e( 'Synchronisieren', 'oikode-ct-suite' ); ?>
											</button>
										</form>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>

</div>
