<?php
/**
 * SyncState: letzter Sync-Status pro Bereich in Option ok_ctsuite_sync_state
 * plus ein capped Verlauf (letzte 50 Einträge) für den Admin-Bereich.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class SyncState {

	public const OPTION = 'ok_ctsuite_sync_state';

	private const HISTORY_MAX = 50;

	/** @return array<string,mixed> */
	public static function get(): array {
		$state = get_option( self::OPTION, [] );
		return is_array( $state ) ? $state : [];
	}

	/**
	 * @param string               $kind  z. B. 'calendars' | 'events'
	 * @param array<string,mixed>  $stats Ergebnis-Statistiken
	 */
	public static function record( string $kind, array $stats ): void {
		$state         = self::get();
		$state[ $kind ] = [
			'last_sync' => current_time( 'mysql' ),
			'stats'     => $stats,
		];
		$history         = self::history_entries( $state );
		$history[]       = self::entry( $kind, 'ok', [ 'stats' => $stats ] );
		$state['history'] = self::trim_history( $history );
		update_option( self::OPTION, $state, false );
	}

	/** Fehlerhaften Sync im Verlauf festhalten (letzter Stand bleibt erhalten). */
	public static function record_error( string $kind, string $message ): void {
		$state          = self::get();
		$history        = self::history_entries( $state );
		$history[]      = self::entry( $kind, 'error', [ 'error' => $message ] );
		$state['history'] = self::trim_history( $history );
		update_option( self::OPTION, $state, false );
	}

	/** @param array<string,mixed> $state */
	private static function history_entries( array $state ): array {
		$h = $state['history'] ?? [];
		return is_array( $h ) ? array_values( $h ) : [];
	}

	/**
	 * @param array<string,mixed> $extra zusätzliche Felder (stats|error)
	 * @return array<string,mixed>
	 */
	private static function entry( string $kind, string $status, array $extra ): array {
		return array_merge( [
			'time'    => current_time( 'mysql' ),
			'kind'    => $kind,
			'status'  => $status,
			'trigger' => function_exists( 'wp_doing_cron' ) && wp_doing_cron() ? 'cron' : 'manual',
		], $extra );
	}

	/** @param array<int,array<string,mixed>> $history */
	private static function trim_history( array $history ): array {
		return count( $history ) > self::HISTORY_MAX
			? array_slice( $history, -self::HISTORY_MAX )
			: $history;
	}

	/**
	 * Sync-Verlauf, neueste zuerst.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function history( int $limit = 20 ): array {
		$state = self::get();
		return array_reverse( array_slice( self::history_entries( $state ), -$limit ) );
	}

	public static function last_sync( string $kind ): ?string {
		$state = self::get();
		$v     = $state[ $kind ]['last_sync'] ?? null;
		return $v ? (string) $v : null;
	}

	public static function stats( string $kind ): ?array {
		$state = self::get();
		$s     = $state[ $kind ]['stats'] ?? null;
		return is_array( $s ) ? $s : null;
	}
}
