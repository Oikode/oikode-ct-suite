<?php
/**
 * Partial: Beiträge-Konfiguration (Beiträge ▸ Konfiguration).
 *
 * Master-Schalter, Zieltyp (CPT/Beitrag/Seite), Quell-Gruppen-Auswahl
 * und manueller Sync-Trigger mit Statistik.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Api\Connection as ApiConnection;
use Oikode\CtSuite\Sync\GroupsRepository;
use Oikode\CtSuite\Sync\CtPostsRepository;
use Oikode\CtSuite\Sync\SyncState;

defined( 'ABSPATH' ) || exit;

$ok_settings   = ApiConnection::instance()->settings();
$ok_enabled    = ! empty( $ok_settings['posts_enabled'] );
$ok_target     = (string) ( $ok_settings['posts_target_type'] ?? 'cpt' );
$ok_source_ids = array_map( 'absint', (array) ( $ok_settings['posts_group_ids'] ?? [] ) );
$ok_ct_groups  = ( new GroupsRepository() )->all();
$ok_mapped     = count( ( new CtPostsRepository() )->all() );
$ok_last       = SyncState::last_sync( 'posts' );
$ok_stats      = SyncState::stats( 'posts' );

// Rückfrage nach Deaktivierung: Bestandsdaten löschen oder behalten?
$ok_cleanup_ask = '1' === ( isset( $_GET['cleanup_ask'] ) ? sanitize_key( wp_unslash( $_GET['cleanup_ask'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<?php if ( $ok_cleanup_ask && $ok_mapped > 0 ) : ?>
<div class="ok-card ok-card-wide" style="border-color:#f59e0b;">
	<div class="ok-card-body">
		<h4 style="margin-top:0;"><?php esc_html_e( 'Synchronisation deaktiviert – was mit den Daten?', 'oikode-ct-suite' ); ?></h4>
		<p>
			<?php
			printf(
				/* translators: %d: Anzahl importierter Beiträge */
				esc_html__( 'Es sind noch %d importierte Beiträge vorhanden. Löschen entfernt die WordPress-Beiträge endgültig (Bilder bleiben in der Mediathek); ein erneuter Sync kann alles wiederherstellen. Behalten lässt alles unverändert bestehen.', 'oikode-ct-suite' ),
				(int) $ok_mapped
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;">
			<input type="hidden" name="action" value="okcts_beitraege" />
			<input type="hidden" name="okcts_do" value="cleanup_data" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_beitraege' ); ?>
			<button type="submit" name="cleanup_decision" value="delete" class="ok-button" style="background:#b91c1c;color:#fff;border-color:#b91c1c;">
				<?php esc_html_e( 'Beiträge endgültig löschen', 'oikode-ct-suite' ); ?>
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
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5h10M11 9h7M11 13h4M3 5v14l3.5-2L10 19V5l-3.5 2z"/></svg></span>
		<h3><?php esc_html_e( 'Beitrags-Synchronisation', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description">
			<?php esc_html_e( 'Beiträge aus den gewählten ChurchTools-Gruppen werden als native WordPress-Beiträge angelegt: erstes Bild als Beitragsbild, weitere Bilder als Galerie, Text als Absätze (Gutenberg-Blöcke). Die Auswahl der Quell-Gruppen ist die Publikationsentscheidung – der Autor wird nicht übernommen.', 'oikode-ct-suite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_beitraege" />
			<input type="hidden" name="okcts_do" value="save_config" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_beitraege' ); ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Synchronisation', 'oikode-ct-suite' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="posts_enabled" value="1" <?php checked( $ok_enabled ); ?> />
							<?php esc_html_e( 'Beiträge synchronisieren', 'oikode-ct-suite' ); ?>
						</label>
						<p class="ok-form-description"><?php esc_html_e( 'Ausgeschaltet bleiben bereits importierte Beiträge bestehen, es werden aber keine Aktualisierungen mehr geholt.', 'oikode-ct-suite' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Beiträge anlegen als', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php
						$ok_targets = [
							'cpt'  => __( 'CT-Beitrag (eigener Inhaltstyp „ct_beitrag", Archiv unter /aktuelles/)', 'oikode-ct-suite' ),
							'post' => __( 'Beitrag (nativer WordPress-Blog)', 'oikode-ct-suite' ),
							'page' => __( 'Seite', 'oikode-ct-suite' ),
						];
						foreach ( $ok_targets as $ok_tkey => $ok_tlabel ) :
							?>
							<label style="display:block;margin:3px 0;">
								<input type="radio" name="posts_target_type" value="<?php echo esc_attr( $ok_tkey ); ?>" <?php checked( $ok_target, $ok_tkey ); ?> />
								<?php echo esc_html( $ok_tlabel ); ?>
							</label>
						<?php endforeach; ?>
						<p class="ok-form-description"><?php esc_html_e( 'Empfehlung: eigener Inhaltstyp – sauber getrennt vom Blog. Ein Wechsel legt bestehende Beiträge nicht automatisch um.', 'oikode-ct-suite' ); ?></p>
					</td>
				</tr>
				<?php if ( 'post' === $ok_target ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Kategorien', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php
						$ok_cat_ids = array_map( 'absint', (array) ( $ok_settings['posts_category_ids'] ?? [] ) );
						$ok_cats    = get_categories( [ 'hide_empty' => false ] );
						?>
						<?php if ( $ok_cats ) : ?>
							<?php foreach ( $ok_cats as $ok_cat ) : ?>
								<label style="display:block;margin:3px 0;">
									<input type="checkbox" name="posts_category_ids[]" value="<?php echo (int) $ok_cat->term_id; ?>" <?php checked( in_array( (int) $ok_cat->term_id, $ok_cat_ids, true ) ); ?> />
									<?php echo esc_html( $ok_cat->name ); ?>
								</label>
							<?php endforeach; ?>
							<p class="ok-form-description"><?php esc_html_e( 'Importierte Beiträge bekommen die angehakten WordPress-Kategorien zugeordnet (wirkt nur bei Zieltyp „Beitrag").', 'oikode-ct-suite' ); ?></p>
						<?php else : ?>
							<p class="ok-form-description"><?php esc_html_e( 'Keine Kategorien vorhanden.', 'oikode-ct-suite' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Quell-Gruppen', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php if ( $ok_ct_groups ) : ?>
							<?php foreach ( $ok_ct_groups as $ok_g ) : ?>
								<label style="display:block;margin:3px 0;">
									<input type="checkbox" name="posts_group_ids[]" value="<?php echo (int) $ok_g->group_id; ?>" <?php checked( in_array( (int) $ok_g->group_id, $ok_source_ids, true ) ); ?> />
									<strong><?php echo esc_html( $ok_g->name ); ?></strong>
									<?php if ( ! empty( $ok_g->is_hidden ) ) : ?>
										<span class="ok-form-description">(<?php esc_html_e( 'in CT versteckt', 'oikode-ct-suite' ); ?>)</span>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
							<p class="ok-form-description"><?php esc_html_e( 'Nur Beiträge der angehakten Gruppen werden importiert. Tipp: In ChurchTools eignet sich eine eigene Gruppe (z. B. „Homepage") als redaktioneller Sammelpunkt für Website-Beiträge.', 'oikode-ct-suite' ); ?></p>
						<?php else : ?>
							<p class="ok-form-description">
								<?php
								printf(
									/* translators: %s: Link zum Kalender-&-Termine-Bereich */
									esc_html__( 'Noch keine Gruppen synchronisiert – bitte zuerst unter %s das Gruppenverzeichnis laden.', 'oikode-ct-suite' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_DATA . '&section=sync' ) ) . '">' . esc_html__( 'Synchronisation', 'oikode-ct-suite' ) . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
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
					/* translators: 1: Zeitpunkt, 2: Anzahl importierter Beiträge */
					esc_html__( 'Letzte Synchronisation: %1$s – %2$d Beiträge in der Datenbank.', 'oikode-ct-suite' ),
					esc_html( $ok_last ),
					(int) $ok_mapped
				);
				?>
			</p>
			<?php if ( is_array( $ok_stats ) ) : ?>
				<p class="ok-form-description">
					<?php
					$ok_parts = [];
					foreach ( [
						'posts_created' => __( 'neu', 'oikode-ct-suite' ),
						'posts_updated' => __( 'aktualisiert', 'oikode-ct-suite' ),
						'posts_skipped' => __( 'unverändert', 'oikode-ct-suite' ),
						'posts_expired' => __( 'zurückgezogen', 'oikode-ct-suite' ),
						'posts_removed' => __( 'entfernt', 'oikode-ct-suite' ),
						'errors'        => __( 'Fehler', 'oikode-ct-suite' ),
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
			<input type="hidden" name="okcts_do" value="sync_posts" />
			<input type="hidden" name="okcts_page" value="beitraege" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_sync' ); ?>
			<button type="submit" class="ok-button ok-button-secondary" <?php disabled( ! $ok_enabled || ! $ok_source_ids ); ?>>
				<?php esc_html_e( 'Beiträge jetzt synchronisieren', 'oikode-ct-suite' ); ?>
			</button>
			<?php if ( ! $ok_enabled || ! $ok_source_ids ) : ?>
				<p class="ok-form-description"><?php esc_html_e( 'Zum Sync bitte oben die Synchronisation einschalten und mindestens eine Quell-Gruppe wählen.', 'oikode-ct-suite' ); ?></p>
			<?php endif; ?>
		</form>
	</div>
</div>
