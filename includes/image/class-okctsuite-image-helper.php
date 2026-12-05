<?php
/**
 * ImageHelper: Fallback-Kette für Termin-/Kalender-Bilder.
 *
 * Priorität:
 *   1. Event-Bild (image_attachment_id → image_url)
 *   2. Kalender-Bild (calendar_image_id)
 *   3. Gebündeltes Dummy-Bild (assets/images/fallback-event-image.jpg)
 *
 * Portiert aus churchtools-suite Image_Helper (ohne globales
 * Fallback-Bild – das wurde bewusst weggelassen).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Image;

defined( 'ABSPATH' ) || exit;

final class ImageHelper {

	/**
	 * Beste verfügbare Bild-URL.
	 *
	 * @param object|array $event    Event-Row (okct_events) oder Array
	 * @param object|array $calendar Kalender-Row (okct_calendars) oder Array
	 */
	public static function get_image_url( $event, $calendar = null ): string {
		$event_data = is_array( $event ) ? $event : (array) $event;

		// 1. Event-Bild: erst Media-Attachment, dann externe URL.
		if ( ! empty( $event_data['image_attachment_id'] ) ) {
			$url = wp_get_attachment_url( (int) $event_data['image_attachment_id'] );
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
				$url = wp_get_attachment_url( (int) $calendar_data['calendar_image_id'] );
				if ( $url ) {
					return self::normalize_scheme( (string) $url );
				}
			}
		}

		// 3. Dummy-Bild.
		return OKCTS_URL . 'assets/images/fallback-event-image.jpg';
	}

	/**
	 * Bild-URL als HTML-img-Tag.
	 *
	 * @param array $img_attrs Zusätzliche Attribute (class, width, …)
	 */
	public static function render_image_with_fallback( $event, $calendar = null, array $img_attrs = [] ): string {
		$event_data = is_array( $event ) ? $event : (array) $event;
		$alt        = (string) ( $event_data['title'] ?? 'Termin' );
		$url        = self::get_image_url( $event, $calendar );

		$attributes = array_merge( [
			'src'     => esc_url( $url ),
			'alt'     => esc_attr( $alt ),
			'loading' => 'lazy',
		], $img_attrs );

		$html = '<img';
		foreach ( $attributes as $key => $value ) {
			if ( '' !== (string) $value ) {
				$html .= sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( $value ) );
			}
		}
		return $html . '>';
	}

	/** CSS background-image mit Fallback-Kette. */
	public static function get_background_css( $event, $calendar = null ): string {
		return sprintf( 'background-image: url("%s");', esc_url( self::get_image_url( $event, $calendar ) ) );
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
