<?php
/**
 * Presets: gespeicherte Attribut-Kombinationen für [okcts_events]
 * (z. B. „Gottesdienste nächste 4 Wochen"), anwendbar im Block-Editor
 * und als kopierbarer Shortcode im Admin.
 *
 * Option: ok_ctsuite_presets => [ id => [ 'name' => string, 'atts' => array ] ]
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

defined( 'ABSPATH' ) || exit;

final class Presets {

	public const OPTION = 'ok_ctsuite_presets';

	public const MAX = 20;

	/** Erlaubte Attribut-Schlüssel (identisch zum Block). */
	private const ALLOWED_ATTS = [
		'limit', 'layout', 'columns', 'grid_style', 'archive', 'date_mode',
		'calendar', 'sort', 'show_location', 'show_time', 'show_calendar',
		'show_services', 'show_image', 'time_range', 'month_separator',
		'tags', 'show_info', 'info_chars', 'color_primary', 'color_text',
		'color_bg', 'radius', 'gap', 'custom_css', 'event_info', 'event_action',
		'use_calendar_colors', 'color_mode', 'style', 'class',
	];

	/** @return array<string,array{name:string,atts:array<string,mixed>}> */
	public static function all(): array {
		$p = get_option( self::OPTION, [] );
		return is_array( $p ) ? $p : [];
	}

	/**
	 * Preset speichern oder aktualisieren.
	 *
	 * @param string               $id    Preset-ID (leer = neu)
	 * @param string               $name  Anzeigename
	 * @param array<string,string> $atts  Attribut-Map (Rohwerte)
	 * @return string|false Preset-ID oder false bei Validierungsfehler
	 */
	public static function save( string $id, string $name, array $atts ) {
		$name = trim( $name );
		if ( '' === $name ) {
			return false;
		}

		$clean = [];
		foreach ( $atts as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( ! in_array( $key, self::ALLOWED_ATTS, true ) ) {
				continue;
			}
			$value = trim( (string) $value );
			if ( '' === $value ) {
				continue;
			}
			// Zahlen sauber halten, Strings begrenzen.
			$clean[ $key ] = is_numeric( $value ) && in_array( $key, [ 'limit', 'columns', 'info_chars', 'radius', 'gap' ], true )
				? (string) (int) $value
				: sanitize_text_field( $value );
		}

		$all = self::all();
		if ( '' === $id || ! isset( $all[ $id ] ) ) {
			if ( count( $all ) >= self::MAX ) {
				return false;
			}
			$id = wp_generate_uuid4();
		}
		$all[ $id ] = [ 'name' => sanitize_text_field( $name ), 'atts' => $clean ];
		update_option( self::OPTION, $all, false );
		return $id;
	}

	public static function delete( string $id ): void {
		$all = self::all();
		unset( $all[ $id ] );
		update_option( self::OPTION, $all, false );
	}

	/**
	 * Für den Block-Editor: [ { id, name, atts } ].
	 *
	 * @return array<int,array{id:string,name:string,atts:array<string,mixed>}>
	 */
	public static function for_editor(): array {
		$out = [];
		foreach ( self::all() as $id => $p ) {
			$out[] = [ 'id' => (string) $id, 'name' => (string) $p['name'], 'atts' => (array) $p['atts'] ];
		}
		return $out;
	}

	/** Shortcode-String aus Attribut-Map erzeugen (für Kopieren im Admin). */
	public static function to_shortcode( array $atts ): string {
		$parts = [];
		foreach ( $atts as $key => $value ) {
			if ( ! in_array( $key, self::ALLOWED_ATTS, true ) ) {
				continue;
			}
			$value = (string) $value;
			if ( 'custom_css' === $key ) {
				continue; // custom_css wird nicht als Shortcode-Attribut ausgegeben
			}
			$parts[] = $key . '="' . esc_attr( $value ) . '"';
		}
		return '[okcts_events' . ( $parts ? ' ' . implode( ' ', $parts ) : '' ) . ']';
	}

	/**
	 * Roh-Attribut-String (z. B. 'limit="5" calendar="1,2"') in saubere Map parsen.
	 *
	 * @return array<string,string>
	 */
	public static function parse_atts_string( string $input ): array {
		$input = trim( $input );
		// Bereits ein vollständiger Shortcode? Direkt parsen.
		if ( str_starts_with( $input, '[' ) ) {
			$parsed = shortcode_parse_atts( $input );
			return is_array( $parsed ) ? array_map( 'strval', $parsed ) : [];
		}
		// Sonst als Attribut-String wrappen.
		$parsed = shortcode_parse_atts( '[okcts_events ' . $input . ']' );
		return is_array( $parsed ) ? array_map( 'strval', $parsed ) : [];
	}
}
