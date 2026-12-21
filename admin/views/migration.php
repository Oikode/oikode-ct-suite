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
	echo ' <span class="ok-status-success" style="font-size:11px;">' . esc_html( sprintf( __( '✓ migrated on %s', 'oikode-ct-suite' ), $when ) ) . '</span>';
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
	<h2><?php esc_html_e( 'Migration from churchtools-suite', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Differences between the old and new plugin and instructions for switching.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( 'content_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		printf(
			/* translators: 1: updated posts, 2: rewritten shortcodes, 3: skipped */
			esc_html__( 'Content migrated: %1$d posts updated, %2$d shortcodes rewritten, %3$d skipped. Originals are backed up in post meta.', 'oikode-ct-suite' ),
			(int) ( $_GET['upd'] ?? 0 ), (int) ( $_GET['repl'] ?? 0 ), (int) ( $_GET['skip'] ?? 0 )
		);
		?>
	</p></div>
<?php elseif ( 'settings_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		printf( esc_html__( '%d settings adopted.', 'oikode-ct-suite' ), (int) ( $_GET['n'] ?? 0 ) );
		if ( isset( $_GET['sel'] ) ) {
			echo ' ';
			printf(
				(int) ( $_GET['sel_applied'] ?? 0 )
					? esc_html__( 'Selection: %d items applied immediately.', 'oikode-ct-suite' )
					: esc_html__( 'Selection: %d items queued – applied on first sync.', 'oikode-ct-suite' ),
				(int) ( $_GET['sel'] ?? 0 )
			);
		}
		?>
	</p></div>
<?php elseif ( 'postsync_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		printf(
			esc_html__( 'Posts sync applied: %1$d posts linked (okct_ctposts), %2$d skipped. Legacy meta remains untouched – the next sync updates the posts in the new format.', 'oikode-ct-suite' ),
			(int) ( $_GET['upd'] ?? 0 ), (int) ( $_GET['skip'] ?? 0 )
		);
		?>
	</p></div>
<?php elseif ( 'plugins_done' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p>
		<?php printf( esc_html__( '%d legacy plugin(s) deactivated. Data remains untouched.', 'oikode-ct-suite' ), (int) ( $_GET['n'] ?? 0 ) ); ?>
	</p></div>
<?php elseif ( 'reverted' === $okcts_mig_msg ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Post restored from backup.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'none_selected' === $okcts_mig_msg ) : ?>
	<div class="notice notice-warning"><p><?php esc_html_e( 'No posts selected.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<div class="ok-migration-layout">
	<aside class="ok-migration-nav">
		<h3><?php esc_html_e( 'Sections', 'oikode-ct-suite' ); ?></h3>
		<nav>
			<a href="#assistent" class="ok-migration-link"><?php esc_html_e( 'Assistant', 'oikode-ct-suite' ); ?></a>
			<a href="#overview" class="ok-migration-link"><?php esc_html_e( 'Overview', 'oikode-ct-suite' ); ?></a>
			<a href="#shortcodes" class="ok-migration-link"><?php esc_html_e( 'Shortcodes', 'oikode-ct-suite' ); ?></a>
			<a href="#features" class="ok-migration-link"><?php esc_html_e( 'New features', 'oikode-ct-suite' ); ?></a>
			<a href="#attributes" class="ok-migration-link"><?php esc_html_e( 'Attribute mapping', 'oikode-ct-suite' ); ?></a>
			<a href="#steps" class="ok-migration-link"><?php esc_html_e( 'Migration steps', 'oikode-ct-suite' ); ?></a>
		</nav>
	</aside>

	<main class="ok-migration-content">
		<section id="assistent" class="ok-migration-section">
			<h3><?php esc_html_e( 'Migration wizard', 'oikode-ct-suite' ); ?></h3>

			<?php if ( ! $okcts_mig_detected ) : ?>
				<div class="ok-migration-card">
					<p><strong><?php esc_html_e( 'No legacy plugin found.', 'oikode-ct-suite' ); ?></strong></p>
					<p><?php esc_html_e( 'Neither churchtools-suite options nor an installation of the legacy plugin were detected. The wizard is not needed.', 'oikode-ct-suite' ); ?></p>
				</div>
			<?php else : ?>

				<div class="ok-migration-cards">
					<div class="ok-migration-card">
						<h4><?php esc_html_e( 'Detection', 'oikode-ct-suite' ); ?></h4>
						<ul>
							<li><?php echo $okcts_mig_active
								? '<span class="ok-status-warning">' . esc_html__( 'churchtools-suite is active – deactivate after migration (do not delete)', 'oikode-ct-suite' ) . '</span>'
								: esc_html__( 'churchtools-suite detected (not active)', 'oikode-ct-suite' ); ?></li>
							<li><?php printf( esc_html__( '%d posts with legacy shortcodes/blocks found', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['posts'] ); ?></li>
							<?php if ( ! empty( $okcts_mig_scan['totals']['elementor_widgets'] ) ) : ?>
							<li><?php printf( esc_html__( 'of which %d Elementor widgets (churchtools-suite-elementor)', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['elementor_widgets'] ); ?></li>
							<?php endif; ?>
							<?php if ( $okcts_mig_sel['found'] ) : ?>
							<li><?php printf( esc_html__( '%d selected calendars/services in the legacy data', 'oikode-ct-suite' ), (int) $okcts_mig_sel['counts']['calendars'] + (int) $okcts_mig_sel['counts']['services'] ); ?></li>
							<?php endif; ?>
						</ul>
					</div>
					<div class="ok-migration-card">
						<h4><?php esc_html_e( 'Assistant', 'oikode-ct-suite' ); ?></h4>
						<p><?php esc_html_e( 'Guided migration in nine steps – you choose what gets carried over. Original content is backed up to post meta, every step is reversible.', 'oikode-ct-suite' ); ?></p>
						<p><button type="button" class="button button-primary" id="ok-mig-open"><?php esc_html_e( 'Start wizard', 'oikode-ct-suite' ); ?></button></p>
						<small><?php esc_html_e( 'Events/calendars are deliberately not copied – they come fresh from ChurchTools via sync.', 'oikode-ct-suite' ); ?></small>
					</div>
				</div>

				<div class="ok-mig-overlay" id="ok-mig-wizard" hidden>
					<div class="ok-mig-dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Migration wizard', 'oikode-ct-suite' ); ?>">
						<div class="ok-mig-head">
							<h3><?php esc_html_e( 'Migration wizard', 'oikode-ct-suite' ); ?> <small>churchtools-suite &rarr; oikode-ct-suite</small></h3>
							<button type="button" class="ok-mig-close" aria-label="<?php esc_attr_e( 'Close', 'oikode-ct-suite' ); ?>">&times;</button>
						</div>
						<ol class="ok-mig-steps">
							<li data-step="1" class="is-active"><b>1</b> <?php esc_html_e( 'Sections', 'oikode-ct-suite' ); ?></li>
							<li data-step="2"><b>2</b> <?php esc_html_e( 'Sync', 'oikode-ct-suite' ); ?></li>
							<li data-step="3"><b>3</b> <?php esc_html_e( 'Calendar', 'oikode-ct-suite' ); ?></li>
							<li data-step="4"><b>4</b> <?php esc_html_e( 'Services', 'oikode-ct-suite' ); ?></li>
							<li data-step="5"><b>5</b> <?php esc_html_e( 'Blocks', 'oikode-ct-suite' ); ?></li>
							<li data-step="6"><b>6</b> <?php esc_html_e( 'Elementor', 'oikode-ct-suite' ); ?></li>
							<li data-step="7"><b>7</b> <?php esc_html_e( 'Posts', 'oikode-ct-suite' ); ?></li>
							<li data-step="8"><b>8</b> <?php esc_html_e( 'Plugins', 'oikode-ct-suite' ); ?></li>
							<li data-step="9"><b>9</b> <?php esc_html_e( 'Finish', 'oikode-ct-suite' ); ?></li>
						</ol>
						<div class="ok-mig-body">

							<div class="ok-mig-pane" data-pane="1">
								<h4><?php esc_html_e( 'What should be migrated?', 'oikode-ct-suite' ); ?></h4>
								<p><?php esc_html_e( 'Choose the scopes. Each scope is shown to you for confirmation before it runs – nothing happens automatically.', 'oikode-ct-suite' ); ?></p>
								<div class="ok-mig-scopes">
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="settings" checked />
										<span>
											<strong><?php esc_html_e( 'Connection & sync', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'settings' ); ?>
											<small><?php esc_html_e( 'CT URL, auth, username, password/token (re-encrypted), sync window, cron', 'oikode-ct-suite' ); ?></small>
										</span>
									</label>
									<?php if ( $okcts_sel_n_cal || $okcts_mig_pend_cal ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="sel_cal" checked />
										<span>
											<strong><?php esc_html_e( 'Calendar selection', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'sel_cal' ); ?>
											<small><?php printf( esc_html__( 'Selection, public flag, translations, calendar images, sorting (%d selected in legacy data)', 'oikode-ct-suite' ), $okcts_sel_n_cal ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_sel_n_svc || $okcts_mig_pend_svc ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="sel_svc" checked />
										<span>
											<strong><?php esc_html_e( 'Service selection', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'sel_svc' ); ?>
											<small><?php printf( esc_html__( 'Services + service groups: selection, “show all” flag, translations, sorting (%d selected in legacy data)', 'oikode-ct-suite' ), $okcts_sel_n_svc ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_mig_scan['totals']['content_items'] ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="content" checked />
										<span>
											<strong><?php esc_html_e( 'Blocks & shortcodes', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'content' ); ?>
											<small><?php printf( esc_html__( '%1$d occurrences in %2$d posts — legacy shortcodes (cts_*) and the legacy block (churchtools-suite/events) are rewritten to the new shortcodes/blocks. Original is backed up, rollback per post', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['content_items'], count( $okcts_content_posts ) ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_mig_scan['totals']['elementor_items'] ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="elementor" checked />
										<span>
											<strong><?php esc_html_e( 'Elementor', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'elementor' ); ?>
											<small><?php printf( esc_html__( '%1$d occurrences — legacy widget → shortcode widget + legacy shortcodes (cts_*) in widget/meta settings', 'oikode-ct-suite' ), (int) $okcts_mig_scan['totals']['elementor_items'] ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( $okcts_ps_posts ) : ?>
									<label class="ok-mig-scope">
										<input type="checkbox" class="ok-mig-scope-cb" value="postsync" checked />
										<span>
											<strong><?php esc_html_e( 'Posts sync (posts)', 'oikode-ct-suite' ); ?></strong><?php $okcts_ran_badge( 'postsync' ); ?>
											<small><?php printf( esc_html__( '%d posts from the legacy posts-sync addon – the mapping (GUID → WP post) is carried over to the new posts module so sync updates them instead of creating duplicates', 'oikode-ct-suite' ), count( $okcts_ps_posts ) ); ?></small>
										</span>
									</label>
									<?php endif; ?>
									<?php if ( ! $okcts_mig_scan['totals']['content_items'] && ! $okcts_mig_scan['totals']['elementor_items'] ) : ?>
									<p class="ok-mig-hint"><strong><?php esc_html_e( 'Scan:', 'oikode-ct-suite' ); ?></strong> <?php esc_html_e( 'No migratable legacy content found – only configuration is offered.', 'oikode-ct-suite' ); ?></p>
									<?php endif; ?>
								</div>
								<p class="ok-mig-hint"><strong><?php esc_html_e( 'Note:', 'oikode-ct-suite' ); ?></strong> <?php esc_html_e( 'Events/calendars are deliberately not copied – they come fresh from ChurchTools via sync. Legacy tables remain untouched.', 'oikode-ct-suite' ); ?></p>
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
											<th><?php esc_html_e( 'Post', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Old', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'New', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Notices', 'oikode-ct-suite' ); ?></th>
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
														<?php if ( $okcts_p['done'] ) : ?><br><span class="ok-status-success"><?php esc_html_e( 'already migrated', 'oikode-ct-suite' ); ?></span><?php endif; ?>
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
															<button type="submit" form="okcts-rev-<?php echo (int) $okcts_p['id']; ?>" class="button button-small"><?php esc_html_e( 'Reset', 'oikode-ct-suite' ); ?></button>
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
										<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Original is backed up to post meta – every post is reversible via “Reset”.', 'oikode-ct-suite' ); ?></small>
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
								<h4><?php esc_html_e( 'Step 5: Blocks & shortcodes', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'content' ); ?></h4>
								<?php if ( $okcts_content_posts ) : ?>
									<p>
										<?php printf(
											esc_html__( '%1$d posts with %2$d occurrences (legacy shortcodes + legacy blocks) found in post_content. Check the box and run.', 'oikode-ct-suite' ),
											count( $okcts_content_posts ), (int) $okcts_mig_scan['totals']['content_items']
										); ?>
									</p>
									<?php $okcts_mig_items_table( $okcts_content_posts, 'content', __( 'Rewrite selected', 'oikode-ct-suite' ) ); ?>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'No legacy shortcodes/blocks found in posts.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="6" hidden>
								<h4><?php esc_html_e( 'Step 6: Elementor', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'elementor' ); ?></h4>
								<?php if ( $okcts_el_posts ) : ?>
									<p>
										<?php printf(
											esc_html__( '%1$d posts with %2$d occurrences found in Elementor/meta data. Legacy widgets become okcts_events widgets (or shortcode widgets when the Elementor addon is inactive); shortcodes in widget settings and meta fields are replaced.', 'oikode-ct-suite' ),
											count( $okcts_el_posts ), (int) $okcts_mig_scan['totals']['elementor_items']
										); ?>
									</p>
									<?php $okcts_mig_items_table( $okcts_el_posts, 'elementor', __( 'Convert selected', 'oikode-ct-suite' ) ); ?>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'No Elementor/meta data with legacy shortcodes found.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="2" hidden>
								<h4><?php esc_html_e( 'Step 2: Apply connection & sync', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'settings' ); ?></h4>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="okcts_migration" />
									<input type="hidden" name="okcts_do" value="apply_settings" />
									<input type="hidden" name="mig_from" value="settings" />
									<?php wp_nonce_field( 'okcts_migration' ); ?>
									<table class="ok-migration-table">
										<thead><tr>
											<th style="width:26px;"></th>
											<th><?php esc_html_e( 'Setting', 'oikode-ct-suite' ); ?></th>
											<th><?php esc_html_e( 'Value (old)', 'oikode-ct-suite' ); ?></th>
										</tr></thead>
										<tbody>
										<?php foreach ( $okcts_mig_settings as $okcts_key => $okcts_s ) : ?>
											<tr>
												<td><input type="checkbox" name="mig_settings[]" value="<?php echo esc_attr( $okcts_key ); ?>" <?php checked( $okcts_s['found'] ); ?> <?php disabled( ! $okcts_s['found'] ); ?> /></td>
												<td><strong><?php echo esc_html( $okcts_s['label'] ); ?></strong><br><small><code><?php echo esc_html( $okcts_key ); ?></code></small></td>
												<td><?php echo $okcts_s['found'] ? esc_html( $okcts_s['display'] ) : '<span class="ok-status-inactive">' . esc_html__( '(not set)', 'oikode-ct-suite' ) . '</span>'; ?></td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
									<p style="margin-top:12px;">
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Apply selected', 'oikode-ct-suite' ); ?></button>
										<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Password/token are re-encrypted with current salts.', 'oikode-ct-suite' ); ?></small>
									</p>
								</form>
							</div>

							<?php
							// Auswahl-Pane (Kalender bzw. Dienste) – gemeinsames Markup.
							$okcts_mig_sel_pane = function ( string $part, string $from, int $step, string $title, string $desc, string $table, int $count, bool $pending ) use ( $okcts_sel_applied, $okcts_ran_badge ) : void {
								?>
								<div class="ok-mig-pane" data-pane="<?php echo (int) $step; ?>" hidden>
									<h4><?php printf( esc_html__( 'Step %1$d: %2$s', 'oikode-ct-suite' ), $step, esc_html( $title ) ); ?><?php $okcts_ran_badge( $from ); ?></h4>
									<p><?php echo esc_html( $desc ); ?></p>
									<?php if ( $okcts_sel_applied ) : ?>
										<p><span class="ok-status-success"><?php
											printf( esc_html__( 'Legacy selection applied: %1$d calendars, %2$d services, %3$d service groups.', 'oikode-ct-suite' ),
												(int) ( $okcts_sel_applied['calendars'] ?? 0 ),
												(int) ( $okcts_sel_applied['services'] ?? 0 ),
												(int) ( $okcts_sel_applied['service_groups'] ?? 0 ) );
										?></span></p>
									<?php endif; ?>
									<?php if ( $pending ) : ?>
										<p><span class="ok-status-warning"><?php esc_html_e( 'Queued – will be applied automatically on first sync.', 'oikode-ct-suite' ); ?></span></p>
									<?php elseif ( ! $count ) : ?>
										<p class="ok-status-success"><?php esc_html_e( 'No selection found in legacy data.', 'oikode-ct-suite' ); ?></p>
									<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="okcts_migration" />
										<input type="hidden" name="okcts_do" value="apply_settings" />
										<input type="hidden" name="mig_from" value="<?php echo esc_attr( $from ); ?>" />
										<?php wp_nonce_field( 'okcts_migration' ); ?>
										<table class="ok-migration-table">
											<thead><tr>
												<th style="width:26px;"></th>
												<th><?php esc_html_e( 'Section', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'Legacy data', 'oikode-ct-suite' ); ?></th>
											</tr></thead>
											<tbody>
												<tr>
													<td><input type="checkbox" class="ok-mig-sel-cb" name="mig_selection[]" value="<?php echo esc_attr( $part ); ?>" checked /></td>
													<td><strong><?php echo esc_html( $title ); ?></strong><br>
														<small><code><?php echo esc_html( $table ); ?></code></small></td>
													<td><?php printf( esc_html__( '%d items selected – including configuration (see description above)', 'oikode-ct-suite' ), $count ); ?></td>
												</tr>
											</tbody>
										</table>
										<p style="margin-top:12px;">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Apply selection', 'oikode-ct-suite' ); ?></button>
											<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'With empty tables, the selection is queued until the first sync.', 'oikode-ct-suite' ); ?></small>
										</p>
									</form>
									<?php endif; ?>
								</div>
								<?php
							};

							$okcts_mig_sel_pane(
								'calendars', 'sel_cal', 3,
								__( 'Calendar selection', 'oikode-ct-suite' ),
								__( 'The configured calendar selection from legacy data: is_selected, public flag, translated names, calendar images, sorting. The calendars themselves come fresh from ChurchTools via sync.', 'oikode-ct-suite' ),
								'cts_calendars', $okcts_sel_n_cal, $okcts_mig_pend_cal
							);
							$okcts_mig_sel_pane(
								'services', 'sel_svc', 4,
								__( 'Service selection', 'oikode-ct-suite' ),
								__( 'The configured selection of services and service groups: is_selected, view_all, translated names, sorting.', 'oikode-ct-suite' ),
								'cts_services / cts_service_groups', $okcts_sel_n_svc, $okcts_mig_pend_svc
							);
							?>

							<div class="ok-mig-pane" data-pane="7" hidden>
								<h4><?php esc_html_e( 'Step 7: Posts (posts sync)', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'postsync' ); ?></h4>
								<p><?php esc_html_e( 'Posts created by the legacy posts-sync addon from ChurchTools. The GUID → WP post mapping is carried over to the new posts module (okct_ctposts) – the next sync updates these posts instead of creating duplicates. Legacy meta remains untouched.', 'oikode-ct-suite' ); ?></p>
								<?php if ( $okcts_ps_posts ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="okcts_migration" />
										<input type="hidden" name="okcts_do" value="apply_postsync" />
										<?php wp_nonce_field( 'okcts_migration' ); ?>
										<table class="ok-migration-table">
											<thead><tr>
												<th style="width:26px;"></th>
												<th><?php esc_html_e( 'Post', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'CT GUID', 'oikode-ct-suite' ); ?></th>
												<th><?php esc_html_e( 'CT group', 'oikode-ct-suite' ); ?></th>
											</tr></thead>
											<tbody>
											<?php foreach ( $okcts_ps_posts as $okcts_pp ) : ?>
												<tr>
													<td><input type="checkbox" name="mig_posts[]" value="<?php echo (int) $okcts_pp['id']; ?>" <?php checked( ! $okcts_pp['done'] ); ?> /></td>
													<td><strong><?php echo esc_html( $okcts_pp['title'] ); ?></strong><br>
														<small><?php echo esc_html( $okcts_pp['type'] . ' · ' . $okcts_pp['status'] . ' · #' . $okcts_pp['id'] ); ?></small>
														<?php if ( $okcts_pp['done'] ) : ?><br><span class="ok-status-success"><?php esc_html_e( 'already applied', 'oikode-ct-suite' ); ?></span><?php endif; ?></td>
													<td><code><?php echo esc_html( $okcts_pp['guid'] ); ?></code></td>
													<td><?php echo $okcts_pp['group'] ? (int) $okcts_pp['group'] : '—'; ?></td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										<p style="margin-top:12px;">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Apply selected', 'oikode-ct-suite' ); ?></button>
											<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'The first sync rewrites the content once in the new format.', 'oikode-ct-suite' ); ?></small>
										</p>
									</form>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'No posts from the legacy posts-sync addon found.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="8" hidden>
								<h4><?php esc_html_e( 'Step 8: Deactivate legacy plugins', 'oikode-ct-suite' ); ?><?php $okcts_ran_badge( 'plugins' ); ?></h4>
								<p><?php esc_html_e( 'Optional: deactivate old churchtools-suite plugins. Nothing is deleted – all legacy data remains untouched and can be reactivated anytime. Only run this once sync and content are migrated!', 'oikode-ct-suite' ); ?></p>
								<?php if ( $okcts_mig_plugins ) : ?>
									<?php $okcts_any_active = (bool) array_filter( array_column( $okcts_mig_plugins, 'active' ) ); ?>
									<?php if ( ! $okcts_any_active ) : ?>
										<p><span class="ok-status-success"><?php esc_html_e( 'All detected legacy plugins are already deactivated.', 'oikode-ct-suite' ); ?></span></p>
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
													<td><?php echo $okcts_pl['active'] ? '<span class="ok-status-warning">' . esc_html__( 'active', 'oikode-ct-suite' ) . '</span>' : '<span class="ok-status-success">' . esc_html__( 'inactive', 'oikode-ct-suite' ) . '</span>'; ?></td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										<?php if ( $okcts_any_active ) : ?>
										<p style="margin-top:12px;">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Deactivate selected', 'oikode-ct-suite' ); ?></button>
											<small style="margin-left:8px;color:#64748b;"><?php esc_html_e( 'Or “Next” to skip – the plugins will then remain active.', 'oikode-ct-suite' ); ?></small>
										</p>
										<?php endif; ?>
									</form>
								<?php else : ?>
									<p class="ok-status-success"><?php esc_html_e( 'No legacy plugins installed.', 'oikode-ct-suite' ); ?></p>
								<?php endif; ?>
							</div>

							<div class="ok-mig-pane" data-pane="9" hidden>
								<h4><?php esc_html_e( 'Step 9: Finish', 'oikode-ct-suite' ); ?></h4>
								<ul>
									<li><?php esc_html_e( 'Run a new sync (Sync → “Sync everything”) – events come fresh from ChurchTools.', 'oikode-ct-suite' ); ?></li>
									<li><?php esc_html_e( 'Legacy plugins are deactivated or can be deactivated in step 8 – do not delete (data remains untouched).', 'oikode-ct-suite' ); ?></li>
									<li><?php esc_html_e( 'Check Elementor pages in the editor – legacy widgets were converted to Elementor shortcode widgets using the new suite shortcodes.', 'oikode-ct-suite' ); ?></li>
									<?php if ( $okcts_mig_report ) : ?>
										<li>
											<?php esc_html_e( 'Latest report:', 'oikode-ct-suite' ); ?>
											<?php echo esc_html( $okcts_mig_report['time'] ?? '' ); ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
												<input type="hidden" name="action" value="okcts_migration" />
												<input type="hidden" name="okcts_do" value="download_report" />
												<?php wp_nonce_field( 'okcts_migration' ); ?>
												<button type="submit" class="button button-small"><?php esc_html_e( 'Download report', 'oikode-ct-suite' ); ?></button>
											</form>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						</div>
						<div class="ok-mig-foot">
							<button type="button" class="button ok-mig-prev" disabled>&larr; <?php esc_html_e( 'Back', 'oikode-ct-suite' ); ?></button>
							<span class="ok-mig-footnote"><?php esc_html_e( 'Originals are backed up – every step is reversible.', 'oikode-ct-suite' ); ?></span>
							<button type="button" class="button button-primary ok-mig-next"><?php esc_html_e( 'Next', 'oikode-ct-suite' ); ?> &rarr;</button>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</section>

		<section id="overview" class="ok-migration-section">
			<h3><?php esc_html_e( 'Overview', 'oikode-ct-suite' ); ?></h3>
			<p>
				<?php esc_html_e( 'The new plugin oikode-ct-suite fully replaces churchtools-suite. It keeps the core functionality (syncing calendars and events) but simplifies the structure and integrates better with Gutenberg.', 'oikode-ct-suite' ); ?>
			</p>
			<div class="ok-migration-cards">
				<div class="ok-migration-card">
					<h4><?php esc_html_e( 'Legacy plugin', 'oikode-ct-suite' ); ?></h4>
					<ul>
						<li><?php esc_html_e( '7 shortcodes (cts_list, cts_grid, cts_calendar, cts_countdown, cts_carousel, cts_event, churchtools_events)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '5+ list views per shortcode', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Shortcodes + 1 combo block (churchtools-suite/events)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Lots of configuration per view', 'oikode-ct-suite' ); ?></li>
					</ul>
				</div>
				<div class="ok-migration-card">
					<h4><?php esc_html_e( 'New plugin', 'oikode-ct-suite' ); ?></h4>
					<ul>
						<li><?php esc_html_e( '7 shortcodes: okcts_events (list), okcts_grid (grid), okcts_calendar (month/week/day), okcts_event (single event), okcts_countdown, okcts_agenda (agenda), okcts_groups (groups)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '3 styles (modern, compact, minimal)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '8 Gutenberg blocks: ChurchTools: List, Grid, Calendar, Event, Carousel, Countdown, Agenda, Groups', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Design tab (colors, custom CSS)', 'oikode-ct-suite' ); ?></li>
					</ul>
				</div>
			</div>
		</section>

		<section id="shortcodes" class="ok-migration-section">
			<h3><?php esc_html_e( 'Shortcode mapping', 'oikode-ct-suite' ); ?></h3>
			<table class="ok-migration-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Legacy plugin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'New plugin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Status', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>cts_list</code></td>
						<td><code>[okcts_events layout="list"]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Ported', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_grid</code></td>
						<td><code>[okcts_grid]</code> <small>(Alt: <code>okcts_events layout="grid"</code>)</small></td>
						<td class="ok-status-success"><?php esc_html_e( 'Ported (3 grid styles, 1–4 columns)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_calendar</code></td>
						<td><code>[okcts_calendar]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Ported (month/week/day, AJAX nav, modal)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_countdown</code></td>
						<td><code>[okcts_countdown]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Ported (6 variants: hero/card/ring/split/banner/minimal)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_carousel</code></td>
						<td><code>[okcts_events layout="carousel"]</code> <small>(Block „ChurchTools: Karussell")</small></td>
						<td class="ok-status-success"><?php esc_html_e( 'Ported (card slider, 1–4 slides per view)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_event</code></td>
						<td><code>[okcts_event]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Ported (card/row, id or automatic)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>churchtools_events</code></td>
						<td><code>[okcts_events]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Alias', 'oikode-ct-suite' ); ?></td>
					</tr>
				</tbody>
			</table>
			<p style="margin-top:12px;">
				<?php esc_html_e( '7 shortcodes: okcts_events (list), okcts_grid (grid), okcts_calendar (month/week/day), okcts_event (single event), okcts_countdown, okcts_agenda (agenda), okcts_groups (groups). Plus 8 Gutenberg blocks in the “Oikode ChurchTools” category: ChurchTools: List, Grid, Calendar, Event, Carousel, Countdown, Agenda, Groups – all with live preview and design tab.', 'oikode-ct-suite' ); ?>
			</p>
		</section>

		<section id="features" class="ok-migration-section">
			<h3><?php esc_html_e( 'New features', 'oikode-ct-suite' ); ?></h3>
			<div class="ok-migration-grid">
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Gutenberg blocks', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Eight blocks named ChurchTools: List, Grid, Calendar, Event, Carousel, Countdown, Agenda, Groups – visual configuration, no shortcode parameters needed.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Design tab', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Calendar colors, theme colors or custom colors via picker. Custom CSS per block.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Event info modes', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'event_info controls the info display per event: direct (inline), icon (ℹ opens modal), tooltip, click (modal) or none – for list, grid and calendar.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Grid layout', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Grid with cards (image on top, date badge) – responsive 1–4 columns, 3 styles (modern/compact/minimal).', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Calendar (month/week/day)', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Standalone shortcode/block okcts_calendar: three switchable views, AJAX navigation without reload, own colors.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Archive mode', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Show past events (archive="1") – ideal for review pages.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Tag filter', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Filter events by tags (tags="Youth,Prayer"). OR logic.', 'oikode-ct-suite' ); ?></p>
				</div>
			</div>
		</section>

		<section id="attributes" class="ok-migration-section">
			<h3><?php esc_html_e( 'Attribute mapping', 'oikode-ct-suite' ); ?></h3>
			<table class="ok-migration-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Alt attribute', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'New attribute', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Notice', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>view="modern"</code></td>
						<td><code>style="modern"</code></td>
						<td><?php esc_html_e( 'Renamed, values: modern, compact, minimal', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>view="grid"</code></td>
						<td><code>okcts_grid</code></td>
						<td><?php esc_html_e( 'Grid is its own shortcode/block; grid_style="modern|compact|minimal", columns 1–4', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>columns</code></td>
						<td><code>columns</code></td>
						<td><?php esc_html_e( 'Keep (1–4)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>grid view-Varianten</code></td>
						<td><code>grid_style="modern|compact|minimal"</code></td>
						<td><?php esc_html_e( 'Grid has its own styles, separate from the list style', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>date_from</code> / <code>date_to</code></td>
						<td><code>archive</code> + <code>date_mode</code></td>
						<td><?php esc_html_e( 'Simplified: archive mode + “from today 0:00”', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>show_event_description</code></td>
						<td><code>show_info</code></td>
						<td><?php esc_html_e( 'Simplified (no event/terminology split)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>style_mode="theme"</code></td>
						<td><code>color_mode="theme"</code></td>
						<td><?php esc_html_e( 'color_mode: calendar | theme | custom', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>custom_primary_color</code> etc.</td>
						<td><code>color_primary</code> etc.</td>
						<td><?php esc_html_e( 'Design tab in the block, custom CSS per block', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>from</code> / <code>to</code></td>
						<td><code>archive</code> + <code>date_mode</code></td>
						<td><?php esc_html_e( 'Simplified: archive mode + “from today 0:00”', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>show_past_events</code></td>
						<td><code>archive="1"</code></td>
						<td><?php esc_html_e( 'Archive mode', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>event_action="modal"</code></td>
						<td><code>event_info="click"</code></td>
						<td><?php esc_html_e( 'Unified: direct | icon | tooltip | click | none (applies to list, grid and calendar)', 'oikode-ct-suite' ); ?></td>
					</tr>
				</tbody>
			</table>
		</section>

		<section id="steps" class="ok-migration-section">
			<h3><?php esc_html_e( 'Migration steps', 'oikode-ct-suite' ); ?></h3>
			<ol class="ok-migration-steps">
				<li>
					<strong><?php esc_html_e( 'Create backup', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Back up database and files before switching.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Deactivate legacy plugin', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In Plugins → deactivate churchtools-suite.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Install new plugin', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Upload and activate oikode-ct-suite.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Configure connection', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Integration Suite → Settings → ChurchTools connection (tenant, API token).', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Run sync', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Calendars & Events → trigger sync manually.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Adjust shortcodes', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In pages/posts: cts_list → okcts_events, cts_grid → okcts_grid, cts_calendar → okcts_calendar (or the same-named blocks “ChurchTools: List/Grid/Calendar”).', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Customize design', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In the block editor: use the design tab (color mode, colors, radius, gap, custom CSS) – on all eight blocks.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Test', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Check frontend – events, calendar colors, modal.', 'oikode-ct-suite' ); ?></p>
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
			? <?php echo wp_json_encode( esc_html__( 'Close', 'oikode-ct-suite' ) ); ?>
			: <?php echo wp_json_encode( esc_html__( 'Next', 'oikode-ct-suite' ) ); ?> + ' &rarr;';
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
