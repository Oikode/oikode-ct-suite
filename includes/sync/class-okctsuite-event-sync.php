<?php
/**
 * EventSync: holt Appointments der ausgewählten Kalender und spiegelt sie
 * in okct_events (Composite-Key appointment_id + start_datetime).
 *
 * Portiert (verschlankt) aus churchtools-suite Event_Sync_Service:
 *  - nur der Appointment-Endpunkt pro Kalender (kein /events-Phase-1,
 *    keine Bilder-Incremental, kein Deleted-Sync)
 *  - Event-Dienste (eventServices) werden in einem separaten
 *    /events-Lauf nachgezogen und den importierten Terminen zugeordnet
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Api\CtClient;
use Oikode\CtSuite\Api\Logger;
use Oikode\CtSuite\Image\ImageImporter;

defined( 'ABSPATH' ) || exit;

final class EventSync {

	private CtClient $client;
	private CalendarsRepository $calendars;
	private EventsRepository $events;
	private EventServicesRepository $event_services;
	private ServicesRepository $services;

	public function __construct( ?CtClient $client = null, ?CalendarsRepository $calendars = null, ?EventsRepository $events = null, ?EventServicesRepository $event_services = null, ?ServicesRepository $services = null ) {
		$this->client         = $client ?? new CtClient();
		$this->calendars      = $calendars ?? new CalendarsRepository();
		$this->events         = $events ?? new EventsRepository();
		$this->event_services = $event_services ?? new EventServicesRepository();
		$this->services       = $services ?? new ServicesRepository();
	}

	/**
	 * @param array{calendar_ids?:string[],from?:string,to?:string} $args
	 * @return array<string,mixed>|\WP_Error
	 */
	public function sync( array $args = [] ): array|\WP_Error {
		$settings = Connection::instance()->settings();

		$args = wp_parse_args( $args, [
			'calendar_ids' => [],
			'from'         => date( 'Y-m-d', current_time( 'timestamp' ) - absint( $settings['sync_days_past'] ?? 7 ) * DAY_IN_SECONDS ),
			'to'           => date( 'Y-m-d', current_time( 'timestamp' ) + absint( $settings['sync_days_future'] ?? 90 ) * DAY_IN_SECONDS ),
		] );

		$calendar_ids = array_filter( array_map( 'strval', (array) $args['calendar_ids'] ) );
		if ( empty( $calendar_ids ) ) {
			$calendar_ids = $this->calendars->selected_ids();
		}

		if ( empty( $calendar_ids ) ) {
			return new \WP_Error( 'no_calendars_selected', __( 'No calendars selected.', 'oikode-ct-suite' ) );
		}

		Logger::info( 'event_sync', 'Termin-Sync gestartet', [
			'from'          => $args['from'],
			'to'            => $args['to'],
			'calendar_ids'  => $calendar_ids,
		] );

		$stats = [
			'calendars_processed' => 0,
			'appointments_found'  => 0,
			'events_inserted'     => 0,
			'events_updated'      => 0,
			'events_skipped'      => 0,
			'events_removed'      => 0,
			'services_imported'   => 0,
			'errors'              => 0,
		];

		$seen       = [];
		$synced_cal = [];

		foreach ( $calendar_ids as $calendar_id ) {
			$result = $this->sync_calendar( (string) $calendar_id, (string) $args['from'], (string) $args['to'], $seen );

			if ( is_wp_error( $result ) ) {
				Logger::error( 'event_sync', sprintf( 'Kalender %s fehlgeschlagen', $calendar_id ), [ 'error' => $result->get_error_message() ] );
				$stats['errors']++;
				continue;
			}

			$synced_cal[] = (string) $calendar_id;
			$stats['calendars_processed']++;
			$stats['appointments_found'] += $result['appointments_found'];
			$stats['events_inserted']    += $result['events_inserted'];
			$stats['events_updated']     += $result['events_updated'];
			$stats['events_skipped']     += $result['events_skipped'];
		}

		// In CT gelöschte Termine entfernen – nur für erfolgreich
		// synchronisierte Kalender (Fehler → nichts anfassen).
		$stats['events_removed'] = $this->events->delete_not_in( $seen, (string) $args['from'], (string) $args['to'], $synced_cal );

		// Event-Dienste: /events-Lauf mit include=eventServices, den
		// gerade importierten Terminen (appointment_id + start) zugeordnet.
		$services_stats = $this->sync_event_services( (string) $args['from'], (string) $args['to'] );
		if ( ! is_wp_error( $services_stats ) ) {
			$stats['services_imported'] += $services_stats['services_imported'];
		}

		SyncState::record( 'events', $stats );
		Logger::info( 'event_sync', 'Termin-Sync abgeschlossen', $stats );

		return $stats;
	}

	/**
	 * @param array<int,string> $seen Sammelt die von CT gelieferten Schlüssel
	 *                                (appointment_id|start) für den Lösch-Abgleich.
	 * @return array<string,int>|\WP_Error
	 */
	private function sync_calendar( string $calendar_id, string $from, string $to, array &$seen ): array|\WP_Error {
		$rows = $this->client->get( "/calendars/{$calendar_id}/appointments", [
			'from'     => $from,
			'to'       => $to,
			'include'  => [ 'bookings', 'event', 'group', 'meetingRequests', 'tags', 'titleSuffix' ],
		] );

		if ( is_wp_error( $rows ) ) {
			return $rows;
		}

		$from_ts = strtotime( $from . ' 00:00:00' );
		$to_ts   = strtotime( $to . ' 23:59:59' );

		$stats = [ 'appointments_found' => count( $rows ), 'events_inserted' => 0, 'events_updated' => 0, 'events_skipped' => 0 ];

		foreach ( $rows as $appointment_data ) {
			if ( ! is_array( $appointment_data ) ) {
				continue;
			}

			// Existierende Zeile für Bild-Austausch (Dedup/Löschen) mitgeben.
			$apt_node  = $appointment_data['appointment'] ?? $appointment_data;
			$apt_id    = (string) ( $apt_node['base']['id'] ?? '' );
			$apt_start = (string) ( $apt_node['calculated']['startDate'] ?? $apt_node['base']['startDate'] ?? '' );
			$existing  = ( '' !== $apt_id && '' !== $apt_start )
				? $this->events->get_by_appointment( $apt_id, $this->format_datetime( $apt_start ) )
				: null;

			$row = $this->extract_appointment( $appointment_data, $calendar_id, $existing );
			if ( is_wp_error( $row ) ) {
				$stats['events_skipped']++;
				continue;
			}

			// Bereichsfilter (API kann mehr liefern).
			$start_ts = strtotime( (string) $row['start_datetime'] );
			if ( false === $start_ts || $start_ts < $from_ts || $start_ts > $to_ts ) {
				continue;
			}

			$seen[] = (string) $row['appointment_id'] . '|' . (string) $row['start_datetime'];

			$exists = $this->events->exists( (string) $row['appointment_id'], (string) $row['start_datetime'] );

			$id = $this->events->upsert( $row );
			if ( ! $id ) {
				$stats['events_skipped']++;
				continue;
			}

			if ( $exists ) {
				$stats['events_updated']++;
			} else {
				$stats['events_inserted']++;
			}
		}

		return $stats;
	}

	/**
	 * Extrahiert eine DB-Zeile aus einem Appointment-Objekt.
	 *
	 * @return array<string,mixed>|\WP_Error
	 */
	private function extract_appointment( array $appointment_data, string $calendar_id, $existing = null ): array|\WP_Error {
		$appointment = $appointment_data['appointment'] ?? $appointment_data;
		$base        = $appointment['base'] ?? [];
		$calc        = $appointment['calculated'] ?? [];

		$appointment_id = $base['id'] ?? null;
		if ( ! $appointment_id ) {
			return new \WP_Error( 'missing_id', __( 'Appointment has no ID', 'oikode-ct-suite' ) );
		}

		$title = (string) ( $base['title'] ?? $base['caption'] ?? $calc['caption'] ?? '' );
		if ( '' === $title ) {
			$title = __( 'Unnamed', 'oikode-ct-suite' );
		}
		if ( ! empty( $appointment['titleSuffix'] ) ) {
			$title .= ' ' . (string) $appointment['titleSuffix'];
		}

		// Beschreibung: subtitle/note + description/information.
		$parts = [];
		$sub   = (string) ( $base['subtitle'] ?? $base['note'] ?? '' );
		$desc  = (string) ( $base['description'] ?? $base['information'] ?? '' );
		if ( '' !== $sub ) {
			$parts[] = $sub;
		}
		if ( '' !== $desc ) {
			$parts[] = $desc;
		}
		$appointment_description = implode( "\n\n", $parts );

		// Adresse: appointment-Address, Fallback Resource-Adresse aus Bookings.
		$address       = $base['address'] ?? null;
		$address_name  = null;
		$address_street = null;
		$address_zip   = null;
		$address_city  = null;
		$lat           = null;
		$lng           = null;
		$location      = '';
		$resource_id   = null;

		if ( is_array( $address ) ) {
			$address_name   = $address['name'] ?? $address['meetingAt'] ?? null;
			$address_street = $address['street'] ?? null;
			$address_zip    = $address['zip'] ?? $address['postalcode'] ?? null;
			$address_city   = $address['city'] ?? null;
			$lat            = isset( $address['latitude'] ) ? (float) $address['latitude'] : ( isset( $address['geoLat'] ) ? (float) $address['geoLat'] : null );
			$lng            = isset( $address['longitude'] ) ? (float) $address['longitude'] : ( isset( $address['geoLng'] ) ? (float) $address['geoLng'] : null );
			$location       = (string) ( $address_name ?? '' );
		} else {
			$location = (string) ( $base['address'] ?? '' );
		}

		// Fallback: Resource-Adresse aus dem ersten Booking.
		if ( ( empty( $address_name ) || null === $lat || null === $lng ) && ! empty( $appointment_data['bookings'] ) && is_array( $appointment_data['bookings'] ) ) {
			$first    = $appointment_data['bookings'][0];
			$resource = ( $first['base'] ?? $first )['resource'] ?? [];
			$ra       = $resource['address'] ?? [];
			$resource_id = isset( $resource['id'] ) ? (string) $resource['id'] : null;
			if ( empty( $address_name ) && ! empty( $resource['name'] ) ) {
				$address_name = (string) $resource['name'];
				if ( '' === $location ) {
					$location = $address_name;
				}
			}
			if ( is_array( $ra ) ) {
				$address_street = $address_street ?: ( $ra['street'] ?? null );
				$address_zip    = $address_zip ?: ( $ra['zip'] ?? $ra['postalcode'] ?? null );
				$address_city   = $address_city ?: ( $ra['city'] ?? null );
				$lat            = $lat ?: ( isset( $ra['latitude'] ) ? (float) $ra['latitude'] : ( isset( $ra['geoLat'] ) ? (float) $ra['geoLat'] : null ) );
				$lng            = $lng ?: ( isset( $ra['longitude'] ) ? (float) $ra['longitude'] : ( isset( $ra['geoLng'] ) ? (float) $ra['geoLng'] : null ) );
			}
		}

		// Orts-Entität auflösen (Resource-ID → Namens-Match → neu anlegen).
		// Kuratierte Ortsfelder (inkl. Parent-Erbe) vervollständigen bzw.
		// überschreiben die Event-Adressfelder.
		$location_row = ( new LocationsRepository() )->resolve_for_event(
			$location, $address_name, $address_street, $address_zip, $address_city, $lat, $lng, $resource_id
		);
		[ $address_name, $address_street, $address_zip, $address_city, $lat, $lng ] =
			( new LocationsRepository() )->apply_to_event_fields( $location_row, [
				$address_name, $address_street, $address_zip, $address_city, $lat, $lng,
			] );

		$start_raw = (string) ( $calc['startDate'] ?? $base['startDate'] ?? '' );
		$end_raw   = (string) ( $calc['endDate'] ?? $base['endDate'] ?? '' );
		$start     = $this->format_datetime( $start_raw );
		$end       = $this->format_datetime( $end_raw );
		if ( '' === $start ) {
			return new \WP_Error( 'missing_start', __( 'Appointment without a valid start date', 'oikode-ct-suite' ) );
		}

		// Tags (optional, JSON).
		$tags = null;
		if ( ! empty( $appointment_data['tags'] ) && is_array( $appointment_data['tags'] ) ) {
			$tags = wp_json_encode( $appointment_data['tags'] );
		}

		// Bild: CT-URL auflösen, in Mediathek importieren (Dedup per URL).
		// image_url speichert die lokale Attachment-URL – oder die externe
		// CT-URL als Fallback, wenn der Import fehlschlägt.
		$image_attachment_id = null;
		$image_url           = null;

		$image_candidates = [
			$appointment['base']['image'] ?? null,
			$appointment['image'] ?? null,
			$appointment_data['image'] ?? null,
			$appointment_data['event']['image'] ?? null,
		];
		$external_url  = $this->resolve_preferred_image_url( $image_candidates );
		$external_name = $this->resolve_preferred_image_name( $image_candidates );

		if ( $external_url && filter_var( $external_url, FILTER_VALIDATE_URL ) ) {
			$existing_image_id = ImageImporter::find_existing_image_by_url( $external_url );

			if ( $existing_image_id > 0 ) {
				$image_attachment_id = $existing_image_id;
				$image_url           = ImageImporter::get_image_url( $existing_image_id );
			} else {
				// Altes, diesem Termin gehörendes Bild ersetzen.
				if ( $existing && ! empty( $existing->image_attachment_id ) ) {
					$this->delete_previous_cts_image( (int) $existing->image_attachment_id, (string) $appointment_id );
				}

				$import = ImageImporter::import_image( $external_url, (string) ( $external_name ?? $title ), (string) $appointment_id );
				if ( ! is_wp_error( $import ) ) {
					$image_attachment_id = (int) $import;
					$image_url           = ImageImporter::get_image_url( (int) $import );
				} else {
					Logger::warning( 'event_sync', 'Bild-Import fehlgeschlagen', [
						'appointment_id' => $appointment_id,
						'error'          => $import->get_error_message(),
					] );
					$image_url = $external_url; // externer Fallback
				}
			}
		}

		return [
			'event_id'                  => null,
			'calendar_id'               => (string) $calendar_id,
			'appointment_id'            => (string) $appointment_id,
			'title'                     => $title,
			'event_description'         => null,
			'appointment_description'   => $appointment_description !== '' ? $appointment_description : null,
			'start_datetime'            => $start,
			'end_datetime'              => $end !== '' ? $end : null,
			'is_all_day'                => ! empty( $base['allDay'] ?? $calc['allDay'] ?? false ) ? 1 : 0,
			'location_name'             => $location !== '' ? $location : null,
			'location_id'               => $location_row ? (int) $location_row->id : null,
			'address_name'              => $address_name,
			'address_street'            => $address_street,
			'address_zip'               => $address_zip,
			'address_city'              => $address_city,
			'address_latitude'          => $lat,
			'address_longitude'         => $lng,
			'tags'                      => $tags,
			'status'                    => 'active',
			'last_modified'             => isset( $appointment_data['modified'] ) ? (string) $appointment_data['modified'] : null,
			'appointment_modified'      => isset( $appointment['modified'] ) ? (string) $appointment['modified'] : null,
			'raw_payload'               => wp_json_encode( $appointment_data ),
			'image_attachment_id'        => $image_attachment_id,
			'image_url'                  => $image_url,
		];
	}

	/**
	 * Bisheriges Bild löschen – nur wenn es wirklich zu diesem
	 * Sync-Key gehört (Meta _okcts_event_id).
	 */
	private function delete_previous_cts_image( int $attachment_id, string $sync_key = '' ): void {
		if ( $attachment_id <= 0 ) {
			return;
		}
		$imported_from = (string) get_post_meta( $attachment_id, '_okcts_imported_from', true );
		if ( '' === $imported_from ) {
			return;
		}
		$owner_key = (string) get_post_meta( $attachment_id, '_okcts_event_id', true );
		if ( '' !== $sync_key && '' !== $owner_key && $owner_key !== $sync_key ) {
			return;
		}
		ImageImporter::delete_image( $attachment_id );
	}

	/** Bevorzugte Bild-URL aus API-Kandidaten (original → fallback). */
	private function resolve_preferred_image_url( array $image_candidates ): ?string {
		// imageUrl ist die direkte Bilddatei (/images/<id>/<hash>);
		// fileUrl (?q=public/filedownload) liefert eine HTML-Seite und
		// wird deshalb bewusst nachrangig behandelt.
		$preferred = [ 'originalUrl', 'downloadUrl', 'originalImageUrl', 'imageUrl', 'fileUrl', 'url' ];
		$fallback  = [ 'thumbnailUrl', 'thumbUrl' ];

		foreach ( $preferred as $keys ) {
			foreach ( $image_candidates as $candidate ) {
				foreach ( (array) $keys as $key ) {
					if ( is_array( $candidate ) && ! empty( $candidate[ $key ] ) && filter_var( $candidate[ $key ], FILTER_VALIDATE_URL ) ) {
						return (string) $candidate[ $key ];
					}
				}
			}
		}
		foreach ( $fallback as $keys ) {
			foreach ( $image_candidates as $candidate ) {
				foreach ( (array) $keys as $key ) {
					if ( is_array( $candidate ) && ! empty( $candidate[ $key ] ) && filter_var( $candidate[ $key ], FILTER_VALIDATE_URL ) ) {
						return (string) $candidate[ $key ];
					}
				}
			}
		}
		return null;
	}

	/** Anzeigename/Dateiname aus API-Bildkandidaten. */
	private function resolve_preferred_image_name( array $image_candidates ): ?string {
		foreach ( $image_candidates as $candidate ) {
			if ( ! is_array( $candidate ) ) {
				continue;
			}
			if ( ! empty( $candidate['name'] ) && is_string( $candidate['name'] ) ) {
				return (string) $candidate['name'];
			}
			if ( ! empty( $candidate['filename'] ) && is_string( $candidate['filename'] ) ) {
				return (string) $candidate['filename'];
			}
		}
		return null;
	}

	/**
	 * /events-Lauf: eventServices holen und den importierten Terminen
	 * (Composite-Key appointment_id + start_datetime) zuordnen.
	 *
	 * @return array{services_imported:int}|\WP_Error
	 */
	private function sync_event_services( string $from, string $to ): array|\WP_Error {
		$selected_service_ids = $this->services->selected_ids();
		$services_active      = ! empty( $selected_service_ids );

		if ( ! $services_active ) {
			// Keine Dienste ausgewählt: vorhandene Zuordnungen sind hinfällig.
			// Der /events-Lauf selbst läuft trotzdem – er liefert auch die
			// CT-Event-Verknüpfung (Agenda-Sync) und die Event-Beschreibung.
			$this->event_services->delete_all();
		}

		// get_all_pages: /events paginiert (default 10/Seite) – ohne
		// Blättern bekamen bisher nur die ersten 10 Events Dienste.
		$rows = $this->client->get_all_pages( '/events', [
			'direction' => 'forward',
			'from'      => $from,
			'to'        => $to,
			'include'   => 'eventServices',
		] );

		if ( is_wp_error( $rows ) ) {
			Logger::warning( 'event_sync', 'Event-Dienste-Lauf fehlgeschlagen', [ 'error' => $rows->get_error_message() ] );
			return $rows;
		}

		$stats = [ 'services_imported' => 0 ];

		foreach ( $rows as $event ) {
			if ( ! is_array( $event ) ) {
				continue;
			}

			$appointment_id = $this->extract_event_appointment_id( $event );
			$start          = $this->format_datetime( $this->extract_event_start_date( $event ) );
			if ( '' === $appointment_id || '' === $start ) {
				continue;
			}

			$local = $this->events->get_by_appointment( $appointment_id, $start );
			if ( ! $local ) {
				continue;
			}

			// CT-Event-ID am Termin verankern (Verknüpfung für Agenda-Sync).
			if ( ! empty( $event['id'] ) ) {
				$this->events->set_event_id( (int) $local->id, (int) $event['id'] );
			}

			// Event-Beschreibung aus dem /events-Payload übernehmen
			// (öffentliche Beschreibung des CT-Events; „note" bleibt bewusst
			// außen vor – interner Vermerk, Sichtbarkeitskonzept).
			$this->events->set_event_description(
				(int) $local->id,
				isset( $event['description'] ) && is_string( $event['description'] ) ? $event['description'] : null
			);

			// Event-Bild: CT hängt Bilder als Dateien an das Event
			// (eventFiles[].imageUrl). Nur setzen, wenn der Termin noch
			// kein Bild hat – das appointment-seitige 'image'-Feld hat
			// Vorrang, Kalender-/Standard-Bilder kommen im Render danach.
			if ( empty( $local->image_attachment_id ) && empty( $local->image_url ) ) {
				$file_img = '';
				foreach ( (array) ( $event['eventFiles'] ?? [] ) as $file ) {
					$candidate = is_array( $file ) ? trim( (string) ( $file['imageUrl'] ?? '' ) ) : '';
					if ( '' !== $candidate && filter_var( $candidate, FILTER_VALIDATE_URL ) ) {
						$file_img = $candidate;
						break;
					}
				}
				if ( '' !== $file_img ) {
					$att = ImageImporter::find_existing_image_by_url( $file_img );
					if ( ! $att ) {
						$res = ImageImporter::import_image( $file_img, (string) ( $local->title ?? '' ), (string) $local->appointment_id );
						$att = is_numeric( $res ) ? (int) $res : (int) ( $res['id'] ?? 0 );
					}
					if ( $att ) {
						$this->events->set_image( (int) $local->id, $att, ImageImporter::get_image_url( $att ) );
					}
				}
			}

			if ( $services_active ) {
				$stats['services_imported'] += $this->process_event_services( (int) $local->id, $event, $selected_service_ids );
			}
		}

		Logger::info( 'event_sync', 'Event-Dienste-Lauf abgeschlossen', $stats );

		return $stats;
	}

	/**
	 * Importiert die ausgewählten eventServices eines /events-Items.
	 * Löscht zuerst die bisherigen Zuordnungen des Termins – CT ist
	 * die Quelle. Items ohne eventServices-Key bleiben unverändert.
	 *
	 * @param string[] $selected_service_ids
	 */
	private function process_event_services( int $event_id, array $event, array $selected_service_ids ): int {
		if ( ! isset( $event['eventServices'] ) || ! is_array( $event['eventServices'] ) ) {
			return 0;
		}

		$this->event_services->delete_for_event( $event_id );

		$imported = 0;
		foreach ( $event['eventServices'] as $event_service ) {
			if ( ! is_array( $event_service ) ) {
				continue;
			}

			$service_id = isset( $event_service['serviceId'] ) ? (string) $event_service['serviceId'] : '';
			if ( '' === $service_id || ! in_array( $service_id, $selected_service_ids, true ) ) {
				continue;
			}

			$service = $this->services->get_by_service_id( $service_id );
			if ( ! $service || '' === (string) $service->name ) {
				continue;
			}

			[ $person_id, $person_image_id ] = $this->extract_service_person_media( $event_service );

			$ok = $this->event_services->upsert( [
				'event_id'        => $event_id,
				'service_id'      => $service_id,
				'service_name'    => (string) $service->name,
				'person_name'     => $this->extract_service_person_name( $event_service ),
				'person_id'       => $person_id,
				'person_image_id' => $person_image_id,
			] );
			if ( $ok ) {
				$imported++;
			}
		}

		return $imported;
	}

	/**
	 * Person-ID + Foto-Attachment der zugewiesenen Person.
	 * Nur aktiv, wenn „Dienst-Personen" in den Einstellungen an ist
	 * (Datenminimierung, KONZEPT §2a — analog groups_persons_enabled).
	 *
	 * @return array{0:int|null,1:int|null} [person_id, attachment_id]
	 */
	private function extract_service_person_media( array $event_service ): array {
		if ( empty( \Oikode\CtSuite\Api\Connection::instance()->get( 'services_persons_enabled', false ) ) ) {
			return [ null, null ];
		}
		$person = $event_service['person'] ?? null;
		if ( ! is_array( $person ) ) {
			return [ null, null ];
		}
		$person_id = (int) ( $event_service['personId'] ?? $person['domainIdentifier'] ?? $person['id'] ?? 0 );
		if ( $person_id <= 0 ) {
			return [ null, null ];
		}
		$attachment_id = null;
		$image_url     = (string) ( $person['imageUrl'] ?? '' );
		if ( '' !== $image_url ) {
			$dl            = \Oikode\CtSuite\Image\ImageImporter::hires_url( $image_url, 800 );
			$attachment_id = \Oikode\CtSuite\Image\ImageImporter::find_existing_image_by_url( $dl );
			if ( ! $attachment_id ) {
				$name          = $this->extract_service_person_name( $event_service );
				$attachment_id = \Oikode\CtSuite\Image\ImageImporter::import_image( $dl, $name, 'ctperson-' . $person_id, 'ctperson-' . $person_id );
			}
		}
		return [ $person_id, $attachment_id ?: null ];
	}

	/** Anzeigename der zugewiesenen Person (person-Objekt oder Fallback). */
	private function extract_service_person_name( array $event_service ): string {
		$person = $event_service['person'] ?? null;
		if ( is_array( $person ) ) {
			$attrs = isset( $person['domainAttributes'] ) && is_array( $person['domainAttributes'] ) ? $person['domainAttributes'] : [];
			$first = (string) ( $person['firstName'] ?? $attrs['firstName'] ?? '' );
			$last  = (string) ( $person['lastName'] ?? $attrs['lastName'] ?? '' );
			$name  = trim( $first . ' ' . $last );
			if ( '' !== $name ) {
				return $name;
			}
		}
		return $this->extract_service_person_fallback_name( $event_service );
	}

	/**
	 * Fallback für externe/nicht-CT-Personen:-displayartige Felder.
	 * Portiert aus churchtools-suite extract_service_person_fallback_name.
	 */
	private function extract_service_person_fallback_name( array $event_service ): string {
		$person = isset( $event_service['person'] ) && is_array( $event_service['person'] ) ? $event_service['person'] : [];
		$attrs  = isset( $person['domainAttributes'] ) && is_array( $person['domainAttributes'] ) ? $person['domainAttributes'] : [];

		$candidates = [
			$event_service['personName'] ?? '',
			$event_service['name'] ?? '',
			$event_service['displayName'] ?? '',
			$event_service['caption'] ?? '',
			$event_service['note'] ?? '',
			$event_service['comment'] ?? '',
			$event_service['text'] ?? '',
			$event_service['description'] ?? '',
			$person['name'] ?? '',
			$person['displayName'] ?? '',
			$attrs['name'] ?? '',
			$attrs['displayName'] ?? '',
			$attrs['title'] ?? '',
		];

		foreach ( $candidates as $candidate ) {
			if ( ! is_string( $candidate ) ) {
				continue;
			}
			$candidate = trim( $candidate );
			if ( '' !== $candidate ) {
				return $candidate;
			}
		}
		return '';
	}

	/** appointmentId aus einem /events-Item (direkt oder nested). */
	private function extract_event_appointment_id( array $event ): string {
		if ( ! empty( $event['appointmentId'] ) ) {
			return (string) $event['appointmentId'];
		}
		$appointment = isset( $event['appointment'] ) && is_array( $event['appointment'] ) ? $event['appointment'] : [];
		return (string) ( $appointment['base']['id'] ?? $appointment['id'] ?? '' );
	}

	/** Startdatum aus einem /events-Item (appointment.calculated/base oder startDate). */
	private function extract_event_start_date( array $event ): string {
		$appointment = isset( $event['appointment'] ) && is_array( $event['appointment'] ) ? $event['appointment'] : [];
		if ( ! empty( $appointment ) ) {
			$calc = isset( $appointment['calculated'] ) && is_array( $appointment['calculated'] ) ? $appointment['calculated'] : [];
			$base = isset( $appointment['base'] ) && is_array( $appointment['base'] ) ? $appointment['base'] : [];
			$date = (string) ( $calc['startDate'] ?? $base['startDate'] ?? '' );
			if ( '' !== $date ) {
				return $date;
			}
		}
		return (string) ( $event['startDate'] ?? '' );
	}

	private function format_datetime( string $datetime ): string {
		if ( '' === $datetime ) {
			return '';
		}
		$ts = strtotime( $datetime );
		if ( false === $ts ) {
			Logger::warning( 'event_sync', 'Ungültiges Datetime-Format', [ 'input' => $datetime ] );
			return '';
		}
		return date( 'Y-m-d H:i:s', $ts );
	}
}
