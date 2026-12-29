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

		// CPT ct_beitrag immer registrieren – sonst wären bereits importierte
		// Beiträge im Frontend nicht erreichbar. Der Sync selbst ist über
		// posts_enabled getrennt schaltbar; die Admin-UI hängt am Schalter.
		add_action( 'init', [ Sync\PostSync::class, 'register_cpt' ] );

		// Auf der Einzelansicht eines CT-Beitrags das Beitragsbild unterdrücken:
		// Die Bilder stehen bereits vollständig im Inhalt (core/image/gallery) –
		// sonst erscheint das erste Bild doppelt. Archive/Teaser unberührt.
		add_filter( 'post_thumbnail_html', static function ( string $html ): string {
			if ( is_singular( Sync\PostSync::CPT ) && in_the_loop() && is_main_query() ) {
				return '';
			}
			return $html;
		} );

		// Templates für Archiv (/aktuelles/) und Einzelansicht liefern –
		// nur als Fallback, ein Theme-eigenes Template hat immer Vorrang.
		add_filter( 'template_include', static function ( string $template ): string {
			$which = is_post_type_archive( Sync\PostSync::CPT ) ? 'archive'
				: ( is_singular( Sync\PostSync::CPT ) ? 'single' : '' );
			if ( '' === $which ) {
				return $template;
			}
			$file  = $which . '-' . Sync\PostSync::CPT . '.php';
			$theme = locate_template( $file );
			if ( '' !== $theme ) {
				return $theme;
			}
			$plugin = OKCTS_DIR . 'templates/' . $file;
			return is_readable( $plugin ) ? $plugin : $template;
		} );

		// Einmaliger Rewrite-Flush nach Aktivierung/Upgrade (Flag kommt aus
		// dem Activator; muss NACH der CPT-Registrierung laufen).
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
