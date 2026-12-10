<?php
/**
 * Admin\Beitraege: Save-Handler für die Beitrags-Modul-Konfiguration.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Connection;

defined( 'ABSPATH' ) || exit;

final class Beitraege {

	private static ?Beitraege $instance = null;

	private function __construct() {}

	public static function instance(): Beitraege {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_beitraege', [ $this, 'handle' ] );
	}

	private function back( array $args = [] ): void {
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'konfiguration';
		if ( ! in_array( $section, [ 'konfiguration', 'liste' ], true ) ) {
			$section = 'konfiguration';
		}
		wp_safe_redirect( add_query_arg( array_merge( [
			'page'    => Menu::SLUG_BEITRAEGE,
			'section' => $section,
		], $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_beitraege' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		if ( 'save_config' === $do ) {
			$this->save_config();
			return;
		}
		if ( 'cleanup_data' === $do ) {
			$this->cleanup_data();
			return;
		}
		$this->back( [ 'okcts_notice' => 'invalid' ] );
	}

	/** Bestätigte Datenentfernung nach Deaktivierung (cleanup_ask-Dialog). */
	private function cleanup_data(): void {
		$decision = isset( $_POST['cleanup_decision'] ) ? sanitize_key( wp_unslash( $_POST['cleanup_decision'] ) ) : '';

		if ( 'delete' !== $decision ) {
			$this->back( [ 'okcts_notice' => 'data_kept' ] );
		}

		$repo = new \Oikode\CtSuite\Sync\CtPostsRepository();
		foreach ( $repo->all() as $row ) {
			if ( $row->wp_post_id ) {
				// Endgültig löschen (kein Papierkorb): Die Beiträge sind CT-
				// Repliken – ein erneuter Sync stellt alles wieder her.
				wp_delete_post( (int) $row->wp_post_id, true );
			}
		}
		$repo->clear_all();

		$this->back( [ 'okcts_notice' => 'data_deleted' ] );
	}

	private function save_config(): void {
		$was_enabled = ! empty( Connection::instance()->settings()['posts_enabled'] );

		$group_ids = isset( $_POST['posts_group_ids'] ) && is_array( $_POST['posts_group_ids'] )
			? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['posts_group_ids'] ) ) ) )
			: [];

		$target = isset( $_POST['posts_target_type'] ) ? sanitize_key( wp_unslash( $_POST['posts_target_type'] ) ) : 'cpt';
		if ( ! in_array( $target, [ 'cpt', 'post', 'page' ], true ) ) {
			$target = 'cpt';
		}

		$new_enabled = ! empty( $_POST['posts_enabled'] );

		$cat_ids = isset( $_POST['posts_category_ids'] ) && is_array( $_POST['posts_category_ids'] )
			? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['posts_category_ids'] ) ) ) )
			: [];

		Connection::instance()->update( [
			'posts_enabled'     => $new_enabled,
			'posts_target_type' => $target,
			'posts_group_ids'   => $group_ids,
			'posts_category_ids' => $cat_ids,
		] );

		$args = [ 'okcts_notice' => 'settings_saved' ];

		// Bei Deaktivierung mit Bestandsdaten: Rückfrage „löschen oder behalten?".
		if ( $was_enabled && ! $new_enabled && ( new \Oikode\CtSuite\Sync\CtPostsRepository() )->count_total() > 0 ) {
			$args['cleanup_ask'] = '1';
		}

		$this->back( $args );
	}
}
