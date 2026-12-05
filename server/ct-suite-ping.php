<?php
/**
 * Oikode CT-Suite – Installations-Ping (Empfangs-Endpunkt).
 *
 * ABLAUF:
 * 1. Diese Datei als z. B. /api/ct-suite/ping.php auf oikode.de ablegen
 *    (Pfad an die PING_URL im Plugin anpassen, falls abweichend).
 * 2. Optional: unten PING_TOKEN setzen und im Plugin als
 *    define('OKCTS_PING_TOKEN', '...') hinterlegen – schützt vor Spam.
 * 3. Schreibrechte: das Skript legt ping-data/installs.json an
 *    (empfohlen: Verzeichnis außerhalb von public_html legen und
 *    DATA_FILE unten anpassen, oder .htaccess-Schutz mitliefern).
 *
 * DATEN: pro Site wird ein Eintrag aktualisiert (kein Duplikat):
 * site_url, wp_version, php_version, plugin_version, multisite,
 * locale, reason, first_seen, last_seen, ping_count.
 */

declare( strict_types=1);

const PING_TOKEN = ''; // z. B. 'geheimer-string' – leer = kein Check

$data_dir  = __DIR__ . '/ping-data';
$data_file = $data_dir . '/installs.json';

header( 'Content-Type: application/json; charset=utf-8' );

if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	http_response_code( 405 );
	echo wp_json_compat( [ 'ok' => false, 'error' => 'method' ] );
	exit;
}

$body = file_get_contents( 'php://input' );
$data = json_decode( (string) $body, true );

if ( ! is_array( $data ) || empty( $data['site_url'] ) ) {
	http_response_code( 400 );
	echo wp_json_compat( [ 'ok' => false, 'error' => 'payload' ] );
	exit;
}

if ( '' !== PING_TOKEN && ( $data['token'] ?? '' ) !== PING_TOKEN ) {
	http_response_code( 403 );
	echo wp_json_compat( [ 'ok' => false, 'error' => 'token' ] );
	exit;
}

$site_url = esc_url_raw_compat( (string) $data['site_url'] );
if ( '' === $site_url || ! preg_match( '#^https?://#i', $site_url ) ) {
	http_response_code( 400 );
	echo wp_json_compat( [ 'ok' => false, 'error' => 'site_url' ] );
	exit;
}

// Einfache Escape-Helfer (kein WP auf dem Endpoint).
function esc_url_raw_compat( string $url ): string {
	return trim( filter_var( $url, FILTER_SANITIZE_URL ) );
}
function wp_json_compat( array $data ): string {
	return (string) wp_json_encode_compat( $data );
}
function wp_json_encode_compat( $data ) {
	return json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}

$key = md5( strtolower( $site_url ) );

$installs = [];
if ( is_readable( $data_file ) ) {
	$decoded = json_decode( (string) file_get_contents( $data_file ), true );
	if ( is_array( $decoded ) ) {
		$installs = $decoded;
	}
}

$now   = gmdate( 'c' );
$entry = $installs[ $key ] ?? [];

$installs[ $key ] = [
	'site_url'       => $site_url,
	'wp_version'     => sanitize_compat( $data['wp_version'] ?? '' ),
	'php_version'    => sanitize_compat( $data['php_version'] ?? '' ),
	'plugin_version' => sanitize_compat( $data['plugin_version'] ?? '' ),
	'multisite'      => ! empty( $data['multisite'] ) ? 1 : 0,
	'locale'         => sanitize_compat( $data['locale'] ?? '' ),
	'reason'         => sanitize_compat( $data['reason'] ?? '' ),
	'first_seen'     => $entry['first_seen'] ?? $now,
	'last_seen'      => $now,
	'ping_count'     => (int) ( $entry['ping_count'] ?? 0 ) + 1,
];

if ( ! is_dir( $data_dir ) ) {
	mkdir( $data_dir, 0750, true );
}

// data/.htaccess + index.php zum Schutz anlegen, falls möglich.
$htaccess = $data_dir . '/.htaccess';
if ( ! file_exists( $htaccess ) ) {
	@file_put_contents( $htaccess, "Require all denied\nDeny from all\n" );
	@file_put_contents( $data_dir . '/index.php', "<?php\n// Silence is golden.\n" );
}

file_put_contents(
	$data_file,
	json_encode( $installs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
	LOCK_EX
);

echo wp_json_compat( [ 'ok' => true ] );

function sanitize_compat( $value ): string {
	return substr( trim( (string) $value ), 0, 100 );
}
