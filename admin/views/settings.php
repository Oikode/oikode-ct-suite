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
	'allgemein'  => __( 'Allgemein', 'oikode-ct-suite' ),
	'verbindung' => __( 'Verbindung', 'oikode-ct-suite' ),
	'sync'       => __( 'Synchronisation', 'oikode-ct-suite' ),
];

// Sektionen: label, group ('' = ohne Gruppe, direkte Ebene).
$ok_sections = [
	'logging'   => [ 'label' => __( 'Logging', 'oikode-ct-suite' ),                  'group' => 'allgemein' ],
	'tenant'    => [ 'label' => __( 'Tenant', 'oikode-ct-suite' ),                    'group' => 'verbindung' ],
	'passwort'  => [ 'label' => __( 'Passwort / Token', 'oikode-ct-suite' ),           'group' => 'verbindung' ],
	'cron'      => [ 'label' => __( 'Automatische Synchronisation', 'oikode-ct-suite' ), 'group' => 'sync' ],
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
	<h2><?php esc_html_e( 'Einstellungen', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Konfiguration der ChurchTools-Anbindung und allgemeine Optionen.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Einstellungs-Bereiche', 'oikode-ct-suite' ); ?>">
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
		} elseif ( 'passwort' === $ok_section ) {
			require __DIR__ . '/zugang.php';
		} elseif ( 'cron' === $ok_section ) {
			$ok_conn    = ApiConnection::instance();
			$ok_gnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php if ( 'general_saved' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Sync-Einstellungen gespeichert.', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="cron" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg></span>
						<h3><?php esc_html_e( 'Automatische Synchronisation', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="cron_enabled"><?php esc_html_e( 'Cron-Sync aktivieren', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="cron_enabled" name="cron_enabled" value="1" <?php checked( \Oikode\CtSuite\Cron::enabled() ); ?>>
										<?php esc_html_e( 'Kalender und Termine automatisch synchronisieren', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description">
										<?php esc_html_e( 'Wenn aktiviert, läuft die Synchronisation im Hintergrund per WP-Cron – unabhängig davon, ob jemand das Admin-Backend öffnet.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="cron_interval"><?php esc_html_e( 'Intervall', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<select id="cron_interval" name="cron_interval">
										<?php foreach ( [
											'okcts_15min' => __( 'Alle 15 Minuten', 'oikode-ct-suite' ),
											'okcts_30min' => __( 'Alle 30 Minuten', 'oikode-ct-suite' ),
											'hourly'      => __( 'Stündlich', 'oikode-ct-suite' ),
											'twicedaily'  => __( 'Zweimal täglich', 'oikode-ct-suite' ),
											'daily'       => __( 'Täglich', 'oikode-ct-suite' ),
										] as $ok_iv => $ok_iv_label ) : ?>
											<option value="<?php echo esc_attr( $ok_iv ); ?>" <?php selected( \Oikode\CtSuite\Cron::interval(), $ok_iv ); ?>><?php echo esc_html( $ok_iv_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="sync_days_past"><?php esc_html_e( 'Tage rückwärts', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="number" id="sync_days_past" name="sync_days_past" min="0" max="365" value="<?php echo esc_attr( (string) absint( $ok_conn->get( 'sync_days_past', 7 ) ) ); ?>" style="width:90px;">
									<span class="ok-form-description"><?php esc_html_e( 'Wie viele Tage in die Vergangenheit synchronisiert wird.', 'oikode-ct-suite' ); ?></span>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="sync_days_future"><?php esc_html_e( 'Tage voraus', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="number" id="sync_days_future" name="sync_days_future" min="1" max="730" value="<?php echo esc_attr( (string) absint( $ok_conn->get( 'sync_days_future', 90 ) ) ); ?>" style="width:90px;">
									<span class="ok-form-description"><?php esc_html_e( 'Wie viele Tage in die Zukunft synchronisiert wird.', 'oikode-ct-suite' ); ?></span>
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
									esc_html__( 'Nächster Lauf: %s', 'oikode-ct-suite' ),
									esc_html( wp_date( 'd.m.Y H:i', $ok_next ) )
								);
								?>
							</p>
						<?php endif; ?>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Speichern', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
			<?php
		} elseif ( 'demo' === $ok_section ) {
			// Wird vom oikode-demo Plugin gerendert (Demo-Status + Aktionen).
			do_action( 'okcts_settings_demo' );
		} elseif ( 'logging' === $ok_section ) {
			$ok_conn    = ApiConnection::instance();
			$ok_gnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php if ( 'general_saved' === $ok_gnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Allgemeine Einstellungen gespeichert.', 'oikode-ct-suite' ); ?></p></div>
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
								<th scope="row"><label for="debug_logging"><?php esc_html_e( 'Ausführliches Logging', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<label style="display:inline-flex;align-items:center;gap:8px;">
										<input type="checkbox" id="debug_logging" name="debug_logging" value="1" <?php checked( $ok_conn->debug_logging() ); ?>>
										<?php esc_html_e( 'Debug- und Info-Einträge protokollieren', 'oikode-ct-suite' ); ?>
									</label>
									<span class="ok-form-description">
										<?php esc_html_e( 'Standardmäßig werden nur Warnungen und Fehler geloggt (oder alles bei WP_DEBUG). Aktiviert wird jeder API-Aufruf im Debug-Bereich aufgezeichnet.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
						</table>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Speichern', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
			<?php
		}
		?>
	</div>
</div>
