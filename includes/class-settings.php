<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Settings {
	const OPTION = 'tnw_settings';

	public static function providers(): array {
		return array(
			'openai'  => array( 'label' => 'OpenAI', 'model' => 'gpt-5-mini' ),
			'claude'  => array( 'label' => 'Claude', 'model' => 'claude-haiku-5-5' ),
			'nghimmo' => array( 'label' => 'Claude (Nghimmo)', 'model' => 'nghi/claude-opus-4.8' ),
			'gemini'  => array( 'label' => 'Gemini', 'model' => 'gemini-3.1-flash-lite' ),
		);
	}

	public static function defaults(): array {
		return array(
			'provider' => 'nghimmo',
			'models'   => array_map( static function ( array $provider ): string {
				return $provider['model'];
			}, self::providers() ),
			'language' => 'Tiếng Việt',
			'voice'    => 'Rõ ràng, chuyên nghiệp, phù hợp độc giả Việt Nam.',
			'words'    => 800,
			'daily'    => 12,
			'enabled'  => 0,
			'start'    => '08:00',
		);
	}

	public static function get(): array {
		$settings = get_option( self::OPTION, array() );
		return array_replace_recursive( self::defaults(), is_array( $settings ) ? $settings : array() );
	}

	public static function register(): void {
		register_setting( 'tnw_settings', self::OPTION, array( 'sanitize_callback' => array( self::class, 'sanitize' ) ) );
	}

	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$safe  = self::defaults();
		if ( is_string( $input['provider'] ?? null ) && isset( self::providers()[ $input['provider'] ] ) ) {
			$safe['provider'] = $input['provider'];
		}
		foreach ( self::providers() as $id => $provider ) {
			$model = sanitize_text_field( $input['models'][ $id ] ?? '' );
			$pattern = 'nghimmo' === $id ? '~^nghi/claude-[a-zA-Z0-9][a-zA-Z0-9._-]{0,86}$~D' : '/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,99}$/D';
			if ( preg_match( $pattern, $model ) ) {
				$safe['models'][ $id ] = $model;
			}
		}
		$safe['language'] = sanitize_text_field( $input['language'] ?? '' ) ?: $safe['language'];
		$safe['voice']    = sanitize_textarea_field( $input['voice'] ?? '' );
		$safe['words']    = min( 2000, max( 200, (int) ( $input['words'] ?? $safe['words'] ) ) );
		$safe['daily']    = min( 100, max( 1, (int) ( $input['daily'] ?? $safe['daily'] ) ) );
		$safe['enabled']  = empty( $input['enabled'] ) ? 0 : 1;
		$start            = sanitize_text_field( $input['start'] ?? '' );
		if ( preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $start ) ) {
			$safe['start'] = $start;
		}
		return $safe;
	}
}
