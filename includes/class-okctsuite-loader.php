<?php
/**
 * Loader: registriert Admin- und Frontend-Komponenten.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

defined( 'ABSPATH' ) || exit;

final class Loader {

	private static ?Loader $instance = null;

	private function __construct() {}

	public static function instance(): Loader {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		// Cron muss auch außerhalb des Admins greifen (WP-Cron).
		Cron::instance()->run();

		// Shortcodes auch im Admin registrieren (Vorschau in der Übersicht).
		Frontend\Shortcodes::instance()->run();

		// Gutenberg-Blöcke (Registrierung auf init).
		Blocks::instance()->run();

		// Einmaliger Rewrite-Flush nach Aktivierung/Upgrade (Flag kommt aus
		// dem Activator).
		add_action( 'init', static function () {
			if ( get_option( 'okcts_flush_needed' ) ) {
				flush_rewrite_rules();
				delete_option( 'okcts_flush_needed' );
			}
		}, 20 );

		// Update-Check gegen GitHub-Releases (nur dev-oikode.test).
		Updater::instance()->run();

		if ( is_admin() ) {
			Admin\Menu::instance()->run();
			Admin\Connection::instance()->run();
			Admin\Debug::instance()->run();
			Admin\Kalender::instance()->run();
			Admin\Beitraege::instance()->run();
			Admin\Gruppen::instance()->run();
			Admin\Locations::instance()->run();
			Admin\Dienste::instance()->run();
			Admin\Settings::instance()->run();
			Admin\Sync::instance()->run();
			Admin\Migration::instance()->run();
			Admin\Addons::instance()->run();
		}
	}
}
