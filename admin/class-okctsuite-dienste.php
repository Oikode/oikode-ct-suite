<?php
/**
 * Admin\Dienste: Save-Handler für Dienst-Gruppen- und Dienst-Auswahl.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Sync\ServiceGroupsRepository;
use Oikode\CtSuite\Sync\ServicesRepository;

defined( 'ABSPATH' ) || exit;

final class Dienste {

	private static ?Dienste $instance = null;

	private function __construct() {}

	public static function instance(): Dienste {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_dienste', [ $this, 'handle' ] );
	}

	private function back( array $args = [] ): void {
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'dienste';
		if ( ! in_array( $section, [ 'dienste', 'dienste-importierte', 'sync' ], true ) ) {
			$section = 'dienste';
		}
		wp_safe_redirect( add_query_arg( array_merge( [
			'page'    => Menu::SLUG_DATA,
			'section' => $section,
		], $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okcts_dienste' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		if ( 'save_selection' === $do ) {
			$this->save_selection();
			return;
		}
		$this->back( [ 'okcts_notice' => 'invalid' ] );
	}

	private function save_selection(): void {
		$group_ids   = isset( $_POST['service_group_ids'] ) && is_array( $_POST['service_group_ids'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['service_group_ids'] ) )
			: [];
		$service_ids = isset( $_POST['service_ids'] ) && is_array( $_POST['service_ids'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['service_ids'] ) )
			: [];

		$groups = new ServiceGroupsRepository();
		foreach ( $groups->all() as $group ) {
			$groups->set_selected( (string) $group->service_group_id, in_array( (string) $group->service_group_id, $group_ids, true ) );
		}

		$services = new ServicesRepository();
		foreach ( $services->all() as $service ) {
			$services->set_selected( (string) $service->service_id, in_array( (string) $service->service_id, $service_ids, true ) );
		}

		Connection::instance()->update( [
			'services_persons_enabled' => ! empty( $_POST['services_persons_enabled'] ),
		] );

		$this->back( [ 'okcts_notice' => 'selection_saved' ] );
	}
}
