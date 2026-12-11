<?php
/**
 * CtClient: Generischer ChurchTools API-Client (Token- und Passwort-Auth).
 *
 * Zentrale, einzige HTTP-Schnittstelle der Suite – alle Module und
 * Sync-Services gehen ausschließlich hierdurch (vgl. KONZEPT §2a).
 *
 * Ebenen:
 *   raw()           volle decodierte Antwort inkl. meta (Basis)
 *   get/post/put/patch/delete()  nur den data-Teil, WP_Error bei Fehlern
 *   get_all_pages() Auto-Paginierung (meta.pagination ODER count-only)
 *
 * Eingebaut: proaktives Rate-Limit (Mindestabstand), 429-Retry mit
 * Retry-After (max. 3 Versuche), GET-Netzwerk-Retry, Bearer-Fallback,
 * 401-Re-Login im Passwort-Modus.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Api;

defined( 'ABSPATH' ) || exit;

final class CtClient {

	private Connection $conn;

	/** @var float|null microtime() des letzten Requests (prozesslokal). */
	private static ?float $last_request_at = null;

	public function __construct() {
		$this->conn = Connection::instance();
	}

	// ---------------------------------------------------------------------
	// Auth
	// ---------------------------------------------------------------------

	/**
	 * Authentifizieren: Token = Validierung, Passwort = Session-Login.
	 */
	public function login(): array {
		if ( 'token' === $this->conn->auth_method() ) {
			if ( ! $this->conn->is_configured() ) {
				return [ 'success' => false, 'message' => __( 'ChurchTools-URL und API-Token sind erforderlich.', 'oikode-ct-suite' ) ];
			}
			// Kein ct_last_login hier: Im Token-Modus findet keine Anmeldung statt,
			// der Zeitstempel wird erst nach erfolgreichem whoami gesetzt.
			return [ 'success' => true, 'message' => __( 'API-Token wird verwendet – keine Anmeldung nötig.', 'oikode-ct-suite' ) ];
		}

		if ( '' === $this->conn->url() || '' === $this->conn->username() || '' === $this->conn->password() ) {
			return [ 'success' => false, 'message' => __( 'ChurchTools-URL, Benutzername und Passwort sind erforderlich.', 'oikode-ct-suite' ) ];
		}

		$login_url = trailingslashit( $this->conn->url() ) . 'api/login';

		$response = wp_remote_post( $login_url, [
			'headers' => [ 'Content-Type' => 'application/json' ],
			'body'    => wp_json_encode( [
				'username' => $this->conn->username(),
				'password' => $this->conn->password(),
			] ),
			'timeout'  => 60,
		] );

		if ( is_wp_error( $response ) ) {
			Logger::warning( 'auth', sprintf( 'Login-Verbindungsfehler an %s: %s', $login_url, $response->get_error_message() ) );
			return [ 'success' => false, 'message' => __( 'Verbindungsfehler: ', 'oikode-ct-suite' ) . $response->get_error_message() ];
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			$msg = $data['data']['message'] ?? $data['message'] ?? '';
			Logger::warning( 'auth', sprintf( 'Login fehlgeschlagen (HTTP %d) an %s: %s', $code, $login_url, $msg ), [
				'status'   => $code,
				'url'      => $login_url,
				'response' => wp_remote_retrieve_body( $response ),
			] );
			return [ 'success' => false, 'message' => sprintf( __( 'Login fehlgeschlagen (HTTP %d). %s', 'oikode-ct-suite' ), $code, $msg ) ];
		}
		if ( 'success' !== ( $data['data']['status'] ?? '' ) ) {
			Logger::warning( 'auth', sprintf( 'Login abgelehnt an %s: %s', $login_url, ( $data['data']['message'] ?? 'unbekannt' ) ), [
				'response' => wp_remote_retrieve_body( $response ),
			] );
			return [ 'success' => false, 'message' => __( 'Login fehlgeschlagen: ', 'oikode-ct-suite' ) . ( $data['data']['message'] ?? __( 'Unbekannter Fehler', 'oikode-ct-suite' ) ) ];
		}

		$cookies = [];
		foreach ( wp_remote_retrieve_cookies( $response ) as $c ) {
			$cookies[] = [
				'name'    => $c->name,
				'value'   => $c->value,
				'expires' => $c->expires,
				'path'    => $c->path,
				'domain'  => $c->domain,
			];
		}
		if ( empty( $cookies ) ) {
			return [ 'success' => false, 'message' => __( 'Keine Session-Cookies erhalten.', 'oikode-ct-suite' ) ];
		}

		$update = [
			'ct_cookies'    => $cookies,
			'ct_last_login' => current_time( 'mysql' ),
		];
		if ( ! empty( $data['data']['personId'] ) ) {
			$update['ct_person_id'] = (int) $data['data']['personId'];
		}
		$this->conn->update( $update );
		Logger::info( 'auth', sprintf( 'Passwort-Login erfolgreich an %s.', $login_url ), [ 'person_id' => $update['ct_person_id'] ?? null ] );

		return [ 'success' => true, 'message' => __( 'Erfolgreich mit ChurchTools verbunden.', 'oikode-ct-suite' ) ];
	}

	public function is_authenticated(): bool {
		return 'token' === $this->conn->auth_method()
			? '' !== $this->conn->token()
			: ! empty( $this->conn->cookies() );
	}

	/**
	 * Keepalive: Session am Leben halten (Passwort-Modus) bzw. Token validieren.
	 *
	 * Passwort-Modus: proaktiver Re-Login, wenn Cookies fehlen, abgelaufen
	 * sind oder in weniger als 90 Minuten ablaufen (Puffer für den
	 * stündlichen Cron-Takt). Danach whoami-Ping — CT verlängert die
	 * Session bei Aktivität. Token-Modus: nur whoami-Ping zur Validierung.
	 *
	 * @return array{success:bool,message:string}
	 */
	public function keepalive(): array {
		if ( ! $this->conn->is_configured() ) {
			return [ 'success' => false, 'message' => __( 'Verbindung nicht konfiguriert.', 'oikode-ct-suite' ) ];
		}

		if ( 'password' === $this->conn->auth_method() ) {
			$max_expires = 0;
			foreach ( $this->conn->cookies() as $c ) {
				if ( ! empty( $c['expires'] ) && is_numeric( $c['expires'] ) ) {
					$max_expires = max( $max_expires, (int) $c['expires'] );
				}
			}
			$expiring_soon = 0 === $max_expires || $max_expires < time() + 90 * MINUTE_IN_SECONDS;
			if ( $expiring_soon || ! $this->is_authenticated() ) {
				$login = $this->login();
				if ( ! $login['success'] ) {
					return [ 'success' => false, 'message' => $login['message'] ];
				}
			}
		}

		$result = $this->raw( 'whoami', 'GET' );
		if ( is_wp_error( $result ) ) {
			return [ 'success' => false, 'message' => $result->get_error_message() ];
		}

		$user = $result['data'] ?? [];
		if ( empty( $user['id'] ) || (int) ( $user['id'] ?? 0 ) < 1 ) {
			return [ 'success' => false, 'message' => __( 'whoami ohne Benutzeridentität — Zugangsdaten prüfen.', 'oikode-ct-suite' ) ];
		}

		$this->conn->update( [ 'ct_last_keepalive' => current_time( 'mysql' ) ] );
		return [ 'success' => true, 'message' => __( 'Verbindung aktiv.', 'oikode-ct-suite' ) ];
	}

	/**
	 * Verbindungstest: Login + whoami, speichert user_info.
	 */
	public function test_connection(): array {
		$login = $this->login();
		if ( ! $login['success'] ) {
			return $login;
		}

		$result = $this->raw( 'whoami', 'GET' );
		if ( is_wp_error( $result ) ) {
			return [ 'success' => false, 'message' => $result->get_error_message() ];
		}

		$user = $result['data'] ?? [];
		$has_identity = is_array( $user ) && (
			! empty( $user['personId'] ) || ! empty( $user['id'] ) ||
			! empty( $user['email'] ) || ! empty( $user['firstName'] )
		);
		if ( ! $has_identity ) {
			return [
				'success' => false,
				'message' => __( 'Token akzeptiert, aber keine Benutzeridentität erkannt.', 'oikode-ct-suite' ),
			];
		}

		$this->conn->update( [
			'ct_user_info'  => $user,
			'ct_last_login' => current_time( 'mysql' ),
		] );

		$name = trim( ( $user['firstName'] ?? '' ) . ' ' . ( $user['lastName'] ?? '' ) );
		return [
			'success' => true,
			'message' => sprintf(
				/* translators: %s: Benutzername/E-Mail aus ChurchTools */
				__( 'Verbindung erfolgreich! Angemeldet als %s', 'oikode-ct-suite' ),
				$name !== '' ? $name : ( $user['email'] ?? '?' )
			),
			'user_info' => $user,
		];
	}

	// ---------------------------------------------------------------------
	// High-Level-API (data-Teil oder WP_Error)
	// ---------------------------------------------------------------------

	/**
	 * GET: liefert direkt den data-Teil der Antwort.
	 *
	 * @return array|\WP_Error Liste oder Objekt je nach Endpunkt.
	 */
	public function get( string $endpoint, array $params = [] ): array|\WP_Error {
		return $this->data_request( $endpoint, 'GET', $params );
	}

	/** POST mit JSON-Body, liefert data-Teil. */
	public function post( string $endpoint, array $data = [] ): array|\WP_Error {
		return $this->data_request( $endpoint, 'POST', $data );
	}

	/** PUT mit JSON-Body, liefert data-Teil. */
	public function put( string $endpoint, array $data = [] ): array|\WP_Error {
		return $this->data_request( $endpoint, 'PUT', $data );
	}

	/** PATCH mit JSON-Body, liefert data-Teil. */
	public function patch( string $endpoint, array $data = [] ): array|\WP_Error {
		return $this->data_request( $endpoint, 'PATCH', $data );
	}

	/** DELETE, liefert data-Teil (meist leer). */
	public function delete( string $endpoint ): array|\WP_Error {
		return $this->data_request( $endpoint, 'DELETE', [] );
	}

	/**
	 * Alle Seiten eines paginierenden GET-Endpunkts zusammenführen.
	 *
	 * ChurchTools paginiert zweierlei:
	 *  - meta.pagination.lastPage vorhanden → Seiten 1..lastPage
	 *  - nur meta.count → blättern, bis eine Seite < limit liefert
	 *
	 * @param array $params Query-Parameter (page/limit werden verwaltet)
	 * @param int   $limit  Einträge pro Seite
	 * @return array|\WP_Error Zusammengeführte data-Zeilen
	 */
	public function get_all_pages( string $endpoint, array $params = [], int $limit = 100 ): array|\WP_Error {
		$params['limit'] = $limit;
		$params['page']  = 1;

		$all        = [];
		$guard      = 0;
		$first_page_sig = null;

		do {
			$response = $this->raw( $endpoint, 'GET', $params );
			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$data = $response['data'] ?? [];
			if ( ! is_array( $data ) ) {
				return new \WP_Error( 'invalid_response', __( 'Paginierung: data ist kein Array.', 'oikode-ct-suite' ), [ 'endpoint' => $endpoint ] );
			}

			// Endpunkte ohne Paginierung liefern auf jeder Seite dasselbe:
			// Signatur der ersten Zeile vergleichen und abbrechen.
			$sig = isset( $data[0] ) ? wp_json_encode( $data[0] ) : '';
			if ( null !== $first_page_sig && $sig === $first_page_sig && [] !== $data ) {
				break;
			}
			if ( null === $first_page_sig ) {
				$first_page_sig = $sig;
			}

			$all = array_merge( $all, $data );

			$pagination = $response['meta']['pagination'] ?? null;
			if ( is_array( $pagination ) ) {
				$current   = (int) ( $pagination['current'] ?? 1 );
				$last_page = (int) ( $pagination['lastPage'] ?? 1 );
				if ( $current >= $last_page ) {
					break;
				}
			} elseif ( count( $data ) < $limit ) {
				break;
			}

			$params['page']++;
			if ( ++$guard >= 100 ) {
				Logger::warning( 'api', sprintf( 'Paginierung abgebrochen nach 100 Seiten (%s).', $endpoint ) );
				break;
			}
		} while ( true );

		return $all;
	}

	/**
	 * Gemeinsamer Wrapper: raw() aufrufen, data-Teil zurückgeben.
	 */
	private function data_request( string $endpoint, string $method, array $data ): array|\WP_Error {
		$response = $this->raw( $endpoint, $method, $data );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$result = $response['data'] ?? [];
		return is_array( $result ) ? $result : [];
	}

	// ---------------------------------------------------------------------
	// Low-Level
	// ---------------------------------------------------------------------

	/**
	 * BC-Alias für raw() – bestehende Sync-Services nutzen diesen Namen.
	 *
	 * @deprecated 0.4.0 raw() verwenden
	 */
	public function api_request( string $endpoint, string $method = 'GET', array $data = [] ) {
		return $this->raw( $endpoint, $method, $data );
	}

	/**
	 * Generische API-Anfrage, volle decodierte Antwort inkl. meta.
	 *
	 * @param string $endpoint z. B. 'calendars' oder 'events'
	 * @param string $method   GET|POST|PUT|PATCH|DELETE
	 * @param array  $data     Query-Parameter (GET) bzw. JSON-Body
	 * @return array|\WP_Error Decodiertes Response-Array oder Fehler
	 */
	public function raw( string $endpoint, string $method = 'GET', array $data = [] ) {
		$method      = strtoupper( $method );
		$using_token = 'token' === $this->conn->auth_method();

		if ( $using_token && ! $this->conn->is_configured() ) {
			return new \WP_Error( 'missing_token', __( 'API-Token oder ChurchTools-URL fehlen.', 'oikode-ct-suite' ) );
		}
		if ( ! $this->is_authenticated() ) {
			$login = $this->login();
			if ( ! $login['success'] ) {
				return new \WP_Error( 'no_auth', $login['message'] );
			}
		}

		$url = trailingslashit( $this->conn->url() ) . 'api/' . ltrim( $endpoint, '/' );
		Logger::debug( 'api', sprintf( '%s %s', $method, $url ) );

		if ( 'GET' === $method && ! empty( $data ) ) {
			$parts = [];
			foreach ( $data as $key => $value ) {
				if ( is_array( $value ) ) {
					foreach ( $value as $item ) {
						$parts[] = urlencode( $key ) . '[]=' . urlencode( (string) $item );
					}
				} elseif ( is_bool( $value ) ) {
					$parts[] = urlencode( $key ) . '=' . ( $value ? 'true' : 'false' );
				} else {
					$parts[] = urlencode( $key ) . '=' . urlencode( (string) $value );
				}
			}
			$url .= '?' . implode( '&', $parts );
		}

		$args = [
			'method'  => $method,
			'headers' => [
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			],
			'timeout'  => 60,
		];

		if ( $using_token ) {
			$token = trim( $this->conn->token() );
			$args['headers']['Authorization']       = 'Login ' . $token;
			$args['headers']['X-ChurchTools-Token'] = $token;
		} else {
			$args['cookies'] = $this->prepare_cookies();
		}

		if ( in_array( $method, [ 'POST', 'PUT', 'PATCH' ], true ) && ! empty( $data ) ) {
			$args['body'] = wp_json_encode( $data );
		}

		// Retry-Schleife: 429 (Rate-Limit) und GET-Netzwerkfehler, max. 3 Versuche.
		$response    = null;
		$max_retries = 3;
		for ( $attempt = 1; $attempt <= $max_retries; $attempt++ ) {
			self::throttle();
			$response = wp_remote_request( $url, $args );

			// Bearer-Fallback für CT-Installationen, die Bearer erwarten.
			if ( 1 === $attempt && ! is_wp_error( $response ) && $using_token && 401 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$args['headers']['Authorization'] = 'Bearer ' . trim( $this->conn->token() );
				self::throttle();
				$bearer_response = wp_remote_request( $url, $args );
				// Nur übernehmen, wenn der Bearer-Versuch das Ergebnis verbessert —
				// sonst zerstört die OAuth-Fehlerantwort ({"error":"access_denied"})
				// die eigentlich informative CT-Meldung („No valid token").
				if ( ! is_wp_error( $bearer_response )
					&& 401 !== (int) wp_remote_retrieve_response_code( $bearer_response ) ) {
					$response = $bearer_response;
				}
			}

			// Rate-Limit (HTTP 429): Retry-After respektieren und wiederholen.
			if ( ! is_wp_error( $response ) && 429 === (int) wp_remote_retrieve_response_code( $response ) ) {
				if ( $attempt < $max_retries ) {
					$wait = self::retry_after_seconds( $response );
					Logger::warning( 'api', sprintf( 'Rate-Limit erreicht (HTTP 429), warte %ds und wiederhole (Versuch %d/%d).', $wait, $attempt, $max_retries ), [ 'url' => $url ] );
					sleep( $wait );
					continue;
				}
				Logger::error( 'api', 'Rate-Limit: alle Versuche erschöpft (HTTP 429).', [ 'url' => $url ] );
			}

			// Netzwerkfehler bei GET: einmal kurz warten und wiederholen.
			if ( is_wp_error( $response ) && 'GET' === $method && $attempt < $max_retries ) {
				Logger::warning( 'api', sprintf( 'Netzwerkfehler bei GET, wiederhole in 2s (Versuch %d/%d): %s', $attempt, $max_retries, $response->get_error_message() ), [ 'url' => $url ] );
				sleep( 2 );
				continue;
			}

			break;
		}

		if ( is_wp_error( $response ) ) {
			Logger::error( 'api', 'Request fehlgeschlagen: ' . $response->get_error_message(), [ 'url' => $url ] );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		// HTML statt JSON => Session/Server-Problem.
		if ( '' === $body || preg_match( '/^\s*</', $body ) ) {
			Logger::error( 'api', sprintf( 'Ungültige Antwort (HTTP %d, kein JSON).', $code ), [ 'url' => $url ] );
			return new \WP_Error(
				'invalid_response',
				sprintf( __( 'ChurchTools API lieferte eine ungültige Antwort (HTTP %d).', 'oikode-ct-suite' ), $code ),
				[ 'status' => $code, 'url' => $url ]
			);
		}

		$decoded = json_decode( $body, true );
		if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
			Logger::error( 'api', 'Antwort ist kein gültiges JSON.', [ 'url' => $url ] );
			return new \WP_Error( 'json_decode_failed', __( 'API-Antwort ist kein gültiges JSON.', 'oikode-ct-suite' ), [ 'status' => $code, 'url' => $url ] );
		}

		// 401 im Passwort-Modus: einmal neu einloggen und wiederholen.
		if ( 401 === $code && ! $using_token ) {
			$login = $this->login();
			if ( $login['success'] ) {
				$args['cookies'] = $this->prepare_cookies();
				self::throttle();
				$response = wp_remote_request( $url, $args );
				if ( ! is_wp_error( $response ) ) {
					$code    = (int) wp_remote_retrieve_response_code( $response );
					$body    = wp_remote_retrieve_body( $response );
					$decoded = json_decode( $body, true );
				}
			}
		}

		if ( $code < 200 || $code >= 300 ) {
			$msg = $decoded['message'] ?? $decoded['data']['message'] ?? $decoded['translatedMessage'] ?? $decoded['error_description'] ?? '';
			$msg = is_string( $msg ) ? $msg : '';
			Logger::error( 'api', sprintf( 'API-Fehler HTTP %d: %s', $code, $msg ), [ 'url' => $url, 'endpoint' => $endpoint ] );
			return new \WP_Error(
				'api_error',
				sprintf( __( 'API-Fehler (HTTP %d). %s', 'oikode-ct-suite' ), $code, $msg ),
				[ 'status' => $code, 'url' => $url, 'endpoint' => $endpoint ]
			);
		}

		return $decoded;
	}

	// ---------------------------------------------------------------------
	// Intern
	// ---------------------------------------------------------------------

	/**
	 * Proaktives Rate-Limit: Mindestabstand zwischen zwei Requests.
	 * Default 150 ms (~6 req/s), konfigurierbar per Konstante
	 * OKCTS_API_MIN_INTERVAL_MS oder Filter okcts_api_min_interval_ms.
	 */
	private static function throttle(): void {
		$default = defined( 'OKCTS_API_MIN_INTERVAL_MS' ) ? (int) OKCTS_API_MIN_INTERVAL_MS : 150;
		$min_ms  = (int) apply_filters( 'okcts_api_min_interval_ms', $default );
		if ( $min_ms <= 0 ) {
			return;
		}
		if ( null !== self::$last_request_at ) {
			$wait = self::$last_request_at + ( $min_ms / 1000 ) - microtime( true );
			if ( $wait > 0 ) {
				usleep( (int) ( $wait * 1000000 ) );
			}
		}
		self::$last_request_at = microtime( true );
	}

	/** Retry-After-Header auswerten (Sekunden oder HTTP-Datum), max. 30s. */
	private static function retry_after_seconds( $response ): int {
		$ra = trim( (string) wp_remote_retrieve_header( $response, 'retry-after' ) );
		if ( '' === $ra ) {
			return 5; // CT-Standard: kurze Pause
		}
		if ( ctype_digit( $ra ) ) {
			return min( 30, max( 1, (int) $ra ) );
		}
		$ts = strtotime( $ra );
		return false !== $ts ? min( 30, max( 1, $ts - time() ) ) : 5;
	}

	/** Session-Cookies als WP-HTTP-Cookie-Array aufbereiten. */
	private function prepare_cookies(): array {
		$cookies = [];
		foreach ( $this->conn->cookies() as $c ) {
			$cookies[] = new \WP_Http_Cookie( [
				'name'    => $c['name'],
				'value'   => $c['value'],
				'expires' => $c['expires'] ?? null,
				'path'    => $c['path'] ?? '/',
				'domain'  => $c['domain'] ?? '',
			] );
		}
		return $cookies;
	}
}
