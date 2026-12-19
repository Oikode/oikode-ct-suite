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

	/** Bekannte Addons: Erkennung → Plugin-Datei + Release-ZIP. */
	public const ADDONS = [
		'elementor' => [
			'detect'  => 'elementor/elementor.php',
			'file'    => 'oikode-ct-elementor/oikode-ct-elementor.php',
			'name'    => 'oikode-ct-elementor',
			'zip'     => 'https://github.com/Oikode/oikode-ct-elementor/releases/latest/download/oikode-ct-elementor.zip',
			'label'   => 'Elementor',
			'dismiss' => 'okcts_addon_el_dismissed',
		],
	];

	/** Übersetzte Addon-Beschreibung — Konstanten dürfen kein __() aufrufen. */
	public static function description( string $key ): string {
		return match ( $key ) {
			'elementor' => __( 'Widgets for events, grid, calendar, single event, carousel, countdown, agenda and groups – same output as the blocks, directly in Elementor.', 'oikode-ct-suite' ),
			default     => '',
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
			if ( ! $this->detected( $key ) || 'active' === $this->status( $key ) ) {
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
					esc_html__( '%1\$s was detected – there is an addon for it: %2\$s', 'oikode-ct-suite' ),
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
		$a   = self::ADDONS[ $key ] ?? null;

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
				update_user_meta( get_current_user_id(), $a['dismiss'], 1 );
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

	/** Status eines Addons: missing | inactive | active. */
	public function status( string $key ): string {
		$a = self::ADDONS[ $key ] ?? null;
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
		return $a && $this->plugin_installed( $a['detect'] );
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
