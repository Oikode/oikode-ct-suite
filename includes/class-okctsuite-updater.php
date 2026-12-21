<?php
/**
 * Updater: prüft GitHub-Releases und bietet Plugin-Updates an.
 *
 * Aktiv, solange der Plugin-Header „Update URI" auf ein Oikode-GitHub-Repo
 * zeigt (wp.org-Builds ohne den Header deaktivieren den Updater von selbst).
 * Überschreibbar über die Konstante OKCTS_UPDATE_CHECK (bool) oder den
 * Filter okcts_update_check_enabled.
 *
 * Verwaltet neben der Suite auch das Elementor-Addon
 * (oikode-ct-elementor), sofern installiert.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

defined( 'ABSPATH' ) || exit;

final class Updater {

	private const CACHE_TTL = 12 * HOUR_IN_SECONDS;
	private const FAIL_TTL  = HOUR_IN_SECONDS;

	/**
	 * Verwaltete Plugins: slug => Repo-Metadaten.
	 * basename/version werden zur Laufzeit aus der Installation gelesen.
	 */
	private const MANAGED = [
		'oikode-ct-suite' => [
			'repo'  => 'Oikode/oikode-ct-suite',
			'asset' => 'oikode-ct-suite.zip',
			'cache' => 'okctsuite_latest_release',
			'name'  => 'Oikode ChurchTools Suite',
			'desc'  => 'Suite zur Anbindung an ChurchTools APIs – Kalender, Termine, Dienste und mehr.',
		],
		'oikode-ct-elementor' => [
			'repo'  => 'Oikode/oikode-ct-elementor',
			'asset' => 'oikode-ct-elementor.zip',
			'cache' => 'okcte_latest_release',
			'name'  => 'Oikode ChurchTools Elementor',
			'desc'  => 'Elementor-Widgets für die ChurchTools-Integration (oikode-ct-suite erforderlich).',
		],
		'oikode-ct-wpbakery' => [
			'repo'  => 'Oikode/oikode-ct-wpbakery',
			'asset' => 'oikode-ct-wpbakery.zip',
			'cache' => 'okctwb_latest_release',
			'name'  => 'Oikode ChurchTools WPBakery',
			'desc'  => 'WPBakery-Elemente für die ChurchTools-Integration (oikode-ct-suite erforderlich).',
		],
		'oikode-ct-divi' => [
			'repo'  => 'Oikode/oikode-ct-divi',
			'asset' => 'oikode-ct-divi.zip',
			'cache' => 'okctd_latest_release',
			'name'  => 'Oikode ChurchTools Divi',
			'desc'  => 'Divi-Module für die ChurchTools-Integration (oikode-ct-suite erforderlich).',
		],
		'oikode-ct-beaver-builder' => [
			'repo'  => 'Oikode/oikode-ct-beaver-builder',
			'asset' => 'oikode-ct-beaver-builder.zip',
			'cache' => 'okctbv_latest_release',
			'name'  => 'Oikode ChurchTools Beaver Builder',
			'desc'  => 'Beaver-Builder-Module für die ChurchTools-Integration (oikode-ct-suite erforderlich).',
		],
		'oikode-ct-bricks' => [
			'repo'  => 'Oikode/oikode-ct-bricks',
			'asset' => 'oikode-ct-bricks.zip',
			'cache' => 'okctbr_latest_release',
			'name'  => 'Oikode ChurchTools Bricks',
			'desc'  => 'Bricks-Elemente für die ChurchTools-Integration (oikode-ct-suite erforderlich).',
		],
	];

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
	 * Installierte Version/Basename eines verwalteten Plugins —
	 * null, wenn das Plugin nicht installiert ist (kein Update-Angebot).
	 *
	 * @return array{basename:string, version:string}|null
	 */
	private static function installed( string $slug ): ?array {
		if ( 'oikode-ct-suite' === $slug ) {
			return [ 'basename' => OKCTS_BASENAME, 'version' => OKCTS_VERSION ];
		}
		if ( 'oikode-ct-elementor' === $slug ) {
			$basename = 'oikode-ct-elementor/oikode-ct-elementor.php';
			$file     = WP_PLUGIN_DIR . '/' . $basename;
			if ( ! file_exists( $file ) ) {
				return null;
			}
			$data = get_plugin_data( $file, false, false );
			return [ 'basename' => $basename, 'version' => (string) ( $data['Version'] ?? '0' ) ];
		}
		return null;
	}

	/**
	 * Neue Versionen verwalteter Plugins in transient->response eintragen.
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

		foreach ( self::MANAGED as $slug => $cfg ) {
			$inst = self::installed( $slug );
			if ( ! $inst ) {
				continue; // Plugin nicht installiert → nichts anbieten
			}
			$basename = $inst['basename'];
			$release  = $this->latest_release( $cfg );

			if ( ! $release || empty( $release['version'] ) || empty( $release['package'] ) ) {
				continue;
			}

			if ( version_compare( $release['version'], (string) $inst['version'], '<=' ) ) {
				if ( ! isset( $transient->response[ $basename ] ) && ! isset( $transient->no_update[ $basename ] ) ) {
					$transient->no_update[ $basename ] = $this->plugin_data( $slug, $basename, (string) $inst['version'], '', self::releases_url( $cfg ) );
				}
				continue;
			}

			$transient->response[ $basename ] = $this->plugin_data(
				$slug, $basename, $release['version'], $release['package'], $release['url']
			);
			unset( $transient->no_update[ $basename ] );
		}

		return $transient;
	}

	/** Details-Modal im Plugin-Dialog („View version x details"). */
	public function plugin_information( $result, string $action, object $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || ! isset( self::MANAGED[ (string) $args->slug ] ) ) {
			return $result;
		}
		$slug = (string) $args->slug;
		$cfg  = self::MANAGED[ $slug ];
		$inst = self::installed( $slug );

		$release = $this->latest_release( $cfg );
		$version = ( $release && ! empty( $release['version'] ) ) ? $release['version'] : (string) ( $inst['version'] ?? '' );
		$package = ( $release && ! empty( $release['package'] ) ) ? $release['package'] : '';

		$result = (object) [
			'name'          => $cfg['name'],
			'slug'          => $slug,
			'version'       => $version,
			'author'        => '<a href="https://oikode.de">Kai Naumann / Oikode</a>',
			'author_profile'=> 'https://oikode.de',
			'homepage'      => 'https://github.com/' . $cfg['repo'],
			'download_link' => $package,
			'requires'      => '6.4',
			'tested'        => '',
			'requires_php'  => '8.1',
			'sections'      => [
				'description' => '<p>' . esc_html( $cfg['desc'] ) . '</p>',
				'changelog'   => '<p>siehe <a href="' . esc_url( self::releases_url( $cfg ) ) . '">GitHub Releases</a></p>',
			],
		];

		return $result;
	}

	private static function releases_url( array $cfg ): string {
		return 'https://github.com/' . $cfg['repo'] . '/releases';
	}

	/** @return array{version:string,package:string,url:string}|null */
	private function latest_release( array $cfg ): ?array {
		$cached = get_site_transient( $cfg['cache'] );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( false !== $cached ) {
			return null; // negativer Cache (Fehler)
		}

		$response = wp_remote_get( 'https://api.github.com/repos/' . $cfg['repo'] . '/releases/latest', [
			'timeout' => 10,
			'headers' => [
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'oikode-ct-suite/' . OKCTS_VERSION,
			],
		] );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			set_site_transient( $cfg['cache'], 'error', self::FAIL_TTL );
			return null;
		}

		$data    = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$version = isset( $data['tag_name'] ) ? ltrim( (string) $data['tag_name'], 'vV' ) : '';
		$package = '';
		$url     = isset( $data['html_url'] ) ? (string) $data['html_url'] : self::releases_url( $cfg );

		foreach ( (array) ( $data['assets'] ?? [] ) as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && $cfg['asset'] === $asset['name'] ) {
				$package = (string) $asset['browser_download_url'];
				break;
			}
		}

		if ( '' === $version || '' === $package ) {
			set_site_transient( $cfg['cache'], 'error', self::FAIL_TTL );
			return null;
		}

		$release = [
			'version' => $version,
			'package' => $package,
			'url'     => $url,
		];
		set_site_transient( $cfg['cache'], $release, self::CACHE_TTL );

		return $release;
	}

	/** WP erwartet update-Einträge als Objekt (Plugin_Upgrader greift per ->package darauf zu). */
	private function plugin_data( string $slug, string $basename, string $version, string $package, string $url ): object {
		return (object) [
			'slug'        => $slug,
			'plugin'      => $basename,
			'new_version' => $version,
			'url'         => $url,
			'package'     => $package,
			'tested'      => '',
			'requires'    => '6.4',
			'requires_php' => '8.1',
		];
	}
}
