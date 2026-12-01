<?php
/**
 * Time: Zentrale Zeit-Formatierung für ChurchTools-Daten.
 *
 * Die Datenbank speichert Termine als UTC-Wandzeit (ChurchTools liefert
 * ISO-Zeiten mit „Z"). Alle Anzeigen laufen über diese Klasse, damit die
 * Zeitzonen-Umrechnung an einer Stelle passiert.
 *
 * Einstellungen (ok_ctsuite_settings):
 *   time_mode    'wp'  = in die WordPress-Zeitzone umrechnen (Standard)
 *               'raw' = unverändert anzeigen (UTC-Wandzeit)
 *   time_format  PHP-date()-Format; leer = WordPress-Zeitformat
 *   time_uhr     true = „ Uhr" anhängen (nur bei 24h-Format)
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

use Oikode\CtSuite\Api\Connection;

defined( 'ABSPATH' ) || exit;

final class Time {

	public const MODE_WP  = 'wp';
	public const MODE_RAW = 'raw';

	private function __construct() {}

	/** Aktivierter Darstellungsmodus. */
	public static function mode(): string {
		$m = (string) Connection::instance()->get( 'time_mode', self::MODE_WP );
		return self::MODE_RAW === $m ? self::MODE_RAW : self::MODE_WP;
	}

	/** PHP-Zeitformat (Override oder WordPress-Standard). */
	public static function time_format(): string {
		$f = trim( (string) Connection::instance()->get( 'time_format', '' ) );
		return '' !== $f ? $f : (string) get_option( 'time_format', 'H:i' );
	}

	/** „ Uhr"-Suffix für 24h-Zeitformate. */
	public static function show_uhr(): bool {
		return (bool) Connection::instance()->get( 'time_uhr', true );
	}

	/**
	 * UTC-MySQL-Datetime formatieren.
	 *
	 * @param string $mysql  'Y-m-d H:i:s' in UTC (DB-Wert)
	 * @param string $type   'date' | 'time' | 'datetime'
	 */
	public static function format( string $mysql, string $type = 'datetime' ): string {
		$mysql = trim( $mysql );
		if ( '' === $mysql ) {
			return '';
		}
		if ( ! in_array( $type, [ 'date', 'time', 'datetime' ], true ) ) {
			$type = 'datetime';
		}

		$fmt = match ( $type ) {
			'date'     => (string) get_option( 'date_format', 'd.m.Y' ),
			'time'     => self::time_format(),
			default    => (string) get_option( 'date_format', 'd.m.Y' ) . ' ' . self::time_format(),
		};

		$dt  = self::utc_datetime( $mysql );
		$out = '';
		if ( $dt ) {
			$out = self::MODE_WP === self::mode()
				? wp_date( $fmt, $dt->getTimestamp() )
				: $dt->format( $fmt );
		}

		if ( '' !== $out && 'date' !== $type && self::show_uhr() && self::is_24h( self::time_format() ) ) {
			$out .= ' Uhr';
		}

		return $out;
	}

	/**
	 * Tageszahl (1-31, ohne führende Null) für die UTC-MySQL-Datetime.
	 * Respektiert den Time-Modus (WP-TZ bzw. raw/UTC).
	 */
	public static function day_num( string $mysql ): string {
		$dt = self::utc_datetime( trim( $mysql ) );
		if ( ! $dt ) {
			return '';
		}
		return self::MODE_WP === self::mode()
			? (string) wp_date( 'j', $dt->getTimestamp() )
			: (string) $dt->format( 'j' );
	}

	/**
	 * 3-Buchstaben-Monatsabkürzung (deutsch) für die UTC-MySQL-Datetime.
	 * Respektiert den Time-Modus (WP-TZ bzw. raw/UTC).
	 */
	public static function month_abbr( string $mysql ): string {
		$names = [ '', 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' ];
		$dt    = self::utc_datetime( trim( $mysql ) );
		if ( ! $dt ) {
			return '';
		}
		$month = self::MODE_WP === self::mode()
			? (int) wp_date( 'n', $dt->getTimestamp() )
			: (int) $dt->format( 'n' );
		return $names[ $month ] ?? '';
	}

	/**
	 * Vollständiger Monatsname + Jahr (deutsch), z. B. „November 2026".
	 * Respektiert den Time-Modus (WP-TZ bzw. raw/UTC).
	 */
	public static function month_year( string $mysql ): string {
		$names = [ '', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
			'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
		$dt    = self::utc_datetime( trim( $mysql ) );
		if ( ! $dt ) {
			return '';
		}
		if ( self::MODE_WP === self::mode() ) {
			$month = (int) wp_date( 'n', $dt->getTimestamp() );
			$year  = (int) wp_date( 'Y', $dt->getTimestamp() );
		} else {
			$month = (int) $dt->format( 'n' );
			$year  = (int) $dt->format( 'Y' );
		}
		return $names[ $month ] . ' ' . $year;
	}

	/**
	 * Wochentagsname (lokalisiert) für die UTC-MySQL-Datetime.
	 * Respektiert den Time-Modus (WP-TZ bzw. raw/UTC).
	 */
	public static function weekday( string $mysql ): string {
		$dt = self::utc_datetime( trim( $mysql ) );
		if ( ! $dt ) {
			return '';
		}
		return self::MODE_WP === self::mode()
			? (string) date_i18n( 'l', $dt->getTimestamp() )
			: $dt->format( 'l' );
	}

	/** „Y-m-d H:i:s" UTC → DateTimeImmutable (UTC). */
	private static function utc_datetime( string $mysql ): ?\DateTimeImmutable {
		$dt = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $mysql, new \DateTimeZone( 'UTC' ) );
		return false === $dt ? null : $dt;
	}

	private static function is_24h( string $fmt ): bool {
		return false === strpos( $fmt, 'a' ) && false === strpos( $fmt, 'A' );
	}
}
