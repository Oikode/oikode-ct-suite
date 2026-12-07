<?php
/**
 * Admin\Kalender: Save-Handler für Kalender-Auswahl und -Bilder.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Sync\CalendarsRepository;

defined( 'ABSPATH' ) || exit;

final class Kalender {

	private static ?Kalender $instance = null;

	private function __construct() {}

	public static function instance(): Kalender {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_kalender', [ $this, 'handle' ] );
	}

	private function back( array $args = [] ): void {
		$section = isset( $_POST['okcts_section'] ) ? sanitize_key( wp_unslash( $_POST['okcts_section'] ) ) : 'kalender';
		if ( ! in_array( $section, [ 'kalender', 'sync', 'ablauf', 'gruppen' ], true ) ) {
			$section = 'kalender';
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
		check_admin_referer( 'okcts_kalender' );

		$do = isset( $_POST['okcts_do'] ) ? sanitize_key( wp_unslash( $_POST['okcts_do'] ) ) : '';

		if ( 'save_selection' === $do ) {
			$this->save_selection();
			return;
		}
		if ( 'save_ablauf' === $do ) {
			$this->save_ablauf();
			return;
		}
		if ( 'save_groups' === $do ) {
			$this->save_groups();
			return;
		}
		$this->back( [ 'okcts_notice' => 'invalid' ] );
	}

	private function save_groups(): void {
		$selected = isset( $_POST['group_ids'] ) && is_array( $_POST['group_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['group_ids'] ) )
			: [];

		\Oikode\CtSuite\Api\Connection::instance()->update( [
			'groups_enabled' => ! empty( $_POST['groups_enabled'] ),
		] );

		$repo = new \Oikode\CtSuite\Sync\GroupsRepository();
		foreach ( $repo->all() as $group ) {
			$repo->set_selected( (int) $group->group_id, in_array( (int) $group->group_id, $selected, true ) );
		}

		$this->back( [ 'okcts_notice' => 'selection_saved' ] );
	}

	private function save_ablauf(): void {
		$calendars = isset( $_POST['agenda_calendars'] ) && is_array( $_POST['agenda_calendars'] )
			? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['agenda_calendars'] ) ) ) )
			: [];

		\Oikode\CtSuite\Api\Connection::instance()->update( [
			'agenda_enabled'   => ! empty( $_POST['agenda_enabled'] ),
			'agenda_calendars' => $calendars,
			'agenda_include'   => isset( $_POST['agenda_include'] ) ? sanitize_text_field( wp_unslash( $_POST['agenda_include'] ) ) : '',
		] );

		$this->back( [ 'okcts_notice' => 'selection_saved' ] );
	}

	private function save_selection(): void {
		$selected = isset( $_POST['calendar_ids'] ) && is_array( $_POST['calendar_ids'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['calendar_ids'] ) )
			: [];

		// Kalender-Bilder: calendar_images[<ct_id>] = attachment_id (0 = entfernen).
		$images = isset( $_POST['calendar_images'] ) && is_array( $_POST['calendar_images'] )
			? array_map( 'absint', wp_unslash( $_POST['calendar_images'] ) )
			: [];

		$repo = new CalendarsRepository();
		foreach ( $repo->all() as $calendar ) {
			$ct_id = (string) $calendar->calendar_id;
			$repo->set_selected( $ct_id, in_array( $ct_id, $selected, true ) );

			if ( array_key_exists( $ct_id, $images ) ) {
				$repo->set_image( $ct_id, (int) $images[ $ct_id ] );
			}
		}

		$this->back( [ 'okcts_notice' => 'selection_saved' ] );
	}
}
