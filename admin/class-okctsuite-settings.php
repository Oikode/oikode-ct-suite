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
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_settings' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';
		if ( 'export_settings' === $do ) {
			$this->export_settings();
		}
		if ( 'import_settings' === $do ) {
			$this->import_settings();
		}
		if ( 'cleanup_data' === $do ) {
			$this->cleanup_data();
		}

		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'logging';

		if ( 'module' === $section ) {
			$this->save_module();
			return;
		}

		if ( 'zeiten' === $section ) {
			$this->save_zeiten();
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
			'debug_logging'   => ! empty( $_POST['debug_logging'] ),
			'telemetry_optin' => ! empty( $_POST['telemetry_optin'] ),
		] );

		wp_safe_redirect( add_query_arg( [
			'page'         => Menu::SLUG_SETTINGS,
			'section'      => 'logging',
			'okcts_notice' => 'general_saved',
		], admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Schlüssel, die niemals exportiert werden (Site-gebunden/Geheimnisse). */
	private const EXPORT_SKIP = [
		'ct_password', 'ct_token', 'ct_cookies', 'ct_user_info',
		'ct_person_id', 'ct_last_login', 'ct_auth_method', 'ct_last_keepalive',
		'telemetry_optin',
	];

	/**
	 * Konfiguration als JSON-Download (ohne Zugangsdaten — die sind
	 * Site-salt-verschlüsselt und müssen am Ziel neu eingetragen werden).
	 */
	private function export_settings(): void {
		$settings = ApiConnection::instance()->settings();
		$export   = [];
		foreach ( $settings as $k => $v ) {
			if ( ! in_array( $k, self::EXPORT_SKIP, true ) ) {
				$export[ $k ] = $v;
			}
		}
		$payload = [
			'plugin'      => 'oikode-ct-suite',
			'version'     => OKCTS_VERSION,
			'exported_at' => current_time( 'mysql' ),
			'site'        => home_url(),
			'settings'    => $export,
		];
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="okcts-settings-' . gmdate( 'Ymd-His' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/** Importiert eine zuvor exportierte Konfiguration (Whitelist über Defaults). */
	private function import_settings(): void {
		$back = function ( string $notice ) {
			wp_safe_redirect( add_query_arg( [
				'page'         => Menu::SLUG_SETTINGS,
				'section'      => 'daten',
				'okcts_notice' => $notice,
			], admin_url( 'admin.php' ) ) );
			exit;
		};

		$file = $_FILES['settings_file'] ?? null;
		if ( ! $file || ! isset( $file['tmp_name'] ) || UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			$back( 'import_error' );
		}
		$raw     = (string) file_get_contents( (string) $file['tmp_name'] ); // phpcs:ignore
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) || ! is_array( $decoded['settings'] ?? null ) ) {
			$back( 'import_error' );
		}

		$conn    = ApiConnection::instance();
		$current = $conn->settings();
		$patch   = [];
		foreach ( $decoded['settings'] as $k => $v ) {
			$k = (string) $k;
			// Nur bekannte, nicht-geheime Schlüssel übernehmen.
			if ( ! array_key_exists( $k, $current ) || in_array( $k, self::EXPORT_SKIP, true ) ) {
				continue;
			}
			if ( is_array( $current[ $k ] ) && ! is_array( $v ) ) {
				continue;
			}
			$patch[ $k ] = $v;
		}
		if ( ! $patch ) {
			$back( 'import_error' );
		}
		$conn->update( $patch );
		\Oikode\CtSuite\Cron::instance()->maybe_reschedule();
		$back( 'import_done' );
	}

	private function save_presets(): void {
		// Der Preset-Manager lebt auf der Shortcodes-Seite (Sektion „presets").
		$back = static function ( string $notice ) {
			wp_safe_redirect( add_query_arg( [
				'page'         => Menu::SLUG_SHORTCODES,
				'section'      => 'presets',
				'okcts_notice' => $notice,
			], admin_url( 'admin.php' ) ) );
			exit;
		};

		// Löschen hat Vorrang (einzeln oder als Auswahl).
		if ( ! empty( $_POST['preset_delete'] ) ) {
			\Oikode\CtSuite\Presets::delete( sanitize_text_field( wp_unslash( $_POST['preset_delete'] ) ) );
			$back( 'preset_deleted' );
		}
		if ( ! empty( $_POST['preset_delete_ids'] ) ) {
			foreach ( (array) $_POST['preset_delete_ids'] as $pid ) {
				\Oikode\CtSuite\Presets::delete( sanitize_text_field( wp_unslash( $pid ) ) );
			}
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

	/** Zentrale Modul-Schalter (Default: aus) — inkl. Menü-Ausblendung und Lösch-Rückfrage. */
	private function save_module(): void {
		$conn = ApiConnection::instance();
		$old  = $conn->settings();

		// „Personen" ist ein eigenes Modul unabhängig von der Nutzung –
		// schaltet intern beide Personen-Flags (Leiter + Dienst-Personen).
		$persons = ! empty( $_POST['persons_enabled'] );

		$conn->update( [
			'groups_enabled'           => ! empty( $_POST['groups_enabled'] ),
			'groups_persons_enabled'   => $persons,
			'agenda_enabled'           => ! empty( $_POST['agenda_enabled'] ),
			'posts_enabled'            => ! empty( $_POST['posts_enabled'] ),
			'services_persons_enabled' => $persons,
		] );

		// Bei Deaktivierung mit Bestandsdaten: Rückfrage „löschen oder behalten?"
		// direkt auf dieser Sektion (cleanup_ask-Parameter).
		$back = static function ( array $extra ) {
			wp_safe_redirect( add_query_arg( array_merge( [
				'page'    => Menu::SLUG_SETTINGS,
				'section' => 'module',
			], $extra ), admin_url( 'admin.php' ) ) );
			exit;
		};

		if ( ! empty( $old['groups_enabled'] ) && empty( $_POST['groups_enabled'] )
			&& ( new \Oikode\CtSuite\Sync\GroupsRepository() )->count() > 0 ) {
			$back( [ 'cleanup_ask' => 'groups' ] );
		}
		if ( ! empty( $old['agenda_enabled'] ) && empty( $_POST['agenda_enabled'] )
			&& (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->prefix}okct_agendas" ) > 0 ) { // phpcs:ignore
			$back( [ 'cleanup_ask' => 'agenda' ] );
		}
		if ( ! empty( $old['posts_enabled'] ) && empty( $_POST['posts_enabled'] )
			&& ( new \Oikode\CtSuite\Sync\CtPostsRepository() )->count_total() > 0 ) {
			$back( [ 'cleanup_ask' => 'posts' ] );
		}

		$back( [ 'okcts_notice' => 'general_saved' ] );
	}

	/** „Daten löschen oder behalten?" nach Modul-Deaktivierung (Sektion Module). */
	private function cleanup_data(): void {
		$module   = isset( $_POST['cleanup_module'] ) ? sanitize_key( wp_unslash( $_POST['cleanup_module'] ) ) : '';
		$decision = isset( $_POST['cleanup_decision'] ) ? sanitize_key( wp_unslash( $_POST['cleanup_decision'] ) ) : '';

		$back = static function ( string $notice ) {
			wp_safe_redirect( add_query_arg( [
				'page'         => Menu::SLUG_SETTINGS,
				'section'      => 'module',
				'okcts_notice' => $notice,
			], admin_url( 'admin.php' ) ) );
			exit;
		};

		if ( 'delete' !== $decision || ! in_array( $module, [ 'groups', 'agenda', 'posts' ], true ) ) {
			$back( 'data_kept' );
		}

		switch ( $module ) {
			case 'groups':
				( new \Oikode\CtSuite\Sync\GroupPersonsRepository() )->clear_all();
				( new \Oikode\CtSuite\Sync\GroupsRepository() )->clear_all();
				break;
			case 'agenda':
				global $wpdb;
				$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}okct_agenda_items" ); // phpcs:ignore
				$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}okct_agendas" ); // phpcs:ignore
				$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}okct_songs" ); // phpcs:ignore
				break;
			case 'posts':
				$repo = new \Oikode\CtSuite\Sync\CtPostsRepository();
				foreach ( $repo->all() as $row ) {
					if ( $row->wp_post_id ) {
						// Endgültig löschen: CT-Repliken – ein erneuter Sync stellt alles wieder her.
						wp_delete_post( (int) $row->wp_post_id, true );
					}
				}
				$repo->clear_all();
				break;
		}

		$back( 'data_deleted' );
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
