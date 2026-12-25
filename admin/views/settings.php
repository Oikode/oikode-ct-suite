<?php
/**
 * View: Einstellungen (Submenu oikode-ct-suite-settings).
 * Mehrstufiges Side-Menü: Gruppen mit untergeordneten Sektionen
 * (?section=). Connection-Sektionen sind unter „Verbindung" gruppiert.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

// Gruppen (Reihenfolge = Anzeige-Reihenfolge).
$ok_groups = [
	'module'     => __( 'Modules', 'oikode-ct-suite' ),
	'verbindung' => __( 'Connection', 'oikode-ct-suite' ),
	'sync'       => __( 'Sync', 'oikode-ct-suite' ),
	'allgemein'  => __( 'General', 'oikode-ct-suite' ),
];

// Sektionen: label, group ('' = ohne Gruppe, direkte Ebene).
$ok_sections = [
	'module'    => [ 'label' => __( 'Activation', 'oikode-ct-suite' ),                 'group' => 'module' ],
	'zeiten'    => [ 'label' => __( 'Times', 'oikode-ct-suite' ),                    'group' => 'allgemein' ],
	'logging'   => [ 'label' => __( 'Logging', 'oikode-ct-suite' ),                  'group' => 'allgemein' ],
	'presets'   => [ 'label' => __( 'Shortcode presets', 'oikode-ct-suite' ),         'group' => 'allgemein' ],
	'daten'     => [ 'label' => __( 'Data & uninstallation', 'oikode-ct-suite' ),    'group' => 'allgemein' ],
	'tenant'    => [ 'label' => __( 'Tenant', 'oikode-ct-suite' ),                    'group' => 'verbindung' ],
	'passwort'  => [ 'label' => __( 'Password / token', 'oikode-ct-suite' ),           'group' => 'verbindung' ],
	'cron'      => [ 'label' => __( 'Automatic sync', 'oikode-ct-suite' ), 'group' => 'sync' ],
];

// Demo-Sektion nur auf Demo-Subsites (Marker-Option wird vom oikode-demo Plugin gesetzt).
if ( get_option( 'ok_demo_site' ) ) {
	$ok_sections['demo'] = [ 'label' => __( 'Demo', 'oikode-ct-suite' ), 'group' => 'verbindung' ];
}

$ok_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'tenant'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! isset( $ok_sections[ $ok_section ] ) ) {
	$ok_section = 'tenant';
}

$ok_sec_url = static function ( string $sec ) {
	return add_query_arg(
		[ 'page' => Menu::SLUG_SETTINGS, 'section' => $sec ],
		admin_url( 'admin.php' )
	);
};

$ok_render_link = static function ( string $key, string $class = '' ) use ( $ok_sections, $ok_section, $ok_sec_url ) {
	$ok_active = $ok_section === $key ? 'is-active' : '';
	$ok_cls    = trim( $class . ' ' . $ok_active );
	printf(
		'<a class="%s"%s href="%s">%s</a>',
		esc_attr( $ok_cls ),
		$ok_active ? ' aria-current="location"' : '',
		esc_url( $ok_sec_url( $key ) ),
		esc_html( $ok_sections[ $key ]['label'] )
	);
};
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Settings', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Configuration of the ChurchTools connection and general options.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'oikode-ct-suite' ); ?>">
		<?php foreach ( $ok_groups as $ok_gkey => $ok_glabel ) : ?>
			<div class="ok-nav-group"><?php echo esc_html( $ok_glabel ); ?></div>
			<?php foreach ( $ok_sections as $ok_key => $ok_sec ) : ?>
				<?php if ( $ok_gkey === $ok_sec['group'] ) : ?>
					<?php $ok_render_link( $ok_key, 'ok-nav-sub' ); ?>
				<?php endif; ?>
			<?php endforeach; ?>
		<?php endforeach; ?>
		<?php foreach ( $ok_sections as $ok_key => $ok_sec ) : ?>
			<?php if ( '' === $ok_sec['group'] ) : ?>
				<?php $ok_render_link( $ok_key ); ?>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>

	<div class="ok-settings-content">
		<?php
		if ( 'tenant' === $ok_section ) {
			require __DIR__ . '/tenant.php';
		} elseif ( 'zeiten' === $ok_section ) {
			require __DIR__ . '/zeiten.php';
		} elseif ( 'passwort' === $ok_section ) {
			require __DIR__ . '/zugang.php';
		} elseif ( 'cron' === $ok_section ) {
			$ok_conn    = ApiConnection::instance();
			$ok_gnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php if ( 'general_saved' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Sync settings saved.', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="cron" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg></span>
						<h3><?php esc_html_e( 'Automatic sync', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="cron_enabled"><?php esc_html_e( 'Enable cron sync', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="cron_enabled" name="cron_enabled" value="1" <?php checked( \Oikode\CtSuite\Cron::enabled() ); ?>>
										<?php esc_html_e( 'Automatically sync calendars and events', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description">
										<?php esc_html_e( 'When enabled, sync runs in the background via WP-Cron – regardless of whether anyone opens the admin backend.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="cron_interval"><?php esc_html_e( 'Interval', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<select id="cron_interval" name="cron_interval">
										<?php foreach ( [
											'okcts_15min' => __( 'Every 15 minutes', 'oikode-ct-suite' ),
											'okcts_30min' => __( 'Every 30 minutes', 'oikode-ct-suite' ),
											'hourly'      => __( 'Hourly', 'oikode-ct-suite' ),
											'twicedaily'  => __( 'Twice daily', 'oikode-ct-suite' ),
											'daily'       => __( 'Daily', 'oikode-ct-suite' ),
										] as $ok_iv => $ok_iv_label ) : ?>
											<option value="<?php echo esc_attr( $ok_iv ); ?>" <?php selected( \Oikode\CtSuite\Cron::interval(), $ok_iv ); ?>><?php echo esc_html( $ok_iv_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="sync_days_past"><?php esc_html_e( 'Days back', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="number" id="sync_days_past" name="sync_days_past" min="0" max="365" value="<?php echo esc_attr( (string) absint( $ok_conn->get( 'sync_days_past', 7 ) ) ); ?>" style="width:90px;">
									<span class="ok-form-description"><?php esc_html_e( 'How many days into the past to sync.', 'oikode-ct-suite' ); ?></span>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="sync_days_future"><?php esc_html_e( 'Days ahead', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="number" id="sync_days_future" name="sync_days_future" min="1" max="730" value="<?php echo esc_attr( (string) absint( $ok_conn->get( 'sync_days_future', 90 ) ) ); ?>" style="width:90px;">
									<span class="ok-form-description"><?php esc_html_e( 'How many days into the future to sync.', 'oikode-ct-suite' ); ?></span>
								</td>
							</tr>
						</table>
						<?php
						$ok_next = wp_next_scheduled( \Oikode\CtSuite\Cron::HOOK );
						if ( \Oikode\CtSuite\Cron::enabled() && $ok_next ) :
							?>
							<p class="ok-status ok-status-success">
								<span class="ok-status-indicator"></span>
								<?php
								printf(
									/* translators: %s: Datum der nächsten Ausführung */
									esc_html__( 'Next run: %s', 'oikode-ct-suite' ),
									esc_html( wp_date( 'd.m.Y H:i', $ok_next ) )
								);
								?>
							</p>
						<?php endif; ?>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
			<?php
		} elseif ( 'module' === $ok_section ) {
			$ok_ms      = ApiConnection::instance()->settings();
			$ok_gnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ok_ask     = isset( $_GET['cleanup_ask'] ) ? sanitize_key( wp_unslash( $_GET['cleanup_ask'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php if ( 'general_saved' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Module settings saved.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'data_deleted' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Module data permanently deleted.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'data_kept' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Module data kept.', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>
			<?php
			// „Daten löschen oder behalten?"-Frage direkt nach dem Abschalten.
			$ok_ask_info = [
				'groups' => [
					'count'  => ( new \Oikode\CtSuite\Sync\GroupsRepository() )->count() + ( new \Oikode\CtSuite\Sync\GroupPersonsRepository() )->count(),
					/* translators: %d: Anzahl gespeicherter Datensätze */
					'text'   => __( 'There are still %d group data records stored (groups and leaders/contact persons). Deleting removes all of them; a new sync restores the base data. Keeping leaves everything unchanged.', 'oikode-ct-suite' ),
					'delete' => __( 'Permanently delete group data', 'oikode-ct-suite' ),
				],
				'agenda' => [
					'count'  => (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->prefix}okct_agendas" ), // phpcs:ignore
					/* translators: %d: Anzahl gespeicherter Agenden */
					'text'   => __( 'There are still %d agendas stored (including items and songs). Deleting removes all of them; a new sync can restore everything. Keeping leaves everything unchanged.', 'oikode-ct-suite' ),
					'delete' => __( 'Permanently delete agenda data', 'oikode-ct-suite' ),
				],
				'posts'  => [
					'count'  => ( new \Oikode\CtSuite\Sync\CtPostsRepository() )->count_total(),
					/* translators: %d: Anzahl importierter Beiträge */
					'text'   => __( 'There are still %d imported posts. Deleting permanently removes the WordPress posts (images remain in the media library); a new sync can restore everything. Keeping leaves everything unchanged.', 'oikode-ct-suite' ),
					'delete' => __( 'Permanently delete posts', 'oikode-ct-suite' ),
				],
			];
			if ( isset( $ok_ask_info[ $ok_ask ] ) && $ok_ask_info[ $ok_ask ]['count'] > 0 ) :
				?>
			<div class="ok-card" style="border-color:#f59e0b;">
				<div class="ok-card-body">
					<h4 style="margin-top:0;"><?php esc_html_e( 'Module disabled – what about the data?', 'oikode-ct-suite' ); ?></h4>
					<p><?php printf( esc_html( $ok_ask_info[ $ok_ask ]['text'] ), (int) $ok_ask_info[ $ok_ask ]['count'] ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;">
						<input type="hidden" name="action" value="okcts_settings" />
						<input type="hidden" name="okcts_do" value="cleanup_data" />
						<input type="hidden" name="cleanup_module" value="<?php echo esc_attr( $ok_ask ); ?>" />
						<?php wp_nonce_field( 'okcts_settings' ); ?>
						<button type="submit" name="cleanup_decision" value="delete" class="ok-button" style="background:#b91c1c;color:#fff;border-color:#b91c1c;">
							<?php echo esc_html( $ok_ask_info[ $ok_ask ]['delete'] ); ?>
						</button>
						<button type="submit" name="cleanup_decision" value="keep" class="ok-button ok-button-secondary">
							<?php esc_html_e( 'Keep data', 'oikode-ct-suite' ); ?>
						</button>
					</form>
				</div>
			</div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="module" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></span>
						<h3><?php esc_html_e( 'Modules', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<p class="ok-form-description">
							<?php esc_html_e( 'Optional data sources – off by default. Disabling removes the module’s menu entries and output; existing data is only deleted after confirmation.', 'oikode-ct-suite' ); ?>
						</p>
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="groups_enabled"><?php esc_html_e( 'Groups', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="groups_enabled" name="groups_enabled" value="1" <?php checked( ! empty( $ok_ms['groups_enabled'] ) ); ?>>
										<?php esc_html_e( 'Sync group base data (name, description, meeting time, image)', 'oikode-ct-suite' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="groups_persons_enabled"><?php esc_html_e( 'Group leaders', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="groups_persons_enabled" name="groups_persons_enabled" value="1" <?php checked( ! empty( $ok_ms['groups_persons_enabled'] ) ); ?>>
										<?php esc_html_e( 'Sync leaders and contact persons (name, role, photo)', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description"><?php esc_html_e( 'Only applies when the groups module is enabled. Turning this off removes stored person data at the next sync.', 'oikode-ct-suite' ); ?></span>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="agenda_enabled"><?php esc_html_e( 'Agenda', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="agenda_enabled" name="agenda_enabled" value="1" <?php checked( ! empty( $ok_ms['agenda_enabled'] ) ); ?>>
										<?php esc_html_e( 'Sync agendas and songs', 'oikode-ct-suite' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="posts_enabled"><?php esc_html_e( 'Posts', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="posts_enabled" name="posts_enabled" value="1" <?php checked( ! empty( $ok_ms['posts_enabled'] ) ); ?>>
										<?php esc_html_e( 'Sync posts', 'oikode-ct-suite' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="services_persons_enabled"><?php esc_html_e( 'Service persons', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="services_persons_enabled" name="services_persons_enabled" value="1" <?php checked( ! empty( $ok_ms['services_persons_enabled'] ) ); ?>>
										<?php esc_html_e( 'Show person details for services', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description"><?php esc_html_e( 'Stores the person ID and the ChurchTools photo of the assigned person; disabled = only the name.', 'oikode-ct-suite' ); ?></span>
								</td>
							</tr>
						</table>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
			<?php
		} elseif ( 'demo' === $ok_section ) {
			// Wird vom oikode-demo Plugin gerendert (Demo-Status + Aktionen).
			do_action( 'okcts_settings_demo' );
		} elseif ( 'presets' === $ok_section ) {
			$ok_pnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ok_presets = \Oikode\CtSuite\Presets::all();
			?>
			<?php if ( 'preset_saved' === $ok_pnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Preset saved.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'preset_deleted' === $ok_pnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Preset deleted.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'preset_error' === $ok_pnotice ) : ?>
				<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Preset could not be saved (name missing or limit reached).', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>

			<div class="ok-card">
				<div class="ok-card-header">
					<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg></span>
					<h3><?php esc_html_e( 'Saved presets', 'oikode-ct-suite' ); ?></h3>
				</div>
				<div class="ok-card-body">
					<p class="ok-form-description" style="margin-bottom:12px;">
						<?php esc_html_e( 'Presets store frequently used attribute combinations for the [okcts_events] shortcode or the “ChurchTools: List” block. Selectable in the block editor under “Preset”; copyable here as a shortcode.', 'oikode-ct-suite' ); ?>
					</p>
					<?php if ( empty( $ok_presets ) ) : ?>
						<p class="ok-form-description"><?php esc_html_e( 'No presets created yet.', 'oikode-ct-suite' ); ?></p>
					<?php else : ?>
						<table class="ok-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Name', 'oikode-ct-suite' ); ?></th>
									<th><?php esc_html_e( 'Shortcode', 'oikode-ct-suite' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $ok_presets as $ok_pid => $ok_p ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $ok_p['name'] ); ?></strong></td>
										<td><code style="word-break:break-all;"><?php echo esc_html( \Oikode\CtSuite\Presets::to_shortcode( (array) $ok_p['atts'] ) ); ?></code></td>
										<td style="white-space:nowrap;">
											<button type="button" class="ok-button ok-button-secondary ok-button-small" onclick="navigator.clipboard && navigator.clipboard.writeText(this.closest('tr').querySelector('code').textContent)"><?php esc_html_e( 'Copy', 'oikode-ct-suite' ); ?></button>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete preset?', 'oikode-ct-suite' ) ); ?>');">
												<input type="hidden" name="action" value="okcts_settings" />
												<input type="hidden" name="okcts_section" value="presets" />
												<input type="hidden" name="preset_delete" value="<?php echo esc_attr( $ok_pid ); ?>" />
												<?php wp_nonce_field( 'okcts_settings' ); ?>
												<button type="submit" class="ok-button ok-button-secondary ok-button-small"><?php esc_html_e( 'Delete', 'oikode-ct-suite' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="presets" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span>
						<h3><?php esc_html_e( 'Create preset', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="preset_name"><?php esc_html_e( 'Name', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="text" id="preset_name" name="preset_name" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. services (4 weeks)', 'oikode-ct-suite' ); ?>" required>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="preset_atts"><?php esc_html_e( 'Attributes', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="text" id="preset_atts" name="preset_atts" class="large-text" placeholder='limit="4" calendar="1,2" sort="asc" show_image="1"'>
									<span class="ok-form-description">
										<?php esc_html_e( 'Attribute string without brackets (key="value" …). The okcts_events attributes are allowed; a full [okcts_events …] notation is also accepted.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
						</table>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
			<?php
		} elseif ( 'daten' === $ok_section ) {
			$ok_conn    = ApiConnection::instance();
			$ok_gnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php if ( 'general_saved' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Data settings saved.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'import_done' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Configuration imported. Credentials are not included – please check under “Connection” and re-enter if needed.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'import_error' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Import failed – the file is not a valid oikode-ct-suite export.', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="daten" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg></span>
						<h3><?php esc_html_e( 'Data & uninstallation', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="uninstall_delete_data"><?php esc_html_e( 'Remove data on delete', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="uninstall_delete_data" name="uninstall_delete_data" value="1" <?php checked( (bool) $ok_conn->get( 'uninstall_delete_data', true ) ); ?>>
										<?php esc_html_e( 'Delete all data on plugin uninstall', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description">
										<?php esc_html_e( 'Enabled (default): deleting the plugin removes tables, options, transients, cron hooks, the debug log file and imported media. Disabled: only plugin files are removed, synced data is kept.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
						</table>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>

			<div class="ok-card">
				<div class="ok-card-header">
					<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></span>
					<h3><?php esc_html_e( 'Export / import configuration', 'oikode-ct-suite' ); ?></h3>
				</div>
				<div class="ok-card-body">
					<p class="ok-form-description">
						<?php esc_html_e( 'Transfers plugin settings between installations (e.g. staging → production). Credentials (token/password) are not exported for security reasons – re-enter them at the target under “Connection”.', 'oikode-ct-suite' ); ?>
					</p>
					<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="okcts_settings" />
							<input type="hidden" name="okcts_do" value="export_settings" />
							<input type="hidden" name="okcts_section" value="daten" />
							<?php wp_nonce_field( 'okcts_settings' ); ?>
							<button type="submit" class="ok-button ok-button-secondary"><?php esc_html_e( 'Export (JSON)', 'oikode-ct-suite' ); ?></button>
						</form>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
							<input type="hidden" name="action" value="okcts_settings" />
							<input type="hidden" name="okcts_do" value="import_settings" />
							<input type="hidden" name="okcts_section" value="daten" />
							<?php wp_nonce_field( 'okcts_settings' ); ?>
							<input type="file" name="settings_file" accept=".json,application/json" required />
							<button type="submit" class="ok-button ok-button-secondary"><?php esc_html_e( 'Import', 'oikode-ct-suite' ); ?></button>
						</form>
					</div>
				</div>
			</div>
			<?php
		} elseif ( 'logging' === $ok_section ) {
			$ok_conn    = ApiConnection::instance();
			$ok_gnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php if ( 'general_saved' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'General settings saved.', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="logging" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg></span>
						<h3><?php esc_html_e( 'Logging', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="debug_logging"><?php esc_html_e( 'Verbose logging', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="debug_logging" name="debug_logging" value="1" <?php checked( $ok_conn->debug_logging() ); ?>>
										<?php esc_html_e( 'Log debug and info entries', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description">
										<?php esc_html_e( 'By default only warnings and errors are logged (or everything with WP_DEBUG). When enabled, every API call is recorded in the debug section.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="telemetry_optin"><?php esc_html_e( 'Usage info', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="telemetry_optin" name="telemetry_optin" value="1" <?php checked( (bool) $ok_conn->get( 'telemetry_optin', false ) ); ?>>
										<?php esc_html_e( 'Share anonymous usage info with oikode.de', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description">
										<?php esc_html_e( 'Off by default. When enabled, the plugin sends site URL, WordPress/PHP/plugin versions, locale and multisite flag to oikode.de on activation and version updates. No content, no user or ChurchTools data.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
						</table>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
			<?php
		}
		?>
	</div>
</div>
