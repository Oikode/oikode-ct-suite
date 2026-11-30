<?php
/**
 * CalendarSync: holt /calendars aus ChurchTools und spiegelt sie in die DB.
 *
 * Portiert (verschlankt) aus churchtools-suite Calendar_Sync_Service.
 * is_selected bleibt bei Updates erhalten.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

use Oikode\CtSuite\Api\CtClient;
use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class CalendarSync {

	private CtClient $client;
	private CalendarsRepository $repo;

	public function __construct( ?CtClient $client = null, ?CalendarsRepository $repo = null ) {
		$this->client = $client ?? new CtClient();
		$this->repo   = $repo ?? new CalendarsRepository();
	}

	/**
	 * @return array{total:int,inserted:int,updated:int,errors:int}|\WP_Error
	 */
	public function sync(): array|\WP_Error {
		Logger::info( 'calendar_sync', 'Kalender-Sync gestartet' );

		$response = $this->client->api_request( '/calendars' );

		if ( is_wp_error( $response ) ) {
			Logger::error( 'calendar_sync', 'Kalender-Sync fehlgeschlagen', [ 'error' => $response->get_error_message() ] );
			return $response;
		}

		if ( ! isset( $response['data'] ) || ! is_array( $response['data'] ) ) {
			return new \WP_Error( 'invalid_response', __( 'Ungültige API-Antwort: data-Array fehlt', 'oikode-ct-suite' ) );
		}

		$stats = [ 'total' => count( $response['data'] ), 'inserted' => 0, 'updated' => 0, 'errors' => 0 ];

		foreach ( $response['data'] as $calendar_data ) {
			$result = $this->import_calendar( $calendar_data );
			if ( is_wp_error( $result ) ) {
				$stats['errors']++;
				continue;
			}
			if ( 'insert' === $result['action'] ) {
				$stats['inserted']++;
			} else {
				$stats['updated']++;
			}
		}

		SyncState::record( 'calendars', $stats );
		Logger::info( 'calendar_sync', 'Kalender-Sync abgeschlossen', $stats );

		return $stats;
	}

	/**
	 * @return array{id:int,action:string}|\WP_Error
	 */
	private function import_calendar( array $calendar_data ): array|\WP_Error {
		if ( empty( $calendar_data['id'] ) ) {
			return new \WP_Error( 'missing_id', __( 'Kalender-ID fehlt', 'oikode-ct-suite' ) );
		}

		$existing = $this->repo->get_by_calendar_id( (string) $calendar_data['id'] );
		$action   = $existing ? 'update' : 'insert';

		$data = [
			'calendar_id'     => sanitize_text_field( (string) $calendar_data['id'] ),
			'name'            => sanitize_text_field( (string) ( $calendar_data['name'] ?? '' ) ),
			'name_translated' => ! empty( $calendar_data['nameTranslated'] )
				? sanitize_text_field( (string) $calendar_data['nameTranslated'] )
				: null,
			'color'           => ! empty( $calendar_data['color'] ) ? sanitize_hex_color( (string) $calendar_data['color'] ) : null,
			'is_public'       => ! empty( $calendar_data['isPublic'] ) ? 1 : 0,
			'sort_order'      => isset( $calendar_data['sortKey'] ) ? absint( $calendar_data['sortKey'] ) : null,
			'raw_payload'     => wp_json_encode( $calendar_data ),
		];

		// Neue Kalender: Standard-Auswahl = öffentlich.
		if ( 'insert' === $action ) {
			$data['is_selected'] = $data['is_public'];
		}

		$id = $this->repo->upsert_by_calendar_id( $data );
		if ( ! $id ) {
			return new \WP_Error( 'upsert_failed', __( 'Kalender konnte nicht gespeichert werden', 'oikode-ct-suite' ) );
		}

		return [ 'id' => $id, 'action' => $action ];
	}
}
