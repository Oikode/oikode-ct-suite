<?php
/**
 * Partial: Zeiten (Einstellungen, Sektion ?section=zeiten).
 *
 * Wie UTC-Zeiten aus ChurchTools auf der Website und im Admin
 * angezeigt werden. Umgezogen aus „Kalender & Termine ▸ Konfiguration"
 * in die allgemeinen Einstellungen.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

$ok_tsettings = ApiConnection::instance()->settings();
$ok_wp_tfmt   = (string) get_option( 'time_format', 'H:i' );
$ok_gnotice   = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<?php if ( 'general_saved' === $ok_gnotice ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Zeiten gespeichert.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>
<div class="ok-card">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
		<h3><?php esc_html_e( 'Zeiten', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description">
			<?php esc_html_e( 'ChurchTools liefert Zeiten in UTC. Hier legst du fest, wie sie auf der Website und im Admin angezeigt werden.', 'oikode-ct-suite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_settings" />
			<input type="hidden" name="okcts_section" value="zeiten" />
			<?php wp_nonce_field( 'okcts_settings' ); ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><label for="time_mode"><?php esc_html_e( 'Zeitzone', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<select id="time_mode" name="time_mode">
							<option value="wp" <?php selected( (string) ( $ok_tsettings['time_mode'] ?? 'wp' ), 'wp' ); ?>>
								<?php printf( /* translators: %s: WordPress-Zeitzone */ esc_html__( 'WordPress-Zeitzone verwenden (%s)', 'oikode-ct-suite' ), esc_html( wp_timezone_string() ) ); ?>
							</option>
							<option value="raw" <?php selected( (string) ( $ok_tsettings['time_mode'] ?? 'wp' ), 'raw' ); ?>>
								<?php esc_html_e( 'Unumgerechnet anzeigen (UTC)', 'oikode-ct-suite' ); ?>
							</option>
						</select>
						<span class="ok-form-description">
							<?php esc_html_e( 'Empfohlen: Die WordPress-Zeitzone, damit Zeiten zur lokalen Anzeige passen.', 'oikode-ct-suite' ); ?>
						</span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="time_format"><?php esc_html_e( 'Zeitformat', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<input type="text" id="time_format" name="time_format" value="<?php echo esc_attr( (string) ( $ok_tsettings['time_format'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $ok_wp_tfmt ); ?>" style="width:140px;">
						<span class="ok-form-description">
							<?php
							printf(
								/* translators: 1: WordPress-Zeitformat, 2: Beispiel */
								esc_html__( 'Leer = WordPress-Einstellung (%1$s, z. B. %2$s). PHP-Datumsformat, z. B. H:i oder G:i.', 'oikode-ct-suite' ),
								esc_html( $ok_wp_tfmt ),
								esc_html( wp_date( $ok_wp_tfmt, time() ) )
							);
							?>
						</span>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Zusatz', 'oikode-ct-suite' ); ?></th>
					<td>
						<label style="display:inline-flex;align-items:center;gap:8px;">
							<input type="checkbox" id="time_uhr" name="time_uhr" value="1" <?php checked( (bool) ( $ok_tsettings['time_uhr'] ?? true ) ); ?>>
							<?php esc_html_e( '„ Uhr“ anhängen (nur bei 24-Stunden-Format)', 'oikode-ct-suite' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<p class="ok-form-actions">
				<button type="submit" class="ok-button ok-button-primary">
					<?php esc_html_e( 'Zeiten speichern', 'oikode-ct-suite' ); ?>
				</button>
			</p>
		</form>
	</div>
</div>
