<?php
/**
 * View: Gruppen – eigenständiger Modul-Bereich (KONZEPT §2a, groups).
 *
 * Umgezogen aus „Kalender & Termine" (v0.9.0): Konfiguration mit
 * Sync-Schaltern (Stammdaten + Leiter/Personen) und Auswahl, dazu
 * die Liste aller synchronisierten Gruppen.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Admin\Sync;
use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

$ok_groups_nav = [
	'konfiguration' => __( 'Configuration', 'oikode-ct-suite' ),
	'verzeichnis'   => __( 'Groups', 'oikode-ct-suite' ),
];

$ok_sections = [
	'konfiguration' => [ 'label' => __( 'Settings & selection', 'oikode-ct-suite' ), 'group' => 'konfiguration', 'partial' => 'konfiguration' ],
	'liste'         => [ 'label' => __( 'Synced groups', 'oikode-ct-suite' ), 'group' => 'verzeichnis',   'partial' => 'liste' ],
];

$ok_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'konfiguration'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! isset( $ok_sections[ $ok_section ] ) ) {
	$ok_section = 'konfiguration';
}

$ok_sec_url = static function ( string $sec ) {
	return add_query_arg(
		[ 'page' => Menu::SLUG_GRUPPEN, 'section' => $sec ],
		admin_url( 'admin.php' )
	);
};

global $wpdb;
$ok_table_ok    = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_groups' ) );
$ok_conn        = ApiConnection::instance();
$ok_notice_key  = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_sync_notice = Sync::notice();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Groups', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'ChurchTools groups on the website: directory with description, meeting times and optional leader contacts.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( ! $ok_table_ok ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'The groups table is missing. Please deactivate and reactivate the plugin once.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<?php if ( ! $ok_conn->is_configured() ) : ?>
	<div class="ok-notice ok-notice-warning"><p>
		<?php
		printf(
			/* translators: %s: Link zu den Einstellungen */
			esc_html__( 'ChurchTools connection is not configured. Please provide %s first.', 'oikode-ct-suite' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=tenant' ) ) . '">' . esc_html__( 'Tenant and access', 'oikode-ct-suite' ) . '</a>'
		);
		?>
	</p></div>
<?php endif; ?>

<?php if ( 'selection_saved' === $ok_notice_key || 'settings_saved' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Group settings saved.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'data_deleted' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Group data was removed (photos remain in the media library).', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'data_kept' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Group data is kept.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'invalid' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Invalid action.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<?php if ( $ok_sync_notice ) : ?>
	<div class="ok-notice <?php echo 'error' === $ok_sync_notice['type'] ? 'ok-notice-error' : 'ok-notice-success'; ?>"><p><?php echo esc_html( $ok_sync_notice['message'] ); ?></p></div>
<?php endif; ?>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Group sections', 'oikode-ct-suite' ); ?>">
		<?php foreach ( $ok_groups_nav as $ok_gkey => $ok_glabel ) : ?>
			<div class="ok-nav-group"><?php echo esc_html( $ok_glabel ); ?></div>
			<?php foreach ( $ok_sections as $ok_key => $ok_sec ) : ?>
				<?php if ( $ok_gkey !== $ok_sec['group'] ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<?php
				$ok_active = $ok_section === $ok_key ? 'is-active' : '';
				printf(
					'<a class="ok-nav-sub %s"%s href="%s">%s</a>',
					esc_attr( $ok_active ),
					$ok_active ? ' aria-current="location"' : '',
					esc_url( $ok_sec_url( $ok_key ) ),
					esc_html( $ok_sec['label'] )
				);
				?>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</nav>

	<div class="ok-settings-content">
		<?php
		$ok_partial = __DIR__ . '/gruppen/' . $ok_sections[ $ok_section ]['partial'] . '.php';
		if ( is_readable( $ok_partial ) ) {
			require $ok_partial;
		}
		?>
	</div>
</div>
