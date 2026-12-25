<?php
/**
 * AgendaSync: spiegelt Gottesdienst-Abläufe (Agenden) und Lieder
 * aus ChurchTools.
 *
 * Ablauf: Für alle Termine mit bekannter CT-Event-ID im Sync-Zeitraum
 * wird GET /events/{id}/agenda geholt (404 = keine Agenda, kein
 * Fehler) und die Items vollständig ersetzt. Anschließend
 * /events/{id}/agenda/songs für die Lied-Stammdaten.
 *
 * Sichtbarkeitskonzept (KONZEPT §2a): responsible/serviceGroupNotes
 * und sämtliche Personendaten werden verworfen, nicht gespeichert.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Api\CtClient;
use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class AgendaSync {

	private CtClient $client;
	private EventsRepository $events;
	private AgendasRepository $agendas;
	private SongsRepository $songs;

	public function __construct( ?CtClient $client = null, ?EventsRepository $events = null, ?AgendasRepository $agendas = null, ?SongsRepository $songs = null ) {
		$this->client  = $client ?? new CtClient();
		$this->events  = $events ?? new EventsRepository();
		$this->agendas = $agendas ?? new AgendasRepository();
		$this->songs   = $songs ?? new SongsRepository();
	}

	/**
	 * @param array{from?:string,to?:string} $args
	 * @return array<string,int>|\WP_Error
	 */
	public function sync( array $args = [] ): array|\WP_Error {
		$settings = Connection::instance()->settings();

		if ( empty( $settings['agenda_enabled'] ) ) {
			$stats = [ 'events_checked' => 0, 'agendas_synced' => 0, 'items_imported' => 0, 'songs_imported' => 0, 'without_agenda' => 0, 'errors' => 0, 'disabled' => 1 ];
			Logger::info( 'agenda_sync', 'Agenda-Sync übersprungen (in den Einstellungen deaktiviert)' );
			return $stats;
		}

		$args = wp_parse_args( $args, [
			'from' => date( 'Y-m-d', current_time( 'timestamp' ) - absint( $settings['sync_days_past'] ?? 7 ) * DAY_IN_SECONDS ),
			'to'   => date( 'Y-m-d', current_time( 'timestamp' ) + absint( $settings['sync_days_future'] ?? 90 ) * DAY_IN_SECONDS ),
		] );

		Logger::info( 'agenda_sync', 'Agenda-Sync gestartet', [ 'from' => $args['from'], 'to' => $args['to'] ] );

		$events = $this->events->with_event_id( (string) $args['from'], (string) $args['to'] );

		// Optionale Kalender-Beschränkung (Einstellungen ▸ Ablauf).
		$allowed_calendars = array_filter( array_map( 'absint', (array) ( $settings['agenda_calendars'] ?? [] ) ) );
		if ( $allowed_calendars ) {
			$events = array_values( array_filter( $events, fn( $ev ) => in_array( (int) $ev->calendar_id, $allowed_calendars, true ) ) );
		}

		$stats = [
			'events_checked'    => count( $events ),
			'agendas_synced'    => 0,
			'items_imported'    => 0,
			'songs_imported'    => 0,
			'without_agenda'    => 0,
			'errors'            => 0,
		];

		foreach ( $events as $event ) {
			$ct_event_id = (int) $event->event_id;
			if ( $ct_event_id <= 0 ) {
				continue;
			}

			$result = $this->sync_event_agenda( $ct_event_id );

			if ( is_wp_error( $result ) ) {
				$stats['errors']++;
				Logger::warning( 'agenda_sync', sprintf( 'Agenda für Event %d fehlgeschlagen', $ct_event_id ), [ 'error' => $result->get_error_message() ] );
				continue;
			}

			if ( $result['had_agenda'] ) {
				$stats['agendas_synced']++;
				$stats['items_imported'] += $result['items'];
				$stats['songs_imported'] += $result['songs'];
			} else {
				$stats['without_agenda']++;
			}
		}

		// Lieder entfernen, die keine Agenda mehr referenziert.
		$stats['songs_removed'] = $this->songs->delete_orphans();

		SyncState::record( 'agendas', $stats );
		Logger::info( 'agenda_sync', 'Agenda-Sync abgeschlossen', $stats );

		return $stats;
	}

	/**
	 * Agenda + Songs eines einzelnen CT-Events synchronisieren.
	 *
	 * @return array{had_agenda:bool,items:int,songs:int}|\WP_Error
	 */
	private function sync_event_agenda( int $ct_event_id ): array|\WP_Error {
		$agenda = $this->client->get( "/events/{$ct_event_id}/agenda" );

		if ( is_wp_error( $agenda ) ) {
			// 404/400: Event hat keine Agenda – Normalfall, kein Fehler.
			$status = (int) ( $agenda->get_error_data()['status'] ?? 0 );
			if ( in_array( $status, [ 400, 404 ], true ) ) {
				$this->agendas->delete_by_ct_event( $ct_event_id );
				return [ 'had_agenda' => false, 'items' => 0, 'songs' => 0 ];
			}
			return $agenda;
		}

		if ( empty( $agenda['id'] ) || ! isset( $agenda['items'] ) || ! is_array( $agenda['items'] ) ) {
			$this->agendas->delete_by_ct_event( $ct_event_id );
			return [ 'had_agenda' => false, 'items' => 0, 'songs' => 0 ];
		}

		$agenda_id = (int) $agenda['id'];

		$this->agendas->upsert( [
			'agenda_id'   => $agenda_id,
			'ct_event_id' => $ct_event_id,
			'name'        => (string) ( $agenda['name'] ?? '' ),
			'is_final'    => ! empty( $agenda['isFinal'] ),
			'is_locked'   => ! empty( $agenda['isLocked'] ),
			'total_items' => count( $agenda['items'] ),
		] );

		$items = [];
		foreach ( $agenda['items'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$items[] = $this->extract_item( $item );
		}
		$items_imported = $this->agendas->replace_items( $agenda_id, $items );

		// Lied-Stammdaten des Events (Autor, Copyright, CCLI).
		$songs_imported = 0;
		$songs          = $this->client->get( "/events/{$ct_event_id}/agenda/songs" );
		if ( ! is_wp_error( $songs ) && is_array( $songs ) ) {
			foreach ( $songs as $song ) {
				if ( ! is_array( $song ) || empty( $song['id'] ) ) {
					continue;
				}
				$ok = $this->songs->upsert( [
					'song_id'   => (int) $song['id'],
					'title'     => (string) ( $song['name'] ?? '' ),
					'author'    => isset( $song['author'] ) ? (string) $song['author'] : null,
					'copyright' => isset( $song['copyright'] ) ? (string) $song['copyright'] : null,
					'ccli'      => isset( $song['ccli'] ) ? (string) $song['ccli'] : null,
					'category'  => isset( $song['category']['nameTranslated'] ) ? (string) $song['category']['nameTranslated'] : ( isset( $song['category']['name'] ) ? (string) $song['category']['name'] : null ),
				] );
				if ( $ok ) {
					$songs_imported++;
				}
			}
		}

		return [ 'had_agenda' => true, 'items' => $items_imported, 'songs' => $songs_imported ];
	}

	/**
	 * Agenda-Item auf die öffentlichen Felder reduzieren.
	 * responsible/serviceGroupNotes (Personenbezug) fallen weg.
	 *
	 * @return array<string,mixed>
	 */
	private function extract_item( array $item ): array {
		$song       = isset( $item['song'] ) && is_array( $item['song'] ) ? $item['song'] : null;
		$song_title = $song ? (string) ( $song['title'] ?? '' ) : '';

		$title = (string) ( $item['title'] ?? '' );
		if ( '' === $title && '' !== $song_title ) {
			$title = $song_title;
		}

		$note = isset( $item['note'] ) ? trim( (string) $item['note'] ) : '';

		return [
			'item_id'         => (int) ( $item['id'] ?? 0 ),
			'position'        => (int) ( $item['position'] ?? 0 ),
			'type'            => in_array( $item['type'] ?? '', [ 'header', 'text', 'song' ], true ) ? (string) $item['type'] : 'text',
			'title'           => $title,
			'note'            => '' !== $note ? $note : null,
			'duration'        => (int) ( $item['duration'] ?? 0 ),
			'start_datetime'  => $this->format_datetime( (string) ( $item['start'] ?? '' ) ),
			'is_before_event' => ! empty( $item['isBeforeEvent'] ),
			'song_id'         => $song && ! empty( $song['songId'] ) ? (int) $song['songId'] : null,
			'song_title'      => '' !== $song_title ? $song_title : null,
			'arrangement_id'  => $song && ! empty( $song['arrangementId'] ) ? (int) $song['arrangementId'] : null,
		];
	}

	/** ISO-UTC („2026-12-06T09:30:00Z") nach MySQL-UTC wandeln. */
	private function format_datetime( string $iso ): ?string {
		if ( '' === $iso ) {
			return null;
		}
		$ts = strtotime( $iso );
		return false !== $ts ? gmdate( 'Y-m-d H:i:s', $ts ) : null;
	}
}
