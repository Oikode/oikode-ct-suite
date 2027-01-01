<?php
/**
 * Admin\Migration: Handler für den Migrations-Assistenten (P3c).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Migration\Migrator;

defined( 'ABSPATH' ) || exit;

final class Migration {

	private static ?Migration $instance = null;

	private function __construct() {}

	public static function instance(): Migration {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_migration', [ $this, 'handle' ] );
		add_action( 'admin_post_okcts_migration_dismiss', [ $this, 'dismiss' ] );
		add_action( 'admin_notices', [ $this, 'maybe_banner' ] );
		// Gestagte Auswahl nach dem ersten Sync übernehmen (lazy).
		add_action( 'admin_init', [ $this, 'flush_pending_selection' ] );
	}

	/**
	 * Wendet eine ausstehende Alt-Auswahl an, sobald die okct_*-Tabellen
	 * (nach dem ersten Sync) Daten enthalten.
	 */
	public function flush_pending_selection(): void {
		if ( ! Migrator::selection_pending() ) {
			return;
		}
		$applied = Migrator::flush_selection();
		if ( array_sum( $applied ) ) {
			set_transient( 'okcts_mig_selection_applied', $applied, 300 );
		}
	}

	/**
	 * Migrations-Banner (KONZEPT §6): Alt-Plugin erkannt → Hinweis mit Link
	 * zum Assistenten. Pro Benutzer abweisbar.
	 */
	public function maybe_banner(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), 'okcts_mig_banner_dismissed', true ) ) {
			return;
		}
		if ( ! Migrator::legacy_detected() ) {
			return;
		}
		// Assistent wurde schon ausgeführt – kein Hinweis mehr nötig.
		if ( Migrator::ran_once() ) {
			return;
		}
		// Auf der Migrations-Seite selbst nicht nötig — und wer sie
		// besucht, kennt den Assistenten bereits.
		if ( isset( $_GET['page'] ) && Menu::SLUG_MIGRATION === $_GET['page'] ) {
			Migrator::mark_ran();
			return;
		}
		$mig_url  = admin_url( 'admin.php?page=' . Menu::SLUG_MIGRATION . '#assistent' );
		$dismiss  = wp_nonce_url(
			admin_url( 'admin-post.php?action=okcts_migration_dismiss' ),
			'okcts_migration_dismiss'
		);
		printf(
			'<div class="notice notice-info"><p><strong>%s</strong> %s <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
			esc_html__( 'oikode-ct-suite:', 'oikode-ct-suite' ),
			esc_html__( 'churchtools-suite was detected on this installation.', 'oikode-ct-suite' ),
			esc_url( $mig_url ),
			esc_html__( 'Open migration wizard', 'oikode-ct-suite' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss notice', 'oikode-ct-suite' )
		);
	}

	public function dismiss(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_migration_dismiss' );
		update_user_meta( get_current_user_id(), 'okcts_mig_banner_dismissed', 1 );
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	private function back( array $args = [] ): void {
		wp_safe_redirect( add_query_arg( array_merge( [
			'page' => Menu::SLUG_MIGRATION,
		], $args ), admin_url( 'admin.php' ) ) . '#assistent' );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_migration' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		switch ( $do ) {
			case 'apply_content':
				$ids = isset( $_POST['mig_posts'] ) && is_array( $_POST['mig_posts'] )
					? array_map( 'absint', wp_unslash( $_POST['mig_posts'] ) )
					: [];
				if ( ! $ids ) {
					$this->back( [ 'mig' => 'none_selected', 'wizard' => 1, 'step' => 4 ] );
				}
				$scopes = isset( $_POST['mig_scope'] ) && is_array( $_POST['mig_scope'] )
					? array_intersect( [ 'content', 'elementor' ], array_map( 'sanitize_key', wp_unslash( $_POST['mig_scope'] ) ) )
					: [ 'content', 'elementor' ];
				if ( ! $scopes ) {
					$scopes = [ 'content', 'elementor' ];
				}
				$stats = Migrator::apply_content( $ids, $scopes );
				foreach ( $scopes as $ok_scope ) {
					Migrator::mark_ran( $ok_scope );
				}
				Migrator::save_report( sprintf(
					__( "Content migration from %s (scopes: %s)\n%d posts updated, %d shortcodes/blocks rewritten, %d skipped.\n", 'oikode-ct-suite' ),
					current_time( 'mysql' ), implode( ',', $scopes ), $stats['updated'], $stats['replacements'], $stats['skipped']
				) );
				$from = sanitize_key( wp_unslash( $_POST['mig_from'] ?? 'content' ) );
				$this->back( [
					'mig'    => 'content_done',
					'upd'    => $stats['updated'],
					'repl'   => $stats['replacements'],
					'skip'   => $stats['skipped'],
					'wizard' => 1,
					'step'   => 'elementor' === $from ? 6 : 5,
				] );
				break;

			case 'apply_settings':
				$keys = isset( $_POST['mig_settings'] ) && is_array( $_POST['mig_settings'] )
					? array_map( 'sanitize_key', wp_unslash( $_POST['mig_settings'] ) )
					: [];
				$applied = Migrator::apply_settings( $keys );
				Migrator::mark_ran( 'settings' );
				$from    = sanitize_key( wp_unslash( $_POST['mig_from'] ?? 'settings' ) );
				$steps   = [ 'sel_cal' => 3, 'sel_svc' => 4 ];
				$args    = [ 'mig' => 'settings_done', 'n' => count( $applied ), 'wizard' => 1,
					'step' => $steps[ $from ] ?? 2 ];
				$sel_parts = isset( $_POST['mig_selection'] ) && is_array( $_POST['mig_selection'] )
					? array_map( 'sanitize_key', wp_unslash( $_POST['mig_selection'] ) )
					: [];
				if ( $sel_parts ) {
					$res = Migrator::stage_selection( $sel_parts );
					foreach ( $sel_parts as $ok_part ) {
						Migrator::mark_ran( $ok_part );
					}
					$args['sel'] = $res['staged'];
					$args['sel_applied'] = $res['applied_now'];
				}
				$this->back( $args );
				break;

			case 'apply_postsync':
				$ids   = isset( $_POST['mig_posts'] ) && is_array( $_POST['mig_posts'] )
					? array_map( 'absint', wp_unslash( $_POST['mig_posts'] ) )
					: [];
				$stats = Migrator::apply_postsync( $ids );
				Migrator::mark_ran( 'postsync' );
				Migrator::save_report( sprintf(
					__( "Posts sync migration from %s\n%d posts applied (okct_ctposts + _okcts_post_guid), %d skipped.\n", 'oikode-ct-suite' ),
					current_time( 'mysql' ), $stats['migrated'], $stats['skipped']
				) );
				$this->back( [
					'mig'    => 'postsync_done',
					'upd'    => $stats['migrated'],
					'skip'   => $stats['skipped'],
					'wizard' => 1,
					'step'   => 7,
				] );
				break;

			case 'deactivate_plugins':
				$files = isset( $_POST['mig_plugins'] ) && is_array( $_POST['mig_plugins'] )
					? array_map( 'sanitize_text_field', wp_unslash( $_POST['mig_plugins'] ) )
					: [];
				$n = Migrator::deactivate_legacy( $files );
				Migrator::mark_ran( 'plugins' );
				$this->back( [ 'mig' => 'plugins_done', 'n' => $n, 'wizard' => 1, 'step' => 8 ] );
				break;

			case 'revert_post':
				$pid  = isset( $_POST['mig_post_id'] ) ? absint( $_POST['mig_post_id'] ) : 0;
				$ok   = $pid ? Migrator::revert_post( $pid ) : false;
				$from = sanitize_key( wp_unslash( $_POST['mig_from'] ?? 'content' ) );
				$this->back( [ 'mig' => $ok ? 'reverted' : 'revert_failed', 'wizard' => 1,
					'step' => 'elementor' === $from ? 6 : 5 ] );
				break;

			case 'download_report':
				$report = Migrator::get_report();
				header( 'Content-Type: text/plain; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="okcts-migration-report.txt"' );
				echo __( 'oikode-ct-suite – Migration report', 'oikode-ct-suite' ) . "\n" . str_repeat( '=', 40 ) . "\n\n";
				echo $report['text'] ?? __( '(no report available)', 'oikode-ct-suite' );
				exit;
		}

		$this->back();
	}
}
