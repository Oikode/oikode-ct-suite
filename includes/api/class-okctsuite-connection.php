<?php
/**
 * Connection: Zentrale Settings-Option ok_ctsuite_settings + Zugriff.
 *
 * Array-Struktur:
 *   ct_url          string  https://<tenant>.church.tools
 *   ct_auth_method  string  password|token
 *   ct_username     string
 *   ct_password     string  verschlüsselt (SecretStorage)
 *   ct_token        string  verschlüsselt (SecretStorage)
 *   ct_cookies      array   Session-Cookies (password-Modus)
 *   ct_person_id    int|null
 *   ct_last_login   string  mysql-Datetime
 *   ct_user_info    array   whoami-Antwort
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Api;

defined( 'ABSPATH' ) || exit;

final class Connection {

	public const OPTION = 'ok_ctsuite_settings';

	private const DEFAULTS = [
		'ct_url'         => '',
		'ct_auth_method' => 'token',
		'ct_username'    => '',
		'ct_password'    => '',
		'ct_token'       => '',
		'ct_cookies'     => [],
		'ct_person_id'   => null,
		'ct_last_login'  => '',
		'ct_last_keepalive' => '',
		'ct_user_info'   => [],
		'debug_logging'  => false,
		'sync_days_past'   => 7,
		'sync_days_future' => 90,
		'cron_enabled'     => true,
		'cron_interval'    => 'okcts_30min',
		'time_mode'        => 'wp',
		'time_format'      => '',
		'time_uhr'         => true,
		'agenda_enabled'   => false,
		'agenda_calendars' => [],
		'agenda_include'   => '',
		'groups_enabled'   => false,
		'groups_persons_enabled' => false,
		'services_persons_enabled' => false,
		'posts_enabled'    => false,
		'posts_target_type' => 'cpt',
		'posts_group_ids'  => [],
		'posts_category_ids' => [],
		'default_image_id' => 0,
	];

	private static ?Connection $instance = null;

	private function __construct() {}

	public static function instance(): Connection {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function settings(): array {
		$stored = get_option( self::OPTION, [] );
		return is_array( $stored ) ? array_merge( self::DEFAULTS, $stored ) : self::DEFAULTS;
	}

	/** @return array<string,mixed> Auslieferungs-Defaults je Schlüssel. */
	public static function defaults(): array {
		return self::DEFAULTS;
	}

	public function get( string $key, $default = null ) {
		$s = $this->settings();
		return $s[ $key ] ?? $default;
	}

	/**
	 * Werte mergen und speichern. Keys *_enc werden als Secret
	 * verschlüsselt, leere Secrets löschen den Eintrag.
	 */
	public function update( array $values ): void {
		$current = $this->settings();
		foreach ( $values as $key => $value ) {
			if ( in_array( $key, [ 'ct_password', 'ct_token' ], true ) ) {
				$value = is_string( $value ) ? SecretStorage::encrypt( $value ) : '';
			}
			$current[ $key ] = $value;
		}
		update_option( self::OPTION, $current, false );
	}

	public function url(): string {
		return (string) $this->get( 'ct_url', '' );
	}

	public function tenant(): string {
		$host = wp_parse_url( $this->url(), PHP_URL_HOST );
		return $host ? (string) preg_replace( '/\.church\.tools$/', '', $host ) : '';
	}

	public function auth_method(): string {
		$m = (string) $this->get( 'ct_auth_method', 'token' );
		return in_array( $m, [ 'password', 'token' ], true ) ? $m : 'token';
	}

	public function username(): string {
		return (string) $this->get( 'ct_username', '' );
	}

	public function password(): string {
		return SecretStorage::decrypt( (string) $this->get( 'ct_password', '' ) );
	}

	public function token(): string {
		return SecretStorage::decrypt( (string) $this->get( 'ct_token', '' ) );
	}

	public function cookies(): array {
		$c = $this->get( 'ct_cookies', [] );
		return is_array( $c ) ? $c : [];
	}

	public function user_info(): array {
		$u = $this->get( 'ct_user_info', [] );
		return is_array( $u ) ? $u : [];
	}

	public function last_login(): string {
		return (string) $this->get( 'ct_last_login', '' );
	}

	public function is_configured(): bool {
		if ( '' === $this->url() ) {
			return false;
		}
		return 'token' === $this->auth_method()
			? '' !== $this->token()
			: ( '' !== $this->username() && '' !== $this->password() );
	}

	/** Ausführliches Logging (Debug/Info-Level) unabhängig von WP_DEBUG. */
	public function debug_logging(): bool {
		return (bool) $this->get( 'debug_logging', false );
	}
}
