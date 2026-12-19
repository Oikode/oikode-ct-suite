<?php
/**
 * Admin\Debug: Log-Viewer-Aktionen (Export als CSV, Löschen).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class Debug {

	private const NONCE = 'okcts_debug';

	private static ?Debug $instance = null;

	private function __construct() {}

	public static function instance(): Debug {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_debug_clear', [ $this, 'handle_clear' ] );
		add_action( 'admin_post_okcts_debug_export', [ $this, 'handle_export' ] );
	}

	private function back( string $notice = '' ): void {
		$args = [ 'page' => Menu::SLUG_DEBUG ];
		if ( '' !== $notice ) {
			$args['okcts_notice'] = $notice;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_clear(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::NONCE );

		Logger::clear_log();
		Logger::info( 'debug', __( 'Log cleared via admin area.', 'oikode-ct-suite' ) );

		$this->back( 'cleared' );
	}

	public function handle_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::NONCE );

		$lines = isset( $_GET['lines'] ) ? max( 1, min( 10000, (int) $_GET['lines'] ) ) : 5000;
		$csv   = Logger::export_csv( $lines );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="oikode-ct-suite-debug-' . gmdate( 'Y-m-d-His' ) . '.csv"' );
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput -- CSV-Export
		exit;
	}
}
