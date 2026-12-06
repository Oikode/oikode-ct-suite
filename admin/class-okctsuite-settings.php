<?php
/**
 * Admin\Settings: Save-Handler für allgemeine Plugin-Einstellungen
 * (Sektion „Allgemein" in views/settings.php).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Connection as ApiConnection;

defined( 'ABSPATH' ) || exit;

final class Settings {

	private static ?Settings $instance = null;

	private function __construct() {}

	public static function instance(): Settings {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_settings', [ $this, 'handle' ] );
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_settings' );

		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'logging';

		if ( 'zeiten' === $section ) {
			$this->save_zeiten();
			return;
		}

		if ( 'agenda' === $section ) {
			$this->save_agenda();
			return;
		}

		if ( 'cron' === $section ) {
			$this->save_cron();
			return;
		}

		if ( 'presets' === $section ) {
			$this->save_presets();
			return;
		}

		if ( 'daten' === $section ) {
			ApiConnection::instance()->update( [
				'uninstall_delete_data' => ! empty( $_POST['uninstall_delete_data'] ),
			] );

			wp_safe_redirect( add_query_arg( [
				'page'         => Menu::SLUG_SETTINGS,
				'section'      => 'daten',
				'okcts_notice' => 'general_saved',
			], admin_url( 'admin.php' ) ) );
			exit;
		}

		ApiConnection::instance()->update( [
			'debug_logging' => ! empty( $_POST['debug_logging'] ),
		] );

		wp_safe_redirect( add_query_arg( [
			'page'         => Menu::SLUG_SETTINGS,
			'section'      => 'logging',
			'okcts_notice' => 'general_saved',
		], admin_url( 'admin.php' ) ) );
		exit;
	}

	private function save_presets(): void {
		$back = static function ( string $notice ) {
			wp_safe_redirect( add_query_arg( [
				'page'         => Menu::SLUG_SETTINGS,
				'section'      => 'presets',
				'okcts_notice' => $notice,
			], admin_url( 'admin.php' ) ) );
			exit;
		};

		// Löschen hat Vorrang.
		if ( ! empty( $_POST['preset_delete'] ) ) {
			\Oikode\CtSuite\Presets::delete( sanitize_text_field( wp_unslash( $_POST['preset_delete'] ) ) );
			$back( 'preset_deleted' );
		}

		$input = isset( $_POST['preset_atts'] ) ? sanitize_textarea_field( wp_unslash( $_POST['preset_atts'] ) ) : '';
		$atts  = \Oikode\CtSuite\Presets::parse_atts_string( $input );
		$id    = isset( $_POST['preset_id'] ) ? sanitize_text_field( wp_unslash( $_POST['preset_id'] ) ) : '';

		$result = \Oikode\CtSuite\Presets::save(
			$id,
			isset( $_POST['preset_name'] ) ? sanitize_text_field( wp_unslash( $_POST['preset_name'] ) ) : '',
			$atts
		);
		$back( false !== $result ? 'preset_saved' : 'preset_error' );
	}

	private function save_agenda(): void {
		$calendars = isset( $_POST['agenda_calendars'] ) && is_array( $_POST['agenda_calendars'] )
			? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['agenda_calendars'] ) ) ) )
			: [];

		ApiConnection::instance()->update( [
			'agenda_enabled'   => ! empty( $_POST['agenda_enabled'] ),
			'agenda_calendars' => $calendars,
		] );

		wp_safe_redirect( add_query_arg( [
			'page'         => Menu::SLUG_SETTINGS,
			'section'      => 'agenda',
			'okcts_notice' => 'general_saved',
		], admin_url( 'admin.php' ) ) );
		exit;
	}

	private function save_zeiten(): void {
		$mode = isset( $_POST['time_mode'] ) ? sanitize_key( wp_unslash( $_POST['time_mode'] ) ) : 'wp';

		ApiConnection::instance()->update( [
			'time_mode'   => in_array( $mode, [ 'wp', 'raw' ], true ) ? $mode : 'wp',
			'time_format' => isset( $_POST['time_format'] ) ? sanitize_text_field( wp_unslash( $_POST['time_format'] ) ) : '',
			'time_uhr'    => ! empty( $_POST['time_uhr'] ),
		] );

		wp_safe_redirect( add_query_arg( [
			'page'         => Menu::SLUG_SETTINGS,
			'section'      => 'zeiten',
			'okcts_notice' => 'general_saved',
		], admin_url( 'admin.php' ) ) );
		exit;
	}

	private function save_cron(): void {
		$interval = isset( $_POST['cron_interval'] ) ? sanitize_key( wp_unslash( $_POST['cron_interval'] ) ) : 'okcts_30min';
		if ( ! in_array( $interval, \Oikode\CtSuite\Cron::valid_intervals(), true ) ) {
			$interval = 'okcts_30min';
		}

		ApiConnection::instance()->update( [
			'cron_enabled'     => ! empty( $_POST['cron_enabled'] ),
			'cron_interval'    => $interval,
			'sync_days_past'   => max( 0, min( 365, absint( $_POST['sync_days_past'] ?? 7 ) ) ),
			'sync_days_future' => max( 1, min( 730, absint( $_POST['sync_days_future'] ?? 90 ) ) ),
		] );

		// Zeitplan ggf. sofort anpassen.
		\Oikode\CtSuite\Cron::instance()->maybe_reschedule();

		wp_safe_redirect( add_query_arg( [
			'page'         => Menu::SLUG_SETTINGS,
			'section'      => 'cron',
			'okcts_notice' => 'general_saved',
		], admin_url( 'admin.php' ) ) );
		exit;
	}
}
