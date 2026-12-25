<?php
/**
 * ServiceSync: holt Service-Gruppen (/servicegroups) und Dienste (/services)
 * aus ChurchTools und spiegelt sie in die DB.
 *
 * Portiert (verschlankt) aus churchtools-suite Service_Sync_Service.
 * Diensten werden nur importiert, wenn sie zu einem ausgewählten
 * Service-Gruppe gehören (ist keine Gruppe ausgewählt, werden alle
 * importiert).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

use Oikode\CtSuite\Api\CtClient;
use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class ServiceSync {

	private CtClient $client;
	private ServiceGroupsRepository $groups;
	private ServicesRepository $services;

	public function __construct( ?CtClient $client = null, ?ServiceGroupsRepository $groups = null, ?ServicesRepository $services = null ) {
		$this->client   = $client ?? new CtClient();
		$this->groups   = $groups ?? new ServiceGroupsRepository();
		$this->services = $services ?? new ServicesRepository();
	}

	/**
	 * @return array{total:int,inserted:int,updated:int,errors:int}|\WP_Error
	 */
	public function sync_groups(): array|\WP_Error {
		Logger::info( 'service_sync', 'Service-Gruppen-Sync gestartet' );

		$rows = $this->client->get( '/servicegroups' );

		if ( is_wp_error( $rows ) ) {
			Logger::error( 'service_sync', 'Service-Gruppen-Sync fehlgeschlagen', [ 'error' => $rows->get_error_message() ] );
			return $rows;
		}

		$stats = [ 'total' => count( $rows ), 'inserted' => 0, 'updated' => 0, 'removed' => 0, 'errors' => 0 ];
		$seen  = [];

		foreach ( $rows as $group ) {
			if ( empty( $group['id'] ) || empty( $group['name'] ) ) {
				$stats['errors']++;
				continue;
			}
			$seen[] = (string) $group['id'];
			$result = $this->import_group( $group );
			if ( is_wp_error( $result ) ) {
				$stats['errors']++;
			} elseif ( 'insert' === $result['action'] ) {
				$stats['inserted']++;
			} else {
				$stats['updated']++;
			}
		}

		// In CT gelöschte Dienst-Gruppen lokal entfernen.
		$stats['removed'] = $this->groups->delete_not_in( $seen );

		SyncState::record( 'service_groups', $stats );
		Logger::info( 'service_sync', 'Service-Gruppen-Sync abgeschlossen', $stats );

		return $stats;
	}

	/**
	 * @return array{total:int,inserted:int,updated:int,skipped:int,errors:int}|\WP_Error
	 */
	public function sync_services(): array|\WP_Error {
		$selected_groups = $this->groups->selected_ids();

		Logger::info( 'service_sync', 'Dienste-Sync gestartet', [ 'selected_groups' => count( $selected_groups ) ] );

		$rows = $this->client->get( '/services' );

		if ( is_wp_error( $rows ) ) {
			Logger::error( 'service_sync', 'Dienste-Sync fehlgeschlagen', [ 'error' => $rows->get_error_message() ] );
			return $rows;
		}

		$stats = [ 'total' => count( $rows ), 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'removed' => 0, 'errors' => 0 ];
		$seen  = [];

		foreach ( $rows as $service ) {
			if ( ! empty( $service['id'] ) ) {
				$seen[] = (string) $service['id'];
			}
			if ( ! empty( $selected_groups ) ) {
				$group_id = isset( $service['serviceGroupId'] ) ? (string) $service['serviceGroupId'] : '';
				if ( '' === $group_id || ! in_array( $group_id, $selected_groups, true ) ) {
					$stats['skipped']++;
					continue;
				}
			}

			if ( empty( $service['id'] ) || empty( $service['name'] ) ) {
				$stats['errors']++;
				continue;
			}

			$result = $this->import_service( $service );
			if ( is_wp_error( $result ) ) {
				$stats['errors']++;
			} elseif ( 'insert' === $result['action'] ) {
				$stats['inserted']++;
			} else {
				$stats['updated']++;
			}
		}

		// In CT gelöschte Dienste lokal entfernen.
		$stats['removed'] = $this->services->delete_not_in( $seen );

		SyncState::record( 'services', $stats );
		Logger::info( 'service_sync', 'Dienste-Sync abgeschlossen', $stats );

		return $stats;
	}

	/** @return array{id:int,action:string}|\WP_Error */
	private function import_group( array $group ): array|\WP_Error {
		$id = (string) $group['id'];
		$existing = $this->groups->get_by_service_group_id( $id );

		$ok = $this->groups->upsert( [
			'service_group_id' => $id,
			'name'             => sanitize_text_field( (string) $group['name'] ),
			'sort_order'       => isset( $group['sortKey'] ) ? absint( $group['sortKey'] ) : 0,
			'view_all'         => ! empty( $group['viewAll'] ) ? 1 : 0,
			'raw_payload'      => wp_json_encode( $group ),
		] );

		return $ok ? [ 'id' => $ok, 'action' => $existing ? 'update' : 'insert' ] : new \WP_Error( 'upsert_failed', __( 'Service group could not be saved', 'oikode-ct-suite' ) );
	}

	/** @return array{id:int,action:string}|\WP_Error */
	private function import_service( array $service ): array|\WP_Error {
		$id = (string) $service['id'];
		$existing = $this->services->get_by_service_id( $id );

		$ok = $this->services->upsert( [
			'service_id'       => $id,
			'service_group_id' => isset( $service['serviceGroupId'] ) ? (string) $service['serviceGroupId'] : null,
			'name'             => sanitize_text_field( (string) $service['name'] ),
			'name_translated'  => ! empty( $service['nameTranslated'] ) ? sanitize_text_field( (string) $service['nameTranslated'] ) : null,
			'sort_order'       => isset( $service['sortKey'] ) ? absint( $service['sortKey'] ) : 0,
			'raw_payload'      => wp_json_encode( $service ),
		] );

		return $ok ? [ 'id' => $ok, 'action' => $existing ? 'update' : 'insert' ] : new \WP_Error( 'upsert_failed', __( 'Service could not be saved', 'oikode-ct-suite' ) );
	}
}
