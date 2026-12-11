<?php
/**
 * EventServicesRepository: Zugriff auf {$wpdb->prefix}okct_event_services.
 *
 * Verknüpft einen (lokalen) Termin mit den importierten Diensten
 * (z. B. Predigt, Moderation) inkl. zugewiesener Person.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class EventServicesRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_event_services';
	}

	/**
	 * Upsert anhand event_id + service_name.
	 *
	 * @return int Lokale DB-ID oder 0 bei Fehler.
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$event_id     = (int) ( $data['event_id'] ?? 0 );
		$service_name = (string) ( $data['service_name'] ?? '' );
		if ( $event_id <= 0 || '' === $service_name ) {
			return 0;
		}

		$existing = $wpdb->get_row( $wpdb->prepare(
			'SELECT id FROM ' . $this->table() . ' WHERE event_id = %d AND service_name = %s',
			$event_id,
			$service_name
		) );

		$row = [
			'event_id'        => $event_id,
			'service_id'      => isset( $data['service_id'] ) ? (string) $data['service_id'] : null,
			'service_name'    => $service_name,
			'person_name'     => isset( $data['person_name'] ) ? (string) $data['person_name'] : null,
			'person_id'       => isset( $data['person_id'] ) ? (int) $data['person_id'] : null,
			'person_image_id' => isset( $data['person_image_id'] ) ? (int) $data['person_image_id'] : null,
			'updated_at'      => current_time( 'mysql' ),
		];

		if ( $existing ) {
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['created_at'] = current_time( 'mysql' );
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	/** Alle Dienste eines Termins. */
	public function for_event( int $event_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . ' WHERE event_id = %d ORDER BY service_name ASC',
			$event_id
		) );
	}

	/**
	 * Alle Dienste für mehrere Termine (1 Query).
	 *
	 * @param int[] $event_ids
	 * @return array<int,array<int,object>> event_id => rows
	 */
	public function by_event_ids( array $event_ids ): array {
		global $wpdb;
		$event_ids = array_values( array_filter( array_map( 'intval', $event_ids ) ) );
		if ( empty( $event_ids ) ) {
			return [];
		}
		$placeholders = implode( ',', array_fill( 0, count( $event_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'SELECT * FROM ' . $this->table() . " WHERE event_id IN ($placeholders) ORDER BY service_name ASC",
			...$event_ids
		) );
		$grouped = [];
		foreach ( $rows as $row ) {
			$grouped[ (int) $row->event_id ][] = $row;
		}
		return $grouped;
	}

	public function delete_for_event( int $event_id ): void {
		global $wpdb;
		$wpdb->delete( $this->table(), [ 'event_id' => $event_id ], [ '%d' ] );
	}

	public function delete_all(): void {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $this->table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/** Gesamtzahl importierter Dienst-Zuordnungen. */
	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() ); // phpcs:ignore
	}

	/** Anzahl Terme, die mindestens einen Dienst haben. */
	public function count_events_with_services(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT event_id) FROM ' . $this->table() ); // phpcs:ignore
	}

	/**
	 * Paginiert alle Zuordnungen, joined mit Termin-Titel/-Datum.
	 *
	 * @return object[]
	 */
	public function all_with_event( int $limit = 200, int $offset = 0 ): array {
		global $wpdb;
		$events_table = $wpdb->prefix . 'okct_events';
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT es.*, e.title AS event_title, e.start_datetime AS event_start
			FROM " . $this->table() . " es
			LEFT JOIN {$events_table} e ON e.id = es.event_id
			ORDER BY e.start_datetime DESC, es.service_name ASC
			LIMIT %d OFFSET %d",
			$limit,
			$offset
		) );
	}
}
