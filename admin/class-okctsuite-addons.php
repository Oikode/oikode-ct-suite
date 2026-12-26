<?php
/**
 * Addons: Admin-Hinweis auf optionale Erweiterungen (z. B. das
 * Elementor-Addon), wenn ein unterstützter Pagebuilder erkannt wird –
 * analog zum Hinweis des Alt-Plugins. Inkl. Ein-Klick-Installation
 * des Release-ZIPs von GitHub. Pro Benutzer abweisbar.
 *
 * @package Oikode\CtSuite\Admin
 */

namespace Oikode\CtSuite\Admin;

defined( 'ABSPATH' ) || exit;

final class Addons {

	/**
	 * Bekannte Addons: Erkennung → Plugin-Datei + Release-ZIP.
	 *
	 * 'detect' ist eine Liste von Kandidaten – einer muss reichen:
	 *  - 'plugin-dir/file.php'  → Plugin-Datei existiert (aktiv oder inaktiv)
	 *  - 'theme:slug'           → Theme mit diesem Slug ist installiert
	 * 'listed' => false versteckt unreleased Addons in Liste/Hinweisen,
	 * solange sie nicht lokal installiert sind (Status bleibt abrufbar).
	 */
	public const ADDONS = [
		'elementor'      => [
			'detect'  => [ 'elementor/elementor.php' ],
			'file'    => 'oikode-ct-elementor/oikode-ct-elementor.php',
			'name'    => 'oikode-ct-elementor',
			'title'   => 'ChurchTools Suite – Elementor',
			'zip'     => 'https://github.com/Oikode/oikode-ct-elementor/releases/latest/download/oikode-ct-elementor.zip',
			'label'   => 'Elementor',
			'dismiss' => 'okcts_addon_el_dismissed',
		],
		'wpbakery'       => [
			'listed'  => false,
			'detect'  => [ 'js_composer/js_composer.php' ],
			'file'    => 'oikode-ct-wpbakery/oikode-ct-wpbakery.php',
			'name'    => 'oikode-ct-wpbakery',
			'title'   => 'ChurchTools Suite – WPBakery',
			'zip'     => 'https://github.com/Oikode/oikode-ct-wpbakery/releases/latest/download/oikode-ct-wpbakery.zip',
			'label'   => 'WPBakery Page Builder',
			'dismiss' => 'okcts_addon_wb_dismissed',
		],
		'divi'           => [
			'listed'  => false,
			'detect'  => [ 'theme:Divi', 'divi-builder/divi-builder.php' ],
			'file'    => 'oikode-ct-divi/oikode-ct-divi.php',
			'name'    => 'oikode-ct-divi',
			'title'   => 'ChurchTools Suite – Divi',
			'zip'     => 'https://github.com/Oikode/oikode-ct-divi/releases/latest/download/oikode-ct-divi.zip',
			'label'   => 'Divi 5',
			'dismiss' => 'okcts_addon_dv_dismissed',
		],
		'beaver-builder' => [
			'listed'  => false,
			'detect'  => [ 'beaver-builder-lite-version/fl-builder.php', 'bb-plugin/fl-builder.php' ],
			'file'    => 'oikode-ct-beaver-builder/oikode-ct-beaver-builder.php',
			'name'    => 'oikode-ct-beaver-builder',
			'title'   => 'ChurchTools Suite – Beaver Builder',
			'zip'     => 'https://github.com/Oikode/oikode-ct-beaver-builder/releases/latest/download/oikode-ct-beaver-builder.zip',
			'label'   => 'Beaver Builder',
			'dismiss' => 'okcts_addon_bb_dismissed',
		],
		'bricks'         => [
			'listed'  => false,
			'detect'  => [ 'theme:bricks' ],
			'file'    => 'oikode-ct-bricks/oikode-ct-bricks.php',
			'name'    => 'oikode-ct-bricks',
			'title'   => 'ChurchTools Suite – Bricks',
			'zip'     => 'https://github.com/Oikode/oikode-ct-bricks/releases/latest/download/oikode-ct-bricks.zip',
			'label'   => 'Bricks',
			'dismiss' => 'okcts_addon_br_dismissed',
		],
	];

	/**
	 * Andere Oikode-Plugins mit GitHub-Release (live) — Hinweis-Bereich
	 * „Weitere Oikode-Plugins" in der Addons-Ansicht, gleiche Aktionen.
	 * 'self' = eigenes Plugin (nicht gelistet).
	 */
	public const FAMILY = [
		'oikode-youtube' => [
			'file'   => 'oikode-youtube/oikode-youtube.php',
			'name'   => 'oikode-youtube',
			'title'  => 'Oikode YouTube',
			'zip'    => 'https://github.com/Oikode/oikode-youtube/releases/latest/download/oikode-youtube.zip',
			'label'  => 'WordPress',
			'listed' => false,
		],
		'oikode-forms' => [
			'file'  => 'oikode-forms/oikode-forms.php',
			'name'  => 'oikode-forms',
			'title' => 'Oikode Forms',
			'zip'   => 'https://github.com/Oikode/oikode-forms/releases/latest/download/oikode-forms.zip',
			'label' => 'WordPress',
		],
		'oikode-forms-elementor' => [
			'file'  => 'oikode-forms-elementor/oikode-forms-elementor.php',
			'name'  => 'oikode-forms-elementor',
			'title' => 'Oikode Forms – Elementor',
			'zip'   => 'https://github.com/Oikode/oikode-forms-elementor/releases/latest/download/oikode-forms-elementor.zip',
			'label' => 'Elementor + oikode-forms',
		],
		'oikode-newsletter' => [
			'file'  => 'oikode-newsletter/oikode-newsletter.php',
			'name'  => 'oikode-newsletter',
			'title' => 'Oikode Newsletter',
			'zip'   => 'https://github.com/Oikode/oikode-newsletter/releases/latest/download/oikode-newsletter.zip',
			'label' => 'WordPress',
		],
		'oikode-ct-suite' => [
			'file'  => 'oikode-ct-suite/oikode-ct-suite.php',
			'name'  => 'oikode-ct-suite',
			'title' => 'Oikode ChurchTools Suite',
			'self'  => true,
		],
	];

	/** Registry-Eintrag: erst ADDONS, dann FAMILY (gleiche Struktur). */
	public static function entry( string $key ): ?array {
		return self::ADDONS[ $key ] ?? self::FAMILY[ $key ] ?? null;
	}

	/** Übersetzte Familien-Beschreibung — Konstanten dürfen kein __() aufrufen. */
	public static function family_description( string $key ): string {
		return match ( $key ) {
			'oikode-youtube'         => __( 'Embed YouTube channels/playlists: videos, livestream status, Gutenberg block.', 'oikode-ct-suite' ),
			'oikode-forms'           => __( 'Form builder: multi-page forms, conditional logic, mail delivery, entries.', 'oikode-ct-suite' ),
			'oikode-forms-elementor' => __( 'Elementor widgets for oikode-forms (form + submission feedback).', 'oikode-ct-suite' ),
			'oikode-newsletter'      => __( 'Newsletter with campaigns, groups, double opt-in and open/click tracking.', 'oikode-ct-suite' ),
			default                  => '',
		};
	}

	/**
	 * Integrationen, die dieses Familien-Plugin mit der Suite freischaltet.
	 * Dokumentiert auf der Addons-Seite, welche Kombinationen Mehrwert bringen.
	 */
	public static function family_integrations( string $key ): array {
		return match ( $key ) {
			default => [],
		};
	}

	/**
	 * Anzeigename: bei installiertem Addon der echte Plugin-Header-Name,
	 * sonst der hinterlegte Titel (Slug ist kein Anzeigename).
	 */
	public static function display_name( string $key ): string {
		$a = self::entry( $key );
		if ( ! $a ) {
			return $key;
		}
		$path = WP_PLUGIN_DIR . '/' . $a['file'];
		if ( file_exists( $path ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$data = get_plugin_data( $path, false, false );
			if ( ! empty( $data['Name'] ) ) {
				return $data['Name'];
			}
		}
		return $a['title'] ?? $a['name'];
	}

	/** Installierte Version oder leer. */
	public static function installed_version( string $key ): string {
		$a    = self::entry( $key );
		$path = $a ? WP_PLUGIN_DIR . '/' . $a['file'] : '';
		if ( $a && file_exists( $path ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			return (string) ( get_plugin_data( $path, false, false )['Version'] ?? '' );
		}
		return '';
	}

	/** Übersetzte Addon-Beschreibung — Konstanten dürfen kein __() aufrufen. */
	public static function description( string $key ): string {
		return match ( $key ) {
			'elementor'      => __( 'Widgets for events, grid, calendar, single event, carousel, countdown, agenda and groups – same output as the blocks, directly in Elementor.', 'oikode-ct-suite' ),
			'wpbakery'       => __( 'Elements for events, calendar, countdown and groups – rendered via the suite’s shortcodes, configured in the WPBakery editor.', 'oikode-ct-suite' ),
			'divi'           => __( 'Native Divi 5 modules for events, calendar, countdown and groups – same output as the blocks, no backward-compatibility mode. Requires Divi 5.', 'oikode-ct-suite' ),
			'beaver-builder' => __( 'Beaver Builder modules for events, calendar, countdown and groups – same output as the blocks and shortcodes.', 'oikode-ct-suite' ),
			'bricks'         => __( 'Bricks elements for events, calendar, countdown and groups – same output as the blocks and shortcodes.', 'oikode-ct-suite' ),
			default          => '',
		};
	}

	private static ?Addons $instance = null;

	private function __construct() {}

	public static function instance(): Addons {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_addon', [ $this, 'handle' ] );
		add_action( 'admin_notices', [ $this, 'maybe_notice' ] );
	}

	/**
	 * Hinweis: passender Builder installiert, Addon fehlt/inaktiv.
	 */
	public function maybe_notice(): void {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		if ( isset( $_GET['okcts_addon_err'] ) ) {
			printf(
				'<div class="notice notice-error"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'oikode-ct-suite:', 'oikode-ct-suite' ),
				esc_html__( 'Addon installation failed – please upload the release ZIP manually via Plugins → Add New → “Upload Plugin”.', 'oikode-ct-suite' )
			);
		}
		foreach ( self::ADDONS as $key => $a ) {
			if ( ! $this->listed( $key ) || ! $this->detected( $key ) || 'active' === $this->status( $key ) ) {
				continue;
			}
			if ( get_user_meta( get_current_user_id(), $a['dismiss'], true ) ) {
				continue;
			}
			$installed = 'inactive' === $this->status( $key );
			$install   = $this->action_url( $key, $installed ? 'activate' : 'install' );
			$dismiss   = $this->action_url( $key, 'dismiss' );
			printf(
				'<div class="notice notice-info"><p><strong>%s</strong> %s <em>%s</em> <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
				esc_html__( 'oikode-ct-suite:', 'oikode-ct-suite' ),
				sprintf(
					/* translators: 1: builder name, 2: addon name */
					esc_html__( '%1$s was detected – there is an addon for it: %2$s', 'oikode-ct-suite' ),
					esc_html( $a['label'] ),
					esc_html( $a['name'] )
				),
				esc_html( self::description( $key ) ),
				esc_url( $install ),
				esc_html( $installed ? __( 'Activate now', 'oikode-ct-suite' ) : __( 'Install &amp; activate now', 'oikode-ct-suite' ) ),
				esc_url( $dismiss ),
				esc_html__( 'Dismiss notice', 'oikode-ct-suite' )
			);
		}
	}

	/** admin_post: install | activate | deactivate | delete | dismiss. */
	public function handle(): void {
		$key = sanitize_key( wp_unslash( $_GET['addon'] ?? '' ) );
		$do  = sanitize_key( wp_unslash( $_GET['do'] ?? '' ) );
		$a   = self::entry( $key );

		// Je Aktion die passende WP-Capability.
		$cap = [
			'install'    => 'install_plugins',
			'activate'   => 'activate_plugins',
			'deactivate' => 'activate_plugins',
			'delete'     => 'delete_plugins',
			'dismiss'    => 'manage_options',
		];
		if ( ! $a || ! isset( $cap[ $do ] ) ) {
			wp_die( esc_html__( 'Invalid request.', 'oikode-ct-suite' ), '', [ 'response' => 400 ] );
		}
		if ( ! current_user_can( $cap[ $do ] ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_addon_' . $key );

		$file = $a['file'];
		switch ( $do ) {
			case 'dismiss':
				if ( ! empty( $a['dismiss'] ) ) {
					update_user_meta( get_current_user_id(), $a['dismiss'], 1 );
				}
				break;
			case 'install':
				if ( ! $this->plugin_installed( $file ) ) {
					$err = $this->install_zip( $a['zip'] );
					if ( is_wp_error( $err ) ) {
						wp_safe_redirect( add_query_arg( 'okcts_addon_err', '1', wp_get_referer() ?: admin_url() ) );
						exit;
					}
				}
				// danach gleich aktivieren
				if ( $this->plugin_installed( $file ) && ! $this->plugin_active( $file ) ) {
					activate_plugin( $file );
				}
				break;
			case 'activate':
				if ( $this->plugin_installed( $file ) && ! $this->plugin_active( $file ) ) {
					activate_plugin( $file );
				}
				break;
			case 'deactivate':
				if ( $this->plugin_active( $file ) ) {
					deactivate_plugins( $file );
				}
				break;
			case 'delete':
				if ( $this->plugin_installed( $file ) ) {
					if ( $this->plugin_active( $file ) ) {
						deactivate_plugins( $file );
					}
					delete_plugins( [ $file ] );
				}
				break;
		}
		$this->back();
	}

	/** ZIP von GitHub-Release installieren (Plugin_Upgrader). */
	private function install_zip( string $url ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$res      = $upgrader->install( $url, [ 'overwrite_package' => true ] );
		return ( true === $res ) ? true : new \WP_Error( 'addon_install', 'Installation fehlgeschlagen' );
	}

	/**
	 * Im Admin listen? Unreleased Addons ('listed' => false) nur dann,
	 * wenn sie bereits installiert sind (Status verwalten bleibt möglich).
	 */
	public function listed( string $key ): bool {
		$a = self::ADDONS[ $key ] ?? null;
		if ( ! $a ) {
			return false;
		}
		return ! empty( $a['listed'] ) || 'missing' !== $this->status( $key );
	}

	/** Status eines Addons: missing | inactive | active. */
	public function status( string $key ): string {
		$a = self::entry( $key );
		if ( ! $a || ! $this->plugin_installed( $a['file'] ) ) {
			return 'missing';
		}
		return $this->plugin_active( $a['file'] ) ? 'active' : 'inactive';
	}

	/** Nonce-gesicherte Aktions-URL (install | activate | dismiss). */
	public function action_url( string $key, string $do ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=okcts_addon&do=' . $do . '&addon=' . $key ),
			'okcts_addon_' . $key
		);
	}

	/** Builder des Addons auf dieser Installation erkannt? */
	public function detected( string $key ): bool {
		$a = self::ADDONS[ $key ] ?? null;
		if ( ! $a ) {
			return false;
		}
		foreach ( (array) $a['detect'] as $candidate ) {
			if ( str_starts_with( $candidate, 'theme:' ) ) {
				if ( wp_get_theme( substr( $candidate, 6 ) )->exists() ) {
					return true;
				}
			} elseif ( $this->plugin_installed( $candidate ) ) {
				return true;
			}
		}
		return false;
	}

	private function plugin_installed( string $file ): bool {
		return file_exists( WP_PLUGIN_DIR . '/' . $file );
	}

	private function plugin_active( string $file ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( $file );
	}

	private function back(): void {
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}
}
