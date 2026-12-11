<?php
/**
 * View: Zugang – ChurchTools-Credentials (Submenu oikode-ct-suite-zugang).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Connection;
use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

$ok_conn   = ApiConnection::instance();
$ok_user   = $ok_conn->user_info();
$ok_notice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<div class="ok-section-header">
	<h2><?php esc_html_e( 'Passwort / Token', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Anmeldedaten für die ChurchTools-Instanz.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( 'saved' === $ok_notice ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Zugangsdaten gespeichert.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'tested' === $ok_notice ) :
	$ok_test = Connection::test_result();
	if ( $ok_test ) :
		?>
		<div class="ok-notice <?php echo $ok_test['success'] ? 'ok-notice-success' : 'ok-notice-error'; ?>"><p><?php echo esc_html( $ok_test['message'] ); ?></p></div>
	<?php endif;
endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="okcts_connection" />
	<input type="hidden" name="okcts_do" value="save" />
	<input type="hidden" name="okcts_section" value="zugang" />
	<?php wp_nonce_field( 'okcts_connection' ); ?>

	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg></span>
			<h3><?php esc_html_e( 'ChurchTools-Zugang', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<table class="ok-form-table">
				<tr>
					<th scope="row"><label for="ct_auth_method_token"><?php esc_html_e( 'Anmeldemethode', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<label style="margin-right:16px;display:inline-flex;align-items:center;gap:6px;">
							<input type="radio" name="ct_auth_method" id="ct_auth_method_token" value="token" <?php checked( $ok_conn->auth_method(), 'token' ); ?>>
							<?php esc_html_e( 'API-Token', 'oikode-ct-suite' ); ?>
						</label>
						<label style="display:inline-flex;align-items:center;gap:6px;">
							<input type="radio" name="ct_auth_method" id="ct_auth_method_password" value="password" <?php checked( $ok_conn->auth_method(), 'password' ); ?>>
							<?php esc_html_e( 'Benutzername & Passwort', 'oikode-ct-suite' ); ?>
						</label>
						<span class="ok-form-description"><?php esc_html_e( 'API-Token wird empfohlen – keine Session, kein Ablauf.', 'oikode-ct-suite' ); ?></span>
					</td>
				</tr>
				<tr class="ok-auth-token">
					<th scope="row"><label for="ct_token"><?php esc_html_e( 'API-Token', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<input type="password" id="ct_token" name="ct_token" value="" class="ok-form-input" autocomplete="new-password" placeholder="<?php echo $ok_conn->token() !== '' ? esc_attr__( '•••••••• (hinterlegt – leer lassen zum Behalten)', 'oikode-ct-suite' ) : ''; ?>" />
						<span class="ok-form-description">
							<?php esc_html_e( 'Persönliches API-Token aus ChurchTools (Profilbild → API-Token). Leer lassen, um das bestehende zu behalten.', 'oikode-ct-suite' ); ?>
						</span>
					</td>
				</tr>
				<tr class="ok-auth-password">
					<th scope="row"><label for="ct_username"><?php esc_html_e( 'Benutzername', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<input type="email" id="ct_username" name="ct_username" value="<?php echo esc_attr( $ok_conn->username() ); ?>" class="ok-form-input" placeholder="ihre.email@gemeinde.de" />
					</td>
				</tr>
				<tr class="ok-auth-password">
					<th scope="row"><label for="ct_password"><?php esc_html_e( 'Passwort', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<input type="password" id="ct_password" name="ct_password" value="" class="ok-form-input" autocomplete="new-password" placeholder="<?php echo $ok_conn->password() !== '' ? esc_attr__( '•••••••• (hinterlegt – leer lassen zum Behalten)', 'oikode-ct-suite' ) : ''; ?>" />
					</td>
				</tr>
			</table>

			<?php if ( $ok_conn->is_configured() ) : ?>
			<p class="ok-status <?php echo $ok_user ? 'ok-status-success' : 'ok-status-inactive'; ?>">
				<span class="ok-status-indicator"></span>
				<?php
				if ( $ok_user ) {
					printf(
						/* translators: %s: Anzeigename des angemeldeten ChurchTools-Benutzers */
						esc_html__( 'Verbunden als %s', 'oikode-ct-suite' ),
						esc_html( trim( ( $ok_user['firstName'] ?? '' ) . ' ' . ( $ok_user['lastName'] ?? '' ) ) ?: ( $ok_user['email'] ?? '?' ) )
					);
				} else {
					esc_html_e( 'Zugangsdaten hinterlegt – Verbindung noch nicht getestet.', 'oikode-ct-suite' );
				}
				?>
			</p>
			<?php if ( $ok_conn->last_login() ) : ?>
				<p class="ok-card-meta"><?php printf( esc_html__( 'Letzte Anmeldung: %s', 'oikode-ct-suite' ), esc_html( $ok_conn->last_login() ) ); ?></p>
			<?php endif; ?>
			<?php
			$ok_keepalive = (string) $ok_conn->get( 'ct_last_keepalive', '' );
			if ( '' !== $ok_keepalive ) :
				?>
				<p class="ok-card-meta"><?php printf( esc_html__( 'Letzte Verbindungsprüfung: %s', 'oikode-ct-suite' ), esc_html( mysql2date( 'd.m.Y H:i', $ok_keepalive ) ) ); ?></p>
			<?php endif; ?>
			<?php else : ?>
			<p class="ok-status ok-status-inactive">
				<span class="ok-status-indicator"></span>
				<?php esc_html_e( 'Noch nicht konfiguriert', 'oikode-ct-suite' ); ?>
			</p>
			<?php endif; ?>
		</div>
		<div class="ok-submit">
			<button type="submit" name="okcts_do" value="test" class="ok-button ok-button-secondary">
				<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
				<?php esc_html_e( 'Verbindung testen', 'oikode-ct-suite' ); ?>
			</button>
			<button type="submit" name="okcts_do" value="save" class="ok-button ok-button-primary">
				<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
				<?php esc_html_e( 'Speichern', 'oikode-ct-suite' ); ?>
			</button>
		</div>
	</div>
</form>
