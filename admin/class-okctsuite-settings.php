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

		if ( 'cron' === $section ) {
			$this->save_cron();
			return;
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
