<?php
/**
 * Repository für Gruppen-Leiter/Kontaktpersonen (okct_group_persons).
 *
 * Enthält ausschließlich Personen mit Leiter-Rolle – keine einfachen
 * Mitglieder. Wird nur befüllt, wenn groups_persons_enabled aktiv ist.
 *
 * @package Oikode\CtSuite\Sync
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

class GroupPersonsRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_group_persons';
	}

	/** @return array<int,object> */
	public function for_group( int $group_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$this->table()} WHERE group_id = %d ORDER BY sort_order ASC, name ASC",
			$group_id
		) ) ?: [];
	}

	/** @return array<int,array<int,object>> group_id => Personen */
	public function by_groups( array $group_ids ): array {
		global $wpdb;
		$out = [];
		foreach ( array_filter( array_map( 'absint', $group_ids ) ) as $gid ) {
			$out[ $gid ] = $this->for_group( $gid );
		}
		return $out;
	}

	/** Ersetzt alle Leiter einer Gruppe (vollständiger Abgleich pro Sync). */
	public function replace_for_group( int $group_id, array $persons ): void {
		global $wpdb;
		$wpdb->delete( $this->table(), [ 'group_id' => $group_id ] );
		foreach ( $persons as $i => $p ) {
			$wpdb->insert( $this->table(), [
				'group_id'      => $group_id,
				'person_id'     => (int) $p['person_id'],
				'name'          => (string) $p['name'],
				'role_name'     => (string) ( $p['role_name'] ?? '' ),
				'image_url'     => $p['image_url'] ?? null,
				'attachment_id' => $p['attachment_id'] ?? null,
				'sort_order'    => $i,
				'updated_at'    => current_time( 'mysql' ),
			] );
		}
	}

	/** Alle Personen einer Gruppe entfernen (z. B. bei Deaktivierung des Syncs). */
	public function clear_group( int $group_id ): void {
		global $wpdb;
		$wpdb->delete( $this->table(), [ 'group_id' => $group_id ] );
	}

	public function clear_all(): void {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$this->table()}" );
	}

	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table()}" );
	}
}
