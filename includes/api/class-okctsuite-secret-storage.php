<?php
/**
 * SecretStorage: AES-256-CBC-Verschlüsselung für Secrets in Options.
 * Schlüsselmaterial aus WP-Salts – kein Klartext in der DB.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Api;

defined( 'ABSPATH' ) || exit;

final class SecretStorage {

	private const PREFIX = 'okenc:v1:';

	public static function encrypt( string $plaintext ): string {
		$plaintext = trim( $plaintext );
		if ( '' === $plaintext || self::is_encrypted( $plaintext ) ) {
			return $plaintext;
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return $plaintext;
		}

		$cipher = 'aes-256-cbc';
		$iv_len = (int) openssl_cipher_iv_length( $cipher );
		if ( $iv_len <= 0 ) {
			return $plaintext;
		}

		try {
			$iv = random_bytes( $iv_len );
		} catch ( \Exception $e ) {
			$iv = openssl_random_pseudo_bytes( $iv_len );
		}
		if ( ! is_string( $iv ) || strlen( $iv ) !== $iv_len ) {
			return $plaintext;
		}

		$encrypted = openssl_encrypt( $plaintext, $cipher, self::get_key(), OPENSSL_RAW_DATA, $iv );
		if ( ! is_string( $encrypted ) || '' === $encrypted ) {
			return $plaintext;
		}

		return self::PREFIX . base64_encode( $iv . $encrypted );
	}

	public static function decrypt( string $stored ): string {
		$stored = trim( $stored );
		if ( '' === $stored ) {
			return '';
		}
		if ( ! self::is_encrypted( $stored ) ) {
			// Rückwärtskompatibilität: alte Klartext-Werte.
			return $stored;
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$cipher = 'aes-256-cbc';
		$iv_len = (int) openssl_cipher_iv_length( $cipher );
		$payload = substr( $stored, strlen( self::PREFIX ) );
		$raw     = base64_decode( $payload, true );
		if ( $iv_len <= 0 || ! is_string( $raw ) || strlen( $raw ) <= $iv_len ) {
			return '';
		}

		$plaintext = openssl_decrypt(
			substr( $raw, $iv_len ),
			$cipher,
			self::get_key(),
			OPENSSL_RAW_DATA,
			substr( $raw, 0, $iv_len )
		);
		return is_string( $plaintext ) ? $plaintext : '';
	}

	public static function is_encrypted( string $value ): bool {
		return 0 === strpos( $value, self::PREFIX );
	}

	private static function get_key(): string {
		$material = AUTH_KEY . '|' . SECURE_AUTH_KEY . '|' . NONCE_SALT . '|' . wp_salt( 'auth' );
		return hash( 'sha256', $material, true );
	}
}
