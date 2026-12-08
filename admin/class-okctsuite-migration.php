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
	}

	private function back( array $args = [] ): void {
		wp_safe_redirect( add_query_arg( array_merge( [
			'page' => Menu::SLUG_MIGRATION,
		], $args ), admin_url( 'admin.php' ) ) . '#assistent' );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_migration' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		switch ( $do ) {
			case 'apply_content':
				$ids = isset( $_POST['mig_posts'] ) && is_array( $_POST['mig_posts'] )
					? array_map( 'absint', wp_unslash( $_POST['mig_posts'] ) )
					: [];
				if ( ! $ids ) {
					$this->back( [ 'mig' => 'none_selected' ] );
				}
				$stats = Migrator::apply_content( $ids );
				Migrator::save_report( sprintf(
					"Inhalts-Migration vom %s\n%d Beiträge aktualisiert, %d Shortcodes umgeschrieben, %d übersprungen.\n",
					current_time( 'mysql' ), $stats['updated'], $stats['replacements'], $stats['skipped']
				) );
				$this->back( [
					'mig'    => 'content_done',
					'upd'    => $stats['updated'],
					'repl'   => $stats['replacements'],
					'skip'   => $stats['skipped'],
				] );
				break;

			case 'apply_settings':
				$keys = isset( $_POST['mig_settings'] ) && is_array( $_POST['mig_settings'] )
					? array_map( 'sanitize_key', wp_unslash( $_POST['mig_settings'] ) )
					: [];
				$applied = Migrator::apply_settings( $keys );
				$this->back( [ 'mig' => 'settings_done', 'n' => count( $applied ) ] );
				break;

			case 'revert_post':
				$pid = isset( $_POST['mig_post_id'] ) ? absint( $_POST['mig_post_id'] ) : 0;
				$ok  = $pid ? Migrator::revert_post( $pid ) : false;
				$this->back( [ 'mig' => $ok ? 'reverted' : 'revert_failed' ] );
				break;

			case 'download_report':
				$report = Migrator::get_report();
				header( 'Content-Type: text/plain; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="okcts-migration-report.txt"' );
				echo 'oikode-ct-suite – Migrations-Report' . "\n" . str_repeat( '=', 40 ) . "\n\n";
				echo $report['text'] ?? '(kein Report vorhanden)';
				exit;
		}

		$this->back();
	}
}
