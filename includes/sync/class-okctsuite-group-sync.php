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
				'image_url'           => ! empty( $info['imageUrl'] ) ? (string) $info['imageUrl'] : null,
				'homepage_url'        => ! empty( $info['groupHomepageUrl'] ) ? (string) $info['groupHomepageUrl'] : null,
				'is_hidden'           => ! empty( $settings['isHidden'] ),
				'is_public'           => ! empty( $settings['isPublic'] ),
				'is_open_for_members' => ! empty( $settings['isOpenForMembers'] ),
				'sign_up_headline'    => ! empty( $settings['signUpHeadline'] ) ? (string) $settings['signUpHeadline'] : null,
				'raw_payload'         => wp_json_encode( $group ),
			] );

			$seen[] = (int) $group['id'];
			$stats['groups_synced']++;
		}

		// In CT gelöschte/entzogene Gruppen aufräumen.
		if ( $seen ) {
			$stats['groups_removed'] = $this->groups->delete_not_in( $seen );
		}

		SyncState::record( 'groups', $stats );
		Logger::info( 'group_sync', 'Gruppen-Sync abgeschlossen', $stats );

		return $stats;
	}
}
