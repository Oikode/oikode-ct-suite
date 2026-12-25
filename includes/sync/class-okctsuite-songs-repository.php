<?php
/**
 * SongsRepository: Zugriff auf {$wpdb->prefix}okct_songs.
 *
 * Stammdaten der Lieder, die in synchronisierten Agenden vorkommen
 * (Titel, Autor, Copyright, CCLI) – öffentliche Daten, kein
 * Personenbezug.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class SongsRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_songs';
	}

	/**
	 * Upsert anhand song_id (CT).
	 *
	 * @return int Lokale DB-ID oder 0 bei Fehler.
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );
		$row = [
			'song_id'    => (int) ( $data['song_id'] ?? 0 ),
			'title'      => (string) ( $data['title'] ?? '' ),
			'author'     => $data['author'] ?? null,
			'copyright'  => $data['copyright'] ?? null,
			'ccli'       => isset( $data['ccli'] ) && '' !== (string) $data['ccli'] ? (string) $data['ccli'] : null,
			'category'   => $data['category'] ?? null,
			'updated_at' => $now,
		];

		if ( ! $row['song_id'] ) {
			return 0;
		}

		$existing = $this->get_by_song_id( $row['song_id'] );
		if ( $existing ) {
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['created_at'] = $now;
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	public function get_by_song_id( int $song_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE song_id = %d', $song_id ) ); // phpcs:ignore
	}

	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() ); // phpcs:ignore
	}

	/** Lieder entfernen, die kein Agenda-Eintrag mehr referenziert. */
	public function delete_orphans(): int {
		global $wpdb;
		$items = $wpdb->prefix . 'okct_agenda_items';
		return (int) $wpdb->query( 'DELETE FROM ' . $this->table() . " WHERE song_id NOT IN (SELECT DISTINCT song_id FROM {$items} WHERE song_id IS NOT NULL)" ); // phpcs:ignore
	}
}
