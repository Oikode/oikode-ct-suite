<?php
/**
 * Admin\Sync: Handler für manuelle Synchronisation (Kalender + Termine).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Sync\AgendaSync;
use Oikode\CtSuite\Sync\CalendarSync;
use Oikode\CtSuite\Sync\EventSync;
use Oikode\CtSuite\Sync\GroupSync;
use Oikode\CtSuite\Sync\ServiceSync;
use Oikode\CtSuite\Sync\SyncState;

defined( 'ABSPATH' ) || exit;

final class Sync {

	private static ?Sync $instance = null;

	private function __construct() {}

	public static function instance(): Sync {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_sync', [ $this, 'handle' ] );
	}

	private function back( array $args = [] ): void {
		// Zurück auf die Seite, von der aus synchronisiert wurde.
		$page    = isset( $_POST['okcts_page'] ) ? sanitize_key( wp_unslash( $_POST['okcts_page'] ) ) : 'kalender';
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'sync';
		$slugs   = [
			'kalender'  => Menu::SLUG_DATA,
			'termine'   => Menu::SLUG_DATA,
			'dienste'   => Menu::SLUG_DATA,
			'beitraege' => Menu::SLUG_BEITRAEGE,
			'gruppen'   => Menu::SLUG_GRUPPEN,
		];
		wp_safe_redirect( add_query_arg( array_merge( [
			'page'    => $slugs[ $page ] ?? Menu::SLUG_DATA,
			'section' => $section,
		], $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_sync' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		if ( 'sync_calendars' === $do ) {
			$this->run_sync( 'calendars' );
			return;
		}
		if ( 'sync_events' === $do ) {
			$this->run_sync( 'events' );
			return;
		}
		if ( 'sync_agendas' === $do ) {
			$this->run_sync( 'agendas' );
			return;
		}
		if ( 'sync_groups' === $do ) {
			$this->run_sync( 'groups' );
			return;
		}
		if ( 'sync_posts' === $do ) {
			$this->run_sync( 'posts' );
			return;
		}
		if ( 'sync_service_groups' === $do ) {
			$this->run_sync( 'service_groups' );
			return;
		}
		if ( 'sync_services' === $do ) {
			$this->run_sync( 'services' );
			return;
		}
		$this->back( [ 'okcts_notice' => 'invalid' ] );
	}

	private function run_sync( string $kind ): void {
		// Lock: verhindert parallele/überlappende Syncs (Doppelklick, Cron + manuell).
		if ( get_transient( 'okcts_sync_lock' ) ) {
			set_transient( 'okcts_sync_notice_' . get_current_user_id(), [
				'type'    => 'warning',
				'message' => __( 'Eine Synchronisation läuft bereits – bitte kurz warten.', 'oikode-ct-suite' ),
			], MINUTE_IN_SECONDS );
			$this->back( [ 'okcts_notice' => 'sync_locked' ] );
			return;
		}
		set_transient( 'okcts_sync_lock', 1, 10 * MINUTE_IN_SECONDS );

		$result = match ( $kind ) {
			'calendars'        => ( new CalendarSync() )->sync(),
			'events'           => ( new EventSync() )->sync(),
			'agendas'          => ( new AgendaSync() )->sync(),
			'groups'           => ( new GroupSync() )->sync(),
			'posts'            => ( new \Oikode\CtSuite\Sync\PostSync() )->sync(),
			'service_groups'   => ( new ServiceSync() )->sync_groups(),
			'services'         => ( new ServiceSync() )->sync_services(),
			default            => new \WP_Error( 'unknown_sync', __( 'Unbekannter Sync-Typ.', 'oikode-ct-suite' ) ),
		};

		if ( is_wp_error( $result ) ) {
			SyncState::record_error( $kind, $result->get_error_message() );
			set_transient( 'okcts_sync_notice_' . get_current_user_id(), [
				'type'    => 'error',
				'message' => $result->get_error_message(),
			], MINUTE_IN_SECONDS );
			delete_transient( 'okcts_sync_lock' );
			$this->back( [ 'okcts_notice' => 'sync_error' ] );
			return;
		}

		set_transient( 'okcts_sync_notice_' . get_current_user_id(), [
			'type'    => 'success',
			'message' => $this->format_stats( $kind, $result ),
		], MINUTE_IN_SECONDS );

		delete_transient( 'okcts_sync_lock' );
		$this->back( [ 'okcts_notice' => 'sync_done' ] );
	}

	private function format_stats( string $kind, array $stats ): string {
		if ( 'agendas' === $kind ) {
			return sprintf(
				/* translators: 1: geprüfte Events, 2: Agenden, 3: Ablauf-Einträge, 4: Lieder, 5: Fehler */
				__( '%1$d Termine geprüft, %2$d Abläufe synchronisiert (%3$d Einträge, %4$d Lieder%5$s)', 'oikode-ct-suite' ),
				(int) $stats['events_checked'],
				(int) $stats['agendas_synced'],
				(int) $stats['items_imported'],
				(int) $stats['songs_imported'],
				(int) $stats['errors'] > 0 ? sprintf( ', ' . __( '%d Fehler', 'oikode-ct-suite' ), (int) $stats['errors'] ) : ''
			);
		}

		if ( 'service_groups' === $kind ) {
			return sprintf(
				/* translators: 1: Gesamt, 2: neu, 3: aktualisiert, 4: Fehler */
				__( '%1$d Dienst-Gruppen synchronisiert (%2$d neu, %3$d aktualisiert%4$s)', 'oikode-ct-suite' ),
				(int) $stats['total'],
				(int) $stats['inserted'],
				(int) $stats['updated'],
				(int) $stats['errors'] > 0 ? sprintf( ', ' . __( '%d Fehler', 'oikode-ct-suite' ), (int) $stats['errors'] ) : ''
			);
		}

		if ( 'services' === $kind ) {
			return sprintf(
				/* translators: 1: Gesamt, 2: neu, 3: aktualisiert, 4: übersprungen, 5: Fehler */
				__( '%1$d Dienste synchronisiert (%2$d neu, %3$d aktualisiert, %4$d übersprungen%5$s)', 'oikode-ct-suite' ),
				(int) $stats['total'],
				(int) $stats['inserted'],
				(int) $stats['updated'],
				(int) ( $stats['skipped'] ?? 0 ),
				(int) $stats['errors'] > 0 ? sprintf( ', ' . __( '%d Fehler', 'oikode-ct-suite' ), (int) $stats['errors'] ) : ''
			);
		}

		if ( 'calendars' === $kind ) {
			return sprintf(
				/* translators: 1: Kalendertotal, 2: neue Kalender, 3: aktualisierte Kalender, 4: Fehler */
				__( '%1$d Kalender synchronisiert (%2$d neu, %3$d aktualisiert%4$s)', 'oikode-ct-suite' ),
				(int) $stats['total'],
				(int) $stats['inserted'],
				(int) $stats['updated'],
				(int) $stats['errors'] > 0 ? sprintf( ', ' . __( '%d Fehler', 'oikode-ct-suite' ), (int) $stats['errors'] ) : ''
			);
		}

		return sprintf(
			/* translators: 1: Kalender, 2: Appointments, 3: neue Termine, 4: aktualisierte Termine, 5: übersprungene, 6: zugeordnete Dienste, 7: Fehler */
			__( '%1$d Kalender verarbeitet, %2$d Termine gefunden (%3$d neu, %4$d aktualisiert, %5$d übersprungen%6$s, %7$d Dienste)', 'oikode-ct-suite' ),
			(int) $stats['calendars_processed'],
			(int) $stats['appointments_found'],
			(int) $stats['events_inserted'],
			(int) $stats['events_updated'],
			(int) $stats['events_skipped'],
			(int) ( $stats['services_imported'] ?? 0 ) > 0 ? sprintf( ', ' . __( '%d Dienste', 'oikode-ct-suite' ), (int) $stats['services_imported'] ) : '',
			(int) $stats['errors'] > 0 ? sprintf( ', ' . __( '%d Fehler', 'oikode-ct-suite' ), (int) $stats['errors'] ) : ''
		);
	}

	/** Sync-Notice für die View (wird einmalig ausgelesen). */
	public static function notice(): ?array {
		$key = 'okcts_sync_notice_' . get_current_user_id();
		$n   = get_transient( $key );
		if ( false !== $n ) {
			delete_transient( $key );
		}
		return is_array( $n ) ? $n : null;
	}
}
