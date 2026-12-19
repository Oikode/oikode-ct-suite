<?php
/**
 * Cron: optionale Auto-Synchronisation per WP-Cron.
 *
 * Intervall kommt aus den Einstellungen (cron_enabled, cron_interval).
 * Standardintervalle (hourly, twicedaily, daily) + eigene
 * okcts_15min / okcts_30min über den cron_schedules-Filter.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Api\Logger;
use Oikode\CtSuite\Sync\CalendarSync;
use Oikode\CtSuite\Sync\EventSync;
use Oikode\CtSuite\Sync\ServiceSync;
use Oikode\CtSuite\Sync\SyncState;

defined( 'ABSPATH' ) || exit;

final class Cron {

	public const HOOK = 'okcts_cron_sync';

	public const HOOK_KEEPALIVE = 'okcts_cron_keepalive';

	private const CUSTOM_INTERVALS = [ 'okcts_15min', 'okcts_30min' ];

	private static ?Cron $instance = null;

	private function __construct() {}

	public static function instance(): Cron {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_filter( 'cron_schedules', [ $this, 'add_schedules' ] );
		add_action( self::HOOK, [ $this, 'run_sync' ] );
		add_action( self::HOOK_KEEPALIVE, [ $this, 'run_keepalive' ] );
		add_action( 'init', [ $this, 'maybe_reschedule' ] );
	}

	/** @param array<string,array<string,mixed>> $schedules */
	public function add_schedules( array $schedules ): array {
		$schedules['okcts_15min'] = [
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 minutes (CT Suite)', 'oikode-ct-suite' ),
		];
		$schedules['okcts_30min'] = [
			'interval' => 30 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 30 minutes (CT Suite)', 'oikode-ct-suite' ),
		];
		return $schedules;
	}

	public static function valid_intervals(): array {
		return array_merge( self::CUSTOM_INTERVALS, [ 'hourly', 'twicedaily', 'daily' ] );
	}

	public static function interval(): string {
		$i = (string) Connection::instance()->get( 'cron_interval', 'okcts_30min' );
		return in_array( $i, self::valid_intervals(), true ) ? $i : 'okcts_30min';
	}

	public static function enabled(): bool {
		return (bool) Connection::instance()->get( 'cron_enabled', false );
	}

	/** Installations-/Deaktivierungs-Hooks. */
	public static function activate(): void {
		self::instance()->maybe_reschedule();
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::HOOK );
		wp_clear_scheduled_hook( self::HOOK_KEEPALIVE );
	}

	/**
	 * Keepalive-Cron: läuft stündlich, sobald die Verbindung konfiguriert ist —
	 * unabhängig vom Auto-Sync (der kann ausgeschaltet sein, die Session
	 * soll trotzdem frisch bleiben).
	 */
	public function maybe_reschedule_keepalive(): void {
		$configured = Connection::instance()->is_configured();
		$scheduled  = wp_next_scheduled( self::HOOK_KEEPALIVE );
		if ( $configured && ! $scheduled ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', self::HOOK_KEEPALIVE );
		} elseif ( ! $configured && $scheduled ) {
			wp_clear_scheduled_hook( self::HOOK_KEEPALIVE );
		}
	}

	/** Keepalive-Event: Session auffrischen / Token validieren. */
	public function run_keepalive(): void {
		if ( ! Connection::instance()->is_configured() ) {
			return;
		}
		$result = ( new \Oikode\CtSuite\Api\CtClient() )->keepalive();
		if ( ! $result['success'] ) {
			// Nur Fehler im Verlauf festhalten — erfolgreiche Pings würden ihn zuspamen.
			SyncState::record_error( 'keepalive', $result['message'] );
			Logger::warning( 'cron', 'Keepalive fehlgeschlagen', [ 'error' => $result['message'] ] );
		}
	}

	/** Whitelist/Blacklist: Zeitplan an enabled + interval anpassen. */
	public function maybe_reschedule(): void {
		$this->maybe_reschedule_keepalive();
		$enabled   = self::enabled();
		$interval  = self::interval();
		$scheduled = wp_next_scheduled( self::HOOK );

		if ( $enabled && ! $scheduled ) {
			wp_schedule_event( time() + 60, $interval, self::HOOK );
			Logger::info( 'cron', sprintf( 'Cron aktiviert (Intervall: %s)', $interval ) );
			return;
		}

		if ( $enabled && $scheduled ) {
			// Intervall geändert? -> umstellen.
			$next = wp_next_scheduled( self::HOOK );
			$args = wp_get_scheduled_event( $next );
			if ( $args && $args->schedule !== $interval ) {
				wp_clear_scheduled_hook( self::HOOK );
				wp_schedule_event( time() + 60, $interval, self::HOOK );
			}
			return;
		}

		if ( ! $enabled && $scheduled ) {
			wp_clear_scheduled_hook( self::HOOK );
			Logger::info( 'cron', 'Cron deaktiviert' );
		}
	}

	/** Cron-Event: Kalender + Termine synchronisieren. */
	public function run_sync(): void {
		// Lock: kein Cron-Sync, solange ein anderer Sync läuft.
		if ( get_transient( 'okcts_sync_lock' ) ) {
			Logger::info( 'cron', 'Cron-Sync übersprungen: Sync läuft bereits' );
			return;
		}
		set_transient( 'okcts_sync_lock', 1, 10 * MINUTE_IN_SECONDS );
		register_shutdown_function( function () {
			delete_transient( 'okcts_sync_lock' );
		} );

		if ( ! Connection::instance()->is_configured() ) {
			Logger::warning( 'cron', 'Cron-Sync übersprungen: Verbindung nicht konfiguriert' );
			return;
		}

		Logger::info( 'cron', 'Cron-Sync gestartet' );

		$cal = ( new CalendarSync() )->sync();
		if ( is_wp_error( $cal ) ) {
			SyncState::record_error( 'calendars', $cal->get_error_message() );
			Logger::error( 'cron', 'Kalender-Sync fehlgeschlagen', [ 'error' => $cal->get_error_message() ] );
			return;
		}

		// Dienste vor den Terminen: EventSync filtert eventServices
		// anhand der ausgewählten Dienste.
		$svc = new ServiceSync();
		foreach ( [ 'service_groups' => $svc->sync_groups(), 'services' => $svc->sync_services() ] as $kind => $res ) {
			if ( is_wp_error( $res ) ) {
				SyncState::record_error( $kind, $res->get_error_message() );
				Logger::error( 'cron', 'Dienst-Sync fehlgeschlagen', [ 'kind' => $kind, 'error' => $res->get_error_message() ] );
			}
		}

		$ev = ( new EventSync() )->sync();
		if ( is_wp_error( $ev ) ) {
			SyncState::record_error( 'events', $ev->get_error_message() );
			Logger::error( 'cron', 'Termin-Sync fehlgeschlagen', [ 'error' => $ev->get_error_message() ] );
		}

		// Agenden nach den Terminen: erst jetzt sind die CT-Event-IDs
		// an den Terminen verankert.
		$ag = ( new \Oikode\CtSuite\Sync\AgendaSync() )->sync();
		if ( is_wp_error( $ag ) ) {
			SyncState::record_error( 'agendas', $ag->get_error_message() );
			Logger::error( 'cron', 'Agenda-Sync fehlgeschlagen', [ 'error' => $ag->get_error_message() ] );
		}

		// Gruppen sind unabhängig von den Terminen – Reihenfolge egal.
		$gr = ( new \Oikode\CtSuite\Sync\GroupSync() )->sync();
		if ( is_wp_error( $gr ) ) {
			SyncState::record_error( 'groups', $gr->get_error_message() );
			Logger::error( 'cron', 'Gruppen-Sync fehlgeschlagen', [ 'error' => $gr->get_error_message() ] );
		}

		// Beiträge zuletzt: hängen nur an der Gruppenauswahl, nicht an Terminen.
		// Der Master-Schalter posts_enabled wird im Service selbst geprüft.
		$bp = ( new \Oikode\CtSuite\Sync\PostSync() )->sync();
		if ( is_wp_error( $bp ) ) {
			SyncState::record_error( 'posts', $bp->get_error_message() );
			Logger::error( 'cron', 'Beitrags-Sync fehlgeschlagen', [ 'error' => $bp->get_error_message() ] );
		}
	}
}
