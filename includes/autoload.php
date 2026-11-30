<?php
/**
 * Autoloader: Oikode\CtSuite\<Name> -> includes/class-okctsuite-<name>.php
 * Oikode\CtSuite\<Dir>\<Name> -> <dir>/class-okctsuite-<name>.php
 *   (Dir = admin | public | includes | integrations)
 *
 * @package Oikode\CtSuite
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register( function ( string $class ) {
	$prefix = 'Oikode\\CtSuite\\';
	if ( strpos( $class, $prefix ) !== 0 ) {
		return;
	}

	$relative = substr( $class, strlen( $prefix ) );
	$parts    = explode( '\\', $relative );
	$name     = array_pop( $parts );

	// Erstes Segment kann einem Top-Level-Verzeichnis entsprechen.
	$dirs = [ 'admin', 'public', 'includes', 'integrations' ];
	$base = OKCTS_DIR . 'includes/';
	if ( $parts && in_array( strtolower( $parts[0] ), $dirs, true ) ) {
		$base = OKCTS_DIR . strtolower( array_shift( $parts ) ) . '/';
	}
	if ( $parts ) {
		$base .= strtolower( implode( '/', $parts ) ) . '/';
	}

	// StudlyCase -> kebab-case: SettingsPage -> settings-page
	$kebab = strtolower( (string) preg_replace( '/(?<!^)[A-Z]/', '-$0', $name ) );
	$kebab = str_replace( '_', '-', $kebab );

	$file = $base . 'class-okctsuite-' . $kebab . '.php';

	if ( is_readable( $file ) ) {
		require_once $file;
	}
} );
