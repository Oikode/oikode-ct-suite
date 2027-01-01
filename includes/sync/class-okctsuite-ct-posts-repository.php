<?php
/**
 * Repository für das CT-Beiträge-Mapping (okct_ctposts).
 *
 * Die Beitragsinhalte selbst sind native WP-Posts (CPT ct_beitrag,
 * oder post/page je nach Einstellung) – diese Tabelle hält nur die
 * Sync-Zuordnung und den Änderungs-Hash.
 *
 * @package Oikode\CtSuite\Sync
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

class CtPostsRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_ctposts';
	}

	/** @return array<int,object> */
	public function all(): array {
		global $wpdb;
		return $wpdb->get_results( "SELECT * FROM {$this->table()} ORDER BY published_date DESC" ) ?: [];
	}

	public function find_by_guid( string $guid ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table()} WHERE post_guid = %s", $guid ) );
		return $row ?: null;
	}

	/** @return array<string,int> guid => wp_post_id */
	public function guid_wp_map(): array {
		global $wpdb;
		$map = [];
		foreach ( $wpdb->get_results( "SELECT post_guid, wp_post_id FROM {$this->table()}" ) ?: [] as $row ) {
			$map[ (string) $row->post_guid ] = (int) $row->wp_post_id;
		}
		return $map;
	}

	/** @return array<string,string> guid => content_hash */
	public function hash_map(): array {
		global $wpdb;
		$map = [];
		foreach ( $wpdb->get_results( "SELECT post_guid, content_hash FROM {$this->table()}" ) ?: [] as $row ) {
			$map[ (string) $row->post_guid ] = (string) $row->content_hash;
		}
		return $map;
	}

	public function upsert( array $data ): void {
		global $wpdb;
		$existing = $this->find_by_guid( (string) $data['post_guid'] );
		if ( $existing ) {
			$wpdb->update( $this->table(), $data, [ 'post_guid' => (string) $data['post_guid'] ] );
		} else {
			$wpdb->insert( $this->table(), $data );
		}
	}

	public function delete_by_guid( string $guid ): void {
		global $wpdb;
		$wpdb->delete( $this->table(), [ 'post_guid' => $guid ] );
	}

	/** Ablauf-prüfen: gemappte Posts, deren expirationDate überschritten ist. @return array<int,object> */
	public function expired(): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$this->table()} WHERE expiration_date IS NOT NULL AND expiration_date != '0000-00-00 00:00:00' AND expiration_date < %s AND wp_post_id IS NOT NULL",
			current_time( 'mysql' )
		) ) ?: [];
	}

	public function count_total(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table()}" );
	}

	/** Alle Mapping-Zeilen löschen (Modul-Deaktivierung mit Datenentfernung). */
	public function clear_all(): void {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$this->table()}" );
	}
}
