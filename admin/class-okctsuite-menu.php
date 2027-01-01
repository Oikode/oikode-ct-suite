<?php
/**
 * Admin-Menü: Top-Level „CT-Suite" + Unterseiten (vr-forms-Muster:
 * Hauptseite = Infokacheln, Bereiche = eigene Submenu-Slugs).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Migration\Migrator;

defined( 'ABSPATH' ) || exit;

final class Menu {

	public const SLUG          = 'oikode-ct-suite';
	public const SLUG_DATA     = 'oikode-ct-suite-kalender-termine';
	public const SLUG_BEITRAEGE = 'oikode-ct-suite-beitraege';
	public const SLUG_GRUPPEN  = 'oikode-ct-suite-gruppen';
	public const SLUG_ORTE     = 'oikode-ct-suite-orte';
	public const SLUG_SHORTCODES = 'oikode-ct-suite-shortcodes';
	public const SLUG_SETTINGS = 'oikode-ct-suite-settings';
	public const SLUG_ADDONS   = 'oikode-ct-suite-addons';
	public const SLUG_PLUGINS  = 'oikode-ct-suite-plugins';
	public const SLUG_MIGRATION = 'oikode-ct-suite-migration';
	public const SLUG_DEBUG    = 'oikode-ct-suite-debug';

	/** Submenu-Slug → View-Datei (ohne .php). */
	public const PAGES = [
		self::SLUG           => 'dashboard',
		self::SLUG_DATA      => 'daten',
		self::SLUG_BEITRAEGE => 'beitraege',
		self::SLUG_GRUPPEN  => 'gruppen',
		self::SLUG_ORTE     => 'orte',
		self::SLUG_SHORTCODES => 'shortcodes',
		self::SLUG_SETTINGS  => 'settings',
		self::SLUG_ADDONS    => 'addons',
		self::SLUG_PLUGINS   => 'plugins',
		self::SLUG_MIGRATION => 'migration',
		self::SLUG_DEBUG     => 'debug',
	];

	private static ?Menu $instance = null;

	private function __construct() {}

	public static function instance(): Menu {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function register_menu(): void {
		add_menu_page(
			__( 'Oikode ChurchTools Suite', 'oikode-ct-suite' ),
			__( 'Oikode ChurchTools', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render_page' ],
			'dashicons-rest-api',
			30
		);

		// Erster Eintrag ersetzt den autonomen Top-Level-Duplikat-Eintrag.
		add_submenu_page(
			self::SLUG,
			__( 'Overview', 'oikode-ct-suite' ),
			__( 'Overview', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render_page' ]
		);
		add_submenu_page(
			self::SLUG,
			__( 'Calendars & events', 'oikode-ct-suite' ),
			__( 'Calendars & events', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_DATA,
			[ $this, 'render_page' ]
		);
		add_submenu_page(
			self::SLUG,
			__( 'Locations', 'oikode-ct-suite' ),
			__( 'Locations', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_ORTE,
			[ $this, 'render_page' ]
		);
		// Modul-Seiten immer registrieren (Direktlinks/Cleanup bleiben nutzbar),
		// Menüeintrag aber nur bei aktiviertem Modul (Einstellungen → Module).
		$ok_modules = \Oikode\CtSuite\Api\Connection::instance()->settings();
		add_submenu_page(
			self::SLUG,
			__( 'Groups', 'oikode-ct-suite' ),
			__( 'Groups', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_GRUPPEN,
			[ $this, 'render_page' ]
		);
		add_submenu_page(
			self::SLUG,
			__( 'Posts', 'oikode-ct-suite' ),
			__( 'Posts', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_BEITRAEGE,
			[ $this, 'render_page' ]
		);
		if ( empty( $ok_modules['groups_enabled'] ) ) {
			remove_submenu_page( self::SLUG, self::SLUG_GRUPPEN );
		}
		if ( empty( $ok_modules['posts_enabled'] ) ) {
			remove_submenu_page( self::SLUG, self::SLUG_BEITRAEGE );
		}
		add_submenu_page(
			self::SLUG,
			__( 'Shortcodes', 'oikode-ct-suite' ),
			__( 'Shortcodes', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_SHORTCODES,
			[ $this, 'render_page' ]
		);
		// Nur relevant bei Alt-Installation (churchtools-suite*-Plugin
		// oder Rest-Optionen vorhanden) – sonst Menüpunkt ausblenden.
		if ( Migrator::legacy_detected() ) {
			add_submenu_page(
				self::SLUG,
				__( 'Migration', 'oikode-ct-suite' ),
				__( 'Migration', 'oikode-ct-suite' ),
				'manage_options',
				self::SLUG_MIGRATION,
				[ $this, 'render_page' ]
			);
		}
		add_submenu_page(
			self::SLUG,
			__( 'Settings', 'oikode-ct-suite' ),
			__( 'Settings', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_SETTINGS,
			[ $this, 'render_page' ]
		);
		add_submenu_page(
			self::SLUG,
			__( 'Addons', 'oikode-ct-suite' ),
			__( 'Addons', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_ADDONS,
			[ $this, 'render_page' ]
		);
		add_submenu_page(
			self::SLUG,
			__( 'Oikode Plugins', 'oikode-ct-suite' ),
			__( 'Oikode Plugins', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_PLUGINS,
			[ $this, 'render_page' ]
		);
		add_submenu_page(
			self::SLUG,
			__( 'Debug', 'oikode-ct-suite' ),
			__( 'Debug', 'oikode-ct-suite' ),
			'manage_options',
			self::SLUG_DEBUG,
			[ $this, 'render_page' ]
		);
	}

	private static function current_view(): string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$view = self::PAGES[ $page ] ?? 'dashboard';
		// Migrations-Assistent nur bei Alt-Installation – direkte URL-Aufrufe
		// (Bookmarks, Browser-Verlauf) ohne Alt-Daten aufs Dashboard umleiten.
		if ( 'migration' === $view && ! Migrator::legacy_detected() ) {
			return 'dashboard';
		}
		return $view;
	}

	private static function is_admin_screen(): bool {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return isset( self::PAGES[ $page ] );
	}

	public function enqueue_assets( string $hook ): void {
		if ( ! self::is_admin_screen() ) {
			return;
		}

		wp_enqueue_media();

		$css_file = OKCTS_DIR . 'assets/css/ok-ctsuite-admin.css';
		$js_file  = OKCTS_DIR . 'assets/js/ok-ctsuite-admin.js';

		wp_enqueue_style(
			'ok-ctsuite-admin',
			OKCTS_URL . 'assets/css/ok-ctsuite-admin.css',
			[],
			(string) filemtime( $css_file )
		);
		wp_enqueue_script(
			'ok-ctsuite-admin',
			OKCTS_URL . 'assets/js/ok-ctsuite-admin.js',
			[],
			(string) filemtime( $js_file ),
			true
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ok_view = self::current_view();
		require OKCTS_DIR . 'admin/views/page.php';
	}
}
