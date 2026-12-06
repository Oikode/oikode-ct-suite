<?php
/**
 * uninstall – räumt die Daten der Oikode CT Suite auf.
 *
 * Steuerbar über Einstellungen → Daten & Deinstallation
 * („uninstall_delete_data", Standard: an). Bei „aus" bleiben
 * Tabellen, Optionen und Medien erhalten – nur Cron/Transients
 * und die Log-Datei werden entfernt.
 *
 * @package Oikode\CtSuite
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// 1. Cron-Hook entfernen.
wp_clear_scheduled_hook( 'okcts_cron_sync' );

// 2. Laufzeit-Zustände (Transients) immer entfernen.
delete_transient( 'okcts_sync_lock' );
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_okcts_sync_notice_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_okcts_sync_notice_' ) . '%',
		$wpdb->esc_like( '_transient_okcts_test_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_okcts_test_' ) . '%'
	)
);

// 3. Debug-Log-Datei entfernen.
$okcts_upload = wp_upload_dir( null, false );
if ( ! empty( $okcts_upload['basedir'] ) ) {
	$okcts_log = trailingslashit( $okcts_upload['basedir'] ) . 'oikode-ct-suite-debug.log';
	if ( file_exists( $okcts_log ) ) {
		@unlink( $okcts_log ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
}

// 4. Vollständiges Cleanup nur, wenn konfiguriert (Standard: ja).
$okcts_settings    = (array) get_option( 'ok_ctsuite_settings', [] );
$okcts_delete_data = ! isset( $okcts_settings['uninstall_delete_data'] ) || ! empty( $okcts_settings['uninstall_delete_data'] );
if ( ! $okcts_delete_data ) {
	return;
}

// 5. Eigene Tabellen löschen.
foreach ( [ 'okct_calendars', 'okct_events', 'okct_service_groups', 'okct_services', 'okct_event_services' ] as $okcts_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . $okcts_table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

// 6. Optionen löschen.
foreach ( [
	'ok_ctsuite_settings',
	'ok_ctsuite_presets',
	'ok_ctsuite_sync_state',
	'ok_ctsuite_calendar_template_images',
	'okcts_install_info',
	'okctsuite_db_version',
	'okctsuite_latest_release',
	'okcts_update_check_enabled',
] as $okcts_option ) {
	delete_option( $okcts_option );
}

// 7. Plugin-importierte Medien löschen (Templates + von ChurchTools importierte Terminbilder).
$okcts_attachment_ids = $wpdb->get_col(
	"SELECT post_id FROM {$wpdb->postmeta}
	 WHERE meta_key IN ( '_okcts_template_key', '_okcts_event_id', '_okcts_local_source_file' )
	 GROUP BY post_id"
);
foreach ( $okcts_attachment_ids as $okcts_attachment_id ) {
	wp_delete_attachment( (int) $okcts_attachment_id, true );
}
