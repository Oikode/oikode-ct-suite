<?php
/**
 * SyncState: letzter Sync-Status pro Bereich in Option ok_ctsuite_sync_state.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Sync;

defined( 'ABSPATH' ) || exit;

final class SyncState {

	public const OPTION = 'ok_ctsuite_sync_state';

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
		$state        = self::get();
		$state[ $kind ] = [
			'last_sync' => current_time( 'mysql' ),
			'stats'     => $stats,
		];
		update_option( self::OPTION, $state, false );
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
