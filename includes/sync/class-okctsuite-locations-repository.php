<?php
/**
 * LocationsRepository: Zugriff auf {$wpdb->prefix}okct_locations.
 *
 * Orte sind kuratierte Adress-Entitäten. Termine (events.location_id)
 * verweisen auf sie; die kuratierten Felder (Straße/Ort/Geo) werden beim
 * Sync in die Event-Rows propagiert, damit das Frontend ohne JOIN arbeitet.
 *
 * Matching: ct_resource_id (stabil, aus CT-Bookings) oder normalisierter
 * Name (name + aliases). parent_id erbt Adressfelder (Raum → Gebäude).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class LocationsRepository {

	/** Spalten, die insert()/update() schreibt. */
	private const COLUMNS = [
		'name', 'aliases', 'parent_id', 'ct_resource_id',
		'street', 'zip', 'city', 'country',
		'latitude', 'longitude', 'is_manual', 'geocoded_at',
	];

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okct_locations';
	}

	/** Alle Orte, alphabetisch (NULL-Name ans Ende). */
	public function all(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . $this->table() . ' ORDER BY name ASC' ); // phpcs:ignore
	}

	public function get( int $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE id = %d', $id ) ); // phpcs:ignore
	}

	public function find_by_resource( string $resource_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . $this->table() . ' WHERE ct_resource_id = %s LIMIT 1',
			$resource_id
		) ); // phpcs:ignore
	}

	/**
	 * Ort anhand eines CT-Namens finden — exakter Treffer auf name oder
	 * einen Eintrag in aliases (normalisiert verglichen).
	 */
	public function find_by_name( string $name ) {
		$needle = self::normalize( $name );
		if ( '' === $needle ) {
			return null;
		}
		foreach ( $this->all() as $loc ) {
			if ( self::normalize( (string) $loc->name ) === $needle ) {
				return $loc;
			}
			foreach ( self::aliases_of( $loc ) as $alias ) {
				if ( self::normalize( $alias ) === $needle ) {
					return $loc;
				}
			}
		}
		return null;
	}

	/** Namens-Normalisierung für Matching (klein, getrimmt, Whitespace kollabiert). */
	public static function normalize( string $name ): string {
		$n = mb_strtolower( trim( $name ) );
		return (string) preg_replace( '/\s+/u', ' ', $n );
	}

	/** Alias-Liste eines Orts (JSON-Array in DB). */
	public static function aliases_of( object $loc ): array {
		$raw = json_decode( (string) ( $loc->aliases ?? '' ), true );
		return is_array( $raw ) ? array_values( array_filter( array_map( 'strval', $raw ) ) ) : [];
	}

	public function insert( array $data ): int {
		global $wpdb;
		$row                = $this->pick( $data );
		$row['created_at']  = current_time( 'mysql' );
		$row['updated_at']  = $row['created_at'];
		$wpdb->insert( $this->table(), $row ); // phpcs:ignore
		return (int) $wpdb->insert_id;
	}

	public function update( int $id, array $data ): void {
		global $wpdb;
		$row               = $this->pick( $data );
		$row['updated_at'] = current_time( 'mysql' );
		$wpdb->update( $this->table(), $row, [ 'id' => $id ] ); // phpcs:ignore
	}

	public function delete( int $id ): void {
		global $wpdb;
		// Verknüpfung auf den gelöschten Ort zuerst lösen (Events + Kinder).
		$wpdb->update( $wpdb->prefix . 'okct_events', [ 'location_id' => null ], [ 'location_id' => $id ] ); // phpcs:ignore
		$wpdb->update( $this->table(), [ 'parent_id' => null ], [ 'parent_id' => $id ] ); // phpcs:ignore
		$wpdb->delete( $this->table(), [ 'id' => $id ] ); // phpcs:ignore
	}

	private function pick( array $data ): array {
		$row = [];
		foreach ( self::COLUMNS as $c ) {
			if ( array_key_exists( $c, $data ) ) {
				$row[ $c ] = $data[ $c ];
			}
		}
		return $row;
	}

	// ---------------------------------------------------------------------
	// Matching + Sync-Auflösung
	// ---------------------------------------------------------------------

	/**
	 * Ort für einen Termin ermitteln: Resource-ID → Namens-Match → neu
	 * anlegen. Leere Felder des Orts werden mit den CT-Werten des Termins
	 * gefüllt (außer is_manual). Gibt die Orts-Row zurück oder null.
	 */
	public function resolve_for_event(
		string $location_name,
		?string $address_name,
		?string $street,
		?string $zip,
		?string $city,
		$lat,
		$lng,
		?string $resource_id = null
	) {
		$loc = null;

		if ( $resource_id ) {
			$loc = $this->find_by_resource( $resource_id );
		}
		if ( ! $loc && '' !== $location_name ) {
			$loc = $this->find_by_name( $location_name );
		}
		if ( ! $loc && $address_name ) {
			$loc = $this->find_by_name( $address_name );
		}

		if ( ! $loc ) {
			$name = '' !== $location_name ? $location_name : (string) $address_name;
			if ( '' === trim( $name ) ) {
				return null; // kein Ortsbezug → kein Eintrag
			}
			$id = $this->insert( [
				'name'            => trim( $name ),
				'aliases'         => ( $address_name && self::normalize( $address_name ) !== self::normalize( $name ) )
					? wp_json_encode( [ $address_name ] ) : null,
				'ct_resource_id'  => $resource_id ?: null,
				'street'          => $street,
				'zip'             => $zip,
				'city'            => $city,
				'latitude'        => $lat,
				'longitude'       => $lng,
			] );
			return $id ? $this->get( $id ) : null;
		}

		// Bestehender Ort: mit CT-Werten auffüllen, solange nicht manuell kuratiert.
		if ( ! (int) $loc->is_manual ) {
			$fill = [];
			foreach ( [ 'street' => $street, 'zip' => $zip, 'city' => $city, 'latitude' => $lat, 'longitude' => $lng ] as $f => $v ) {
				if ( ( empty( $loc->$f ) || null === $loc->$f ) && null !== $v && '' !== (string) $v ) {
					$fill[ $f ] = $v;
				}
			}
			if ( $resource_id && empty( $loc->ct_resource_id ) ) {
				$fill['ct_resource_id'] = $resource_id;
			}
			// Abweichende CT-Namensvariante als Alias aufnehmen.
			if ( $address_name
				&& self::normalize( $address_name ) !== self::normalize( (string) $loc->name )
				&& ! in_array( self::normalize( $address_name ), array_map( [ self::class, 'normalize' ], self::aliases_of( $loc ) ), true ) ) {
				$aliases            = self::aliases_of( $loc );
				$aliases[]          = $address_name;
				$fill['aliases']    = wp_json_encode( array_values( array_unique( $aliases ) ) );
			}
			if ( $fill ) {
				$this->update( (int) $loc->id, $fill );
				$loc = $this->get( (int) $loc->id );
			}
		}

		return $loc;
	}

	/**
	 * Effektive Adressfelder eines Orts: eigene Werte, fehlende vom
	 * parent_id-Ors geerbt (Raum → Gebäude). Eine Ebene Erbe reicht.
	 */
	public function effective( ?object $loc ): array {
		$eff = [
			'name' => '', 'street' => null, 'zip' => null, 'city' => null,
			'country' => null, 'latitude' => null, 'longitude' => null,
		];
		if ( ! $loc ) {
			return $eff;
		}
		$parent = ! empty( $loc->parent_id ) ? $this->get( (int) $loc->parent_id ) : null;
		foreach ( array_keys( $eff ) as $f ) {
			$own        = $loc->$f ?? null;
			$eff[ $f ]  = ( null !== $own && '' !== (string) $own ) ? $own : ( $parent->$f ?? null );
		}
		return $eff;
	}

	/**
	 * Effektive Ortsfelder auf Event-Adressfelder anwenden: kuratierte
	 * Ortswerte gewinnen, Event-Werte füllen Lücken.
	 *
	 * @return array{0:?string,1:?string,2:?string,3:?string,4:mixed,5:mixed}
	 *         [address_name, street, zip, city, lat, lng]
	 */
	public function apply_to_event_fields( ?object $loc, array $event_fields ): array {
		[ $address_name, $street, $zip, $city, $lat, $lng ] = $event_fields;
		if ( ! $loc ) {
			return [ $address_name, $street, $zip, $city, $lat, $lng ];
		}
		$eff = $this->effective( $loc );
		return [
			$address_name ?: ( $eff['name'] ?: null ),
			$eff['street'] ?: $street,
			$eff['zip'] ?: $zip,
			$eff['city'] ?: $city,
			$eff['latitude'] ?: $lat,
			$eff['longitude'] ?: $lng,
		];
	}

	/** Kuratierte Adresse in alle verknüpften Event-Rows propagieren. */
	public function propagate_to_events( int $location_id ): int {
		global $wpdb;
		$loc = $this->get( $location_id );
		if ( ! $loc ) {
			return 0;
		}
		$eff = $this->effective( $loc );
		return (int) $wpdb->query( $wpdb->prepare(
			'UPDATE ' . $wpdb->prefix . 'okct_events SET
				address_street = %s, address_zip = %s, address_city = %s,
				address_latitude = %s, address_longitude = %s
			 WHERE location_id = %d',
			$eff['street'], $eff['zip'], $eff['city'],
			$eff['latitude'], $eff['longitude'],
			$location_id
		) ); // phpcs:ignore
	}

	/** Anzahl verknüpfter Termine. */
	public function events_count( int $location_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'okct_events WHERE location_id = %d',
			$location_id
		) ); // phpcs:ignore
	}

	/** Events ohne location_id neu zuordnen (z. B. nach Alias-Edits). */
	public function relink_events(): int {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT id, location_name, address_name, address_street, address_zip, address_city, address_latitude, address_longitude, raw_payload
			 FROM ' . $wpdb->prefix . 'okct_events WHERE location_id IS NULL'
		); // phpcs:ignore
		$linked = 0;
		foreach ( $rows as $ev ) {
			$loc = $this->resolve_for_event(
				(string) ( $ev->location_name ?? '' ),
				$ev->address_name ?? null,
				$ev->address_street ?? null,
				$ev->address_zip ?? null,
				$ev->address_city ?? null,
				$ev->address_latitude ?? null,
				$ev->address_longitude ?? null,
				self::resource_id_of( (string) $ev->raw_payload )
			);
			if ( ! $loc ) {
				continue;
			}
			[ $an, $st, $zp, $ci, $la, $ln ] = $this->apply_to_event_fields( $loc, [
				$ev->address_name, $ev->address_street, $ev->address_zip, $ev->address_city,
				$ev->address_latitude, $ev->address_longitude,
			] );
			$wpdb->update( $wpdb->prefix . 'okct_events', [
				'location_id'       => (int) $loc->id,
				'address_name'      => $an,
				'address_street'    => $st,
				'address_zip'       => $zp,
				'address_city'      => $ci,
				'address_latitude'  => $la,
				'address_longitude' => $ln,
			], [ 'id' => (int) $ev->id ] ); // phpcs:ignore
			$linked++;
		}
		return $linked;
	}

	/** Resource-ID aus dem rohen CT-Payload eines Events (erstes Booking). */
	public static function resource_id_of( string $raw_payload ): ?string {
		$data = json_decode( $raw_payload, true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		$booking  = $data['bookings'][0] ?? null;
		$resource = ( $booking['base'] ?? $booking ?? [] )['resource'] ?? null;
		$id       = $resource['id'] ?? null;
		return null !== $id ? (string) $id : null;
	}

	// ---------------------------------------------------------------------
	// Geocoding (OpenStreetMap Nominatim – kostenlos, kein API-Key)
	// ---------------------------------------------------------------------

	/**
	 * Ort per Nominatim geocodieren. Schreibt latitude/longitude +
	 * geocoded_at. Gibt [lat,lng] oder WP_Error zurück.
	 *
	 * @return array{0:float,1:float}|\WP_Error
	 */
	public function geocode( int $location_id ) {
		$loc = $this->get( $location_id );
		if ( ! $loc ) {
			return new \WP_Error( 'not_found', 'Ort nicht gefunden' );
		}
		$eff   = $this->effective( $loc );
		$query = implode( ', ', array_filter( [ $eff['street'], trim( (string) $eff['zip'] . ' ' . (string) $eff['city'] ), $eff['country'] ] ) );
		if ( '' === $query ) {
			$query = (string) $loc->name;
		}

		$res = wp_remote_get( add_query_arg( [
			'format' => 'json',
			'limit'  => 1,
			'q'      => $query,
		], 'https://nominatim.openstreetmap.org/search' ), [
			'timeout'    => 15,
			'user-agent' => 'oikode-ct-suite/' . ( defined( 'OKCTS_VERSION' ) ? OKCTS_VERSION : 'dev' ),
		] );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $body ) || empty( $body[0]['lat'] ) ) {
			return new \WP_Error( 'geocode_empty', sprintf( 'Kein Treffer für „%s"', $query ) );
		}
		$lat = (float) $body[0]['lat'];
		$lng = (float) $body[0]['lon'];
		$this->update( $location_id, [
			'latitude'    => $lat,
			'longitude'   => $lng,
			'geocoded_at' => current_time( 'mysql' ),
		] );
		return [ $lat, $lng ];
	}
}
