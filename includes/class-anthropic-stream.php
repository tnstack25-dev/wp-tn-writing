<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Anthropic_Stream {
	public static function decode( string $body ) {
		$frames = preg_split( '/\n[ \t]*\n/', str_replace( array( "\r\n", "\r" ), "\n", $body ) );
		$blocks = array();
		$reason = '';
		foreach ( $frames as $frame ) {
			$event = self::event( $frame );
			$type = $event['type'] ?? '';
			if ( 'error' === $type ) {
				$error_type = $event['error']['type'] ?? '';
				return self::error( is_string( $error_type ) ? $error_type : '' );
			}
			if ( 'message_delta' === $type && is_string( $event['delta']['stop_reason'] ?? null ) ) {
				$reason = $event['delta']['stop_reason'];
			}
			if ( 'message_stop' === $type ) {
				ksort( $blocks, SORT_NUMERIC );
				return array( 'stop_reason' => $reason, 'content' => array( array( 'type' => 'text', 'text' => implode( '', $blocks ) ) ) );
			}

			$index = $event['index'] ?? null;
			if ( ! is_int( $index ) || $index < 0 ) {
				continue;
			}
			$block = $event['content_block'] ?? array();
			$delta = $event['delta'] ?? array();
			if ( 'content_block_start' === $type && 'text' === ( $block['type'] ?? '' ) && is_string( $block['text'] ?? null ) ) {
				$blocks[ $index ] = $block['text'];
			}
			if ( 'content_block_delta' === $type && 'text_delta' === ( $delta['type'] ?? '' ) && is_string( $delta['text'] ?? null ) ) {
				$blocks[ $index ] = ( $blocks[ $index ] ?? '' ) . $delta['text'];
			}
		}
		return new \WP_Error( 'tnw_stream_interrupted', __( 'Luồng phản hồi Nghimmo kết thúc trước khi AI gửi đủ nội dung. Bạn có thể thử lại lượt này.', 'tn-writing' ) );
	}

	private static function event( string $frame ): array {
		$lines = explode( "\n", $frame );
		$payload = array();
		foreach ( $lines as $line ) {
			if ( 0 === strpos( $line, 'data:' ) ) {
				$payload[] = substr( $line, ' ' === ( $line[5] ?? '' ) ? 6 : 5 );
			}
		}
		$event = json_decode( implode( "\n", $payload ), true );
		return is_array( $event ) ? $event : array();
	}

	private static function error( string $type ): \WP_Error {
		if ( in_array( $type, array( 'overloaded_error', 'rate_limit_error', 'api_error' ), true ) ) {
			return new \WP_Error( 'tnw_stream_busy', __( 'Nghimmo báo quá tải hoặc giới hạn lượt gọi trong lúc trả kết quả. Bạn có thể thử lại lượt này.', 'tn-writing' ) );
		}
		if ( in_array( $type, array( 'authentication_error', 'permission_error' ), true ) ) {
			return new \WP_Error( 'tnw_auth', __( 'Nghimmo từ chối khóa API hoặc quyền truy cập model.', 'tn-writing' ) );
		}
		return new \WP_Error( 'tnw_stream_error', __( 'Nghimmo báo lỗi trong lúc trả kết quả. Hãy kiểm tra model đã chọn và thử lại.', 'tn-writing' ) );
	}
}
