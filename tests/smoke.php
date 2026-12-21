<?php
/**
 * Standalone Smoke-Tests (kein WordPress nötig).
 *
 * Lauf:   php tests/smoke.php
 * Deckt:  Migrator-Mapping (Shortcodes, Blöcke, Elementor),
 *         Kalender-Zeitlogik (day_window_utc, event_covers_date).
 * CI:     .github/workflows/php-lint.yml (Lint); dieser Test läuft lokal.
 */

error_reporting( E_ALL );
define( 'ABSPATH', __DIR__ . '/../' );
define( 'OKCTS_VERSION', 'test' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'WEEK_IN_SECONDS', 604800 );

// ── WP-Stubs ────────────────────────────────────────────────────────────
function __( $s, $d = null ) { return $s; }
function _e( $s, $d = null ) { echo $s; }
function _x( $s, $c, $d = null ) { return $s; }
function _n( $s1, $s2, $n, $d = null ) { return 1 === $n ? $s1 : $s2; }
function esc_html__( $s, $d = null ) { return $s; }
function esc_attr__( $s, $d = null ) { return $s; }
function esc_html_e( $s, $d = null ) { echo $s; }
function esc_attr_e( $s, $d = null ) { echo $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return $s; }
function esc_js( $s ) { return $s; }
function esc_url_raw( $s ) { return $s; }
function wp_timezone() { return new DateTimeZone( 'Europe/Berlin' ); }
function wp_date( $fmt, $ts = null ) {
	return ( new DateTime( '@' . ( $ts ?? time() ) ) )->setTimezone( wp_timezone() )->format( $fmt );
}
function current_time( $t ) { return gmdate( 'Y-m-d H:i:s' ); }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $k ) ); }
function sanitize_text_field( $s ) { return trim( (string) $s ); }
function sanitize_title( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/', '-', (string) $s ) ); }
function wp_unslash( $v ) { return $v; }
function wp_slash( $v ) { return $v; }
function shortcode_atts( $pairs, $atts, $sc = '' ) { return array_merge( $pairs, array_intersect_key( (array) $atts, $pairs ) ); }
function wp_parse_args( $a, $d = [] ) { return array_merge( $d, (array) $a ); }
function get_option( $k, $d = false ) { return $d; }
function update_option( $k, $v ) { return true; }
function delete_option( $k ) { return true; }
function add_query_arg( ...$a ) { return ''; }
function admin_url( $p = '' ) { return $p; }
function plugin_dir_url( $f ) { return ''; }
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_basename( $f ) { return basename( $f ); }
function get_post_meta( $id, $k = '', $s = false ) { return $s ? '' : []; }
function update_post_meta( $id, $k, $v ) { return true; }
function delete_post_meta( $id, $k ) { return true; }
function get_post( $id ) { return null; }
function get_posts( $a = [] ) { return []; }
function wp_get_post_terms( $id, $tax, $a = [] ) { return []; }
function wp_set_post_terms( $id, $t, $tax, $app = false ) { return []; }
function get_terms( $a = [] ) { return []; }
function term_exists( $t, $tax = null, $p = null ) { return null; }
function wp_insert_term( $t, $tax, $a = [] ) { return [ 'term_id' => 1 ]; }
function is_wp_error( $v ) { return false; }
function wp_nonce_field( $a = '' ) {}
function wp_verify_nonce( $n, $a = '' ) { return true; }
function checked( $a, $b = true ) {}
function selected( $a, $b = true ) {}
function disabled( $a, $b = true ) {}
function get_post_types( $a = [], $o = 'names' ) { return []; }
function get_taxonomies( $a = [], $o = 'names' ) { return []; }
function get_plugins( $d = '' ) { return []; }
function is_plugin_active( $p ) { return false; }
function deactivate_plugins( $p ) {}
function home_url( $p = '' ) { return 'https://example.test'; }
function rest_url( $p = '' ) { return $p; }
function add_shortcode( $t, $c ) {}
function do_shortcode( $c ) { return $c; }
function wp_enqueue_script( $a, $b = '', $c = [], $d = false, $e = false ) {}
function wp_enqueue_style( $a, $b = '', $c = [], $d = false ) {}
function wp_localize_script( $a, $b, $c ) {}
function wp_create_nonce( $a ) { return 'n'; }
function register_rest_route( $a, $b, $c ) {}
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
function get_transient( $k ) { return false; }
function set_transient( $k, $v, $e = 0 ) { return true; }
function delete_transient( $k ) {}
function wp_remote_get( $u, $a = [] ) { return []; }
function wp_remote_post( $u, $a = [] ) { return []; }
function wp_remote_retrieve_body( $r ) { return ''; }
function wp_remote_retrieve_response_code( $r ) { return 0; }
function human_time_diff( $a, $b = null ) { return ''; }
function number_format_i18n( $n, $d = 0 ) { return number_format( $n, $d ); }
function date_i18n( $f, $t = null ) { return wp_date( $f, $t ); }
function wp_upload_dir() { return [ 'basedir' => sys_get_temp_dir(), 'baseurl' => '' ]; }
function media_sideload_image( $u, $p = 0, $d = null, $t = 'src' ) { return 0; }
function set_post_thumbnail( $p, $t ) { return true; }
function attachment_url_to_postid( $u ) { return 0; }
function wp_get_attachment_url( $id ) { return ''; }
function wp_get_attachment_image_url( $id, $s = 'full' ) { return ''; }
function get_the_title( $p = 0 ) { return ''; }
function get_permalink( $p = 0 ) { return ''; }
function get_post_status( $p = 0 ) { return 'publish'; }
function get_edit_post_link( $p = 0 ) { return ''; }
function maybe_unserialize( $v ) {
	if ( ! is_string( $v ) ) { return $v; }
	$r = @unserialize( $v );
	return false !== $r ? $r : $v;
}
function maybe_serialize( $v ) { return is_array( $v ) || is_object( $v ) ? serialize( $v ) : $v; }
function absint( $v ) { return abs( (int) $v ); }
function untrailingslashit( $s ) { return rtrim( $s, '/' ); }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function wp_normalize_path( $p ) { return str_replace( '\\', '/', $p ); }
function wp_parse_url( $u ) { return parse_url( $u ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function did_action( $a ) { return 0; }
function doing_action( $a ) { return false; }
function apply_filters( $t, $v ) { return $v; }
function do_action( ...$a ) {}
class WP_Error {
	public $errors = [];
	public function __construct( $c = '', $m = '' ) { if ( $c ) $this->errors[ $c ] = $m; }
	public function get_error_message() { return is_array( $this->errors ) ? (string) reset( $this->errors ) : ''; }
}
class WP_REST_Response {}
class WP_REST_Request {}
class WP_Query {}

// ── Plugin-Dateien laden ────────────────────────────────────────────────
$dir = dirname( __DIR__ );
require $dir . '/includes/migration/class-okctsuite-migrator.php';
require $dir . '/includes/frontend/class-okctsuite-shortcodes.php';

use Oikode\CtSuite\Migration\Migrator;
use Oikode\CtSuite\Frontend\Shortcodes;

// ── Mini-Testframework ──────────────────────────────────────────────────
$fail = 0; $pass = 0;
function ok( $cond, $label ) {
	global $fail, $pass;
	if ( $cond ) { $pass++; echo "  PASS  $label\n"; }
	else       { $fail++; echo "  FAIL  $label\n"; }
}
function section( $s ) { echo "\n== $s ==\n"; }

// ── 1. Migrator: Shortcode-Mapping ──────────────────────────────────────
section( 'Migrator::map_shortcode' );
[ $name, $atts, $warn ] = Migrator::map_shortcode( 'cts_list', [ 'limit' => '5' ] );
ok( 'okcts_events' === $name, 'cts_list → okcts_events' );
ok( '5' === (string) ( $atts['limit'] ?? '' ), 'limit übernommen' );

[ $name ] = Migrator::map_shortcode( 'cts_grid', [ 'columns' => '3' ] );
ok( 'okcts_grid' === $name, 'cts_grid → okcts_grid' );

[ $name ] = Migrator::map_shortcode( 'cts_calendar', [] );
ok( 'okcts_calendar' === $name, 'cts_calendar → okcts_calendar' );

[ $name ] = Migrator::map_shortcode( 'cts_countdown', [] );
ok( 'okcts_countdown' === $name, 'cts_countdown → okcts_countdown' );

[ $name, $atts ] = Migrator::map_shortcode( 'cts_carousel', [ 'autoplay' => '1' ] );
ok( 'okcts_events' === $name, 'cts_carousel → okcts_events (Karussell=Layout)' );
ok( 'carousel' === ( $atts['layout'] ?? '' ), 'cts_carousel → layout=carousel' );

[ $name ] = Migrator::map_shortcode( 'cts_event', [] );
ok( 'okcts_event' === $name, 'cts_event → okcts_event' );

[ $name ] = Migrator::map_shortcode( 'churchtools_events', [ 'view' => 'grid-modern' ] );
ok( 'okcts_grid' === $name, "churchtools_events view=grid-modern → $name" );

[ $name, $atts ] = Migrator::map_shortcode( 'churchtools_events', [ 'view' => 'carousel-cards' ] );
ok( 'okcts_events' === $name && 'carousel' === ( $atts['layout'] ?? '' ), 'churchtools_events view=carousel-* → layout=carousel' );

// ── 2. Migrator: Block-Mapping (flache Attrs) ──────────────────────────
section( 'Migrator::map_block' );
$cases = [
	'list'      => 'oikode-ct-suite/events',
	'grid'      => 'oikode-ct-suite/grid',
	'calendar'  => 'oikode-ct-suite/calendar',
	'countdown' => 'oikode-ct-suite/countdown',
	'carousel'  => 'oikode-ct-suite/carousel',
];
foreach ( $cases as $vt => $expect ) {
	[ $name ] = Migrator::map_block( [ 'viewType' => $vt ] );
	ok( $expect === $name, "viewType=$vt → $expect" );
}

[ $name, $atts ] = Migrator::map_block( [
	'viewType'             => 'carousel',
	'view'                 => 'carousel-einzel-event',
	'autoplay'             => '1',
	'autoplay_delay'       => '5000',
	'slides_per_view'      => '2',
	'custom_primary_color' => '#112233',
	'show_location'        => '1',
] );
ok( 'full' === ( $atts['carousel_variant'] ?? '' ), 'carousel-einzel-event → carousel_variant=full' );
ok( 5 === ( $atts['carousel_autoplay'] ?? null ), 'autoplay_delay 5000ms → 5s' );
ok( 2 === ( $atts['columns'] ?? null ), 'slides_per_view → columns' );
ok( '#112233' === ( $atts['color_primary'] ?? '' ), 'custom_primary_color → color_primary' );
ok( true === ( $atts['show_location'] ?? null ), 'show_location als bool true' );

[ , , $warn ] = Migrator::map_block( [ 'viewType' => 'list', 'show_filter' => '1' ] );
ok( ! empty( $warn ), 'Warnung für show_filter ohne Pendant' );

[ , $atts_tag, $warn_tag ] = Migrator::map_block( [ 'viewType' => 'carousel', 'show_tags' => '1' ] );
ok( true === ( $atts_tag['show_tags'] ?? null ), 'show_tags → show_tags (bool)' );
ok( empty( $warn_tag ), 'show_tags ohne Warnung' );

// ── 3. Block-Find/Rewrite (private, via Reflection) ────────────────────
section( 'find_blocks + render_block' );
$ref    = new ReflectionClass( Migrator::class );
$find   = $ref->getMethod( 'find_blocks' );   $find->setAccessible( true );
$render = $ref->getMethod( 'render_block' );  $render->setAccessible( true );

$content = 'Text <!-- wp:churchtools-suite/events {"viewType":"grid","limit":"6"} /--><!-- wp:churchtools-suite/events /--> Ende';
$found   = $find->invoke( null, $content );
ok( 2 === count( $found ), '2 Blöcke gefunden (mit + ohne JSON)' );
ok( 'grid' === ( $found[0]['attrs']['viewType'] ?? '' ), 'JSON-Attribute geparst' );

$out = $render->invoke( null, 'oikode-ct-suite/grid', [ 'limit' => 6, 'show_location' => true ] );
ok( 0 === strpos( $out, '<!-- wp:oikode-ct-suite/grid ' ), 'render_block: self-closing Kommentar' );
ok( false !== strpos( $out, '"show_location":true' ), 'render_block: bool bleibt bool' );
ok( false !== strpos( $out, '/-->' ), 'render_block: /-->-Ende' );

// ── 4. Elementor-Widget-Mapping ─────────────────────────────────────────
section( 'Migrator::map_elementor_widget' );
[ $name ] = Migrator::map_elementor_widget( [ 'view_type' => 'grid', 'view_grid' => 'modern' ] );
ok( 'okcts_grid' === $name || 'okcts_events' === $name, "Elementor view_type=grid → $name" );
[ $name ] = Migrator::map_elementor_widget( [ 'view_type' => 'list' ] );
ok( 'okcts_events' === $name || 'okcts_list' === $name, "Elementor view_type=list → $name" );

// ── 5. Kalender-Zeitlogik ───────────────────────────────────────────────
section( 'Kalender: day_window_utc + event_covers_date' );
$ref2 = new ReflectionClass( Shortcodes::class );
$dw   = $ref2->getMethod( 'day_window_utc' );    $dw->setAccessible( true );
$ecd  = $ref2->getMethod( 'event_covers_date' ); $ecd->setAccessible( true );

// Berlin = UTC+1 im Winter: lokaler 11.12. → UTC-Fenster 10.12. 23:00 bis 11.12. 22:59:59
[ $from, $to ] = $dw->invoke( null, '2026-12-11', '2026-12-11' );
ok( '2026-12-10 23:00:00' === $from, "day_window Start ($from)" );
ok( '2026-12-11 22:59:59' === $to, "day_window Ende ($to)" );

// Mehrtägiger Termin: UTC 12.12. 19:00 → 14.12. 01:00 = lokal 20:00–02:00
$ev = (object) [ 'start_datetime' => '2026-12-12 19:00:00', 'end_datetime' => '2026-12-14 01:00:00' ];
ok( $ecd->invoke( null, $ev, '2026-12-12' ), 'Termin deckt Starttag' );
ok( $ecd->invoke( null, $ev, '2026-12-13' ), 'Termin deckt Mitteltag' );
ok( $ecd->invoke( null, $ev, '2026-12-14' ), 'Termin deckt Endtag' );
ok( ! $ecd->invoke( null, $ev, '2026-12-15' ), 'Termin endet vor dem 15.' );

// Ende exakt Mitternacht lokal → letzter sichtbarer Tag ist der Vortag
$ev2 = (object) [ 'start_datetime' => '2026-12-12 10:00:00', 'end_datetime' => '2026-12-13 23:00:00' ]; // lokal 14.12. 00:00
ok( $ecd->invoke( null, $ev2, '2026-12-13' ), 'Ende 00:00 lokal: 13. sichtbar' );
ok( ! $ecd->invoke( null, $ev2, '2026-12-14' ), 'Ende 00:00 lokal: 14. NICHT sichtbar' );

// ── Alle Klassen-Dateien laden + Konstanten evaluieren ─────────────────
// Fängt Korruptionen wie unquotierte Literale in const-Arrays, die
// php -l nicht findet (gültige Syntax, aber Laufzeitfehler).
$loaded       = 0;
$load_errors  = [];
$scan_dirs = [ $dir . '/includes', $dir . '/admin' ];
$scan_files = [];
foreach ( $scan_dirs as $sd ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $sd, FilesystemIterator::SKIP_DOTS ) ) as $fp ) {
		$scan_files[] = $fp->getPathname();
	}
}
foreach ( $scan_files as $path ) {
	if ( 'php' !== pathinfo( $path, PATHINFO_EXTENSION ) ) {
		continue;
	}
	// Nur reine Klassen-Dateien: keine Views/Templates, keine ausführbaren Skripte.
	if ( str_contains( $path, 'views' ) || ! str_contains( basename( $path ), 'class-' ) ) {
		continue;
	}
	try {
		require_once $path;
		$loaded++;
	} catch ( Throwable $e ) {
		$load_errors[] = basename( $path ) . ': ' . $e->getMessage();
	}
}
ok( [] === $load_errors, "Alle $loaded Klassen-Dateien ladbar" . ( $load_errors ? ' — ' . implode( ' | ', $load_errors ) : '' ) );

$const_errors = [];
foreach ( get_declared_classes() as $c ) {
	if ( str_starts_with( $c, 'Oikode\\' ) ) {
		try {
			( new ReflectionClass( $c ) )->getConstants();
		} catch ( Throwable $e ) {
			$const_errors[] = $c . ': ' . $e->getMessage();
		}
	}
}
ok( [] === $const_errors, 'Klassenkonstanten evaluierbar' . ( $const_errors ? ' — ' . implode( ' | ', $const_errors ) : '' ) );

// ── 4. Upgrade-Migrations: STEPS sortiert + aufrufbar ───────────────────
section( 'Migrations-Steps' );
$ref   = new ReflectionClass( \Oikode\CtSuite\Migration\Migrations::class );
$prop  = $ref->getConstant( 'STEPS' );
$vers  = array_keys( $prop );
$sorted = $vers;
usort( $sorted, 'version_compare' );
ok( $vers === $sorted, 'STEPS aufsteigend sortiert' );
$bad_cb = [];
foreach ( $prop as $ver => $cb ) {
	// private static Methoden sind intern via call_user_func erreichbar.
	if ( ! is_callable( $cb ) && ! ( is_array( $cb ) && method_exists( $cb[0], (string) $cb[1] ) ) ) {
		$bad_cb[] = $ver;
	}
}
ok( [] === $bad_cb, 'Alle Steps vorhanden/aufrufbar' . ( $bad_cb ? ' — ' . implode( ',', $bad_cb ) : '' ) );

// ── Ergebnis ────────────────────────────────────────────────────────────
echo "\n══════════════════════════════════\n$pass bestanden, $fail fehlgeschlagen\n";
exit( $fail ? 1 : 0 );
