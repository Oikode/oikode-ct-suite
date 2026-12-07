<?php
/**
 * ImageImporter: importiert Bilder von der ChurchTools-API in die
 * WordPress-Media-Library.
 *
 * Portiert aus churchtools-suite Image_Importer (Meta-Keys _okcts_*).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Image;

use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

final class ImageImporter {

	/**
	 * Bild von URL herunterladen und als Attachment speichern.
	 *
	 * @return int|\WP_Error Attachment-ID oder Fehler
	 */
	public static function import_image( string $image_url, string $title = '', string $event_id = '', string $filename = '' ) {
		if ( '' === $image_url ) {
			return new \WP_Error( 'empty_url', __( 'Bild-URL ist leer', 'oikode-ct-suite' ) );
		}

		if ( ! filter_var( $image_url, FILTER_VALIDATE_URL ) ) {
			return new \WP_Error( 'invalid_url', __( 'Ungültige Bild-URL', 'oikode-ct-suite' ) );
		}

		// CT liefert transformierte URLs mit Query-Parametern: erst Original,
		// dann Fallback ohne Query.
		$clean_url = strtok( $image_url, '?' );

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$title_filename = '';
		if ( '' !== $title && is_string( $title ) && preg_match( '/\.(jpg|jpeg|png|gif|webp)$/i', $title ) ) {
			$title_filename = $title;
		}
		$url_filename    = self::extract_filename_from_url( $image_url );
		$fallback_base   = '' !== $event_id ? 'ct-event-' . sanitize_file_name( $event_id ) : 'ct-event-' . time();
		$filename_candidate = '' !== $filename ? $filename : ( '' !== $title_filename ? $title_filename : ( '' !== $url_filename ? $url_filename : $fallback_base ) );

		$tmp_file = download_url( $image_url, 300 );

		if ( is_wp_error( $tmp_file ) && $clean_url !== $image_url ) {
			Logger::warning( 'image_import', 'Primärer Download fehlgeschlagen, Fallback ohne Query', [
				'url'   => $image_url,
				'error' => $tmp_file->get_error_message(),
			] );
			$tmp_file = download_url( $clean_url, 300 );
		}

		if ( is_wp_error( $tmp_file ) ) {
			return new \WP_Error(
				'download_failed',
				sprintf( __( 'Fehler beim Herunterladen von %s: %s', 'oikode-ct-suite' ), esc_url( $image_url ), $tmp_file->get_error_message() )
			);
		}

		$file_type = wp_check_filetype_and_ext( $tmp_file, (string) $filename_candidate );

		Logger::debug( 'image_import', sprintf( 'Import %s', $image_url ), [
			'mime' => $file_type['type'] ?: 'EMPTY',
			'ext'  => $file_type['ext'] ?: 'NONE',
			'size' => filesize( $tmp_file ),
		] );

		// Fallback 1: church.tools-URL → MIME per Extension.
		if ( empty( $file_type['type'] ) && false !== strpos( $image_url, 'church.tools' ) ) {
			$parsed    = parse_url( $clean_url, PHP_URL_PATH );
			$extension = strtolower( (string) pathinfo( (string) $parsed, PATHINFO_EXTENSION ) );
			$ext_map   = [
				'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
				'gif' => 'image/gif', 'webp' => 'image/webp',
			];
			if ( isset( $ext_map[ $extension ] ) ) {
				$file_type['type'] = $ext_map[ $extension ];
				$file_type['ext']  = $extension;
			}
		}

		// Fallback 2: Magic Bytes.
		if ( empty( $file_type['type'] ) ) {
			$file_type['type'] = self::detect_image_by_magic_bytes( $tmp_file );
		}

		if ( ! in_array( $file_type['type'], [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ], true ) ) {
			@unlink( $tmp_file );
			return new \WP_Error(
				'invalid_type',
				sprintf( __( 'Nur Bilder (JPG, PNG, GIF, WebP) sind erlaubt. Erhalten: "%s"', 'oikode-ct-suite' ), $file_type['type'] ?: 'UNKNOWN' )
			);
		}

		$target_ext = (string) ( $file_type['ext'] ?? '' );
		if ( '' === $target_ext && ! empty( $file_type['type'] ) ) {
			$target_ext = self::mime_type_to_extension( $file_type['type'] );
		}
		$candidate_ext = strtolower( (string) pathinfo( $filename_candidate, PATHINFO_EXTENSION ) );
		if ( '' === $target_ext && in_array( $candidate_ext, [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ], true ) ) {
			$target_ext = $candidate_ext;
		}
		if ( '' === $target_ext ) {
			$target_ext = 'jpg';
		}

		$filename_base = sanitize_file_name( (string) pathinfo( $filename_candidate, PATHINFO_FILENAME ) );
		if ( '' === $filename_base ) {
			$filename_base = $fallback_base;
		}
		$final_filename = $filename_base . '.' . $target_ext;

		$upload_dir     = wp_upload_dir();
		$unique_filename = wp_unique_filename( $upload_dir['path'], $final_filename );
		$target_file    = trailingslashit( $upload_dir['path'] ) . $unique_filename;

		if ( ! @rename( $tmp_file, $target_file ) ) {
			@unlink( $tmp_file );
			return new \WP_Error( 'move_failed', __( 'Fehler beim Verschieben der Datei', 'oikode-ct-suite' ) );
		}

		$attachment = [
			'post_mime_type' => $file_type['type'],
			'post_title'     => sanitize_text_field( $title ?: $filename_base ),
			'post_content'   => '',
			'post_status'    => 'inherit',
			'post_name'      => sanitize_title( $filename_base ),
		];

		$attachment_id = wp_insert_attachment( $attachment, $target_file );
		if ( is_wp_error( $attachment_id ) ) {
			@unlink( $target_file );
			return $attachment_id;
		}

		$attach_data = wp_generate_attachment_metadata( $attachment_id, $target_file );
		wp_update_attachment_metadata( $attachment_id, $attach_data );

		update_post_meta( $attachment_id, '_okcts_imported_from', $image_url );
		update_post_meta( $attachment_id, '_okcts_event_id', $event_id );

		return $attachment_id;
	}

	/**
	 * CT /images/-URLs liefern ohne Parameter nur 150x150-Thumbnails.
	 * Glide-Parameter (w/h/crop/q) steuern die Ausgabe – crop=original
	 * umgeht den gespeicherten Zuschnitt, w begrenzt die Breite.
	 *
	 * @return string URL mit Glide-Parametern (unverändert für Nicht-CT-URLs)
	 */
	public static function hires_url( string $url, int $width = 2048 ): string {
		if ( ! str_contains( $url, 'church.tools/images/' ) ) {
			return $url;
		}
		return add_query_arg(
			[ 'crop' => 'original', 'w' => $width, 'h' => 'auto', 'q' => 85 ],
			strtok( $url, '?' )
		);
	}

	/**
	 * Lokale Datei in die Mediathek kopieren (z. B. Vorlagen-SVGs).
	 *
	 * @return int|\WP_Error
	 */
	public static function import_local_file( string $source_path, string $title = '', string $slug = '', array $meta = [] ) {
		if ( '' === $source_path || ! file_exists( $source_path ) || ! is_readable( $source_path ) ) {
			return new \WP_Error( 'missing_file', __( 'Lokale Bilddatei nicht gefunden.', 'oikode-ct-suite' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return new \WP_Error( 'upload_dir_error', $upload_dir['error'] );
		}
		if ( ! wp_mkdir_p( $upload_dir['path'] ) ) {
			return new \WP_Error( 'upload_dir_create_failed', __( 'Upload-Verzeichnis konnte nicht erstellt werden.', 'oikode-ct-suite' ) );
		}

		$file_name    = basename( $source_path );
		$target_name  = wp_unique_filename( $upload_dir['path'], sanitize_file_name( $file_name ) );
		$target_file  = trailingslashit( $upload_dir['path'] ) . $target_name;

		if ( ! @copy( $source_path, $target_file ) ) {
			return new \WP_Error( 'copy_failed', __( 'Datei konnte nicht in die Mediathek kopiert werden.', 'oikode-ct-suite' ) );
		}

		$extension = strtolower( (string) pathinfo( $target_file, PATHINFO_EXTENSION ) );
		$mime_map  = [
			'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
			'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
		];
		$mime_type = $mime_map[ $extension ] ?? 'application/octet-stream';

		$attachment = [
			'post_mime_type' => $mime_type,
			'post_title'     => sanitize_text_field( $title ?: pathinfo( $target_name, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
			'post_name'      => sanitize_title( $slug ?: pathinfo( $target_name, PATHINFO_FILENAME ) ),
		];

		$attachment_id = wp_insert_attachment( $attachment, $target_file );
		if ( is_wp_error( $attachment_id ) ) {
			@unlink( $target_file );
			return $attachment_id;
		}

		if ( 'image/svg+xml' !== $mime_type ) {
			$attach_data = wp_generate_attachment_metadata( $attachment_id, $target_file );
			wp_update_attachment_metadata( $attachment_id, $attach_data );
		}

		foreach ( $meta as $meta_key => $meta_value ) {
			update_post_meta( $attachment_id, (string) $meta_key, $meta_value );
		}
		update_post_meta( $attachment_id, '_okcts_local_source_file', $source_path );

		return $attachment_id;
	}

	/** URL eines Attachments. */
	public static function get_image_url( int $attachment_id ): string {
		return (string) wp_get_attachment_url( $attachment_id );
	}

	/**
	 * Existierendes Bild per Quell-URL finden (Dedup für wiederkehrende Termine).
	 */
	public static function find_existing_image_by_url( string $image_url ): int {
		if ( '' === $image_url ) {
			return 0;
		}

		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1",
			'_okcts_imported_from',
			$image_url
		) );
	}

	public static function delete_image( int $attachment_id ): bool {
		if ( $attachment_id <= 0 ) {
			return false;
		}
		wp_delete_attachment( $attachment_id, true );
		return true;
	}

	private static function detect_image_by_magic_bytes( string $file_path ): string {
		if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
			return '';
		}
		$fh = fopen( $file_path, 'rb' );
		if ( ! $fh ) {
			return '';
		}
		$bytes = fread( $fh, 12 );
		fclose( $fh );
		if ( false === $bytes || '' === $bytes ) {
			return '';
		}

		if ( substr( $bytes, 0, 3 ) === "\xFF\xD8\xFF" ) {
			return 'image/jpeg';
		}
		if ( substr( $bytes, 0, 4 ) === "\x89PNG" ) {
			return 'image/png';
		}
		if ( substr( $bytes, 0, 3 ) === 'GIF' ) {
			return 'image/gif';
		}
		if ( substr( $bytes, 0, 4 ) === 'RIFF' && substr( $bytes, 8, 4 ) === 'WEBP' ) {
			return 'image/webp';
		}
		return '';
	}

	private static function extract_filename_from_url( string $url ): string {
		if ( '' === $url ) {
			return '';
		}
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) ) {
			return '';
		}

		$query_name = '';
		if ( ! empty( $parsed['query'] ) ) {
			parse_str( $parsed['query'], $query );
			foreach ( [ 'filename', 'fileName', 'name', 'file', 'download' ] as $key ) {
				if ( ! empty( $query[ $key ] ) && is_string( $query[ $key ] ) ) {
					$query_name = (string) $query[ $key ];
					break;
				}
			}
		}
		if ( '' !== $query_name ) {
			return sanitize_file_name( basename( $query_name ) );
		}
		if ( ! empty( $parsed['path'] ) ) {
			$path_name = basename( (string) $parsed['path'] );
			if ( '' !== $path_name ) {
				return sanitize_file_name( $path_name );
			}
		}
		return '';
	}

	private static function mime_type_to_extension( string $mime_type ): string {
		$map = [
			'image/jpeg' => 'jpg',
			'image/png'  => 'png',
			'image/gif'  => 'gif',
			'image/webp' => 'webp',
		];
		return $map[ $mime_type ] ?? '';
	}
}
