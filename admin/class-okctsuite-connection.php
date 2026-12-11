<?php
/**
 * Admin\Connection: Save/Test-Handler für die ChurchTools-Verbindung.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Connection as ApiConnection;
use Oikode\CtSuite\Api\CtClient;

defined( 'ABSPATH' ) || exit;

final class Connection {

	private static ?Connection $instance = null;

	private function __construct() {}

	public static function instance(): Connection {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_connection', [ $this, 'handle' ] );
		add_action( 'admin_post_okcts_setup_dismiss', [ $this, 'dismiss_setup' ] );
		add_action( 'admin_notices', [ $this, 'maybe_setup_notice' ] );
	}

	/**
	 * Ersteinrichtung: solange keine ChurchTools-Verbindung konfiguriert
	 * ist, weist ein abweisbarer Hinweis auf die Einstellungen hin.
	 */
	public function maybe_setup_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ApiConnection::instance()->is_configured() ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), 'okcts_setup_dismissed', true ) ) {
			return;
		}
		// Auf der Einstellungen-Seite selbst nicht nötig — dort wird es gemacht.
		if ( isset( $_GET['page'] ) && Menu::SLUG_SETTINGS === $_GET['page'] ) {
			return;
		}
		$settings_url = admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS );
		$dismiss = wp_nonce_url(
			admin_url( 'admin-post.php?action=okcts_setup_dismiss' ),
			'okcts_setup_dismiss'
		);
		printf(
			'<div class="notice notice-info"><p><strong>%s</strong> %s <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
			esc_html__( 'oikode-ct-suite:', 'oikode-ct-suite' ),
			esc_html__( 'Die ChurchTools-Verbindung ist noch nicht eingerichtet.', 'oikode-ct-suite' ),
			esc_url( $settings_url ),
			esc_html__( 'ChurchTools-URL und Zugang eintragen', 'oikode-ct-suite' ),
			esc_url( $dismiss ),
			esc_html__( 'Hinweis ausblenden', 'oikode-ct-suite' )
		);
	}

	public function dismiss_setup(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_setup_dismiss' );
		update_user_meta( get_current_user_id(), 'okcts_setup_dismissed', 1 );
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	private function back( array $args = [] ): void {
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'tenant';
		$sec     = 'zugang' === $section ? 'passwort' : ( 'allgemein' === $section ? 'allgemein' : 'tenant' );
		wp_safe_redirect( add_query_arg( array_merge( [
			'page'    => Menu::SLUG_SETTINGS,
			'section' => $sec,
		], $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_connection' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		if ( 'save' === $do ) {
			$this->handle_save();
			return;
		}
		if ( 'test' === $do ) {
			$this->handle_test();
			return;
		}
		$this->back( [ 'okcts_notice' => 'invalid' ] );
	}

	private function handle_save(): void {
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'tenant';

		if ( 'tenant' === $section ) {
			$this->save_tenant();
			return;
		}
		$this->save_access();
	}

	private function save_tenant(): void {
		$tenant = sanitize_text_field( wp_unslash( $_POST['ct_tenant'] ?? '' ) );
		$tenant = preg_replace( '/[^a-zA-Z0-9\-]/', '', $tenant );

		ApiConnection::instance()->update( [
			'ct_url' => $tenant ? 'https://' . $tenant . '.church.tools' : '',
		] );
		// Verbindung kann nun eingerichtet sein — Setup-Hinweis erneut zeigen,
		// falls sie es noch nicht ist (der Hinweis verschwindet sonst von selbst,
		// aber so wird ein versehentliches Dismiss rückgängig gemacht).
		delete_user_meta( get_current_user_id(), 'okcts_setup_dismissed' );

		// Tenant geändert => Session-Daten verwerfen.
		ApiConnection::instance()->update( [
			'ct_cookies'   => [],
			'ct_user_info' => [],
		] );

		$this->back( [ 'okcts_notice' => 'saved' ] );
	}

	private function save_access(): void {
		$this->persist_access_post();
		$this->back( [ 'okcts_notice' => 'saved' ] );
	}

	/** Zugangsdaten aus dem POST persistieren (ohne Redirect). */
	private function persist_access_post(): void {
		$method = sanitize_key( wp_unslash( $_POST['ct_auth_method'] ?? 'token' ) );
		if ( ! in_array( $method, [ 'password', 'token' ], true ) ) {
			$method = 'token';
		}

		ApiConnection::instance()->update( [
			'ct_auth_method' => $method,
			'ct_username'    => sanitize_email( wp_unslash( $_POST['ct_username'] ?? '' ) ),
		] );

		// Secrets: nur überschreiben, wenn ein neuer Wert eingegeben wurde.
		foreach ( [ 'ct_password', 'ct_token' ] as $key ) {
			$raw = trim( (string) wp_unslash( $_POST[ $key ] ?? '' ) );
			if ( '' !== $raw ) {
				ApiConnection::instance()->update( [ $key => $raw ] );
			}
		}

		// Credentials geändert => Session-Daten verwerfen.
		ApiConnection::instance()->update( [
			'ct_cookies'        => [],
			'ct_user_info'      => [],
			'ct_last_keepalive' => '',
		] );
	}

	private function handle_test(): void {
		// Erst speichern, dann testen — sonst liefe der Test gegen die alten,
		// noch nicht übernommenen Zugangsdaten.
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : '';
		if ( 'zugang' === $section ) {
			$this->persist_access_post();
		}
		$result = ( new CtClient() )->test_connection();

		// Ergebnis kurzzeitig für die Notice parken.
		set_transient(
			'okcts_test_' . get_current_user_id(),
			[ 'success' => (bool) $result['success'], 'message' => (string) $result['message'] ],
			MINUTE_IN_SECONDS
		);

		$this->back( [ 'okcts_notice' => 'tested' ] );
	}

	public static function test_result(): ?array {
		$key = 'okcts_test_' . get_current_user_id();
		$r   = get_transient( $key );
		if ( false !== $r ) {
			delete_transient( $key );
		}
		return is_array( $r ) ? $r : null;
	}
}
