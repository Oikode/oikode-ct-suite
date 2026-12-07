<?php
/**
 * View: Beiträge – eigenständiger Modul-Bereich (KONZEPT §2a, posts).
 *
 * Eigener Admin-Menüpunkt mit Side-Nav. Sektionen als Partials aus
 * admin/views/beitraege/. Das Modul erzeugt native WP-Posts
 * (CPT ct_beitrag / post / page) aus ChurchTools-Gruppenbeiträgen.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Admin\Sync;
use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

$ok_groups = [
	'konfiguration' => __( 'Konfiguration', 'oikode-ct-suite' ),
	'beitraege'     => __( 'Beiträge', 'oikode-ct-suite' ),
];

$ok_sections = [
	'konfiguration' => [ 'label' => __( 'Einstellungen', 'oikode-ct-suite' ),          'group' => 'konfiguration', 'partial' => 'konfiguration' ],
	'liste'         => [ 'label' => __( 'Importierte Beiträge', 'oikode-ct-suite' ),   'group' => 'beitraege',     'partial' => 'liste' ],
];

$ok_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'konfiguration'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! isset( $ok_sections[ $ok_section ] ) ) {
	$ok_section = 'konfiguration';
}

$ok_sec_url = static function ( string $sec ) {
	return add_query_arg(
		[ 'page' => Menu::SLUG_BEITRAEGE, 'section' => $sec ],
		admin_url( 'admin.php' )
	);
};

global $wpdb;
$ok_table_ok  = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_ctposts' ) );
$ok_conn      = ApiConnection::instance();
$ok_notice_key  = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_sync_notice = Sync::notice();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Beiträge', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'ChurchTools-Gruppenbeiträge als native WordPress-Beiträge: Bilder, Titel und Inhalt werden zu Gutenberg-Blöcken.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( ! $ok_table_ok ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Die Beitrags-Tabelle fehlt. Bitte das Plugin einmal deaktivieren und wieder aktivieren.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<?php if ( ! $ok_conn->is_configured() ) : ?>
	<div class="ok-notice ok-notice-warning"><p>
		<?php
		printf(
			/* translators: %s: Link zu den Einstellungen */
			esc_html__( 'ChurchTools-Verbindung ist nicht konfiguriert. Bitte zuerst %s hinterlegen.', 'oikode-ct-suite' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=tenant' ) ) . '">' . esc_html__( 'Tenant und Zugang', 'oikode-ct-suite' ) . '</a>'
		);
		?>
	</p></div>
<?php endif; ?>

<?php if ( 'settings_saved' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Beitrags-Einstellungen gespeichert.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'data_deleted' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Importierte Beiträge wurden endgültig gelöscht (Bilder bleiben in der Mediathek).', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'data_kept' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Beitragsdaten bleiben erhalten.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'invalid' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Ungültige Aktion.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<?php if ( $ok_sync_notice ) : ?>
	<div class="ok-notice <?php echo 'error' === $ok_sync_notice['type'] ? 'ok-notice-error' : 'ok-notice-success'; ?>"><p><?php echo esc_html( $ok_sync_notice['message'] ); ?></p></div>
<?php endif; ?>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Beitrags-Bereiche', 'oikode-ct-suite' ); ?>">
		<?php foreach ( $ok_groups as $ok_gkey => $ok_glabel ) : ?>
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
		$ok_partial = __DIR__ . '/beitraege/' . $ok_sections[ $ok_section ]['partial'] . '.php';
		if ( is_readable( $ok_partial ) ) {
			require $ok_partial;
		}
		?>
	</div>
</div>
