<?php
/**
 * Telemetry: minimale, anonyme Installations-Info.
 *
 * Opt-in: gesendet wird nur mit aktiviertem Schalter
 * (Integration Suite → Einstellungen → Logging) oder
 * define( 'OKCTS_PING', true ). Inhalt: Site-URL, WP-/PHP-/Plugin-Version,
 * Locale, Multisite-Flag. Keine Inhalte, keine Nutzer- oder ChurchTools-Daten.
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

	/**
	 * Übertragung erlaubt? Opt-in: Admin-Schalter oder OKCTS_PING = true.
	 * Hard-off: OKCTS_NO_PING = true blockiert immer.
	 */
	public static function enabled(): bool {
		if ( defined( 'OKCTS_NO_PING' ) && OKCTS_NO_PING ) {
			return false;
		}
		if ( defined( 'OKCTS_PING' ) ) {
			return (bool) OKCTS_PING;
		}
		return (bool) Api\Connection::instance()->get( 'telemetry_optin', false );
	}

	/**
	 * Admin-Opt-in-Notice: fragt einmalig nach Einwilligung, bevor
	 * irgendetwas an oikode.de geht (wp.org-Guideline: Tracking nur
	 * mit explizitem Consent). Geantwortet = Notice verschwindet.
	 */
	public function admin_hooks(): void {
		add_action( 'admin_notices', [ $this, 'render_optin_notice' ] );
		add_action( 'admin_post_okcts_telemetry_choice', [ $this, 'handle_optin_choice' ] );
	}

	public function render_optin_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Konstanten entscheiden bereits – dann muss nicht gefragt werden.
		if ( defined( 'OKCTS_PING' ) || ( defined( 'OKCTS_NO_PING' ) && OKCTS_NO_PING ) ) {
			return;
		}
		if ( '' !== (string) get_option( 'okcts_telemetry_choice', '' ) ) {
			return;
		}
		// Bereits per Settings-Checkbox entschieden.
		if ( Api\Connection::instance()->get( 'telemetry_optin', false ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$id     = $screen ? $screen->id : '';
		if ( false === strpos( $id, 'oikode-ct-suite' ) && ! in_array( $id, [ 'dashboard', 'plugins' ], true ) ) {
			return;
		}

		$url = admin_url( 'admin-post.php' );
		?>
		<div class="notice" style="background:linear-gradient(135deg,#eef2ff 0%,#f5f3ff 100%);border:1px solid #c7d2fe;border-left:4px solid #667eea;border-radius:8px;padding:16px 20px;margin:15px 0;">
			<p style="margin:0 0 10px;">
				<strong style="color:#4338ca;font-size:14px;"><?php esc_html_e( 'Integration Suite for ChurchTools', 'oikode-ct-suite' ); ?></strong><br>
				<span style="color:#475569;"><?php esc_html_e( 'Help improve the plugin by sharing anonymous usage info (site URL, WP/PHP/plugin version, locale). No content, user or ChurchTools data is sent.', 'oikode-ct-suite' ); ?></span>
			</p>
			<p style="margin:0;">
				<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'okcts_telemetry_choice', 'choice' => 'yes' ], $url ), 'okcts_telemetry_choice' ) ); ?>" style="display:inline-block;background:#667eea;color:#fff;font-weight:600;padding:6px 20px;border-radius:6px;text-decoration:none;margin-right:8px;">
					<?php esc_html_e( 'Allow', 'oikode-ct-suite' ); ?>
				</a>
				<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'okcts_telemetry_choice', 'choice' => 'no' ], $url ), 'okcts_telemetry_choice' ) ); ?>" style="display:inline-block;background:#fff;color:#4338ca;font-weight:600;padding:6px 20px;border-radius:6px;border:1px solid #c7d2fe;text-decoration:none;">
					<?php esc_html_e( 'No thanks', 'oikode-ct-suite' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	public function handle_optin_choice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied', 'oikode-ct-suite' ) );
		}
		check_admin_referer( 'okcts_telemetry_choice' );

		$choice = isset( $_GET['choice'] ) && 'yes' === $_GET['choice'] ? 'yes' : 'no';
		update_option( 'okcts_telemetry_choice', $choice, false );

		if ( 'yes' === $choice ) {
			Api\Connection::instance()->update( [ 'telemetry_optin' => true ] );
			$this->ping( 'optin' );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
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

		// Übertragung nur mit Opt-in (lokale Info bleibt immer).
		if ( ! self::enabled() ) {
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
