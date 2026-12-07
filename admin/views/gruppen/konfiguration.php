<?php
/**
 * Partial: Gruppen-Konfiguration (Gruppen ▸ Einstellungen & Auswahl).
 *
 * Master-Schalter Stammdaten + Leiter/Personen, Auswahl der Website-
 * Gruppen, manueller Sync-Trigger mit Statistik. Übernimmt die frühere
 * Auswahl aus „Kalender & Termine ▸ Gruppen" (gleiche Datenbasis).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Api\Connection as ApiConnection;
use Oikode\CtSuite\Sync\GroupsRepository;
use Oikode\CtSuite\Sync\GroupPersonsRepository;
use Oikode\CtSuite\Sync\SyncState;

defined( 'ABSPATH' ) || exit;

$ok_gsettings = ApiConnection::instance()->settings();
$ok_enabled   = ! empty( $ok_gsettings['groups_enabled'] );
$ok_persons   = ! empty( $ok_gsettings['groups_persons_enabled'] );
$ok_groups    = ( new GroupsRepository() )->all();
$ok_leaders_n = ( new GroupPersonsRepository() )->count();
$ok_last      = SyncState::last_sync( 'groups' );
$ok_stats     = SyncState::stats( 'groups' );

// Rückfrage nach Deaktivierung: Bestandsdaten löschen oder behalten?
$ok_cleanup_ask = '1' === ( isset( $_GET['cleanup_ask'] ) ? sanitize_key( wp_unslash( $_GET['cleanup_ask'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<?php if ( $ok_cleanup_ask && $ok_groups ) : ?>
<div class="ok-card ok-card-wide" style="border-color:#f59e0b;">
	<div class="ok-card-body">
		<h4 style="margin-top:0;"><?php esc_html_e( 'Synchronisation deaktiviert – was mit den Daten?', 'oikode-ct-suite' ); ?></h4>
		<p>
			<?php
			printf(
				/* translators: 1: Anzahl Gruppen, 2: Anzahl Leiter */
				esc_html__( 'Es sind noch %1$d Gruppen und %2$d Leiter/Kontaktpersonen gespeichert. Löschen entfernt alle Gruppendaten inklusive der Auswahl (Fotos bleiben in der Mediathek); ein erneuter Sync stellt die Stammdaten wieder her. Behalten lässt alles unverändert bestehen.', 'oikode-ct-suite' ),
				count( $ok_groups ),
				(int) $ok_leaders_n
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;">
			<input type="hidden" name="action" value="okcts_gruppen" />
			<input type="hidden" name="okcts_do" value="cleanup_data" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_gruppen' ); ?>
			<button type="submit" name="cleanup_decision" value="delete" class="ok-button" style="background:#b91c1c;color:#fff;border-color:#b91c1c;">
				<?php esc_html_e( 'Gruppendaten endgültig löschen', 'oikode-ct-suite' ); ?>
			</button>
			<button type="submit" name="cleanup_decision" value="keep" class="ok-button ok-button-secondary">
				<?php esc_html_e( 'Daten behalten', 'oikode-ct-suite' ); ?>
			</button>
		</form>
	</div>
</div>
<?php endif; ?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
		<h3><?php esc_html_e( 'Gruppen-Synchronisation', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_gruppen" />
			<input type="hidden" name="okcts_do" value="save_config" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_gruppen' ); ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Stammdaten', 'oikode-ct-suite' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="groups_enabled" value="1" <?php checked( $ok_enabled ); ?> />
							<?php esc_html_e( 'Gruppen-Stammdaten synchronisieren (Name, Beschreibung, Treffzeit, Bild)', 'oikode-ct-suite' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Leiter/Personen', 'oikode-ct-suite' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="groups_persons_enabled" value="1" <?php checked( $ok_persons ); ?> />
							<?php esc_html_e( 'Leiter und Kontaktpersonen synchronisieren (Name, Rolle, Foto)', 'oikode-ct-suite' ); ?>
						</label>
						<p class="ok-form-description">
							<?php esc_html_e( 'Nur Personen mit Leiter-Rolle, nur aktive Mitglieder, nur aus unten ausgewählten Gruppen. Einfache Mitglieder werden grundsätzlich nicht synchronisiert. Beim Ausschalten werden gespeicherte Personendaten entfernt.', 'oikode-ct-suite' ); ?>
							<?php if ( $ok_persons ) : ?>
								<strong><?php printf( esc_html__( 'Aktuell gespeichert: %d Leiter.', 'oikode-ct-suite' ), (int) $ok_leaders_n ); ?></strong>
							<?php endif; ?>
						</p>
					</td>
				</tr>
				<?php if ( $ok_groups ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Auf der Website zeigen', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php foreach ( $ok_groups as $ok_g ) : ?>
							<label style="display:block;margin:3px 0;">
								<input type="checkbox" name="group_ids[]" value="<?php echo (int) $ok_g->group_id; ?>" <?php checked( ! empty( $ok_g->is_selected ) ); ?> />
								<strong><?php echo esc_html( $ok_g->name ); ?></strong>
								<?php if ( ! empty( $ok_g->is_hidden ) ) : ?>
									<span class="ok-form-description">(<?php esc_html_e( 'in CT versteckt', 'oikode-ct-suite' ); ?>)</span>
								<?php endif; ?>
								<?php if ( ! empty( $ok_g->is_public ) ) : ?>
									<span class="ok-form-description" style="color:#15803d;">· <?php esc_html_e( 'öffentliche Anmeldung in CT aktiv', 'oikode-ct-suite' ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $ok_g->meeting_time ) || null !== $ok_g->weekday ) : ?>
									<span class="ok-form-description">· <?php echo esc_html( trim( (string) $ok_g->weekday . ' ' . (string) $ok_g->meeting_time ) ); ?></span>
								<?php endif; ?>
							</label>
						<?php endforeach; ?>
						<p class="ok-form-description"><?php esc_html_e( 'Die Auswahl ist die Publikationsentscheidung: Was hier angehakt ist, darf im Verzeichnis erscheinen – und nur aus diesen Gruppen werden Leiter synchronisiert.', 'oikode-ct-suite' ); ?></p>
					</td>
				</tr>
				<?php else : ?>
				<tr>
					<td colspan="2">
						<p class="ok-form-description"><?php esc_html_e( 'Noch keine Gruppen synchronisiert – unten einmal synchronisieren.', 'oikode-ct-suite' ); ?></p>
					</td>
				</tr>
				<?php endif; ?>
			</table>
			<p class="submit">
				<button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Speichern', 'oikode-ct-suite' ); ?></button>
			</p>
		</form>
	</div>
</div>

<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg></span>
		<h3><?php esc_html_e( 'Synchronisation', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( $ok_last ) : ?>
			<p>
				<?php
				printf(
					/* translators: 1: Zeitpunkt, 2: Anzahl Gruppen */
					esc_html__( 'Letzte Synchronisation: %1$s – %2$d Gruppen in der Datenbank.', 'oikode-ct-suite' ),
					esc_html( $ok_last ),
					count( $ok_groups )
				);
				?>
			</p>
			<?php if ( is_array( $ok_stats ) ) : ?>
				<p class="ok-form-description">
					<?php
					$ok_parts = [];
					foreach ( [
						'groups_synced'  => __( 'Gruppen', 'oikode-ct-suite' ),
						'persons_synced' => __( 'Leiter', 'oikode-ct-suite' ),
						'groups_removed' => __( 'entfernt', 'oikode-ct-suite' ),
						'errors'         => __( 'Fehler', 'oikode-ct-suite' ),
					] as $ok_key => $ok_label ) {
						$ok_val = (int) ( $ok_stats[ $ok_key ] ?? 0 );
						if ( $ok_val > 0 || 'errors' === $ok_key ) {
							$ok_parts[] = $ok_val . ' ' . $ok_label;
						}
					}
					echo esc_html( implode( ' · ', $ok_parts ) );
					?>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="ok-form-description"><?php esc_html_e( 'Noch nie synchronisiert.', 'oikode-ct-suite' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
			<input type="hidden" name="action" value="okcts_sync" />
			<input type="hidden" name="okcts_do" value="sync_groups" />
			<input type="hidden" name="okcts_page" value="gruppen" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_sync' ); ?>
			<button type="submit" class="ok-button ok-button-secondary" <?php disabled( ! $ok_enabled ); ?>>
				<?php esc_html_e( 'Gruppen jetzt synchronisieren', 'oikode-ct-suite' ); ?>
			</button>
		</form>
	</div>
</div>
