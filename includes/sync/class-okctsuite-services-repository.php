<?php
/**
 * ServicesRepository: Zugriff auf {$wpdb->prefix}okct_services.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class ServicesRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_services';
	}

	public function all(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . $this->table() . ' ORDER BY sort_order ASC, name ASC' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public function get_by_service_id( string $service_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE service_id = %s', $service_id ) ); // phpcs:ignore
	}

	public function selected_ids(): array {
		global $wpdb;
		$ids = $wpdb->get_col( 'SELECT service_id FROM ' . $this->table() . ' WHERE is_selected = 1' ); // phpcs:ignore
		return array_map( 'strval', (array) $ids );
	}

	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() ); // phpcs:ignore
	}

	public function count_selected(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() . ' WHERE is_selected = 1' ); // phpcs:ignore
	}

	/**
	 * Upsert anhand service_id. is_selected bleibt bei Updates erhalten.
	 *
	 * @return int Lokale DB-ID oder 0 bei Fehler.
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$now  = current_time( 'mysql' );
		$row  = [
			'service_id'       => (string) ( $data['service_id'] ?? '' ),
			'service_group_id' => isset( $data['service_group_id'] ) ? (string) $data['service_group_id'] : null,
			'name'             => (string) ( $data['name'] ?? '' ),
			'name_translated'  => $data['name_translated'] ?? null,
			'sort_order'       => isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0,
			'raw_payload'      => $data['raw_payload'] ?? null,
			'updated_at'       => $now,
		];
		$existing = $this->get_by_service_id( $row['service_id'] );

		if ( $existing ) {
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['is_selected'] = ! empty( $data['is_selected'] ) ? 1 : 0;
		$row['created_at']  = $now;
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	public function set_selected( string $service_id, bool $selected ): void {
		global $wpdb;
		$wpdb->update(
			$this->table(),
			[ 'is_selected' => $selected ? 1 : 0, 'updated_at' => current_time( 'mysql' ) ],
			[ 'service_id' => $service_id ]
		);
	}

	/** Dienste entfernen, die in CT nicht mehr existieren. @param array<int,string> $keep_service_ids */
	public function delete_not_in( array $keep_service_ids ): int {
		global $wpdb;
		$keep = array_filter( array_map( 'strval', $keep_service_ids ) );
		if ( ! $keep ) {
			return 0;
		}
		$in = "'" . implode( "','", array_map( 'esc_sql', $keep ) ) . "'";
		return (int) $wpdb->query( 'DELETE FROM ' . $this->table() . ' WHERE service_id NOT IN (' . $in . ')' ); // phpcs:ignore
	}
}
