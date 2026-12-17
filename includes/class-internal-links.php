<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Internal_Links {
	public static function parse( string $input ) {
		$links = array();
		$home = wp_parse_url( home_url() );
		foreach ( preg_split( '/\R/u', trim( $input ) ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$pair = array_map( 'trim', explode( '|', $line, 2 ) );
			$url = $pair[1] ?? '';
			if ( preg_match( '~^/(?!/)~', $url ) ) {
				$url = home_url( $url );
			}
			$parts = wp_parse_url( $url );
			$label = sanitize_text_field( $pair[0] );
			if ( '' === $label || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true )
				|| 0 !== strcasecmp( $parts['host'] ?? '', $home['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] )
				|| ( $parts['port'] ?? null ) !== ( $home['port'] ?? null ) || preg_match( '~[\s\\\\]~u', $url ) ) {
				return new \WP_Error( 'tnw_links', __( 'Mỗi dòng liên kết cần có dạng “Cụm từ | URL nội bộ” và dùng địa chỉ thuộc website này.', 'tn-writing' ) );
			}
			$links[ esc_url_raw( $url ) ] = $label;
		}
		return $links;
	}

	public static function for_draft( string $content, object $job ): string {
		$manual = json_decode( $job->internal_links ?? '[]', true ) ?: array();
		if ( $manual ) {
			return self::insert( $content, $manual );
		}
		global $wpdb;
		$context = mb_strtolower( $job->keyword . ' ' . $job->topic . ' ' . $job->outline_title );
		preg_match_all( '/[\pL\pN]+/u', $context, $matches );
		$terms = array_diff( array_unique( $matches[0] ), explode( ' ', 'và là của có cho với các những một về tại từ trong khi để bạn cách nhất the and for with' ) );
		$conditions = array();
		foreach ( array_slice( $terms, 0, 12 ) as $term ) {
			if ( mb_strlen( $term ) >= 2 ) {
				$conditions[] = $wpdb->prepare( 'post_title LIKE %s', '%' . $wpdb->esc_like( $term ) . '%' );
			}
		}
		if ( ! $conditions ) {
			return $content;
		}
		// Rank by the number of matching title terms before limiting the candidate pool.
		$score = implode( ' + ', array_map( static function ( $condition ) {
			return '(' . $condition . ')';
		}, $conditions ) );
		$candidates = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts}
			WHERE post_type = 'post' AND post_status = 'publish' AND post_password = ''
			AND (" . implode( ' OR ', $conditions ) . ")
			ORDER BY ({$score}) DESC, post_date DESC, ID DESC LIMIT 40" );
		$placed = 0;
		foreach ( $candidates as $post ) {
			$url = get_permalink( $post->ID );
			if ( ! $url || (int) $post->ID === (int) $job->post_id || false !== strpos( $content, esc_url( $url ) ) ) {
				continue;
			}
			// Prefer the full title, then a specific multi-word phrase from it.
			preg_match_all( '/[\pL\pN]+(?:[ \t]+[\pL\pN]+)*/u', $post->post_title, $segments );
			$labels = array( $post->post_title );
			foreach ( $segments[0] as $segment ) {
				$words = preg_split( '/\s+/u', $segment );
				for ( $size = min( 6, count( $words ) ); $size >= 3; --$size ) {
					for ( $i = 0; $i <= count( $words ) - $size; ++$i ) {
						$phrase = array_slice( $words, $i, $size );
						if ( count( array_intersect( array_map( 'mb_strtolower', $phrase ), $terms ) ) >= 2 ) {
							$labels[] = implode( ' ', $phrase );
						}
					}
				}
			}
			foreach ( array_unique( $labels ) as $label ) {
				if ( mb_stripos( $content, $label ) === false ) {
					continue;
				}
				$updated = self::insert( $content, array( $url => $label ), false );
				if ( $updated !== $content ) {
					$content = $updated;
					++$placed;
					break;
				}
			}
			if ( $placed >= 3 ) {
				break;
			}
		}
		return $content;
	}

	public static function insert( string $content, array $links, bool $append_remaining = true ): string {
		if ( ! $links ) {
			return $content;
		}
		$pieces = wp_html_split( $content );
		$remaining = array();
		foreach ( $links as $url => $label ) {
			$anchor = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
			$depth = 0;
			$placed = false;
			foreach ( $pieces as &$piece ) {
				if ( preg_match( '~^<(/?)(?:a|h[1-6])\b~i', $piece, $tag ) ) {
					$depth = max( 0, $depth + ( '' === $tag[1] ? 1 : -1 ) );
				} elseif ( 0 === $depth && '' !== $piece && '<' !== $piece[0] ) {
					$pattern = '~(?<![\pL\pN])' . preg_quote( esc_html( $label ), '~' ) . '(?![\pL\pN])~iu';
					$updated = preg_replace_callback( $pattern, static function ( $match ) use ( $url ) {
						return '<a href="' . esc_url( $url ) . '">' . $match[0] . '</a>';
					}, $piece, 1, $count );
					if ( $count ) {
						$piece = $updated;
						$placed = true;
						break;
					}
				}
			}
			unset( $piece );
			if ( $placed ) {
				$pieces = wp_html_split( implode( '', $pieces ) );
			} elseif ( $append_remaining ) {
				$remaining[] = $anchor;
			}
		}
		return implode( '', $pieces ) . ( $remaining ? '<p>' . esc_html__( 'Xem thêm', 'tn-writing' ) . ' · ' . implode( ' · ', $remaining ) . '</p>' : '' );
	}
}
