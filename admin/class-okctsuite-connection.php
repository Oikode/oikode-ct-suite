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

		// Tenant geändert => Session-Daten verwerfen.
		ApiConnection::instance()->update( [
			'ct_cookies'   => [],
			'ct_user_info' => [],
		] );

		$this->back( [ 'okcts_notice' => 'saved' ] );
	}

	private function save_access(): void {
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
			'ct_cookies'   => [],
			'ct_user_info' => [],
		] );

		$this->back( [ 'okcts_notice' => 'saved' ] );
	}

	private function handle_test(): void {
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
