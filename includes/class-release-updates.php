<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Release_Updates {
	private const REPO = 'tnstack25-dev/wp-tn-writing';

	public static function check( $update, array $plugin, string $file ) {
		if ( $file !== plugin_basename( dirname( __DIR__ ) . '/tn-writing.php' ) ) {
			return $update;
		}
		$response = wp_remote_get( 'https://api.github.com/repos/' . self::REPO . '/releases/latest', array(
			'timeout' => 8,
			'headers' => array( 'Accept' => 'application/vnd.github+json' ),
		) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return $update;
		}
		$release = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $release['draft'] ) || ! empty( $release['prerelease'] )
			|| ! preg_match( '/^v?(\d+\.\d+\.\d+)$/D', $release['tag_name'] ?? '', $tag ) ) {
			return $update;
		}
		$page = 'https://github.com/' . self::REPO;
		$package = $page . '/releases/download/' . $tag[0] . '/tn-writing.zip';
		foreach ( $release['assets'] ?? array() as $asset ) {
			if ( 'uploaded' === ( $asset['state'] ?? '' ) && $package === ( $asset['browser_download_url'] ?? '' ) ) {
				return array(
					'id'      => $page,
					'slug'    => 'tn-writing',
					'version' => $tag[1],
					'url'     => $page . '/releases/tag/' . $tag[0],
					'package' => $package,
				);
			}
		}
		return $update;
	}
}
