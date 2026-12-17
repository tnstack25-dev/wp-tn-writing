<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Credentials {
	private const OPTION_PREFIX = 'tnw_credential_';

	public static function get( string $provider ): string {
		if ( ! isset( Settings::providers()[ $provider ] ) ) {
			return '';
		}
		$payload = get_option( self::OPTION_PREFIX . $provider );
		if ( ! is_string( $payload ) || 0 !== strpos( $payload, 'v1:' ) ) {
			return '';
		}

		$binary = base64_decode( substr( $payload, 3 ), true );
		if ( false === $binary || strlen( $binary ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
			return '';
		}

		try {
			$nonce = substr( $binary, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$value = sodium_crypto_secretbox_open(
				substr( $binary, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
				$nonce,
				self::encryption_key( $provider )
			);
		} catch ( \Exception $error ) {
			return '';
		}
		return self::valid_key( $value ) ? $value : '';
	}

	public static function has_record( string $provider ): bool {
		return isset( Settings::providers()[ $provider ] ) && false !== get_option( self::OPTION_PREFIX . $provider );
	}

	public static function save( string $provider, string $value ) {
		$value = trim( $value, " \t" );
		if ( ! isset( Settings::providers()[ $provider ] ) || ! self::valid_key( $value ) ) {
			return new \WP_Error( 'tnw_invalid_key', __( 'Hãy nhập khóa API hợp lệ, không có khoảng trắng hoặc xuống dòng.', 'tn-writing' ) );
		}

		try {
			$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$secret = sodium_crypto_secretbox( $value, $nonce, self::encryption_key( $provider ) );
		} catch ( \Exception $error ) {
			return new \WP_Error( 'tnw_encrypt_key', __( 'Không thể mã hóa khóa API.', 'tn-writing' ) );
		}

		if ( ! update_option( self::OPTION_PREFIX . $provider, 'v1:' . base64_encode( $nonce . $secret ), false ) ) {
			return new \WP_Error( 'tnw_save_key', __( 'Không thể lưu khóa API vào cơ sở dữ liệu.', 'tn-writing' ) );
		}
		return true;
	}

	public static function remove( string $provider ) {
		if ( ! isset( Settings::providers()[ $provider ] ) ) {
			return new \WP_Error( 'tnw_provider', __( 'Nhà cung cấp AI không hợp lệ.', 'tn-writing' ) );
		}
		if ( self::has_record( $provider ) && ! delete_option( self::OPTION_PREFIX . $provider ) ) {
			return new \WP_Error( 'tnw_remove_key', __( 'Không thể xóa khóa API khỏi cơ sở dữ liệu.', 'tn-writing' ) );
		}
		return true;
	}

	private static function valid_key( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^[\x21-\x7E]{1,2048}$/D', $value );
	}

	private static function encryption_key( string $provider ): string {
		return hash_hkdf( 'sha256', wp_salt( 'auth' ), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'tn-writing:api-key:v1:' . $provider );
	}
}
