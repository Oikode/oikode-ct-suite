<?php
/**
 * Repository für okct_groups (KONZEPT §2a, Modul groups).
 *
 * Enthält nur öffentliche Stammdaten (Name, Beschreibung, Treffzeit,
 * Bild, Anmelde-Flags) – keine Mitgliederdaten (Sichtbarkeitskonzept).
 * is_selected steuert wie bei Kalendern, welche Gruppen auf der
 * Website erscheinen dürfen.
 *
 * @package Oikode\CtSuite\Sync
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class GroupsRepository {

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_groups';
	}

	/** @return array<int,object> */
	public function all(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . $this->table() . ' ORDER BY sort_order, name' ) ?: []; // phpcs:ignore
	}

	/** Zur Anzeige freigegebene Gruppen (nicht versteckte zuerst). @return array<int,object> */
	public function selected(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . $this->table() . ' WHERE is_selected = 1 ORDER BY sort_order, name' ) ?: []; // phpcs:ignore
	}

	public function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() ); // phpcs:ignore
	}

	public function get_by_group_id( int $group_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE group_id = %d', $group_id ) ); // phpcs:ignore
	}

	/**
	 * ChurchTools-Gruppenfarben (information.color) → Hex. CT liefert
	 * Palette-Namen statt Hexwerte; unbekannte/„default" → null (Fallback
	 * auf die Akzentfarbe des Ausgabekontexts).
	 */
	public static function color_hex( ?string $name ): ?string {
		$map = [
			'amber'   => '#f59e0b', 'blue' => '#3b82f6', 'cyan'    => '#06b6d4',
			'emerald' => '#10b981', 'fuchsia' => '#d946ef', 'gray' => '#6b7280',
			'green'   => '#22c55e', 'indigo' => '#6366f1', 'lime'  => '#84cc16',
			'orange'  => '#f97316', 'pink' => '#ec4899', 'purple'  => '#a855f7',
			'red'     => '#ef4444', 'rose' => '#f43f5e', 'sky'     => '#0ea5e9',
			'teal'    => '#14b8a6', 'violet' => '#8b5cf6', 'yellow' => '#eab308',
		];
		$key = strtolower( trim( (string) $name ) );
		// Direkter Hex-Wert (falls CT doch einen liefert).
		if ( preg_match( '/^#?[0-9a-f]{3,8}$/i', $key ) ) {
			return 0 === strpos( $key, '#' ) ? $key : '#' . $key;
		}
		return $map[ $key ] ?? null;
	}

	/** Gruppenfarbe als Hex (DB-Lookup); null wenn unbekannt/nicht gesetzt. */
	public function color_for_group( int $group_id ): ?string {
		$row = $this->get_by_group_id( $group_id );
		return $row && ! empty( $row->color ) ? self::color_hex( (string) $row->color ) : null;
	}

	/**
	 * Gruppe aus dem /groups-Payload anlegen oder aktualisieren.
	 * is_selected bleibt bei Updates unangetastet (lokale Hoheit).
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );
		$row = [
			'group_id'            => (int) ( $data['group_id'] ?? 0 ),
			'guid'                => (string) ( $data['guid'] ?? '' ),
			'name'                => (string) ( $data['name'] ?? '' ),
			'note'                => $data['note'] ?? null,
			'group_type_id'       => isset( $data['group_type_id'] ) ? (int) $data['group_type_id'] : null,
			'group_status_id'     => isset( $data['group_status_id'] ) ? (int) $data['group_status_id'] : null,
			'group_category_id'   => isset( $data['group_category_id'] ) ? (int) $data['group_category_id'] : null,
			'target_group_id'     => isset( $data['target_group_id'] ) ? (int) $data['target_group_id'] : null,
			'campus_id'           => isset( $data['campus_id'] ) ? (int) $data['campus_id'] : null,
			'meeting_time'        => $data['meeting_time'] ?? null,
			'weekday'             => null !== ( $data['weekday'] ?? null ) ? (string) $data['weekday'] : null,
			'age_group_ids'       => $data['age_group_ids'] ?? null,
			'max_members'         => isset( $data['max_members'] ) ? (int) $data['max_members'] : null,
			'image_url'           => $data['image_url'] ?? null,
			'homepage_url'        => $data['homepage_url'] ?? null,
			'is_hidden'           => ! empty( $data['is_hidden'] ) ? 1 : 0,
			'is_public'           => ! empty( $data['is_public'] ) ? 1 : 0,
			'is_open_for_members' => ! empty( $data['is_open_for_members'] ) ? 1 : 0,
			'sign_up_headline'    => $data['sign_up_headline'] ?? null,
			'color'               => $data['color'] ?? null,
			'raw_payload'         => $data['raw_payload'] ?? null,
			'updated_at'          => $now,
		];

		$existing = $this->get_by_group_id( $row['group_id'] );

		if ( $existing ) {
			$wpdb->update( $this->table(), $row, [ 'id' => (int) $existing->id ] );
			return (int) $existing->id;
		}

		$row['is_selected'] = ! empty( $data['is_selected'] ) ? 1 : 0;
		$row['sort_order']  = isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0;
		$row['created_at']  = $now;
		$wpdb->insert( $this->table(), $row );
		return (int) $wpdb->insert_id;
	}

	public function set_selected( int $group_id, bool $selected ): void {
		global $wpdb;
		$wpdb->update(
			$this->table(),
			[ 'is_selected' => $selected ? 1 : 0, 'updated_at' => current_time( 'mysql' ) ],
			[ 'group_id' => $group_id ]
		);
	}

	/** Gruppen entfernen, die in CT nicht mehr existieren. @param array<int,int> $keep_group_ids */
	public function delete_not_in( array $keep_group_ids ): int {
		global $wpdb;
		$keep = array_filter( array_map( 'intval', $keep_group_ids ) );
		if ( ! $keep ) {
			return 0;
		}
		return (int) $wpdb->query( 'DELETE FROM ' . $this->table() . ' WHERE group_id NOT IN (' . implode( ',', $keep ) . ')' ); // phpcs:ignore
	}

	/** Alle Gruppen entfernen (Modul-Deaktivierung mit Datenentfernung). */
	public function clear_all(): void {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$this->table()}" );
	}
}
