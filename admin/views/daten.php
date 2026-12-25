<?php
/**
 * View: Kalender & Termine – konsolidierte Datensichten.
 *
 * Ein Admin-Menüpunkt mit mehrstufiger Side-Nav (Gruppen: Kalender,
 * Termine, Dienste). Sektionen werden als Partials aus
 * admin/views/daten/ geladen.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Admin\Sync;
use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

// Gruppen (Reihenfolge = Anzeige-Reihenfolge).
$ok_groups = [
	'kalender' => __( 'Calendar', 'oikode-ct-suite' ),
	'termine'  => __( 'Events', 'oikode-ct-suite' ),
	'dienste'  => __( 'Services', 'oikode-ct-suite' ),
	'ablauf'   => __( 'Agenda', 'oikode-ct-suite' ),
];

// Sektionen: label, group ('' = direkter Side-Nav-Punkt), partial.
$ok_sections = [
	'kalender'               => [ 'label' => __( 'Calendar & selection', 'oikode-ct-suite' ), 'group' => 'kalender', 'partial' => 'kalender-auswahl' ],
	'termine'                => [ 'label' => __( 'Events', 'oikode-ct-suite' ),              'group' => 'termine',  'partial' => 'termine' ],
	'dienste'                => [ 'label' => __( 'Selection', 'oikode-ct-suite' ),              'group' => 'dienste',  'partial' => 'dienste-auswahl' ],
	'dienste-importierte'    => [ 'label' => __( 'Imported', 'oikode-ct-suite' ),          'group' => 'dienste',  'partial' => 'dienste-importierte' ],
	'ablauf'                 => [ 'label' => __( 'Configuration', 'oikode-ct-suite' ),       'group' => 'ablauf',   'partial' => 'ablauf' ],
	'sync'                   => [ 'label' => __( 'Sync', 'oikode-ct-suite' ),     'group' => '',         'partial' => 'sync' ],
];

// Agenda-Modul deaktiviert (Einstellungen → Module): Sektion + Nav-Gruppe ausblenden.
if ( empty( ApiConnection::instance()->settings()['agenda_enabled'] ) ) {
	unset( $ok_sections['ablauf'], $ok_groups['ablauf'] );
}

$ok_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'kalender'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! isset( $ok_sections[ $ok_section ] ) ) {
	$ok_section = 'kalender';
}

// View-Parameter (Termine-Filter) bleiben beim Side-Nav-Wechsel erhalten.
$ok_view_args = [];
foreach ( [ 'ok_sort', 'ok_title', 'ok_loc' ] as $ok_vk ) {
	if ( isset( $_GET[ $ok_vk ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ok_view_args[ $ok_vk ] = sanitize_text_field( wp_unslash( $_GET[ $ok_vk ] ) ); // phpcs:ignore
	}
}
if ( isset( $_GET['ok_cal'] ) && is_array( $_GET['ok_cal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ok_view_args['ok_cal'] = array_map( 'sanitize_text_field', wp_unslash( $_GET['ok_cal'] ) ); // phpcs:ignore
}

$ok_sec_url = static function ( string $sec ) use ( $ok_view_args ) {
	return add_query_arg(
		array_merge( [ 'page' => Menu::SLUG_DATA, 'section' => $sec ], $ok_view_args ),
		admin_url( 'admin.php' )
	);
};

global $wpdb;
$ok_have = [
	'calendars' => (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_calendars' ) ),
	'events'    => (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_events' ) ),
	'services'  => (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_services' ) ),
];
$ok_tables_ok = $ok_have['calendars'] && $ok_have['events'] && $ok_have['services'];
$ok_conn      = ApiConnection::instance();

$ok_notice_key  = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_sync_notice = Sync::notice();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Calendars & events', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Synced ChurchTools data: calendars, events and services.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<?php if ( ! $ok_tables_ok ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Plugin tables are missing. Please deactivate and reactivate the plugin once.', 'oikode-ct-suite' ); ?></p></div>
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

<?php if ( 'selection_saved' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Selection saved.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'invalid' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Invalid action.', 'oikode-ct-suite' ); ?></p></div>
<?php elseif ( 'settings_saved' === $ok_notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Settings saved.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<?php if ( $ok_sync_notice ) : ?>
	<div class="ok-notice <?php echo 'error' === $ok_sync_notice['type'] ? 'ok-notice-error' : 'ok-notice-success'; ?>"><p><?php echo esc_html( $ok_sync_notice['message'] ); ?></p></div>
<?php endif; ?>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Calendar & event sections', 'oikode-ct-suite' ); ?>">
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
		<?php foreach ( $ok_sections as $ok_key => $ok_sec ) : ?>
			<?php if ( '' !== $ok_sec['group'] ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<?php
			$ok_active = $ok_section === $ok_key ? 'is-active' : '';
			printf(
				'<a class="%s"%s href="%s">%s</a>',
				esc_attr( $ok_active ),
				$ok_active ? ' aria-current="location"' : '',
				esc_url( $ok_sec_url( $ok_key ) ),
				esc_html( $ok_sec['label'] )
			);
			?>
		<?php endforeach; ?>
	</nav>

	<div class="ok-settings-content">
		<?php
		$ok_partial = __DIR__ . '/daten/' . $ok_sections[ $ok_section ]['partial'] . '.php';
		if ( is_readable( $ok_partial ) ) {
			require $ok_partial;
		}
		?>
	</div>
</div>
