<?php
/**
 * Migrations: versionierte Upgrade-Steps für Plugin-Releases.
 *
 * Ablage aller „bei Version X muss …"-Arbeiten, die nicht zum
 * Content-Migrations-Assistenten (Alt-Plugin → Neues) und nicht zum
 * Schema-Upgrade (Activator::DB_VERSION via dbDelta) gehören:
 * Optionen umbenennen/normalisieren, Meta-/Cache-Aufräumarbeiten,
 * Block-/Content-Nachbesserungen, Datenstruktur-Backfills.
 *
 * Regeln:
 * - Jeder Step MUSS idempotent sein (kann mehrfach laufen, z. B. weil
 *   ältere Installationen beim ersten Framework-Upgrade alle Steps
 *   einmal durchlaufen).
 * - Steps laufen genau einmal pro Version: gespeicherte Plugin-Version
 *   < Step-Version <= OKCTS_VERSION.
 * - Neue Steps unten in STEPS eintragen – Reihenfolge = Ausführung.
 *
 * @package Oikode\CtSuite\Migration
 */

namespace Oikode\CtSuite\Migration;

use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class Migrations {

	/** Gespeicherte Plugin-Version (nicht Schema – das ist okctsuite_db_version). */
	public const VERSION_OPTION = 'okcts_plugin_version';

	/** Laufprotokoll (letzte 50 Einträge). */
	public const LOG_OPTION = 'okcts_migrations_log';

	/**
	 * Versionierte Steps: 'version' => callable.
	 * Aufsteigend sortiert eintragen.
	 *
	 * @var array<string, callable>
	 */
	private const STEPS = [
		'0.13.5' => [ self::class, 'm_0_13_5' ],
		'0.14.0' => [ self::class, 'm_0_14_0' ],
	];

	/**
	 * Fällige Steps ausführen (günstig: ein Option-Read pro Request).
	 * Wird auf plugins_loaded nach Activator::maybe_upgrade() aufgerufen.
	 */
	public static function maybe_run(): void {
		$stored = (string) get_option( self::VERSION_OPTION, '0' );
		if ( version_compare( $stored, OKCTS_VERSION, '>=' ) ) {
			return;
		}

		$ran = [];
		foreach ( self::STEPS as $ver => $cb ) {
			if ( version_compare( $ver, $stored, '<=' ) || version_compare( $ver, OKCTS_VERSION, '>' ) ) {
				continue;
			}
			try {
				call_user_func( $cb );
				$ran[] = $ver;
			} catch ( \Throwable $e ) {
				Logger::error( 'migrations', 'Step fehlgeschlagen', [
					'version' => $ver,
					'error'   => $e->getMessage(),
				] );
				self::log( $stored, $ver, 'error: ' . $e->getMessage() );
			}
		}

		update_option( self::VERSION_OPTION, OKCTS_VERSION );

		if ( $ran ) {
			Logger::info( 'migrations', 'Upgrade-Steps ausgeführt', [
				'from'  => $stored,
				'to'    => OKCTS_VERSION,
				'steps' => $ran,
			] );
			self::log( $stored, OKCTS_VERSION, implode( ', ', $ran ) );
		} elseif ( '0' !== $stored && OKCTS_VERSION !== $stored ) {
			self::log( $stored, OKCTS_VERSION, 'keine Steps fällig' );
		}
	}

	/** Protokoll-Eintrag anhängen (Debug-Seite/Report lesbar). */
	private static function log( string $from, string $to, string $detail ): void {
		$entries   = (array) get_option( self::LOG_OPTION, [] );
		$entries[] = sprintf( '[%s] %s → %s: %s', current_time( 'mysql' ), $from, $to, $detail );
		update_option( self::LOG_OPTION, array_slice( $entries, -50 ) );
	}

	/* ---------------------------------------------------------------
	 * Steps
	 * ------------------------------------------------------------- */

	/**
	 * 0.13.5: Update-Caches leeren, damit der neue Multi-Plugin-Updater
	 * (Suite + Elementor-Addon) sofort frisch prüft statt 12h zu warten.
	 */
	private static function m_0_13_5(): void {
		delete_site_transient( 'okctsuite_latest_release' );
		delete_site_transient( 'okcte_latest_release' );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * 0.14.0: Orte-Entität eingeführt – bestehende Events mit den
	 * Orten verknüpfen (Backfill). Läuft über dieselbe Resolve-Logik
	 * wie der Sync; idempotent, da nur Events ohne location_id
	 * angefasst werden.
	 */
	private static function m_0_14_0(): void {
		if ( ! class_exists( \Oikode\CtSuite\Sync\LocationsRepository::class ) ) {
			return;
		}
		( new \Oikode\CtSuite\Sync\LocationsRepository() )->relink_events();
	}
}
