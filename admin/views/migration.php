<?php
/**
 * View: Migration – Unterschiede zum Alt-Plugin (churchtools-suite).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Migration\Migrator;

defined( 'ABSPATH' ) || exit;

$okcts_mig_detected = Migrator::legacy_detected();
$okcts_mig_active   = Migrator::legacy_plugin_active();
$okcts_mig_scan     = $okcts_mig_detected ? Migrator::scan() : null;
$okcts_mig_settings = $okcts_mig_detected ? Migrator::read_settings() : [];
$okcts_mig_sel      = $okcts_mig_detected ? Migrator::read_selection() : [ 'found' => false, 'counts' => [] ];
$okcts_mig_pend_cal = Migrator::selection_pending( 'calendars' );
$okcts_mig_pend_svc = Migrator::selection_pending( 'services' );
$okcts_sel_applied  = get_transient( 'okcts_mig_selection_applied' );
if ( $okcts_sel_applied ) {
	delete_transient( 'okcts_mig_selection_applied' );
}
// Anzahl ausgewählter Alt-Einträge pro Bereich.
$okcts_sel_n_cal = (int) ( $okcts_mig_sel['counts']['calendars'] ?? 0 );
$okcts_sel_n_svc = (int) ( $okcts_mig_sel['counts']['services'] ?? 0 ) + (int) ( $okcts_mig_sel['counts']['service_groups'] ?? 0 );
$okcts_ps_posts     = Migrator::scan_postsync();
$okcts_mig_plugins  = Migrator::legacy_plugins();
$okcts_mig_report   = Migrator::get_report();
$okcts_ran          = Migrator::ran_map();
// Badge „bereits migriert am …" für einen Bereich.
$okcts_ran_badge = function ( string $area ) use ( $okcts_ran ): void {
	$ts = $okcts_ran[ $area ] ?? null;
	if ( ! $ts ) {
		return;
	}
	$when = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (string) $ts );
	echo ' <span class="ok-status-success" style="font-size:11px;">' . esc_html( sprintf( __( '✓ migriert am %s', 'oikode-ct-suite' ), $when ) ) . '</span>';
};
$okcts_mig_msg      = isset( $_GET['mig'] ) ? sanitize_key( wp_unslash( $_GET['mig'] ) ) : '';

// Treffer pro Quelle aufteilen (Blöcke/Shortcodes vs. Elementor/Meta).
$okcts_content_posts = [];
$okcts_el_posts      = [];
foreach ( (array) ( $okcts_mig_scan['posts'] ?? [] ) as $okcts_p ) {
	$okcts_c = array_values( array_filter( $okcts_p['items'], fn( $i ) => 'content' === ( $i['src'] ?? 'content' ) ) );
	if ( $okcts_c ) {
		$okcts_p['items']      = $okcts_c;
		$okcts_content_posts[] = $okcts_p;
	}
	$okcts_e = array_values( array_filter( $okcts_p['items'], fn( $i ) => 'elementor' === ( $i['src'] ?? '' ) ) );
	if ( $okcts_e ) {
		$okcts_p['items'] = $okcts_e;
		$okcts_el_posts[] = $okcts_p;
	}
}
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Migration von churchtools-suite', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Unterschiede zwischen dem alten und neuen Plugin und Anleitung zum Umstieg.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( 'content_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		printf(
			/* translators: 1: updated posts, 2: rewritten shortcodes, 3: skipped */
			esc_html__( 'Inhalte migriert: %1$d Beiträge aktualisiert, %2$d Shortcodes umgeschrieben, %3$d übersprungen. Originale sind in Post-Meta gesichert.', 'oikode-ct-suite' ),
			(int) ( $_GET['upd'] ?? 0 ), (int) ( $_GET['repl'] ?? 0 ), (int) ( $_GET['skip'] ?? 0 )
		);
		?>
	</p></div>
<?php elseif ( 'settings_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		printf( esc_html__( '%d Einstellungen übernommen.', 'oikode-ct-suite' ), (int) ( $_GET['n'] ?? 0 ) );
		if ( isset( $_GET['sel'] ) ) {
			echo ' ';
			printf(
				(int) ( $_GET['sel_applied'] ?? 0 )
					? esc_html__( 'Auswahl: %d Einträge sofort übernommen.', 'oikode-ct-suite' )
					: esc_html__( 'Auswahl: %d Einträge vorgemerkt – wird beim ersten Sync angewendet.', 'oikode-ct-suite' ),
				(int) ( $_GET['sel'] ?? 0 )
			);
		}
		?>
	</p></div>
<?php elseif ( 'postsync_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		printf(
			esc_html__( 'Posts Sync übernommen: %1$d Beiträge verknüpft (okct_ctposts), %2$d übersprungen. Alt-Meta bleibt unangetastet – der nächste Sync aktualisiert die Beiträge im neuen Format.', 'oikode-ct-suite' ),
			(int) ( $_GET['upd'] ?? 0 ), (int) ( $_GET['skip'] ?? 0 )
		);
		?>
	</p></div>
<?php elseif ( 'plugins_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php printf( esc_html__( '%d Alt-Plugin(s) deaktiviert. Daten bleiben unangetastet.', 'oikode-ct-suite' ), (int) ( $_GET['n'] ?? 0 ) ); ?>
	</p></div>
<?php elseif ( 'reverted' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Beitrag aus Backup wiederhergestellt.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'none_selected' === $okcts_mig_msg ) : ?>
	<div class="notice notice-warning"><p><?php esc_html_e( 'Keine Beiträge ausgewählt.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<div class="ok-migration-layout">
	<aside class="ok-migration-nav">
		<h3><?php esc_html_e( 'Bereiche', 'oikode-ct-suite' ); ?></h3>
		<nav>
			<a href="#assistent" class="ok-migration-link"><?php esc_html_e( 'Assistent', 'oikode-ct-suite' ); ?></a>
			<a href="#overview" class="ok-migration-link"><?php esc_html_e( 'Übersicht', 'oikode-ct-suite' ); ?></a>
			<a href="#shortcodes" class="ok-migration-link"><?php esc_html_e( 'Shortcodes', 'oikode-ct-suite' ); ?></a>
			<a href="#features" class="ok-migration-link"><?php esc_html_e( 'Neue Features', 'oikode-ct-suite' ); ?></a>
			<a href="#attributes" class="ok-migration-link"><?php esc_html_e( 'Attribut-Mapping', 'oikode-ct-suite' ); ?></a>
			<a href="#steps" class="ok-migration-link"><?php esc_html_e( 'Migrationsschritte', 'oikode-ct-suite' ); ?></a>
		</nav>
	</aside>

	<main class="ok-migration-content">
		<section id="assistent" class="ok-migration-section">
			<h3><?php esc_html_e( 'Migrations-Assistent', 'oikode-ct-suite' ); ?></h3>

			<?php if ( ! $okcts_mig_detected ) : ?>
				<div class="ok-migration-card">
					<p><strong><?php esc_html_e( 'Kein Alt-Plugin gefunden.', 'oikode-ct-suite' ); ?></strong></p>
					<p><?php esc_html_e( 'Weder churchtools-suite-Optionen noch eine Installation des Alt-Plugins wurden erkannt. Der Assistent ist nicht nötig.', 'oikode-ct-suite' ); ?></p>
				</div>
			<?php else : ?>

				<div class="ok-migration-cards">
					<div class="ok-migration-card">
						<h4><?php esc_html_e( 'Erkennung', 'oikode-ct-suite' ); ?></h4>
						<ul>
							<li><?php echo $okcts_mig_active
								? '<span class="ok-status-warning">' . esc_html__( 'churchtools-suite ist aktiv – nach der Migration deaktivieren (nicht löschen)', 'oikode-ct-suite' ) . '</span>'
								: esc_html__( 'churchtools-suite erkannt (nicht aktiv)', 'oikode-ct-suite' ); ?></li>
							<li><?php printf( esc_html__( '%d Beiträge mit Alt-Shortcodes/-Blöcken gefunden', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['posts'] ); ?></li>
							<?php if ( ! empty( $okcts_mig_scan['totals']['elementor_widgets'] ) ) : ?>
							<li><?php printf( esc_html__( 'davon %d Elementor-Widgets (churchtools-suite-elementor)', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['elementor_widgets'] ); ?></li>
							<?php endif; ?>
							<?php if ( $okcts_mig_sel['found'] ) : ?>
							<li><?php printf( esc_html__( '%d ausgewählte Kalender/Dienste im Alt-Bestand', 'oikode-ct-suite' ), (int) $okcts_mig_sel['counts']['calendars'] + (int) $okcts_mig_sel['counts']['services'] ); ?></li>
							<?php endif; ?>
						</ul>
					</div>
					<div class="ok-migration-card">
						<h4><?php esc_html_e( 'Assistent', 'oikode-ct-suite' ); ?></h4>
						<p><?php esc_html_e( 'Geführte Migration in neun Schritten – du wählst, was übernommen wird. Original-Inhalte werden in Post-Meta gesichert, jeder Schritt ist reversibel.', 'oikode-ct-suite' ); ?></p>
						<p><button type="button" class="button button-primary" id="ok-mig-open"><?php esc_html_e( 'Assistent starten', 'oikode-ct-suite' ); ?></button></p>
						<small><?php esc_html_e( 'Termine/Kalender werden bewusst nicht kopiert – die kommen per Sync frisch aus ChurchTools.', 'oikode-ct-suite' ); ?></small>
					</div>
				</div>

				<div class="ok-mig-overlay" id="ok-mig-wizard" hidden>
					<div class="ok-mig-dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Migrations-Assistent', 'oikode-ct-suite' ); ?>">
						<div class="ok-mig-head">
							<h3><?php esc_html_e( 'Migrations-Assistent', 'oikode-ct-suite' ); ?> <small>churchtools-suite &rarr; oikode-ct-suite</small></h3>
							<button type="button" class="ok-mig-close" aria-label="<?php esc_attr_e( 'Schließen', 'oikode-ct-suite' ); ?>">&times;</button>
						</div>
						<ol class="ok-mig-steps">
							<li data-step="1" class="is-active"><b>1</b> <?php esc_html_e( 'Bereiche', 'oikode-ct-suite' ); ?></li>
							<li data-step="2"><b>2</b> <?php esc_html_e( 'Sync', 'oikode-ct-suite' ); ?></li>
							<li data-step="3"><b>3</b> <?php esc_html_e( 'Kalender', 'oikode-ct-suite' ); ?></li>
							<li data-step="4"><b>4</b> <?php esc_html_e( 'Dienste', 'oikode-ct-suite' ); ?></li>
							<li data-step="5"><b>5</b> <?php esc_html_e( 'Blöcke', 'oikode-ct-suite' ); ?></li>
							<li data-step="6"><b>6</b> <?php esc_html_e( 'Elementor', 'oikode-ct-suite' ); ?></li>
							<li data-step="7"><b>7</b> <?php esc_html_e( 'Beiträge', 'oikode-ct-suite' ); ?></li>
							<li data-step="8"><b>8</b> <?php esc_html_e( 'Plugins', 'oikode-ct-suite' ); ?></li>
							<li data-step="9"><b>9</b> <?php esc_html_e( 'Abschluss', 'oikode-ct-suite' ); ?></li>
						</ol>
						<div class="ok-mig-body">

							<div class="ok-mig-pane" data-pane="1">
								<h4><?php esc_html_e( 'Was soll migriert werden?', 'oikode-ct-suite' ); ?></h4>
								<p><?php esc_html_e( 'Wähle die Bereiche aus. Jeder Bereich wird dir vor der Ausführung zur Bestätigung gezeigt – nichts passiert automatisch.', 'oikode-ct-suite' ); ?></p>
								<div class="ok-mig-scopes">
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="settings" checked />
										<span>
											<strong><?php esc_html_e( 'Verbindung & Sync', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'settings' ); ?>
											<small><?php esc_html_e( 'CT-URL, Auth, Benutzername, Passwort/Token (neu verschlüsselt), Sync-Fenster, Cron', 'oikode-ct-suite' ); ?></small>
										</span>
									</label>
									<?php if ( $okcts_sel_n_cal || $okcts_mig_pend_cal ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="sel_cal" checked />
										<span>
											<strong><?php esc_html_e( 'Kalender-Auswahl', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'sel_cal' ); ?>
											<small><?php printf( esc_html__( 'Auswahl, Public-Flag, Übersetzungen, Kalenderbilder, Sortierung (%d ausgewählt im Alt-Bestand)', 'oikode-ct-suite' ), $okcts_sel_n_cal ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_sel_n_svc || $okcts_mig_pend_svc ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="sel_svc" checked />
										<span>
											<strong><?php esc_html_e( 'Dienste-Auswahl', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'sel_svc' ); ?>
											<small><?php printf( esc_html__( 'Dienste + Dienstgruppen: Auswahl, „Alle anzeigen"-Flag, Übersetzungen, Sortierung (%d ausgewählt im Alt-Bestand)', 'oikode-ct-suite' ), $okcts_sel_n_svc ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_mig_scan['totals']['content_items'] ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="content" checked />
										<span>
											<strong><?php esc_html_e( 'Blöcke & Shortcodes', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'content' ); ?>
											<small><?php printf( esc_html__( '%1$d Vorkommen in %2$d Beiträgen — alte Shortcodes (cts_*) und der Alt-Block (churchtools-suite/events) werden auf die neuen Shortcodes/Blöcke umgeschrieben. Original wird gesichert, Rollback pro Beitrag', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['content_items'], count( $okcts_content_posts ) ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_mig_scan['totals']['elementor_items'] ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="elementor" checked />
										<span>
											<strong><?php esc_html_e( 'Elementor', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'elementor' ); ?>
											<small><?php printf( esc_html__( '%1$d Vorkommen — Alt-Widget → Shortcode-Widget + alte Shortcodes (cts_*) in Widget-/Meta-Settings', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['elementor_items'] ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_ps_posts ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="postsync" checked />
										<span>
											<strong><?php esc_html_e( 'Posts Sync (Beiträge)', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'postsync' ); ?>
											<small><?php printf( esc_html__( '%d Beiträge vom alten posts-sync-Addon – Zuordnung (GUID → WP-Post) wird ins neue Beiträge-Modul übernommen, damit der Sync sie aktualisiert statt Duplikate zu bauen', 'oikode-ct-suite' ), count( $okcts_ps_posts ) ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( ! $okcts_mig_scan['totals']['content_items'] && ! $okcts_mig_scan['totals']['elementor_items'] ) : ?>
									<p class="ok-mig-hint"><strong><?php esc_html_e( 'Scan:', 'oikode-ct-suite' ); ?></strong> <?php esc_html_e( 'Keine migrierbaren Alt-Inhalte gefunden – nur Konfiguration wird angeboten.', 'oikode-ct-suite' ); ?></p>
									<?php endif; ?>
								</div>
								<p class="ok-mig-hint"><strong><?php esc_html_e( 'Hinweis:', 'oikode-ct-suite' ); ?></strong> <?php esc_html_e( 'Termine/Kalender werden bewusst nicht kopiert – die kommen per Sync frisch aus ChurchTools. Alt-Tabellen bleiben unangetastet.', 'oikode-ct-suite' ); ?></p>
							</div>

							<?php
							// Treffer-Tabelle pro Quelle (Inhalte / Elementor).
							$okcts_mig_items_table = function ( array $posts, string $scope, string $btn_label ) : void {
								?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="okcts_migration" />
									<input type="hidden" name="okcts_do" value="apply_content" />
									<input type="hidden" name="mig_scope[]" value="<?php echo esc_attr( $scope ); ?>" />
									<input type="hidden" name="mig_from" value="<?php echo esc_attr( $scope ); ?>" />
									<?php wp_nonce_field( 'okcts_migration' ); ?>
									<table class="ok-migration-table">
										<thead><tr>
											<th style="width:26px;"></th>
											<th><?php esc_html_e( 'Beitrag', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Alt', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Neu', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Hinweise', 'oikode-ct-suite' ); ?></th>
											<th></th>
										</tr></thead>
										<tbody>
										<?php foreach ( $posts as $okcts_p ) : ?>
											<?php foreach ( $okcts_p['items'] as $okcts_i => $okcts_item ) : ?>
											<tr>
												<?php if ( 0 === $okcts_i ) : ?>
													<td rowspan="<?php echo (int) count( $okcts_p['items'] ); ?>">
														<input type="checkbox" name="mig_posts[]" value="<?php echo (int) $okcts_p['id']; ?>" <?php checked( ! $okcts_p['done'] ); ?> />
													</td>
													<td rowspan="<?php echo (int) count( $okcts_p['items'] ); ?>">
														<strong><?php echo esc_html( $okcts_p['title'] ); ?></strong><br>
														<small><?php echo esc_html( $okcts_p['type'] . ' · ' . $okcts_p['status'] . ' · #' . $okcts_p['id'] ); ?></small>
														<?php if ( $okcts_p['done'] ) : ?><br><span class="ok-status-success"><?php esc_html_e( 'bereits migriert', 'oikode-ct-suite' ); ?></span><?php endif; ?>
													</td>
												<?php endif; ?>
												<td><code><?php echo esc_html( $okcts_item['raw'] ); ?></code></td>
												<td><code><?php echo esc_html( $okcts_item['new'] ); ?></code></td>
												<td>
													<?php foreach ( $okcts_item['warnings'] as $okcts_w ) : ?>
														<span class="ok-status-warning"><?php echo esc_html( $okcts_w ); ?></span><br>
													<?php endforeach; ?>
												</td>
												<?php if ( 0 === $okcts_i ) : ?>
													<td rowspan="<?php echo (int) count( $okcts_p['items'] ); ?>">
														<?php if ( $okcts_p['done'] ) : ?>
															<button type="submit" form="okcts-rev-<?php echo (int) $okcts_p['id']; ?>" class="button button-small"><?php esc_html_e( 'Zurücksetzen', 'oikode-ct-suite' ); ?></button>
														<?php endif; ?>
													</td>
												<?php endif; ?>
											</tr>
											<?php endforeach; ?>
										<?php endforeach; ?>
										</tbody>
									</table>
									<p style="margin-top:12px;">
										<button type="submit" class="button button-primary"><?php echo esc_html( $btn_label ); ?></button>
										<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Original wird in Post-Meta gesichert – jeder Beitrag ist per „Zurücksetzen" reversibel.', 'oikode-ct-suite' ); ?></small>
									</p>
								</form>
								<?php foreach ( $posts as $okcts_p ) : ?>
									<?php if ( $okcts_p['done'] ) : ?>
									<form id="okcts-rev-<?php echo (int) $okcts_p['id']; ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none;">
										<input type="hidden" name="action" value="okcts_migration" />
										<input type="hidden" name="okcts_do" value="revert_post" />
										<input type="hidden" name="mig_from" value="<?php echo esc_attr( $scope ); ?>" />
										<input type="hidden" name="mig_post_id" value="<?php echo (int) $okcts_p['id']; ?>" />
										<?php wp_nonce_field( 'okcts_migration' ); ?>
									</form>
									<?php endif; ?>
								<?php endforeach; ?>
								<?php
							};
							?>

							<div class="ok-mig-pane" data-pane="5" hidden>
								<h4><?php esc_html_e( 'Schritt 5: Blöcke & Shortcodes', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'content' ); ?></h4>
								<?php if ( $okcts_content_posts ) : ?>
									<p>
										<?php printf(
											esc_html__( '%1$d Beiträge mit %2$d Vorkommen (Alt-Shortcodes + Alt-Blöcke) in post_content gefunden. Häkchen setzen und ausführen.', 'oikode-ct-suite' ),
											count( $okcts_content_posts ), (int) $okcts_mig_scan['totals']['content_items']
										); ?>
									</p>
									<?php $okcts_mig_items_table( $okcts_content_posts, 'content', __( 'Ausgewählte umschreiben', 'oikode-ct-suite' ) ); ?>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'Keine Alt-Shortcodes/-Blöcke in Beiträgen gefunden.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="6" hidden>
								<h4><?php esc_html_e( 'Schritt 6: Elementor', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'elementor' ); ?></h4>
								<?php if ( $okcts_el_posts ) : ?>
									<p>
										<?php printf(
											esc_html__( '%1$d Beiträge mit %2$d Vorkommen in Elementor-/Meta-Daten gefunden. Alt-Widgets werden zu Elementor-Shortcode-Widgets mit den neuen Suite-Shortcodes, Shortcodes in Widget-Settings und Meta-Feldern werden ersetzt.', 'oikode-ct-suite' ),
											count( $okcts_el_posts ), (int) $okcts_mig_scan['totals']['elementor_items']
										); ?>
									</p>
									<?php $okcts_mig_items_table( $okcts_el_posts, 'elementor', __( 'Ausgewählte umwandeln', 'oikode-ct-suite' ) ); ?>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'Keine Elementor-/Meta-Daten mit Alt-Shortcodes gefunden.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="2" hidden>
								<h4><?php esc_html_e( 'Schritt 2: Verbindung & Sync übernehmen', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'settings' ); ?></h4>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="okcts_migration" />
									<input type="hidden" name="okcts_do" value="apply_settings" />
									<input type="hidden" name="mig_from" value="settings" />
									<?php wp_nonce_field( 'okcts_migration' ); ?>
									<table class="ok-migration-table">
										<thead><tr>
											<th style="width:26px;"></th>
											<th><?php esc_html_e( 'Einstellung', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Wert (Alt)', 'oikode-ct-suite' ); ?></th>
										</tr></thead>
										<tbody>
										<?php foreach ( $okcts_mig_settings as $okcts_key => $okcts_s ) : ?>
											<tr>
												<td><input type="checkbox" name="mig_settings[]" value="<?php echo esc_attr( $okcts_key ); ?>" <?php checked( $okcts_s['found'] ); ?> <?php disabled( ! $okcts_s['found'] ); ?> /></td>
												<td><strong><?php echo esc_html( $okcts_s['label'] ); ?></strong><br><small><code><?php echo esc_html( $okcts_key ); ?></code></small></td>
												<td><?php echo $okcts_s['found'] ? esc_html( $okcts_s['display'] ) : '<span class="ok-status-inactive">' . esc_html__( '(nicht gesetzt)', 'oikode-ct-suite' ) . '</span>'; ?></td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
									<p style="margin-top:12px;">
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Ausgewählte übernehmen', 'oikode-ct-suite' ); ?></button>
										<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Passwort/Token werden mit aktuellen Salts neu verschlüsselt.', 'oikode-ct-suite' ); ?></small>
									</p>
								</form>
							</div>

							<?php
							// Auswahl-Pane (Kalender bzw. Dienste) – gemeinsames Markup.
							$okcts_mig_sel_pane = function ( string $part, string $from, int $step, string $title, string $desc, string $table, int $count, bool $pending ) use ( $okcts_sel_applied, $okcts_ran_badge ) : void {
								?>
								<div class="ok-mig-pane" data-pane="<?php echo (int) $step; ?>" hidden>
									<h4><?php printf( esc_html__( 'Schritt %1$d: %2$s', 'oikode-ct-suite' ), $step, esc_html( $title ) ); ?><?php $okcts_ran_badge( $from ); ?></h4>
									<p><?php echo esc_html( $desc ); ?></p>
									<?php if ( $okcts_sel_applied ) : ?>
										<p><span class="ok-status-success"><?php
											printf( esc_html__( 'Alt-Auswahl übernommen: %1$d Kalender, %2$d Dienste, %3$d Dienstgruppen.', 'oikode-ct-suite' ),
												(int) ( $okcts_sel_applied['calendars'] ?? 0 ),
												(int) ( $okcts_sel_applied['services'] ?? 0 ),
												(int) ( $okcts_sel_applied['service_groups'] ?? 0 ) );
										?></span></p>
									<?php endif; ?>
									<?php if ( $pending ) : ?>
										<p><span class="ok-status-warning"><?php esc_html_e( 'Vorgemerkt – wird beim ersten Sync automatisch übernommen.', 'oikode-ct-suite' ); ?></span></p>
									<?php elseif ( ! $count ) : ?>
										<p class="ok-status-success"><?php esc_html_e( 'Keine Auswahl im Alt-Bestand gefunden.', 'oikode-ct-suite' ); ?></p>
									<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="okcts_migration" />
										<input type="hidden" name="okcts_do" value="apply_settings" />
										<input type="hidden" name="mig_from" value="<?php echo esc_attr( $from ); ?>" />
										<?php wp_nonce_field( 'okcts_migration' ); ?>
										<table class="ok-migration-table">
											<thead><tr>
												<th style="width:26px;"></th>
												<th><?php esc_html_e( 'Bereich', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'Alt-Bestand', 'oikode-ct-suite' ); ?></th>
											</tr></thead>
											<tbody>
												<tr>
													<td><input type="checkbox" class="ok-mig-sel-cb" name="mig_selection[]" value="<?php echo esc_attr( $part ); ?>" checked /></td>
													<td><strong><?php echo esc_html( $title ); ?></strong><br>
														<small><code><?php echo esc_html( $table ); ?></code></small></td>
													<td><?php printf( esc_html__( '%d Einträge ausgewählt – inkl. Konfiguration (s. Beschreibung oben)', 'oikode-ct-suite' ), $count ); ?></td>
												</tr>
											</tbody>
										</table>
										<p style="margin-top:12px;">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Auswahl übernehmen', 'oikode-ct-suite' ); ?></button>
											<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Bei leeren Tabellen wird die Auswahl bis zum ersten Sync vorgemerkt.', 'oikode-ct-suite' ); ?></small>
										</p>
									</form>
									<?php endif; ?>
								</div>
								<?php
							};

							$okcts_mig_sel_pane(
								'calendars', 'sel_cal', 3,
								__( 'Kalender-Auswahl', 'oikode-ct-suite' ),
								__( 'Die konfigurierte Kalender-Auswahl aus dem Alt-Bestand: is_selected, Public-Flag, übersetzte Namen, Kalenderbilder, Sortierung. Die Kalender selbst kommen per Sync frisch aus ChurchTools.', 'oikode-ct-suite' ),
								'cts_calendars', $okcts_sel_n_cal, $okcts_mig_pend_cal
							);
							$okcts_mig_sel_pane(
								'services', 'sel_svc', 4,
								__( 'Dienste-Auswahl', 'oikode-ct-suite' ),
								__( 'Die konfigurierte Auswahl der Dienste und Dienstgruppen: is_selected, view_all, übersetzte Namen, Sortierung.', 'oikode-ct-suite' ),
								'cts_services / cts_service_groups', $okcts_sel_n_svc, $okcts_mig_pend_svc
							);
							?>

							<div class="ok-mig-pane" data-pane="7" hidden>
								<h4><?php esc_html_e( 'Schritt 7: Beiträge (Posts Sync)', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'postsync' ); ?></h4>
								<p><?php esc_html_e( 'Beiträge, die das alte posts-sync-Addon aus ChurchTools angelegt hat. Die Zuordnung GUID → WP-Beitrag wird ins neue Beiträge-Modul (okct_ctposts) übernommen – der nächste Sync aktualisiert diese Beiträge, statt Duplikate anzulegen. Alt-Meta bleibt unangetastet.', 'oikode-ct-suite' ); ?></p>
								<?php if ( $okcts_ps_posts ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="okcts_migration" />
										<input type="hidden" name="okcts_do" value="apply_postsync" />
										<?php wp_nonce_field( 'okcts_migration' ); ?>
										<table class="ok-migration-table">
											<thead><tr>
												<th style="width:26px;"></th>
												<th><?php esc_html_e( 'Beitrag', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'CT-GUID', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'CT-Gruppe', 'oikode-ct-suite' ); ?></th>
											</tr></thead>
											<tbody>
											<?php foreach ( $okcts_ps_posts as $okcts_pp ) : ?>
												<tr>
													<td><input type="checkbox" name="mig_posts[]" value="<?php echo (int) $okcts_pp['id']; ?>" <?php checked( ! $okcts_pp['done'] ); ?> /></td>
													<td><strong><?php echo esc_html( $okcts_pp['title'] ); ?></strong><br>
														<small><?php echo esc_html( $okcts_pp['type'] . ' · ' . $okcts_pp['status'] . ' · #' . $okcts_pp['id'] ); ?></small>
														<?php if ( $okcts_pp['done'] ) : ?><br><span class="ok-status-success"><?php esc_html_e( 'bereits übernommen', 'oikode-ct-suite' ); ?></span><?php endif; ?></td>
													<td><code><?php echo esc_html( $okcts_pp['guid'] ); ?></code></td>
													<td><?php echo $okcts_pp['group'] ? (int) $okcts_pp['group'] : '—'; ?></td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										<p style="margin-top:12px;">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Ausgewählte übernehmen', 'oikode-ct-suite' ); ?></button>
											<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Der erste Sync schreibt den Inhalt einmalig im neuen Format neu.', 'oikode-ct-suite' ); ?></small>
										</p>
									</form>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'Keine Beiträge vom alten posts-sync-Addon gefunden.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="8" hidden>
								<h4><?php esc_html_e( 'Schritt 8: Alt-Plugins deaktivieren', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'plugins' ); ?></h4>
								<p><?php esc_html_e( 'Optional: alte churchtools-suite-Plugins deaktivieren. Es wird nichts gelöscht – alle Alt-Daten bleiben unangetastet, eine erneute Aktivierung ist jederzeit möglich. Erst ausführen, wenn Sync und Inhalte migriert sind!', 'oikode-ct-suite' ); ?></p>
								<?php if ( $okcts_mig_plugins ) : ?>
									<?php $okcts_any_active = (bool) array_filter( array_column( $okcts_mig_plugins, 'active' ) ); ?>
									<?php if ( ! $okcts_any_active ) : ?>
										<p><span class="ok-status-success"><?php esc_html_e( 'Alle erkannten Alt-Plugins sind bereits deaktiviert.', 'oikode-ct-suite' ); ?></span></p>
									<?php endif; ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="okcts_migration" />
										<input type="hidden" name="okcts_do" value="deactivate_plugins" />
										<?php wp_nonce_field( 'okcts_migration' ); ?>
										<table class="ok-migration-table">
											<thead><tr>
												<th style="width:26px;"></th>
												<th><?php esc_html_e( 'Plugin', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'Status', 'oikode-ct-suite' ); ?></th>
											</tr></thead>
											<tbody>
											<?php foreach ( $okcts_mig_plugins as $okcts_pl ) : ?>
												<tr>
													<td><input type="checkbox" name="mig_plugins[]" value="<?php echo esc_attr( $okcts_pl['file'] ); ?>" <?php checked( $okcts_pl['active'] ); ?> <?php disabled( ! $okcts_pl['active'] ); ?> /></td>
													<td><strong><?php echo esc_html( $okcts_pl['name'] ); ?></strong><br><small><code><?php echo esc_html( $okcts_pl['file'] ); ?></code></small></td>
													<td><?php echo $okcts_pl['active'] ? '<span class="ok-status-warning">' . esc_html__( 'aktiv', 'oikode-ct-suite' ) . '</span>' : '<span class="ok-status-success">' . esc_html__( 'inaktiv', 'oikode-ct-suite' ) . '</span>'; ?></td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										<?php if ( $okcts_any_active ) : ?>
										<p style="margin-top:12px;">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Ausgewählte deaktivieren', 'oikode-ct-suite' ); ?></button>
											<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Oder „Weiter" zum Überspringen – die Plugins bleiben dann aktiv.', 'oikode-ct-suite' ); ?></small>
										</p>
										<?php endif; ?>
									</form>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'Keine Alt-Plugins installiert.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="9" hidden>
								<h4><?php esc_html_e( 'Schritt 9: Abschluss', 'oikode-ct-suite' ); ?></h4>
								<ul>
									<li><?php esc_html_e( 'Neuen Sync ausführen (Synchronisation → „Alles synchronisieren") – Termine kommen frisch aus ChurchTools.', 'oikode-ct-suite' ); ?></li>
									<li><?php esc_html_e( 'Alt-Plugins sind deaktiviert bzw. können in Schritt 8 deaktiviert werden – nicht löschen (Daten bleiben unangetastet).', 'oikode-ct-suite' ); ?></li>
									<li><?php esc_html_e( 'Elementor-Seiten im Editor prüfen – Alt-Widgets wurden zu Elementor-Shortcode-Widgets mit den neuen Suite-Shortcodes.', 'oikode-ct-suite' ); ?></li>
									<?php if ( $okcts_mig_report ) : ?>
										<li>
											<?php esc_html_e( 'Letzter Report:', 'oikode-ct-suite' ); ?>
											<?php echo esc_html( $okcts_mig_report['time'] ?? '' ); ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
												<input type="hidden" name="action" value="okcts_migration" />
												<input type="hidden" name="okcts_do" value="download_report" />
												<?php wp_nonce_field( 'okcts_migration' ); ?>
												<button type="submit" class="button button-small"><?php esc_html_e( 'Report herunterladen', 'oikode-ct-suite' ); ?></button>
											</form>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						</div>
						<div class="ok-mig-foot">
							<button type="button" class="button ok-mig-prev" disabled>&larr; <?php esc_html_e( 'Zurück', 'oikode-ct-suite' ); ?></button>
							<span class="ok-mig-footnote"><?php esc_html_e( 'Originale werden gesichert – jeder Schritt ist reversibel.', 'oikode-ct-suite' ); ?></span>
							<button type="button" class="button button-primary ok-mig-next"><?php esc_html_e( 'Weiter', 'oikode-ct-suite' ); ?> &rarr;</button>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</section>

		<section id="overview" class="ok-migration-section">
			<h3><?php esc_html_e( 'Übersicht', 'oikode-ct-suite' ); ?></h3>
			<p>
				<?php esc_html_e( 'Das neue Plugin oikode-ct-suite ersetzt churchtools-suite vollständig. Es behält die Kernfunktionalität (Synchronisation von Kalendern und Terminen), vereinfacht aber die Struktur und integriert sich besser in Gutenberg.', 'oikode-ct-suite' ); ?>
			</p>
			<div class="ok-migration-cards">
				<div class="ok-migration-card">
					<h4><?php esc_html_e( 'Alt-Plugin', 'oikode-ct-suite' ); ?></h4>
					<ul>
						<li><?php esc_html_e( '7 Shortcodes (cts_list, cts_grid, cts_calendar, cts_countdown, cts_carousel, cts_event, churchtools_events)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '5+ Listen-Views pro Shortcode', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Shortcodes + 1 Kombi-Block (churchtools-suite/events)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Viel Konfiguration pro View', 'oikode-ct-suite' ); ?></li>
					</ul>
				</div>
				<div class="ok-migration-card">
					<h4><?php esc_html_e( 'Neues Plugin', 'oikode-ct-suite' ); ?></h4>
					<ul>
						<li><?php esc_html_e( '7 Shortcodes: okcts_events (Liste), okcts_grid (Raster), okcts_calendar (Monat/Woche/Tag), okcts_event (Einzeltermin), okcts_countdown, okcts_agenda (Ablauf), okcts_groups (Gruppen)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '3 Stile (modern, compact, minimal)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '8 Gutenberg-Blöcke: ChurchTools: Liste, Raster, Kalender, Termin, Karussell, Countdown, Ablauf, Gruppen', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Design-Tab (Farben, Custom-CSS)', 'oikode-ct-suite' ); ?></li>
					</ul>
				</div>
			</div>
		</section>

		<section id="shortcodes" class="ok-migration-section">
			<h3><?php esc_html_e( 'Shortcode-Mapping', 'oikode-ct-suite' ); ?></h3>
			<table class="ok-migration-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Alt-Plugin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Neues Plugin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Status', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>cts_list</code></td>
						<td><code>[okcts_events layout="list"]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_grid</code></td>
						<td><code>[okcts_grid]</code> <small>(Alt: <code>okcts_events layout="grid"</code>)</small></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (3 Grid-Stile, 1–4 Spalten)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_calendar</code></td>
						<td><code>[okcts_calendar]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (Monat/Woche/Tag, AJAX-Nav, Modal)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_countdown</code></td>
						<td><code>[okcts_countdown]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (6 Varianten: hero/card/ring/split/banner/minimal)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_carousel</code></td>
						<td><code>[okcts_events layout="carousel"]</code> <small>(Block „ChurchTools: Karussell")</small></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (Karten-Slider, 1–4 Slides pro Ansicht)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_event</code></td>
						<td><code>[okcts_event]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (Karte/Zeile, id oder automatisch)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>churchtools_events</code></td>
						<td><code>[okcts_events]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Alias', 'oikode-ct-suite' ); ?></td>
					</tr>
				</tbody>
			</table>
			<p style="margin-top:12px;">
				<?php esc_html_e( '7 Shortcodes: okcts_events (Liste), okcts_grid (Raster), okcts_calendar (Monat/Woche/Tag), okcts_event (Einzeltermin), okcts_countdown, okcts_agenda (Ablauf), okcts_groups (Gruppen). Dazu 8 Gutenberg-Blöcke in der Kategorie „Oikode ChurchTools": ChurchTools: Liste, Raster, Kalender, Termin, Karussell, Countdown, Ablauf, Gruppen – alle mit Live-Vorschau und Design-Tab.', 'oikode-ct-suite' ); ?>
			</p>
		</section>

		<section id="features" class="ok-migration-section">
			<h3><?php esc_html_e( 'Neue Features', 'oikode-ct-suite' ); ?></h3>
			<div class="ok-migration-grid">
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Gutenberg-Blöcke', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Acht Blöcke mit ChurchTools-Namen: Liste, Raster, Kalender, Termin, Karussell, Countdown, Ablauf, Gruppen – visuelle Konfiguration, keine Shortcode-Parameter nötig.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Design-Tab', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Kalenderfarben, Theme-Farben oder eigene Farben per Picker. Custom-CSS pro Block.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Event-Info-Modi', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'event_info steuert die Info-Anzeige pro Termin: direct (inline), icon (ℹ öffnet Modal), tooltip, click (Modal) oder none – für Liste, Grid und Kalender.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Grid-Layout', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Raster mit Karten (Bild oben, Datum-Badge) – responsiv 1–4 Spalten, 3 Stile (modern/compact/minimal).', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Kalender (Monat/Woche/Tag)', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Eigenständiger Shortcode/Block okcts_calendar: drei umschaltbare Ansichten, AJAX-Navigation ohne Reload, eigene Farben.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Archiv-Modus', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Verbrauchte Termine anzeigen (archive="1") – ideal für Rückblick-Seiten.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Tag-Filter', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Termine nach Tags filtern (tags="Jugend,Gebet"). ODER-Logik.', 'oikode-ct-suite' ); ?></p>
				</div>
			</div>
		</section>

		<section id="attributes" class="ok-migration-section">
			<h3><?php esc_html_e( 'Attribut-Mapping', 'oikode-ct-suite' ); ?></h3>
			<table class="ok-migration-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Alt-Attribut', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Neues Attribut', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Hinweis', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>view="modern"</code></td>
						<td><code>style="modern"</code></td>
						<td><?php esc_html_e( 'Umbenannt, Werte: modern, compact, minimal', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>view="grid"</code></td>
						<td><code>okcts_grid</code></td>
						<td><?php esc_html_e( 'Grid ist eigener Shortcode/Block; grid_style="modern|compact|minimal", columns 1–4', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>columns</code></td>
						<td><code>columns</code></td>
						<td><?php esc_html_e( 'Beibehalten (1–4)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>grid view-Varianten</code></td>
						<td><code>grid_style="modern|compact|minimal"</code></td>
						<td><?php esc_html_e( 'Grid hat eigene Stile, getrennt vom Listen-Stil', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>date_from</code> / <code>date_to</code></td>
						<td><code>archive</code> + <code>date_mode</code></td>
						<td><?php esc_html_e( 'Vereinfacht: Archiv-Modus + „ab heute 0:00"', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>show_event_description</code></td>
						<td><code>show_info</code></td>
						<td><?php esc_html_e( 'Vereinfacht (keine Trennung Event/Termin)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>style_mode="theme"</code></td>
						<td><code>color_mode="theme"</code></td>
						<td><?php esc_html_e( 'color_mode: calendar | theme | custom', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>custom_primary_color</code> etc.</td>
						<td><code>color_primary</code> etc.</td>
						<td><?php esc_html_e( 'Design-Tab im Block, Custom-CSS pro Block', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>from</code> / <code>to</code></td>
						<td><code>archive</code> + <code>date_mode</code></td>
						<td><?php esc_html_e( 'Vereinfacht: Archiv-Modus + "ab heute 0:00"', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>show_past_events</code></td>
						<td><code>archive="1"</code></td>
						<td><?php esc_html_e( 'Archiv-Modus', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>event_action="modal"</code></td>
						<td><code>event_info="click"</code></td>
						<td><?php esc_html_e( 'Vereinheitlicht: direct | icon | tooltip | click | none (gilt für Liste, Grid und Kalender)', 'oikode-ct-suite' ); ?></td>
					</tr>
				</tbody>
			</table>
		</section>

		<section id="steps" class="ok-migration-section">
			<h3><?php esc_html_e( 'Migrationsschritte', 'oikode-ct-suite' ); ?></h3>
			<ol class="ok-migration-steps">
				<li>
					<strong><?php esc_html_e( 'Backup erstellen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Datenbank und Files sichern vor dem Umstieg.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Alt-Plugin deaktivieren', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In Plugins → churchtools-suite deaktivieren.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Neues Plugin installieren', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'oikode-ct-suite hochladen und aktivieren.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Verbindung konfigurieren', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Integration Suite → Einstellungen → ChurchTools-Verbindung (Tenant, API-Token).', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Synchronisation durchführen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Kalender & Termine → Sync manuell auslösen.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Shortcodes anpassen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In Seiten/Posts: cts_list → okcts_events, cts_grid → okcts_grid, cts_calendar → okcts_calendar (bzw. die gleichnamigen Blöcke „ChurchTools: Liste/Raster/Kalender").', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Design anpassen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Im Block-Editor: Design-Tab nutzen (Farbmodus, Farben, Radius, Gap, Custom-CSS) – bei allen acht Blöcken.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Testen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Frontend prüfen – Termine, Kalenderfarben, Modal.', 'oikode-ct-suite' ); ?></p>
				</li>
			</ol>
		</section>
	</main>
</div>

<style>
.ok-migration-layout {
	display: grid;
	grid-template-columns: 220px 1fr;
	gap: 24px;
	margin-top: 20px;
}
.ok-migration-nav {
	position: sticky;
	top: 32px;
	height: fit-content;
}
.ok-migration-nav h3 {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 12px;
	color: #1e293b;
}
.ok-migration-nav nav {
	display: flex;
	flex-direction: column;
	gap: 4px;
}
.ok-migration-link {
	display: block;
	padding: 8px 12px;
	font-size: 13px;
	color: #64748b;
	text-decoration: none;
	border-radius: 6px;
	transition: background 0.15s ease, color 0.15s ease;
}
.ok-migration-link:hover {
	background: #f1f5f9;
	color: #334155;
}
.ok-migration-link-active {
	background: #e0f2fe;
	color: #0284c7;
	font-weight: 500;
}
.ok-migration-content {
	max-width: 900px;
}
.ok-migration-section {
	margin-bottom: 32px;
	scroll-margin-top: 60px;
}
.ok-migration-section h3 {
	font-size: 18px;
	font-weight: 600;
	margin-bottom: 12px;
	color: #1e293b;
}
.ok-migration-section p {
	font-size: 14px;
	line-height: 1.6;
	color: #475569;
	margin-bottom: 12px;
}
.ok-migration-cards {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 16px;
	margin-top: 16px;
}
.ok-migration-card {
	padding: 16px;
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
}
.ok-migration-card h4 {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 8px;
	color: #334155;
}
.ok-migration-card ul {
	margin: 0;
	padding-left: 20px;
	font-size: 13px;
	color: #64748b;
}
.ok-migration-card li {
	margin-bottom: 4px;
}
.ok-migration-table {
	width: 100%;
	border-collapse: collapse;
	margin-top: 12px;
	font-size: 13px;
}
.ok-migration-table th,
.ok-migration-table td {
	padding: 10px 12px;
	text-align: left;
	border-bottom: 1px solid #e2e8f0;
}
.ok-migration-table th {
	font-weight: 600;
	color: #334155;
	background: #f8fafc;
}
.ok-migration-table code {
	font-family: monospace;
	font-size: 12px;
	background: #f1f5f9;
	padding: 2px 6px;
	border-radius: 4px;
	color: #0f172a;
}
.ok-status-success { color: #16a34a; font-weight: 500; }
.ok-status-warning { color: #ca8a04; font-weight: 500; }
.ok-status-inactive { color: #64748b; }
.ok-migration-grid {
	display: grid;
	grid-template-columns: repeat(2, 1fr);
	gap: 16px;
	margin-top: 16px;
}
.ok-migration-item {
	padding: 16px;
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
}
.ok-migration-item h4 {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 6px;
	color: #334155;
}
.ok-migration-item p {
	font-size: 13px;
	color: #64748b;
	margin: 0;
}
.ok-migration-steps {
	padding-left: 0;
	list-style: none;
	counter-reset: step;
}
.ok-migration-steps li {
	counter-increment: step;
	position: relative;
	padding-left: 40px;
	margin-bottom: 16px;
}
.ok-migration-steps li::before {
	content: counter(step);
	position: absolute;
	left: 0;
	top: 0;
	width: 28px;
	height: 28px;
	display: flex;
	align-items: center;
	justify-content: center;
	background: #0284c7;
	color: #fff;
	border-radius: 50%;
	font-size: 13px;
	font-weight: 600;
}
.ok-migration-steps strong {
	display: block;
	font-size: 14px;
	color: #1e293b;
	margin-bottom: 4px;
}
.ok-migration-steps p {
	font-size: 13px;
	color: #64748b;
	margin: 0;
}
@media (max-width: 1024px) {
	.ok-migration-layout {
		grid-template-columns: 1fr;
	}
	.ok-migration-nav {
		position: static;
		margin-bottom: 20px;
	}
	.ok-migration-nav nav {
		flex-direction: row;
		flex-wrap: wrap;
	}
	.ok-migration-cards,
	.ok-migration-grid {
		grid-template-columns: 1fr;
	}
}
</style>

<style>
.ok-mig-overlay {
	position: fixed;
	inset: 0;
	background: rgba(15, 23, 42, .55);
	z-index: 100000;
	display: flex;
	align-items: center;
	justify-content: center;
	padding: 24px;
}
.ok-mig-overlay[hidden] { display: none; }
.ok-mig-dialog {
	background: #fff;
	width: min(1060px, 100%);
	max-height: calc(100vh - 48px);
	display: flex;
	flex-direction: column;
	border-radius: 10px;
	box-shadow: 0 24px 64px rgba(2, 6, 23, .35);
	overflow: hidden;
}
.ok-mig-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 14px 20px;
	border-bottom: 1px solid #e2e8f0;
}
.ok-mig-head h3 { margin: 0; font-size: 16px; }
.ok-mig-head small { color: #64748b; font-weight: 400; margin-left: 6px; }
.ok-mig-close {
	background: none;
	border: 0;
	font-size: 26px;
	line-height: 1;
	cursor: pointer;
	color: #64748b;
	padding: 0 4px;
}
.ok-mig-close:hover { color: #0f172a; }
.ok-mig-steps {
	display: flex;
	gap: 4px;
	margin: 0;
	padding: 10px 20px;
	border-bottom: 1px solid #e2e8f0;
	list-style: none;
	background: #f8fafc;
}
.ok-mig-steps li {
	flex: 1;
	padding: 8px 10px;
	font-size: 12px;
	color: #94a3b8;
	border-radius: 6px;
	display: flex;
	align-items: center;
	gap: 8px;
}
.ok-mig-steps li b {
	width: 20px; height: 20px;
	border-radius: 50%;
	background: #cbd5e1;
	color: #fff;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 11px;
	flex: none;
}
.ok-mig-steps li.is-active { color: #0f172a; font-weight: 600; background: #e0f2fe; }
.ok-mig-steps li.is-active b { background: #0284c7; }
.ok-mig-steps li.is-done { color: #15803d; }
.ok-mig-steps li.is-done b { background: #16a34a; }
.ok-mig-body {
	padding: 20px 24px;
	overflow-y: auto;
	flex: 1;
}
.ok-mig-pane h4 { margin: 0 0 8px; }
.ok-mig-scopes {
	display: grid;
	grid-template-columns: 1fr;
	gap: 10px;
	margin: 16px 0;
	max-width: 640px;
}
.ok-mig-scope {
	display: flex;
	gap: 12px;
	align-items: flex-start;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
	padding: 12px;
	cursor: pointer;
	background: #fff;
}
.ok-mig-scope:has(input:checked) {
	border-color: #0284c7;
	background: #f0f9ff;
}
.ok-mig-scope input { margin-top: 3px; }
.ok-mig-scope strong { display: block; font-size: 13px; }
.ok-mig-scope small { color: #64748b; font-size: 12px; display: block; margin-top: 2px; }
.ok-mig-hint {
	background: #f8fafc;
	border-left: 3px solid #0284c7;
	padding: 10px 12px;
	font-size: 12px;
	color: #334155;
}
.ok-mig-foot {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	padding: 12px 20px;
	border-top: 1px solid #e2e8f0;
	background: #f8fafc;
}
.ok-mig-footnote { color: #64748b; font-size: 12px; }
@media (max-width: 720px) {
	.ok-mig-scopes { grid-template-columns: 1fr; }
	.ok-mig-steps li { font-size: 0; }
	.ok-mig-steps li b { font-size: 11px; }
}
</style>

<script>
(function () {
	var overlay = document.getElementById('ok-mig-wizard');
	if (!overlay) return;

	var panes  = overlay.querySelectorAll('.ok-mig-pane');
	var dots   = overlay.querySelectorAll('.ok-mig-steps li');
	var prev   = overlay.querySelector('.ok-mig-prev');
	var next   = overlay.querySelector('.ok-mig-next');
	var scopes = overlay.querySelectorAll('.ok-mig-scope-cb');
	var order  = [1, 2, 3, 4, 5, 6, 7, 8, 9];
	var hasLegacyPlugins = <?php echo $okcts_mig_plugins ? 'true' : 'false'; ?>;
	var cur    = 1;

	function scopeChecked(v) {
		var el = overlay.querySelector('.ok-mig-scope-cb[value="' + v + '"]');
		return el && el.checked && !el.disabled;
	}

	function visibleSteps() {
		var s = [1];
		if (scopeChecked('settings')) s.push(2);
		if (scopeChecked('sel_cal')) s.push(3);
		if (scopeChecked('sel_svc')) s.push(4);
		if (scopeChecked('content')) s.push(5);
		if (scopeChecked('elementor')) s.push(6);
		if (scopeChecked('postsync')) s.push(7);
		if (hasLegacyPlugins) s.push(8);
		s.push(9);
		return s;
	}

	function syncScopes() {
		// Auswahl-Häkchen in Schritt 3/4 folgen dem Scope.
		overlay.querySelectorAll('.ok-mig-sel-cb').forEach(function (cb) {
			cb.checked = scopeChecked('calendars' === cb.value ? 'sel_cal' : 'sel_svc');
		});
	}

	function show(step) {
		cur = step;
		panes.forEach(function (p) { p.hidden = +p.dataset.pane !== step; });
		dots.forEach(function (d) {
			var n = +d.dataset.step;
			d.classList.toggle('is-active', n === step);
			d.classList.toggle('is-done', n < step);
		});
		var vis = visibleSteps();
		var i = vis.indexOf(step);
		prev.disabled = i <= 0;
		var isLast = i >= 0 && i === vis.length - 1;
		next.style.display = '';
		next.dataset.mode = isLast ? 'close' : 'next';
		next.innerHTML = isLast
			? <?php echo wp_json_encode( esc_html__( 'Schließen', 'oikode-ct-suite' ) ); ?>
			: <?php echo wp_json_encode( esc_html__( 'Weiter', 'oikode-ct-suite' ) ); ?> + ' &rarr;';
	}

	function open() {
		overlay.hidden = false;
		document.body.style.overflow = 'hidden';
		syncScopes();
		show(cur);
	}
	function close() {
		overlay.hidden = true;
		document.body.style.overflow = '';
	}

	var openBtn = document.getElementById('ok-mig-open');
	if (openBtn) openBtn.addEventListener('click', function () { cur = 1; open(); });
	overlay.querySelector('.ok-mig-close').addEventListener('click', close);
	overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !overlay.hidden) close(); });

	prev.addEventListener('click', function () {
		var vis = visibleSteps(), i = vis.indexOf(cur);
		if (i > 0) show(vis[i - 1]);
	});
	next.addEventListener('click', function () {
		if ('close' === next.dataset.mode) { close(); return; }
		syncScopes();
		var vis = visibleSteps(), i = vis.indexOf(cur);
		if (i >= 0 && i < vis.length - 1) show(vis[i + 1]);
	});
	scopes.forEach(function (cb) { cb.addEventListener('change', syncScopes); });

	// Nach POST-Redirect: Wizard auf dem angeforderten Schritt wieder öffnen.
	var m = location.search.match(/[?&]wizard=1/);
	var st = location.search.match(/[?&]step=(\d)/);
	if (m) { cur = st ? +st[1] : 1; open(); }
})();
</script>
