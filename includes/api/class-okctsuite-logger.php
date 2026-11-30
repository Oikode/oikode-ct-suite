<?php
/**
 * Logger: eigenes Debug-Log für oikode-ct-suite.
 * Datei: wp-content/uploads/oikode-ct-suite-debug.log
 * Debug/Info nur bei WP_DEBUG; Warning+ immer.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Api;

defined( 'ABSPATH' ) || exit;

final class Logger {

	public const LEVEL_DEBUG    = 'debug';
	public const LEVEL_INFO     = 'info';
	public const LEVEL_WARNING  = 'warning';
	public const LEVEL_ERROR    = 'error';
	public const LEVEL_CRITICAL = 'critical';

	public static function log( string $message, string $level = self::LEVEL_INFO, array $data = [] ): void {
		$verbose = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || Connection::instance()->debug_logging();
		if ( ! $verbose && in_array( $level, [ self::LEVEL_DEBUG, self::LEVEL_INFO ], true ) ) {
			return;
		}

		// [context] prefix aus Message extrahieren.
		$context = 'general';
		if ( preg_match( '/^\[([^\]]+)\]\s*(.+)/', $message, $m ) ) {
			$context = $m[1];
			$message = $m[2];
		}

		$formatted = sprintf(
			'[Oikode CT-Suite] [%s] %s: %s',
			strtoupper( $level ),
			$context,
			$message
		);
		if ( ! empty( $data ) ) {
			$encoded   = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			$formatted .= ' | Data: ' . ( false !== $encoded ? $encoded : print_r( $data, true ) );
		}

		$line = sprintf( '[%s] %s', current_time( 'mysql' ), $formatted );
		error_log( $line );

		$file = self::log_file();
		if ( $file ) {
			@file_put_contents( $file, $line . PHP_EOL, FILE_APPEND | LOCK_EX );
		}
	}

	public static function debug( string $context, string $message, array $data = [] ): void {
		self::log( "[$context] $message", self::LEVEL_DEBUG, $data );
	}

	public static function info( string $context, string $message, array $data = [] ): void {
		self::log( "[$context] $message", self::LEVEL_INFO, $data );
	}

	public static function warning( string $context, string $message, array $data = [] ): void {
		self::log( "[$context] $message", self::LEVEL_WARNING, $data );
	}

	public static function error( string $context, string $message, array $data = [] ): void {
		self::log( "[$context] $message", self::LEVEL_ERROR, $data );
	}

	public static function critical( string $context, string $message, array $data = [] ): void {
		self::log( "[$context] $message", self::LEVEL_CRITICAL, $data );
	}

	public static function log_file(): ?string {
		$dir = function_exists( 'wp_upload_dir' ) ? wp_upload_dir( null, false )['basedir'] ?? '' : '';
		if ( '' === $dir && defined( 'WP_CONTENT_DIR' ) ) {
			$dir = WP_CONTENT_DIR . '/uploads';
		}
		return '' !== $dir ? rtrim( $dir, '/\\' ) . '/oikode-ct-suite-debug.log' : null;
	}

	/** @return array<int,array{timestamp:string,level:string,context:string,message:string}> */
	public static function get_log_content( int $lines = 200 ): array {
		$file = self::log_file();
		if ( ! $file || ! is_readable( $file ) ) {
			return [];
		}
		$all = @file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		if ( ! is_array( $all ) || empty( $all ) ) {
			return [];
		}

		$entries = [];
		foreach ( array_slice( $all, -max( 1, $lines ) ) as $line ) {
			$parsed = self::parse_line( (string) $line );
			if ( null !== $parsed ) {
				$entries[] = $parsed;
			}
		}
		return $entries;
	}

	public static function get_statistics(): array {
		$entries = self::get_log_content( 10000 );
		$counts  = [
			self::LEVEL_DEBUG    => 0,
			self::LEVEL_INFO     => 0,
			self::LEVEL_WARNING  => 0,
			self::LEVEL_ERROR    => 0,
			self::LEVEL_CRITICAL => 0,
		];
		foreach ( $entries as $e ) {
			$l = strtolower( (string) ( $e['level'] ?? '' ) );
			if ( isset( $counts[ $l ] ) ) {
				$counts[ $l ]++;
			}
		}
		$file = self::log_file();
		return [
			'total_entries' => count( $entries ),
			'file_size'     => $file && file_exists( $file ) ? (int) filesize( $file ) : 0,
			'level_counts'  => $counts,
		];
	}

	public static function export_csv( int $lines = 1000 ): string {
		$out = "timestamp,level,context,message\n";
		foreach ( self::get_log_content( $lines ) as $e ) {
			$out .= sprintf(
				"\"%s\",\"%s\",\"%s\",\"%s\"\n",
				(string) ( $e['timestamp'] ?? '' ),
				(string) ( $e['level'] ?? '' ),
				(string) ( $e['context'] ?? '' ),
				str_replace( '"', '""', (string) ( $e['message'] ?? '' ) )
			);
		}
		return $out;
	}

	public static function clear_log(): void {
		$file = self::log_file();
		if ( $file && file_exists( $file ) ) {
			@file_put_contents( $file, '' );
		}
	}

	private static function parse_line( string $line ): ?array {
		$pattern = '/^\[(?<timestamp>[^\]]+)\]\s+\[Oikode CT-Suite\]\s+\[(?<level>[A-Z]+)\]\s+(?<context>[^:]+):\s*(?<message>.*)$/';
		if ( ! preg_match( $pattern, $line, $m ) ) {
			return null;
		}
		return [
			'timestamp' => trim( (string) $m['timestamp'] ),
			'level'     => strtolower( trim( (string) $m['level'] ) ),
			'context'   => trim( (string) $m['context'] ),
			'message'   => trim( (string) $m['message'] ),
		];
	}
}
