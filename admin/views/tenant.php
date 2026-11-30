<?php
/**
 * View: Tenant – ChurchTools-Instanz konfigurieren (Submenu oikode-ct-suite-tenant).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Connection;
use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

$ok_conn   = ApiConnection::instance();
$ok_notice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<div class="ok-section-header">
	<h2><?php esc_html_e( 'Tenant', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'ChurchTools-Instanz – der erste Schritt der Konfiguration.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( 'saved' === $ok_notice ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Tenant gespeichert.', 'oikode-ct-suite' ); ?></p></div>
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
	<input type="hidden" name="okcts_section" value="tenant" />
	<?php wp_nonce_field( 'okcts_connection' ); ?>

	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></span>
			<h3><?php esc_html_e( 'ChurchTools-Instanz', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<table class="ok-form-table">
				<tr>
					<th scope="row"><label for="ct_tenant"><?php esc_html_e( 'ChurchTools-Instanz', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<div class="ok-form-row" style="max-width:450px;">
							<span class="ok-muted" style="white-space:nowrap;">https://</span>
							<input type="text" id="ct_tenant" name="ct_tenant" value="<?php echo esc_attr( $ok_conn->tenant() ); ?>" class="ok-form-input" style="max-width:none;flex:1;" placeholder="ihre-gemeinde" />
							<span class="ok-muted" style="white-space:nowrap;">.church.tools</span>
						</div>
						<span class="ok-form-description">
							<?php esc_html_e( 'Nur der Name Ihrer ChurchTools-Instanz. Danach den Zugang unter „Zugang" hinterlegen.', 'oikode-ct-suite' ); ?>
						</span>
					</td>
				</tr>
			</table>
			<?php if ( '' !== $ok_conn->url() ) : ?>
			<p class="ok-status ok-status-success">
				<span class="ok-status-indicator"></span>
				<?php printf( esc_html__( 'Tenant hinterlegt: %s', 'oikode-ct-suite' ), '<code>' . esc_html( $ok_conn->url() ) . '</code>' ); ?>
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
