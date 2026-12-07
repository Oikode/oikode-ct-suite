<?php
/**
 * Admin\Gruppen: Save-Handler für die Gruppen-Modul-Konfiguration.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Sync\GroupsRepository;

defined( 'ABSPATH' ) || exit;

final class Gruppen {

	private static ?Gruppen $instance = null;

	private function __construct() {}

	public static function instance(): Gruppen {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_gruppen', [ $this, 'handle' ] );
	}

	private function back( array $args = [] ): void {
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'konfiguration';
		if ( ! in_array( $section, [ 'konfiguration', 'liste' ], true ) ) {
			$section = 'konfiguration';
		}
		wp_safe_redirect( add_query_arg( array_merge( [
			'page'    => Menu::SLUG_GRUPPEN,
			'section' => $section,
		], $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_gruppen' );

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

		( new \Oikode\CtSuite\Sync\GroupPersonsRepository() )->clear_all();
		( new \Oikode\CtSuite\Sync\GroupsRepository() )->clear_all();

		$this->back( [ 'okcts_notice' => 'data_deleted' ] );
	}

	private function save_config(): void {
		$was_enabled = ! empty( Connection::instance()->settings()['groups_enabled'] );

		$selected = isset( $_POST['group_ids'] ) && is_array( $_POST['group_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['group_ids'] ) )
			: [];

		$new_enabled = ! empty( $_POST['groups_enabled'] );

		Connection::instance()->update( [
			'groups_enabled'         => $new_enabled,
			'groups_persons_enabled' => ! empty( $_POST['groups_persons_enabled'] ),
		] );

		$repo = new GroupsRepository();
		foreach ( $repo->all() as $group ) {
			$repo->set_selected( (int) $group->group_id, in_array( (int) $group->group_id, $selected, true ) );
		}

		$args = [ 'okcts_notice' => 'settings_saved' ];

		// Bei Deaktivierung mit Bestandsdaten: Rückfrage „löschen oder behalten?".
		if ( $was_enabled && ! $new_enabled && $repo->count() > 0 ) {
			$args['cleanup_ask'] = '1';
		}

		$this->back( $args );
	}
}
