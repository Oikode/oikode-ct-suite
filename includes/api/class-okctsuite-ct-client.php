<?php
/**
 * CtClient: ChurchTools API-Client (Token- und Passwort-Auth).
 *
 * Portiert aus churchtools-suite CT_Client, verschlankt:
 * kein Rate-Limiter/Logger (kommt mit den ersten Features).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Api;

defined( 'ABSPATH' ) || exit;

final class CtClient {

	private Connection $conn;

	public function __construct() {
		$this->conn = Connection::instance();
	}

	/**
	 * Authentifizieren: Token = Validierung, Passwort = Session-Login.
	 */
	public function login(): array {
		if ( 'token' === $this->conn->auth_method() ) {
			if ( ! $this->conn->is_configured() ) {
				return [ 'success' => false, 'message' => __( 'ChurchTools-URL und API-Token sind erforderlich.', 'oikode-ct-suite' ) ];
			}
			$this->conn->update( [ 'ct_last_login' => current_time( 'mysql' ) ] );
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
	 * Verbindungstest: Login + whoami, speichert user_info.
	 */
	public function test_connection(): array {
		$login = $this->login();
		if ( ! $login['success'] ) {
			return $login;
		}

		$result = $this->api_request( 'whoami', 'GET' );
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

		$this->conn->update( [ 'ct_user_info' => $user ] );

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

	/**
	 * Generische API-Anfrage.
	 *
	 * @param string $endpoint z. B. 'calendars' oder 'events/?from=...'
	 * @param string $method   GET|POST|PUT|PATCH|DELETE
	 * @param array  $data     Query-Parameter (GET) bzw. JSON-Body
	 * @return array|\WP_Error Decodiertes Response-Array oder Fehler
	 */
	public function api_request( string $endpoint, string $method = 'GET', array $data = [] ) {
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
		Logger::debug( 'api', sprintf( '%s %s', strtoupper( $method ), $url ) );

		if ( 'GET' === $method && ! empty( $data ) ) {
			$parts = [];
			foreach ( $data as $key => $value ) {
				if ( is_array( $value ) ) {
					foreach ( $value as $item ) {
						$parts[] = urlencode( $key ) . '[]=' . urlencode( $item );
					}
				} else {
					$parts[] = urlencode( $key ) . '=' . urlencode( $value );
				}
			}
			$url .= '?' . implode( '&', $parts );
		}

		$args = [
			'method'  => strtoupper( $method ),
			'headers' => [
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			],
			'timeout'  => 60,
		];

		if ( $using_token ) {
			$token = trim( $this->conn->token() );
			$args['headers']['Authorization']     = 'Login ' . $token;
			$args['headers']['X-ChurchTools-Token'] = $token;
		} else {
			$args['cookies'] = $this->prepare_cookies();
		}

		if ( in_array( $method, [ 'POST', 'PUT', 'PATCH' ], true ) && ! empty( $data ) ) {
			$args['body'] = wp_json_encode( $data );
		}

		$response = wp_remote_request( $url, $args );

		// Bearer-Fallback für CT-Installationen, die Bearer erwarten.
		if ( ! is_wp_error( $response ) && $using_token && 401 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$args['headers']['Authorization'] = 'Bearer ' . trim( $this->conn->token() );
			$response = wp_remote_request( $url, $args );
		}

		// Rate-Limit (HTTP 429): Retry-After respektieren, einmal warten + wiederholen.
		if ( ! is_wp_error( $response ) && 429 === (int) wp_remote_retrieve_response_code( $response ) ) {
			Logger::warning( 'api', 'Rate-Limit erreicht (HTTP 429), warte und wiederhole.', [ 'url' => $url ] );
			$wait = self::retry_after_seconds( $response );
			if ( $wait > 0 && $wait <= 30 ) {
				sleep( $wait );
				$response = wp_remote_request( $url, $args );
			}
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
				sprintf( __( 'ChurchTools API lieferte eine ungültige Antwort (HTTP %d).', 'oikode-ct-suite' ), $code )
			);
		}

		$decoded = json_decode( $body, true );
		if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
			Logger::error( 'api', 'Antwort ist kein gültiges JSON.', [ 'url' => $url ] );
			return new \WP_Error( 'json_decode_failed', __( 'API-Antwort ist kein gültiges JSON.', 'oikode-ct-suite' ) );
		}

		// 401 im Passwort-Modus: einmal neu einloggen und wiederholen.
		if ( 401 === $code && ! $using_token ) {
			$login = $this->login();
			if ( $login['success'] ) {
				$args['cookies'] = $this->prepare_cookies();
				$response = wp_remote_request( $url, $args );
				if ( ! is_wp_error( $response ) ) {
					$code    = (int) wp_remote_retrieve_response_code( $response );
					$body    = wp_remote_retrieve_body( $response );
					$decoded = json_decode( $body, true );
				}
			}
		}

		if ( $code < 200 || $code >= 300 ) {
			$msg = $decoded['message'] ?? $decoded['data']['message'] ?? '';
			Logger::error( 'api', sprintf( 'API-Fehler HTTP %d: %s', $code, $msg ), [ 'url' => $url ] );
			return new \WP_Error(
				'api_error',
				sprintf( __( 'API-Fehler (HTTP %d). %s', 'oikode-ct-suite' ), $code, $msg ),
				[ 'status' => $code, 'url' => $url ]
			);
		}

		return $decoded;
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
