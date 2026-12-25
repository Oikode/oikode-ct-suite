<?php
/**
 * ImageHelper: Fallback-Kette für Termin-/Kalender-Bilder.
 *
 * Priorität:
 *   1. Event-Bild (image_attachment_id → image_url)
 *   2. Kalender-Bild (calendar_image_id)
 *   3. Globales Standard-Bild (default_image_id)
 *   4. Gebündeltes Dummy-Bild (assets/images/fallback-event-image.jpg)
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Image;

use Oikode\CtSuite\Api\Connection;

defined( 'ABSPATH' ) || exit;

final class ImageHelper {

	/**
	 * Beste verfügbare Bild-URL.
	 *
	 * @param object|array $event    Event-Row (okct_events) oder Array
	 * @param object|array $calendar Kalender-Row (okct_calendars) oder Array
	 * @param string       $size     WP-Bildgröße für Media-Attachments
	 *                               (z. B. 'medium', 'medium_large', 'large')
	 */
	public static function get_image_url( $event, $calendar = null, string $size = 'large' ): string {
		$event_data = is_array( $event ) ? $event : (array) $event;

		// 1. Event-Bild: erst Media-Attachment, dann externe URL.
		if ( ! empty( $event_data['image_attachment_id'] ) ) {
			$url = wp_get_attachment_image_url( (int) $event_data['image_attachment_id'], $size );
			if ( $url ) {
				return self::normalize_scheme( (string) $url );
			}
		}
		if ( ! empty( $event_data['image_url'] ) ) {
			return self::normalize_scheme( (string) $event_data['image_url'] );
		}

		// 2. Kalender-Bild.
		if ( ! empty( $calendar ) ) {
			$calendar_data = is_array( $calendar ) ? $calendar : (array) $calendar;
			if ( ! empty( $calendar_data['calendar_image_id'] ) ) {
				$url = wp_get_attachment_image_url( (int) $calendar_data['calendar_image_id'], $size );
				if ( $url ) {
					return self::normalize_scheme( (string) $url );
				}
			}
		}

		// 3. Globales Standard-Bild (Einstellung).
		$default_id = (int) Connection::instance()->get( 'default_image_id', 0 );
		if ( $default_id ) {
			$url = wp_get_attachment_image_url( $default_id, $size );
			if ( $url ) {
				return self::normalize_scheme( (string) $url );
			}
		}

		// 4. Dummy-Bild.
		return OKCTS_URL . 'assets/images/fallback-event-image.jpg';
	}

	/**
	 * Gleiche Host wie die Site → Scheme an den aktuellen Request anpassen
	 * (verhindert Mixed-Content, z. B. http-Bild auf https-Seite).
	 */
	private static function normalize_scheme( string $url ): string {
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$url_host  = wp_parse_url( $url, PHP_URL_HOST );
		if ( $site_host && $url_host && 0 === strcasecmp( $site_host, $url_host ) ) {
			return set_url_scheme( $url, is_ssl() ? 'https' : 'http' );
		}
		return $url;
	}
}
