<?php
/**
 * AgendasRepository: Zugriff auf {$wpdb->prefix}okct_agendas und
 * {$wpdb->prefix}okct_agenda_items (Gottesdienst-Abläufe).
 *
 * Sichtbarkeitskonzept: Es werden bewusst keine Personendaten
 * gespeichert (kein responsible, keine serviceGroupNotes).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class AgendasRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_agendas';
	}

	public function items_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_agenda_items';
	}

	/**
	 * Upsert anhand agenda_id (CT).
	 *
	 * @return int Lokale DB-ID oder 0 bei Fehler.
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );
		$row = [
			'agenda_id'   => (int) ( $data['agenda_id'] ?? 0 ),
			'ct_event_id' => isset( $data['ct_event_id'] ) ? (int) $data['ct_event_id'] : null,
			'name'        => (string) ( $data['name'] ?? '' ),
			'is_final'    => ! empty( $data['is_final'] ) ? 1 : 0,
			'is_locked'   => ! empty( $data['is_locked'] ) ? 1 : 0,
			'total_items' => (int) ( $data['total_items'] ?? 0 ),
			'updated_at'  => $now,
		];

		if ( ! $row['agenda_id'] ) {
			return 0;
		}

		$existing = $this->get_by_agenda_id( $row['agenda_id'] );
		if ( $existing ) {
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['created_at'] = $now;
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	public function get_by_agenda_id( int $agenda_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE agenda_id = %d', $agenda_id ) ); // phpcs:ignore
	}

	/** Agenda zur ChurchTools-Event-ID. */
	public function get_for_ct_event( int $ct_event_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE ct_event_id = %d ORDER BY updated_at DESC LIMIT 1', $ct_event_id ) ); // phpcs:ignore
	}

	/** Agenda + Items zur lokalen Termin-ID (okct_events.id). */
	public function get_for_local_event( int $local_event_id ): ?array {
		global $wpdb;
		$events_table = $wpdb->prefix . 'okct_events';
		$ct_event_id  = $wpdb->get_var( $wpdb->prepare( 'SELECT event_id FROM ' . $events_table . ' WHERE id = %d', $local_event_id ) ); // phpcs:ignore
		if ( ! $ct_event_id ) {
			return null;
		}
		$agenda = $this->get_for_ct_event( (int) $ct_event_id );
		if ( ! $agenda ) {
			return null;
		}
		return [
			'agenda' => $agenda,
			'items'  => $this->items( (int) $agenda->agenda_id ),
		];
	}

	/** Items einer Agenda, positionsgeordnet. */
	public function items( int $agenda_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . $this->items_table() . ' WHERE agenda_id = %d ORDER BY position ASC, id ASC', $agenda_id ) ); // phpcs:ignore
	}

	/**
	 * Agenda-Items für viele lokale Termin-IDs in zwei Queries.
	 *
	 * @param array<int,int> $local_event_ids okct_events.id
	 * @return array<int,array<int,object>> local_event_id => items[]
	 */
	public function items_for_local_events( array $local_event_ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', $local_event_ids ) ) );
		if ( ! $ids ) {
			return [];
		}
		$in = implode( ',', $ids );
		$map = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'SELECT e.id AS local_id, a.agenda_id FROM ' . $wpdb->prefix . 'okct_events e
			 INNER JOIN ' . $this->table() . ' a ON a.ct_event_id = e.event_id
			 WHERE e.id IN (' . $in . ')'
		);
		if ( ! $map ) {
			return [];
		}
		$agenda_ids = array_values( array_unique( array_map( fn( $m ) => (int) $m->agenda_id, $map ) ) );
		$rows       = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'SELECT * FROM ' . $this->items_table() . ' WHERE agenda_id IN (' . implode( ',', $agenda_ids ) . ') ORDER BY agenda_id, position, id'
		);
		$by_agenda = [];
		foreach ( (array) $rows as $it ) {
			$by_agenda[ (int) $it->agenda_id ][] = $it;
		}
		$out = [];
		foreach ( $map as $m ) {
			$out[ (int) $m->local_id ] = $by_agenda[ (int) $m->agenda_id ] ?? [];
		}
		return $out;
	}

	/**
	 * Items einer Agenda komplett ersetzen – ChurchTools ist die Quelle.
	 *
	 * @param array<int,array> $items
	 */
	public function replace_items( int $agenda_id, array $items ): int {
		global $wpdb;

		$wpdb->delete( $this->items_table(), [ 'agenda_id' => $agenda_id ] );

		$now      = current_time( 'mysql' );
		$inserted = 0;
		foreach ( $items as $item ) {
			$ok = $wpdb->insert( $this->items_table(), [
				'agenda_id'       => $agenda_id,
				'item_id'         => (int) ( $item['item_id'] ?? 0 ),
				'position'        => (int) ( $item['position'] ?? 0 ),
				'type'            => (string) ( $item['type'] ?? 'text' ),
				'title'           => (string) ( $item['title'] ?? '' ),
				'note'            => $item['note'] ?? null,
				'duration'        => (int) ( $item['duration'] ?? 0 ),
				'start_datetime'  => $item['start_datetime'] ?? null,
				'is_before_event' => ! empty( $item['is_before_event'] ) ? 1 : 0,
				'song_id'         => isset( $item['song_id'] ) ? (int) $item['song_id'] : null,
				'song_title'      => $item['song_title'] ?? null,
				'arrangement_id'  => isset( $item['arrangement_id'] ) ? (int) $item['arrangement_id'] : null,
				'created_at'      => $now,
				'updated_at'      => $now,
			] );
			if ( false !== $ok ) {
				$inserted++;
			}
		}
		return $inserted;
	}

	/** Agenda samt Items löschen (z. B. wenn in CT entfernt). */
	public function delete_by_ct_event( int $ct_event_id ): void {
		$agenda = $this->get_for_ct_event( $ct_event_id );
		if ( ! $agenda ) {
			return;
		}
		global $wpdb;
		$wpdb->delete( $this->items_table(), [ 'agenda_id' => (int) $agenda->agenda_id ] );
		$wpdb->delete( $this->table(), [ 'id' => (int) $agenda->id ] );
	}

	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() ); // phpcs:ignore
	}

	/**
	 * Nächster kommender Termin (okct_events-Row), zu dem eine Agenda
	 * existiert. Vergleich in UTC (DB-Zeiten sind UTC).
	 *
	 * @param string[] $calendar_ids Leer = alle Kalender.
	 */
	public function next_event_with_agenda( array $calendar_ids = [] ) {
		global $wpdb;
		$events_table = $wpdb->prefix . 'okct_events';
		// Tagesbasis: Der heutige Gottesdienst soll auch während/nach
		// dem Beginn noch gefunden werden – „heute" in Site-Zeitzone,
		// Vergleichswert in UTC (DB-Zeiten sind UTC).
		$now          = ( new \DateTimeImmutable( 'today', wp_timezone() ) )
			->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );

		$sql = 'SELECT e.* FROM ' . $events_table . ' e INNER JOIN ' . $this->table() . ' a ON a.ct_event_id = e.event_id WHERE e.start_datetime >= %s';
		$args = [ $now ];

		$calendar_ids = array_filter( array_map( 'strval', $calendar_ids ) );
		if ( ! empty( $calendar_ids ) ) {
			$in      = implode( ',', array_fill( 0, count( $calendar_ids ), '%s' ) );
			$sql    .= ' AND e.calendar_id IN (' . $in . ')';
			$args    = array_merge( $args, $calendar_ids );
		}

		$sql .= ' ORDER BY e.start_datetime ASC LIMIT 1';

		return $wpdb->get_row( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore
	}

	/**
	 * Lokale Termin-IDs (okct_events.id), zu denen eine Agenda existiert.
	 *
	 * @return int[]
	 */
	public function local_event_ids_with_agenda(): array {
		global $wpdb;
		$events_table = $wpdb->prefix . 'okct_events';
		$ids          = $wpdb->get_col(
			'SELECT DISTINCT e.id FROM ' . $events_table . ' e INNER JOIN ' . $this->table() . ' a ON a.ct_event_id = e.event_id' // phpcs:ignore
		);
		return array_map( 'intval', (array) $ids );
	}
}
