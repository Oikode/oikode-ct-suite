<?php
/**
 * EventsRepository: Zugriff auf {$wpdb->prefix}okct_events.
 *
 * Eindeutigkeit: Composite-Key appointment_id + start_datetime.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class EventsRepository {

	/** Spalten, die upsert() schreibt. */
	private const COLUMNS = [
		'event_id', 'calendar_id', 'appointment_id', 'title',
		'event_description', 'appointment_description',
		'start_datetime', 'end_datetime', 'is_all_day',
		'location_name', 'location_id', 'address_name', 'address_street', 'address_zip', 'address_city',
		'address_latitude', 'address_longitude', 'tags',
		'image_attachment_id', 'image_url', 'status',
		'last_modified', 'appointment_modified', 'raw_payload',
	];

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_events';
	}

	/**
	 * Upsert anhand appointment_id + start_datetime.
	 *
	 * @return int Lokale DB-ID oder 0 bei Fehler.
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$row = [];
		foreach ( self::COLUMNS as $col ) {
			if ( array_key_exists( $col, $data ) ) {
				$row[ $col ] = $data[ $col ];
			}
		}

		$existing = $this->get_by_appointment( (string) ( $row['appointment_id'] ?? '' ), (string) ( $row['start_datetime'] ?? '' ) );

		if ( $existing ) {
			$row['updated_at'] = current_time( 'mysql' );
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['created_at'] = current_time( 'mysql' );
		$row['updated_at'] = current_time( 'mysql' );
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	public function exists( string $appointment_id, string $start_datetime ): bool {
		return null !== $this->get_by_appointment( $appointment_id, $start_datetime );
	}

	public function get_by_appointment( string $appointment_id, string $start_datetime ) {
		global $wpdb;
		if ( '' === $appointment_id || '' === $start_datetime ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . ' WHERE appointment_id = %s AND start_datetime = %s LIMIT 1',
			$appointment_id,
			$start_datetime
		) );
	}

	/**
	 * ChurchTools-Event-ID an einem Termin setzen (Verknüpfung für
	 * Agenda/Events-API). Nur schreiben, wenn abweichend.
	 */
	public function set_event_id( int $id, int $ct_event_id ): void {
		global $wpdb;
		if ( $id <= 0 || $ct_event_id <= 0 ) {
			return;
		}
		$wpdb->query( $wpdb->prepare(
			'UPDATE ' . $this->table() . ' SET event_id = %d WHERE id = %d AND ( event_id IS NULL OR event_id != %d )', // phpcs:ignore
			$ct_event_id,
			$id,
			$ct_event_id
		) );
	}

	/**
	 * Event-Beschreibung aus dem /events-Payload am Termin setzen.
	 * CT ist die Quelle – leer in CT bedeutet leer bei uns. Nur schreiben,
	 * wenn abweichend (vermeidet UPDATE-Rauschen im Sync-Lauf).
	 */
	public function set_event_description( int $id, ?string $description ): void {
		global $wpdb;
		if ( $id <= 0 ) {
			return;
		}
		$description = null !== $description && '' !== trim( $description ) ? $description : null;
		// <=> ist der null-sichere MySQL-Vergleich: NOT(a <=> b) trifft genau
		// dann zu, wenn sich die Werte unterscheiden (inkl. null-Wechsel).
		$wpdb->query( $wpdb->prepare(
			'UPDATE ' . $this->table() . ' SET event_description = %s WHERE id = %d AND NOT ( event_description <=> %s )', // phpcs:ignore
			$description,
			$id,
			$description
		) );
	}

	/**
	 * Event-Bild setzen (Attachment-ID + URL; null = entfernen).
	 * Quelle ist der /events-Lauf (eventFiles[].imageUrl).
	 */
	public function set_image( int $id, ?int $attachment_id, ?string $image_url ): void {
		global $wpdb;
		if ( $id <= 0 ) {
			return;
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$this->table(),
			[
				'image_attachment_id' => $attachment_id,
				'image_url'           => $image_url,
			],
			[ 'id' => $id ],
			[ '%d', '%s' ],
			[ '%d' ]
		);
	}

	/**
	 * Termine mit gesetzter ChurchTools-Event-ID im Zeitfenster
	 * (Kandidaten für Agenda-Sync).
	 *
	 * @return array<int,object>
	 */
	public function with_event_id( string $from, string $to ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . ' WHERE event_id IS NOT NULL AND event_id > 0 AND start_datetime >= %s AND start_datetime <= %s ORDER BY start_datetime ASC', // phpcs:ignore
			$from . ' 00:00:00',
			$to . ' 23:59:59'
		) );
	}

	/** Einzelnen Termin per lokaler DB-ID laden. */
	/**
	 * Termine entfernen, die CT im Sync-Fenster nicht mehr liefert.
	 * Es werden nur Zeilen erfolgreich synchronisierter Kalender bereinigt.
	 *
	 * @param array<int,string> $seen_keys    Schlüssel „appointment_id|start_datetime".
	 * @param array<int,string> $calendar_ids Erfolgreich synchronisierte Kalender.
	 */
	public function delete_not_in( array $seen_keys, string $from, string $to, array $calendar_ids ): int {
		global $wpdb;
		$cals = array_filter( array_map( 'strval', $calendar_ids ) );
		if ( ! $cals ) {
			return 0;
		}
		$cal_in = "'" . implode( "','", array_map( 'esc_sql', $cals ) ) . "'";
		$where  = 'calendar_id IN (' . $cal_in . ')'
			. $wpdb->prepare( ' AND start_datetime >= %s AND start_datetime <= %s', $from . ' 00:00:00', $to . ' 23:59:59' );

		if ( $seen_keys ) {
			$keys_in = "'" . implode( "','", array_map( 'esc_sql', $seen_keys ) ) . "'";
			$where  .= " AND CONCAT(appointment_id,'|',start_datetime) NOT IN (" . $keys_in . ')';
		}

		return (int) $wpdb->query( 'DELETE FROM ' . $this->table() . ' WHERE ' . $where ); // phpcs:ignore
	}

	public function get_by_id( int $id ) {
		global $wpdb;
		if ( $id <= 0 ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . ' WHERE id = %d LIMIT 1',
			$id
		) );
	}

	/** Kommende Termine im Zeitfenster, nach Start sortiert. */
	public function upcoming( string $from, string $to, int $limit = 200 ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . "
			WHERE start_datetime >= %s AND start_datetime <= %s AND status = 'active'
			ORDER BY start_datetime ASC LIMIT %d",
			$from,
			$to,
			$limit
		) );
	}

	/**
	 * Gefilterte Termine: Kalender-IDs, Text-Filter, Sortierung.
	 *
	 * @param array $args {
	 *     Optional. calendar_ids: string[] (leer = alle),
	 *     title: string, location: string (LIKE-Suche),
	 *     sort: Spalte_Richtung (z. B. start_desc, title_asc),
	 *     limit: int
	 * }
	 */
	public function upcoming_filtered( string $from, string $to, array $args = [] ): array {
		global $wpdb;

		$calendar_ids = array_values( array_map( 'strval', (array) ( $args['calendar_ids'] ?? [] ) ) );
		$title        = trim( (string) ( $args['title'] ?? '' ) );
		$location     = trim( (string) ( $args['location'] ?? '' ) );
		$sort         = (string) ( $args['sort'] ?? 'start_asc' );
		$limit        = (int) ( $args['limit'] ?? 500 );

		// overlap=true: auch Termine, die vor dem Fenster starten und
		// hineinreichen (mehrtägige Termine), nicht nur Start-im-Fenster.
		$overlap = ! empty( $args['overlap'] );
		$where   = $overlap
			? "start_datetime <= %s AND COALESCE(end_datetime, start_datetime) >= %s AND status = 'active'"
			: "start_datetime >= %s AND start_datetime <= %s AND status = 'active'";
		$params  = $overlap ? [ $to, $from ] : [ $from, $to ];

		if ( ! empty( $calendar_ids ) ) {
			$placeholders = implode( ',', array_fill( 0, count( $calendar_ids ), '%s' ) );
			$where       .= " AND calendar_id IN ({$placeholders})";
			$params       = array_merge( $params, $calendar_ids );
		}

		if ( '' !== $title ) {
			$where   .= ' AND title LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $title ) . '%';
		}

		if ( '' !== $location ) {
			$where   .= ' AND location_name LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $location ) . '%';
		}

		$order_map = [
			'start_asc'     => 'start_datetime ASC',
			'start_desc'    => 'start_datetime DESC',
			'end_asc'       => 'end_datetime ASC',
			'end_desc'      => 'end_datetime DESC',
			'title_asc'     => 'title ASC, start_datetime ASC',
			'title_desc'    => 'title DESC, start_datetime ASC',
			'calendar_asc'  => 'calendar_id ASC, start_datetime ASC',
			'calendar_desc' => 'calendar_id DESC, start_datetime ASC',
			'location_asc'  => 'location_name ASC, start_datetime ASC',
			'location_desc' => 'location_name DESC, start_datetime ASC',
		];
		$order      = $order_map[ $sort ] ?? $order_map['start_asc'];

		$params[] = $limit;

		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . "
			WHERE {$where}
			ORDER BY {$order} LIMIT %d",
			$params // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		) );
	}

	public function count_upcoming( string $from, string $to ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . $this->table() . "
			WHERE start_datetime >= %s AND start_datetime <= %s AND status = 'active'",
			$from,
			$to
		) );
	}

	/**
	 * Tags aus der JSON-Spalte normalisieren: CT liefert teils Strings,
	 * teils Objekte {id, name}. Gibt einheitlich getrimmte Strings zurück.
	 *
	 * @return string[]
	 */
	public static function normalize_tags( ?string $json ): array {
		$decoded = json_decode( (string) $json, true );
		if ( ! is_array( $decoded ) ) {
			return [];
		}
		$out = [];
		foreach ( $decoded as $tag ) {
			if ( is_array( $tag ) ) {
				$tag = (string) ( $tag['name'] ?? '' );
			}
			$tag = trim( (string) $tag );
			if ( '' !== $tag ) {
				$out[] = $tag;
			}
		}
		return $out;
	}

	/**
	 * Alle verschiedenen Tags kommender Termine (für Filter-/Block-Auswahl).
	 *
	 * @return string[] sortiert, eindeutige Tag-Namen
	 */
	public function distinct_tags(): array {
		global $wpdb;
		$rows = $wpdb->get_col( // phpcs:ignore
			'SELECT DISTINCT tags FROM ' . $this->table() . "
			WHERE tags IS NOT NULL AND tags <> '' AND status = 'active'"
		);
		$tags = [];
		foreach ( $rows as $raw ) {
			foreach ( self::normalize_tags( (string) $raw ) as $tag ) {
				$tags[ mb_strtolower( $tag ) ] = $tag;
			}
		}
		$tags = array_values( $tags );
		sort( $tags, SORT_NATURAL | SORT_FLAG_CASE );
		return $tags;
	}
}
