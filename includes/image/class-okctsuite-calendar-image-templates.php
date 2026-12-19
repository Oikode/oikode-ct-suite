<?php
/**
 * CalendarImageTemplates: gebündelte Vorlagenbilder für Kalender.
 *
 * Portiert aus churchtools-suite Calendar_Image_Templates.
 * Die SVGs liegen in assets/images/calendar-templates/ und werden beim
 * ersten Abruf in die Mediathek importiert.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Image;

defined( 'ABSPATH' ) || exit;

final class CalendarImageTemplates {

	private const OPTION_KEY = 'ok_ctsuite_calendar_template_images';

	/**
	 * Alle Vorlagen; stellt sicher, dass sie in der Mediathek existieren.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_templates(): array {
		$definitions = self::get_template_definitions();
		$stored_ids  = get_option( self::OPTION_KEY, [] );
		$templates   = [];

		foreach ( $definitions as $definition ) {
			$key            = $definition['key'];
			$attachment_id  = isset( $stored_ids[ $key ] ) ? absint( $stored_ids[ $key ] ) : 0;

			if ( $attachment_id <= 0 || ! get_post( $attachment_id ) ) {
				$attachment_id = self::ensure_template_attachment( $definition );
				if ( $attachment_id > 0 ) {
					$stored_ids[ $key ] = $attachment_id;
				}
			}

			$templates[] = [
				'key'           => $key,
				'name'          => $definition['name'],
				'description'   => $definition['description'],
				'attachment_id' => $attachment_id,
				'image_url'     => $attachment_id ? wp_get_attachment_url( $attachment_id ) : '',
				'preview_url'   => OKCTS_URL . $definition['relative_path'],
				'copyright'     => $definition['copyright'],
			];
		}

		update_option( self::OPTION_KEY, $stored_ids, false );
		return $templates;
	}

	/** @return array<int,array<string,string>> */
	private static function get_template_definitions(): array {
		return [
			[
				'key'            => 'gottesdienst',
				'name'           => __( 'Service', 'oikode-ct-suite' ),
				'description'    => __( 'Festive template with a calm liturgical look.', 'oikode-ct-suite' ),
				'relative_path'  => 'assets/images/calendar-templates/gottesdienst.svg',
				'copyright'      => 'Oikode CT Suite – frei verwendbar',
			],
			[
				'key'            => 'jugend',
				'name'           => __( 'Youth', 'oikode-ct-suite' ),
				'description'    => __( 'Dynamic template for youth nights and teens.', 'oikode-ct-suite' ),
				'relative_path'  => 'assets/images/calendar-templates/jugend.svg',
				'copyright'      => 'Oikode CT Suite – frei verwendbar',
			],
			[
				'key'            => 'kinder',
				'name'           => __( 'Kids', 'oikode-ct-suite' ),
				'description'    => __( 'Friendly, colorful and slightly playful.', 'oikode-ct-suite' ),
				'relative_path'  => 'assets/images/calendar-templates/kinder.svg',
				'copyright'      => 'Oikode CT Suite – frei verwendbar',
			],
			[
				'key'            => 'gebet',
				'name'           => __( 'Prayer', 'oikode-ct-suite' ),
				'description'    => __( 'Clear and calm for prayer evenings.', 'oikode-ct-suite' ),
				'relative_path'  => 'assets/images/calendar-templates/gebet.svg',
				'copyright'      => 'Oikode CT Suite – frei verwendbar',
			],
			[
				'key'            => 'bibelkreis',
				'name'           => __( 'Bible study', 'oikode-ct-suite' ),
				'description'    => __( 'Subtle template with book imagery.', 'oikode-ct-suite' ),
				'relative_path'  => 'assets/images/calendar-templates/bibelkreis.svg',
				'copyright'      => 'Oikode CT Suite – frei verwendbar',
			],
			[
				'key'            => 'gemeinschaft',
				'name'           => __( 'Community', 'oikode-ct-suite' ),
				'description'    => __( 'General template for meetings and groups.', 'oikode-ct-suite' ),
				'relative_path'  => 'assets/images/calendar-templates/gemeinschaft.svg',
				'copyright'      => 'Oikode CT Suite – frei verwendbar',
			],
		];
	}

	private static function ensure_template_attachment( array $definition ): int {
		$source_path = OKCTS_DIR . $definition['relative_path'];
		if ( ! file_exists( $source_path ) ) {
			return 0;
		}

		$meta = [
			'_okcts_template_key'    => $definition['key'],
			'_okcts_template_notice' => $definition['copyright'],
		];

		$attachment_id = ImageImporter::import_local_file(
			$source_path,
			$definition['name'],
			'okcts-template-' . $definition['key'],
			$meta
		);

		return is_wp_error( $attachment_id ) ? 0 : absint( $attachment_id );
	}
}
