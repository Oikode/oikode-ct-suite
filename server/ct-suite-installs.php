<?php
/**
 * Oikode CT-Suite – Installations-Übersicht (nur lesend).
 *
 * ABLAUF:
 * 1. Diese Datei als installs.php neben ping.php ablegen
 *    (z. B. oikode.de/api/ct-suite/installs.php).
 * 2. VIEW_TOKEN setzen (random string) – NICHT ins Repository committen,
 *    nur auf dem Server. URL: installs.php?key=<VIEW_TOKEN>
 * 3. Optional ?format=json für maschinelle Abfrage.
 */

declare( strict_types=1);

const VIEW_TOKEN = ''; // z. B. 'langer-zufallsstring' – leer = Zugriff verweigert

$data_file = __DIR__ . '/ping-data/installs.json';

$given = (string) ( $_GET['key'] ?? '' );
$token = VIEW_TOKEN;

if ( '' === $token || ! hash_equals( $token, $given ) ) {
	http_response_code( 403 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'Zugriff verweigert.';
	exit;
}

$installs = [];
if ( is_readable( $data_file ) ) {
	$decoded = json_decode( (string) file_get_contents( $data_file ), true );
	if ( is_array( $decoded ) ) {
		$installs = $decoded;
	}
}

uasort( $installs, static function ( array $a, array $b ): int {
	return strcmp( (string) ( $b['last_seen'] ?? '' ), (string) ( $a['last_seen'] ?? '' ) );
} );

if ( isset( $_GET['format'] ) && 'json' === $_GET['format'] ) {
	header( 'Content-Type: application/json; charset=utf-8' );
	echo (string) json_encode( array_values( $installs ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

$h = static function ( $v ): string {
	return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' );
};
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Oikode CT-Suite – Installationen</title>
<style>
body { font-family: system-ui, sans-serif; margin: 2rem; color: #1e293b; background: #f8fafc; }
h1 { font-size: 1.3rem; }
table { border-collapse: collapse; width: 100%; background: #fff; font-size: 0.9rem; }
th, td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
th { background: #f1f5f9; font-weight: 600; }
code { font-size: 0.85em; background: #f1f5f9; padding: 1px 5px; border-radius: 4px; }
.meta { color: #64748b; font-size: 0.85rem; margin-bottom: 1rem; }
.badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 0.75rem; background: #e0f2fe; color: #0369a1; }
</style>
</head>
<body>
<h1>Oikode CT-Suite – Installationen</h1>
<p class="meta"><?php echo count( $installs ); ?> Server · Stand <?php echo $h( gmdate( 'd.m.Y H:i' ) ); ?> UTC · <a href="?key=<?php echo $h( $given ); ?>&format=json">JSON</a></p>
<table>
<thead>
<tr>
	<th>Site</th><th>Plugin</th><th>WordPress</th><th>PHP</th><th>Multisite</th><th>Locale</th><th>Erstmals</th><th>Zuletzt</th><th>Pings</th><th>Grund</th>
</tr>
</thead>
<tbody>
<?php foreach ( $installs as $i ) : ?>
<tr>
	<td><code><?php echo $h( $i['site_url'] ?? '' ); ?></code></td>
	<td><?php echo $h( $i['plugin_version'] ?? '' ); ?></td>
	<td><?php echo $h( $i['wp_version'] ?? '' ); ?></td>
	<td><?php echo $h( $i['php_version'] ?? '' ); ?></td>
	<td><?php echo ! empty( $i['multisite'] ) ? '<span class="badge">ja</span>' : '–'; ?></td>
	<td><?php echo $h( $i['locale'] ?? '' ); ?></td>
	<td><?php echo $h( $i['first_seen'] ?? '' ); ?></td>
	<td><?php echo $h( $i['last_seen'] ?? '' ); ?></td>
	<td><?php echo (int) ( $i['ping_count'] ?? 0 ); ?></td>
	<td><?php echo $h( $i['reason'] ?? '' ); ?></td>
</tr>
<?php endforeach; ?>
<?php if ( ! $installs ) : ?>
<tr><td colspan="10">Noch keine Installationen gemeldet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</body>
</html>
