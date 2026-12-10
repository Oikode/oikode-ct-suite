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
	private const ADDONS = [
		'elementor' => [
			'detect'  => 'elementor/elementor.php',
			'file'    => 'oikode-ct-elementor/oikode-ct-elementor.php',
			'name'    => 'oikode-ct-elementor',
			'zip'     => 'https://github.com/Oikode/oikode-ct-elementor/releases/latest/download/oikode-ct-elementor.zip',
			'label'   => 'Elementor',
			'desc'    => 'Widgets für Termine, Raster, Kalender, Termin, Karussell, Countdown, Ablauf und Gruppen (okcts_*-Ausgaben direkt in Elementor).',
			'dismiss' => 'okcts_addon_el_dismissed',
		],
	];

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
				esc_html__( 'Addon-Installation fehlgeschlagen – bitte das Release-ZIP manuell unter Plugins → Installieren → „Plugin hochladen" hochladen.', 'oikode-ct-suite' )
			);
		}
		foreach ( self::ADDONS as $key => $a ) {
			if ( ! $this->plugin_installed( $a['detect'] ) ) {
				continue;
			}
			if ( $this->plugin_active( $a['file'] ) ) {
				continue; // Addon läuft bereits.
			}
			if ( get_user_meta( get_current_user_id(), $a['dismiss'], true ) ) {
				continue;
			}
			$installed = $this->plugin_installed( $a['file'] );
			$install   = wp_nonce_url(
				admin_url( 'admin-post.php?action=okcts_addon&do=' . ( $installed ? 'activate' : 'install' ) . '&addon=' . $key ),
				'okcts_addon_' . $key
			);
			$dismiss   = wp_nonce_url(
				admin_url( 'admin-post.php?action=okcts_addon&do=dismiss&addon=' . $key ),
				'okcts_addon_' . $key
			);
			printf(
				'<div class="notice notice-info"><p><strong>%s</strong> %s <em>%s</em> <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
				esc_html__( 'oikode-ct-suite:', 'oikode-ct-suite' ),
				sprintf(
					/* translators: 1: builder name, 2: addon name */
					esc_html__( '%1$s wurde erkannt – dafür gibt es das Addon %2$s:', 'oikode-ct-suite' ),
					esc_html( $a['label'] ),
					esc_html( $a['name'] )
				),
				esc_html( $a['desc'] ),
				esc_url( $install ),
				esc_html( $installed ? __( 'Jetzt aktivieren', 'oikode-ct-suite' ) : __( 'Jetzt installieren &amp; aktivieren', 'oikode-ct-suite' ) ),
				esc_url( $dismiss ),
				esc_html__( 'Hinweis ausblenden', 'oikode-ct-suite' )
			);
		}
	}

	/** admin_post: install | activate | dismiss. */
	public function handle(): void {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		$key = sanitize_key( wp_unslash( $_GET['addon'] ?? '' ) );
		$do  = sanitize_key( wp_unslash( $_GET['do'] ?? '' ) );
		$a   = self::ADDONS[ $key ] ?? null;
		if ( ! $a || ! in_array( $do, [ 'install', 'activate', 'dismiss' ], true ) ) {
			wp_die( esc_html__( 'Ungültige Anfrage.', 'oikode-ct-suite' ), '', [ 'response' => 400 ] );
		}
		check_admin_referer( 'okcts_addon_' . $key );

		if ( 'dismiss' === $do ) {
			update_user_meta( get_current_user_id(), $a['dismiss'], 1 );
			$this->back();
		}

		$file = $a['file'];
		if ( 'install' === $do && ! $this->plugin_installed( $file ) ) {
			$err = $this->install_zip( $a['zip'] );
			if ( is_wp_error( $err ) ) {
				wp_safe_redirect( add_query_arg( 'okcts_addon_err', '1', wp_get_referer() ?: admin_url() ) );
				exit;
			}
		}
		if ( $this->plugin_installed( $file ) && ! $this->plugin_active( $file ) ) {
			activate_plugin( $file );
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
