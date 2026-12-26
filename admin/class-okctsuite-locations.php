<?php
/**
 * Locations-Admin: Aktionen für die Orte-Verwaltung
 * (Speichern, Geocoding, Löschen, Neu-Zuordnung der Events).
 *
 * @package Oikode\CtSuite\Admin
 */

namespace Oikode\CtSuite\Admin;

use Oikode\CtSuite\Sync\LocationsRepository;

defined( 'ABSPATH' ) || exit;

final class Locations {

	private static ?Locations $instance = null;

	private function __construct() {}

	public static function instance(): Locations {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'admin_post_okcts_location', [ $this, 'handle' ] );
	}

	/** admin_post: save | geocode | delete | relink. */
	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-ct-suite' ), '', [ 'response' => 403 ] );
		}
		$do = sanitize_key( wp_unslash( $_GET['do'] ?? '' ) );
		$id = (int) ( $_GET['id'] ?? 0 );
		check_admin_referer( 'okcts_location_' . $do . '_' . $id );

		$repo = new LocationsRepository();
		$msg  = '';

		switch ( $do ) {
			case 'save':
				$data = [
					'name'      => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
					'aliases'   => self::parse_aliases( (string) wp_unslash( $_POST['aliases'] ?? '' ), (string) ( $_POST['name'] ?? '' ) ),
					'parent_id' => (int) ( $_POST['parent_id'] ?? 0 ) ?: null,
					'street'    => sanitize_text_field( wp_unslash( $_POST['street'] ?? '' ) ) ?: null,
					'zip'       => sanitize_text_field( wp_unslash( $_POST['zip'] ?? '' ) ) ?: null,
					'city'      => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ) ?: null,
					'country'   => sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ) ?: null,
					'latitude'  => '' !== trim( (string) ( $_POST['latitude'] ?? '' ) ) ? (float) $_POST['latitude'] : null,
					'longitude' => '' !== trim( (string) ( $_POST['longitude'] ?? '' ) ) ? (float) $_POST['longitude'] : null,
					'is_manual' => ! empty( $_POST['is_manual'] ) ? 1 : 0,
				];
				if ( '' === $data['name'] ) {
					$msg = 'err_name';
					break;
				}
				if ( $id > 0 ) {
					$repo->update( $id, $data );
				} else {
					$id = $repo->insert( $data );
				}
				// Kuratierte Adresse in verknüpfte Termine propagieren.
				$n   = $repo->propagate_to_events( $id );
				$msg = 'saved_' . $n;
				break;

			case 'geocode':
				$res = $repo->geocode( $id );
				if ( is_wp_error( $res ) ) {
					$msg = 'err_geo';
				} else {
					$repo->propagate_to_events( $id );
					$msg = 'geocoded';
				}
				break;

			case 'delete':
				if ( $id > 0 ) {
					$repo->delete( $id );
					$msg = 'deleted';
				}
				break;

			case 'bulk_delete':
				$n = 0;
				foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) as $bid ) {
					if ( $bid > 0 ) {
						$repo->delete( $bid );
						$n++;
					}
				}
				$msg = 'bulk_deleted_' . $n;
				break;

			case 'relink':
				$n   = $repo->relink_events();
				$msg = 'relinked_' . $n;
				break;

			default:
				wp_die( esc_html__( 'Invalid request.', 'oikode-ct-suite' ), '', [ 'response' => 400 ] );
		}

		wp_safe_redirect( add_query_arg(
			[ 'page' => Menu::SLUG_ORTE, 'okcts_loc_msg' => $msg ],
			admin_url( 'admin.php' )
		) );
		exit;
	}

	/** Aktions-URL für die View (save|geocode|delete|relink). */
	public static function action_url( string $do, int $id = 0 ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=okcts_location&do=' . $do . '&id=' . $id ),
			'okcts_location_' . $do . '_' . $id
		);
	}

	/** Textarea (eine Zeile pro Alias) → JSON-Array; Name selbst nie als Alias. */
	private static function parse_aliases( string $raw, string $name ): ?string {
		$aliases = [];
		foreach ( preg_split( '/\r?\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line && LocationsRepository::normalize( $line ) !== LocationsRepository::normalize( $name ) ) {
				$aliases[] = $line;
			}
		}
		return $aliases ? wp_json_encode( array_values( array_unique( $aliases ) ) ) : null;
	}
}
