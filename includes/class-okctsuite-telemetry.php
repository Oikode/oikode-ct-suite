<?php
/**
 * Telemetry: minimale, anonyme Installations-Info.
 *
 * Wird automatisch gesendet bei Aktivierung und bei jedem Versions-Update:
 * Site-URL, WP-/PHP-/Plugin-Version, Locale, Multisite-Flag.
 * Keine Inhalte, keine Nutzer- oder ChurchTools-Daten.
 * Ziel: oikode.de/api/ct-suite/ping (Empfangs-Skript: server/ct-suite-ping.php)
 *
 * Die lokale Kopie liegt in der Option `okcts_install_info` und ist
 * unter Integration Suite → Debug & Logs sichtbar.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

defined( 'ABSPATH' ) || exit;

final class Telemetry {

	private const OPTION   = 'okcts_install_info';
	private const PING_URL = 'https://oikode.de/api/ct-suite/ping.php';

	private static ?Telemetry $instance = null;

	private function __construct() {}

	public static function instance(): Telemetry {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Aktivierungs-Hook: Info senden. */
	public static function on_activate(): void {
		self::instance()->ping( 'activate' );
	}

	/** Nach Plugins-Load: ping, wenn die Version seit dem letzten Ping geändert wurde. */
	public function maybe_ping(): void {
		$info = get_option( self::OPTION, [] );
		if ( ( $info['plugin_version'] ?? '' ) !== OKCTS_VERSION ) {
			$this->ping( 'update' );
		}
	}

	/** Info lokal speichern und (non-blocking) an oikode.de senden. */
	public function ping( string $reason ): void {
		$info = [
			'site_url'       => home_url(),
			'wp_version'     => get_bloginfo( 'version' ),
			'php_version'    => PHP_VERSION,
			'plugin_version' => OKCTS_VERSION,
			'multisite'      => is_multisite() ? 1 : 0,
			'locale'         => get_locale(),
			'reason'         => $reason,
			'first_seen'     => $this->first_seen(),
			'last_seen'      => gmdate( 'c' ),
		];

		$token = defined( 'OKCTS_PING_TOKEN' ) ? OKCTS_PING_TOKEN : '';
		if ( '' !== $token ) {
			$info['token'] = $token;
		}

		update_option( self::OPTION, $info, false );

		// Opt-out: define( 'OKCTS_NO_PING', true ); in wp-config.php
		// verhindert die Übertragung an oikode.de (lokale Info bleibt).
		if ( defined( 'OKCTS_NO_PING' ) && OKCTS_NO_PING ) {
			return;
		}

		wp_remote_post(
			self::PING_URL,
			[
				'timeout'   => 5,
				'blocking'  => false,
				'sslverify' => true,
				'headers'   => [ 'Content-Type' => 'application/json' ],
				'body'      => wp_json_encode( $info ),
			]
		);
	}

	private function first_seen(): string {
		$info = get_option( self::OPTION, [] );
		return is_array( $info ) && ! empty( $info['first_seen'] )
			? (string) $info['first_seen']
			: gmdate( 'c' );
	}

	/** @return array<string,mixed> */
	public static function install_info(): array {
		$info = get_option( self::OPTION, [] );
		return is_array( $info ) ? $info : [];
	}
}
