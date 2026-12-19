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
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Times saved.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>
<div class="ok-card">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
		<h3><?php esc_html_e( 'Times', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description">
			<?php esc_html_e( 'ChurchTools delivers times in UTC. Here you define how they are displayed on the website and in the admin.', 'oikode-ct-suite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_settings" />
			<input type="hidden" name="okcts_section" value="zeiten" />
			<?php wp_nonce_field( 'okcts_settings' ); ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><label for="time_mode"><?php esc_html_e( 'Timezone', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<select id="time_mode" name="time_mode">
							<option value="wp" <?php selected( (string) ( $ok_tsettings['time_mode'] ?? 'wp' ), 'wp' ); ?>>
								<?php printf( /* translators: %s: WordPress-Zeitzone */ esc_html__( 'Use WordPress timezone (%s)', 'oikode-ct-suite' ), esc_html( wp_timezone_string() ) ); ?>
							</option>
							<option value="raw" <?php selected( (string) ( $ok_tsettings['time_mode'] ?? 'wp' ), 'raw' ); ?>>
								<?php esc_html_e( 'Show unconverted (UTC)', 'oikode-ct-suite' ); ?>
							</option>
						</select>
						<span class="ok-form-description">
							<?php esc_html_e( 'Recommended: the WordPress timezone so times match the local display.', 'oikode-ct-suite' ); ?>
						</span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="time_format"><?php esc_html_e( 'Time format', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<input type="text" id="time_format" name="time_format" value="<?php echo esc_attr( (string) ( $ok_tsettings['time_format'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $ok_wp_tfmt ); ?>" style="width:140px;">
						<span class="ok-form-description">
							<?php
							printf(
								/* translators: 1: WordPress-Zeitformat, 2: Beispiel */
								esc_html__( 'Empty = WordPress setting (%1\$s, e.g. %2\$s). PHP date format, e.g. H:i or G:i.', 'oikode-ct-suite' ),
								esc_html( $ok_wp_tfmt ),
								esc_html( wp_date( $ok_wp_tfmt, time() ) )
							);
							?>
						</span>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Extra', 'oikode-ct-suite' ); ?></th>
					<td>
						<label style="display:inline-flex;align-items:center;gap:8px;">
							<input type="checkbox" id="time_uhr" name="time_uhr" value="1" <?php checked( (bool) ( $ok_tsettings['time_uhr'] ?? true ) ); ?>>
							<?php esc_html_e( 'Append “ o’clock” (24-hour format only)', 'oikode-ct-suite' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<p class="ok-form-actions">
				<button type="submit" class="ok-button ok-button-primary">
					<?php esc_html_e( 'Save times', 'oikode-ct-suite' ); ?>
				</button>
			</p>
		</form>
	</div>
</div>
