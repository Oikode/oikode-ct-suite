<?php
/**
 * CalendarsRepository: Zugriff auf {$wpdb->prefix}okct_calendars.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class CalendarsRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_calendars';
	}

	public function all(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . $this->table() . ' ORDER BY sort_order IS NULL, sort_order ASC, name ASC' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/** @return string[] Ausgewählte ChurchTools-Calendar-IDs. */
	public function selected_ids(): array {
		global $wpdb;
		$ids = $wpdb->get_col( 'SELECT calendar_id FROM ' . $this->table() . ' WHERE is_selected = 1' ); // phpcs:ignore
		return array_map( 'strval', (array) $ids );
	}

	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() ); // phpcs:ignore
	}

	public function get_by_calendar_id( string $calendar_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE calendar_id = %s', $calendar_id ) ); // phpcs:ignore
	}

	/**
	 * Upsert anhand calendar_id. is_selected bleibt bei Updates erhalten.
	 *
	 * @return int Lokale DB-ID oder 0 bei Fehler.
	 */
	public function upsert_by_calendar_id( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );
		$row = [
			'calendar_id'      => (string) ( $data['calendar_id'] ?? '' ),
			'name'             => (string) ( $data['name'] ?? '' ),
			'name_translated'  => $data['name_translated'] ?? null,
			'color'            => $data['color'] ?? null,
			'is_public'        => ! empty( $data['is_public'] ) ? 1 : 0,
			'sort_order'       => isset( $data['sort_order'] ) ? (int) $data['sort_order'] : null,
			'raw_payload'      => $data['raw_payload'] ?? null,
			'updated_at'       => $now,
		];

		$existing = $this->get_by_calendar_id( $row['calendar_id'] );

		if ( $existing ) {
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['is_selected'] = ! empty( $data['is_selected'] ) ? 1 : 0;
		$row['created_at']  = $now;
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	public function set_selected( string $calendar_id, bool $selected ): void {
		global $wpdb;
		$wpdb->update(
			$this->table(),
			[ 'is_selected' => $selected ? 1 : 0, 'updated_at' => current_time( 'mysql' ) ],
			[ 'calendar_id' => $calendar_id ]
		);
	}

	/** Kalender-Fallback-Bild setzen (0 = entfernen). */
	public function set_image( string $calendar_id, int $image_id ): void {
		global $wpdb;
		$wpdb->update(
			$this->table(),
			[ 'calendar_image_id' => $image_id > 0 ? $image_id : null, 'updated_at' => current_time( 'mysql' ) ],
			[ 'calendar_id' => $calendar_id ]
		);
	}

	/** Kalender entfernen, die in CT nicht mehr existieren. @param array<int,string> $keep_calendar_ids */
	public function delete_not_in( array $keep_calendar_ids ): int {
		global $wpdb;
		$keep = array_filter( array_map( 'strval', $keep_calendar_ids ) );
		if ( ! $keep ) {
			return 0;
		}
		$in = "'" . implode( "','", array_map( 'esc_sql', $keep ) ) . "'";
		return (int) $wpdb->query( 'DELETE FROM ' . $this->table() . ' WHERE calendar_id NOT IN (' . $in . ')' ); // phpcs:ignore
	}
}
