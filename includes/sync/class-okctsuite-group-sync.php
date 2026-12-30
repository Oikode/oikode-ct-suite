<?php
/**
 * GroupSync: synchronisiert Gruppen-Stammdaten aus ChurchTools
 * (GET /groups, paginiert). KONZEPT §2a, Modul groups.
 *
 * Sichtbarkeitskonzept: nur öffentliche Stammdaten (Name, Beschreibung,
 * Treffzeit, Bild, Anmelde-Flags). Mitglieder, Rollen-Zuordnungen und
 * interne Felder werden bewusst nicht übernommen. Welche Gruppen auf
 * der Website erscheinen, entscheidet die lokale Auswahl (is_selected),
 * nicht der Sync.
 *
 * @package Oikode\CtSuite\Sync
 */

namespace Oikode\CtSuite\Sync;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Api\CtClient;
use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class GroupSync {

	private CtClient $client;
	private GroupsRepository $groups;

	public function __construct( ?CtClient $client = null, ?GroupsRepository $groups = null ) {
		$this->client = $client ?? new CtClient();
		$this->groups = $groups ?? new GroupsRepository();
	}

	/**
	 * @return array{groups_synced:int,groups_removed:int,errors:int}|\WP_Error
	 */
	public function sync( array $args = [] ): array|\WP_Error {
		$settings = Connection::instance()->settings();

		if ( empty( $settings['groups_enabled'] ) ) {
			Logger::info( 'group_sync', 'Gruppen-Sync übersprungen (in den Einstellungen deaktiviert)' );
			return [ 'groups_synced' => 0, 'groups_removed' => 0, 'errors' => 0, 'disabled' => 1 ];
		}

		Logger::info( 'group_sync', 'Gruppen-Sync gestartet' );

		$rows = $this->client->get_all_pages( '/groups', [ 'limit' => 100 ] );

		if ( is_wp_error( $rows ) ) {
			Logger::warning( 'group_sync', 'Gruppen-Sync fehlgeschlagen', [ 'error' => $rows->get_error_message() ] );
			return $rows;
		}

		$stats = [ 'groups_synced' => 0, 'groups_removed' => 0, 'errors' => 0 ];
		$seen  = [];

		foreach ( $rows as $group ) {
			if ( ! is_array( $group ) || empty( $group['id'] ) ) {
				continue;
			}

			$info     = (array) ( $group['information'] ?? [] );
			$settings = (array) ( $group['settings'] ?? [] );

			$this->groups->upsert( [
				'group_id'            => (int) $group['id'],
				'guid'                => (string) ( $group['guid'] ?? '' ),
				'name'                => (string) ( $group['name'] ?? '' ),
				'note'                => isset( $info['note'] ) && '' !== trim( (string) $info['note'] ) ? (string) $info['note'] : null,
				'group_type_id'       => $info['groupTypeId'] ?? null,
				'group_status_id'     => $info['groupStatusId'] ?? null,
				'group_category_id'   => $info['groupCategoryId'] ?? null,
				'target_group_id'     => $info['targetGroupId'] ?? null,
				'campus_id'           => $info['campusId'] ?? null,
				'meeting_time'        => ! empty( $info['meetingTime'] ) ? (string) $info['meetingTime'] : null,
				'weekday'             => $info['weekday'] ?? null,
				'age_group_ids'       => ! empty( $info['ageGroupIds'] ) && is_array( $info['ageGroupIds'] ) ? implode( ',', array_map( 'intval', $info['ageGroupIds'] ) ) : null,
				'max_members'         => $info['maxMembers'] ?? $settings['maxMembers'] ?? null,
				'image_url'           => ! empty( $info['imageUrl'] ) ? \Oikode\CtSuite\Image\ImageImporter::hires_url( (string) $info['imageUrl'], 800 ) : null,
				'homepage_url'        => ! empty( $info['groupHomepageUrl'] ) ? (string) $info['groupHomepageUrl'] : null,
				'is_hidden'           => ! empty( $settings['isHidden'] ),
				'is_public'           => ! empty( $settings['isPublic'] ),
				'is_open_for_members' => ! empty( $settings['isOpenForMembers'] ),
				'sign_up_headline'    => ! empty( $settings['signUpHeadline'] ) ? (string) $settings['signUpHeadline'] : null,
				'color'               => ! empty( $info['color'] ) ? sanitize_key( (string) $info['color'] ) : null,
				'raw_payload'         => wp_json_encode( $group ),
			] );

			$seen[] = (int) $group['id'];
			$stats['groups_synced']++;
		}

		// In CT gelöschte/entzogene Gruppen aufräumen.
		if ( $seen ) {
			$stats['groups_removed'] = $this->groups->delete_not_in( $seen );
		}

		// Leiter/Kontaktpersonen: nur bei eigenem Schalter und nur für
		// zur Website-Anzeige ausgewählte Gruppen (Datenminimierung).
		// Deaktiviert = vorhandene Personendaten werden entfernt.
		// Hinweis: $settings wird oben in der Gruppen-Schleife rebound –
		// den Schalter daher frisch aus der Connection lesen.
		$persons_enabled     = ! empty( Connection::instance()->settings()['groups_persons_enabled'] );
		$persons_stats       = $this->sync_leaders( $rows, $persons_enabled );
		$stats['persons_synced'] = $persons_stats['persons_synced'];
		$stats['errors']        += $persons_stats['errors'];

		SyncState::record( 'groups', $stats );
		Logger::info( 'group_sync', 'Gruppen-Sync abgeschlossen', $stats );

		return $stats;
	}

	/**
	 * Leiter der zur Anzeige ausgewählten Gruppen synchronisieren.
	 * Nur Rollen mit type=leader bzw. isLeader, nur aktive Mitglieder.
	 * Rollen-Auflösung über das roles-Array der Gruppen-Payload
	 * (member.groupTypeRoleId matcht role.id ODER role.groupTypeRoleId).
	 *
	 * @param array<int,array> $groups_payload  Rohdaten des /groups-Laufs (für Rollen).
	 * @return array{persons_synced:int,errors:int}
	 */
	private function sync_leaders( array $groups_payload, bool $enabled ): array {
		$repo  = new GroupPersonsRepository();
		$stats = [ 'persons_synced' => 0, 'errors' => 0 ];

		if ( ! $enabled ) {
			if ( $repo->count() > 0 ) {
				$repo->clear_all();
				Logger::info( 'group_sync', 'Personen-Sync deaktiviert – gespeicherte Leiterdaten entfernt' );
			}
			return $stats;
		}

		// Rollen je Gruppe: id/groupTypeRoleId => [is_leader, name].
		$roles_by_group = [];
		foreach ( $groups_payload as $g ) {
			$gid = (int) ( $g['id'] ?? 0 );
			foreach ( (array) ( $g['roles'] ?? [] ) as $role ) {
				$is_leader = ! empty( $role['isLeader'] ) || 'leader' === (string) ( $role['type'] ?? '' );
				foreach ( array_filter( [ $role['id'] ?? null, $role['groupTypeRoleId'] ?? null ] ) as $key ) {
					$roles_by_group[ $gid ][ (int) $key ] = [
						'is_leader' => $is_leader,
						'name'      => (string) ( $role['nameTranslated'] ?? $role['name'] ?? '' ),
					];
				}
			}
		}

		// Nur für Website-ausgewählte Gruppen Personen abfragen.
		$selected = [];
		foreach ( $this->groups->all() as $group ) {
			if ( ! empty( $group->is_selected ) ) {
				$selected[] = (int) $group->group_id;
			}
		}

		foreach ( $selected as $gid ) {
			$members = $this->client->get_all_pages( '/groups/' . $gid . '/members', [ 'limit' => 200 ] );
			if ( is_wp_error( $members ) ) {
				$stats['errors']++;
				Logger::warning( 'group_sync', 'Mitglieder nicht ladbar', [ 'group' => $gid, 'error' => $members->get_error_message() ] );
				continue;
			}

			$leaders = [];
			foreach ( (array) $members as $member ) {
				if ( 'active' !== (string) ( $member['groupMemberStatus'] ?? '' ) ) {
					continue;
				}
				$role = $roles_by_group[ $gid ][ (int) ( $member['groupTypeRoleId'] ?? 0 ) ] ?? null;
				if ( ! $role || ! $role['is_leader'] ) {
					continue;
				}
				$person    = (array) ( $member['person'] ?? [] );
				$name      = trim( (string) ( $person['title'] ?? '' ) );
				$person_id = (int) ( $member['personId'] ?? $person['domainIdentifier'] ?? 0 );
				if ( '' === $name || ! $person_id ) {
					continue;
				}
				$image_url = ! empty( $person['imageUrl'] ) ? (string) $person['imageUrl'] : null;

				// Foto lokal importieren (kein Hotlinking zu ChurchTools).
				$attachment_id = null;
				if ( $image_url ) {
					$dl = \Oikode\CtSuite\Image\ImageImporter::hires_url( $image_url, 800 );
					$attachment_id = \Oikode\CtSuite\Image\ImageImporter::find_existing_image_by_url( $dl );
					if ( ! $attachment_id ) {
						$imported      = \Oikode\CtSuite\Image\ImageImporter::import_image( $dl, $name, 'ctperson-' . $person_id, 'ctperson-' . $person_id );
						$attachment_id = is_numeric( $imported ) ? (int) $imported : (int) ( $imported['id'] ?? 0 );
						if ( ! $attachment_id ) {
							$attachment_id = null;
						}
					}
				}

				$leaders[] = [
					'person_id'     => $person_id,
					'name'          => $name,
					'role_name'     => $role['name'],
					'image_url'     => $image_url,
					'attachment_id' => $attachment_id,
				];
			}

			$repo->replace_for_group( $gid, $leaders );
			$stats['persons_synced'] += count( $leaders );
		}

		// Gruppen, die nicht mehr ausgewählt sind: Personendaten entfernen.
		global $wpdb;
		$table = $repo->table();
		$known = $wpdb->get_col( "SELECT DISTINCT group_id FROM {$table}" ) ?: [];
		foreach ( $known as $gid ) {
			if ( ! in_array( (int) $gid, $selected, true ) ) {
				$repo->clear_group( (int) $gid );
			}
		}

		return $stats;
	}
}
