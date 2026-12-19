<?php
/**
 * Updater: prüft GitHub-Releases und bietet Plugin-Updates an.
 *
 * Aktiv nur auf dev-oikode.test (Hostname-Check). Auf anderen Installationen
 * ist der Updater komplett inaktiv. Überschreibbar über die Konstante
 * OKCTS_UPDATE_CHECK (bool) oder den Filter okcts_update_check_enabled.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

defined( 'ABSPATH' ) || exit;

final class Updater {

	private const REPO_API   = 'https://api.github.com/repos/Oikode/oikode-ct-suite/releases/latest';
	private const RELEASES   = 'https://github.com/Oikode/oikode-ct-suite/releases';
	private const ASSET_NAME = 'oikode-ct-suite.zip';
	private const CACHE_KEY  = 'okctsuite_latest_release';
	private const CACHE_TTL  = 12 * HOUR_IN_SECONDS;
	private const FAIL_TTL   = HOUR_IN_SECONDS;

	private static ?Updater $instance = null;

	private function __construct() {}

	public static function instance(): Updater {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}
		add_filter( 'site_transient_update_plugins', [ $this, 'inject_update' ] );
		add_filter( 'plugins_api', [ $this, 'plugin_information' ], 10, 3 );
	}

	/**
	 * Update-Check standardmäßig aktiv — aber nur, solange der Plugin-Header
	 * „Update URI" auf das GitHub-Repo zeigt. In einem wp.org-Build fehlt der
	 * Header (WP-Core liefert Updates), dann deaktiviert sich der Updater
	 * von selbst. Opt-out zusätzlich: OKCTS_UPDATE_CHECK oder Filter.
	 */
	private function is_enabled(): bool {
		if ( defined( 'OKCTS_UPDATE_CHECK' ) ) {
			return (bool) OKCTS_UPDATE_CHECK;
		}
		$header    = get_file_data( OKCTS_FILE, [ 'update_uri' => 'Update URI' ] );
		$update_uri = trim( (string) ( $header['update_uri'] ?? '' ) );
		$enabled   = str_contains( $update_uri, 'github.com/Oikode' );
		/** @param bool $enabled */
		return (bool) apply_filters( 'okcts_update_check_enabled', $enabled );
	}

	/**
	 * Neue Version aus dem transient->response bereitstellen.
	 *
	 * @param object|false $transient
	 * @return object
	 */
	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = new \stdClass();
		}
		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = [];
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = [];
		}

		$release = $this->latest_release();

		if ( ! $release || empty( $release['version'] ) || empty( $release['package'] ) ) {
			return $transient;
		}

		if ( version_compare( $release['version'], OKCTS_VERSION, '<=' ) ) {
			if ( ! isset( $transient->response[ OKCTS_BASENAME ] ) && ! isset( $transient->no_update[ OKCTS_BASENAME ] ) ) {
				$transient->no_update[ OKCTS_BASENAME ] = $this->plugin_data( OKCTS_VERSION, '', self::RELEASES );
			}
			return $transient;
		}

		$transient->response[ OKCTS_BASENAME ] = $this->plugin_data(
			$release['version'],
			$release['package'],
			$release['url']
		);
		unset( $transient->no_update[ OKCTS_BASENAME ] );

		return $transient;
	}

	/** Details-Modal im Plugin-Dialog („View version x details"). */
	public function plugin_information( $result, string $action, object $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'oikode-ct-suite' !== $args->slug ) {
			return $result;
		}

		$release = $this->latest_release();
		$version = ( $release && ! empty( $release['version'] ) ) ? $release['version'] : OKCTS_VERSION;
		$package = ( $release && ! empty( $release['package'] ) ) ? $release['package'] : '';

		$result = (object) [
			'name'          => 'Oikode ChurchTools Suite',
			'slug'          => 'oikode-ct-suite',
			'version'       => $version,
			'author'        => '<a href="https://oikode.de">Kai Naumann / Oikode</a>',
			'author_profile'=> 'https://oikode.de',
			'homepage'      => 'https://github.com/Oikode/oikode-ct-suite',
			'download_link' => $package,
			'requires'      => '6.4',
			'tested'        => '',
			'requires_php'  => '8.1',
			'sections'      => [
				'description' => '<p>Suite zur Anbindung an ChurchTools APIs – Kalender, Termine, Dienste und mehr.</p>',
				'changelog'   => '<p>siehe <a href="' . esc_url( self::RELEASES ) . '">GitHub Releases</a></p>',
			],
		];

		return $result;
	}

	/** @return array{version:string,package:string,url:string}|null */
	private function latest_release(): ?array {
		$cached = get_site_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( false !== $cached ) {
			return null; // negativer Cache (Fehler)
		}

		$response = wp_remote_get( self::REPO_API, [
			'timeout' => 10,
			'headers' => [
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'oikode-ct-suite/' . OKCTS_VERSION,
			],
		] );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			set_site_transient( self::CACHE_KEY, 'error', self::FAIL_TTL );
			return null;
		}

		$data    = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$version = isset( $data['tag_name'] ) ? ltrim( (string) $data['tag_name'], 'vV' ) : '';
		$package = '';
		$url     = isset( $data['html_url'] ) ? (string) $data['html_url'] : self::RELEASES;

		foreach ( (array) ( $data['assets'] ?? [] ) as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && self::ASSET_NAME === $asset['name'] ) {
				$package = (string) $asset['browser_download_url'];
				break;
			}
		}

		if ( '' === $version || '' === $package ) {
			set_site_transient( self::CACHE_KEY, 'error', self::FAIL_TTL );
			return null;
		}

		$release = [
			'version' => $version,
			'package' => $package,
			'url'     => $url,
		];
		set_site_transient( self::CACHE_KEY, $release, self::CACHE_TTL );

		return $release;
	}

	/** WP erwartet update-Einträge als Objekt (Plugin_Upgrader greift per ->package darauf zu). */
	private function plugin_data( string $version, string $package, string $url ): object {
		return (object) [
			'slug'        => 'oikode-ct-suite',
			'plugin'      => OKCTS_BASENAME,
			'new_version' => $version,
			'url'         => $url,
			'package'     => $package,
			'tested'      => '',
			'requires'    => '6.4',
			'requires_php' => '8.1',
		];
	}
}
