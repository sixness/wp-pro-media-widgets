<?php
/**
 * Updates from GitHub Releases for WP Pro Media Widgets for Elementor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ===========================================================================
 * Updates from GitHub Releases
 * Publish a release tagged vX.Y.Z with a wp-pro-media-widgets.zip asset and every
 * site shows "Update now" on the Plugins page.
 * ======================================================================== */

/**
 * Latest release info, cached. Returns array( version, package, url, notes, published ) or null.
 */
function wppmw_github_latest( $force = false ) {
	$cache_key = 'wppmw_github_release';
	if ( ! $force ) {
		$cached = get_site_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}
	}

	$response = wp_remote_get( 'https://api.github.com/repos/' . WPPMW_GITHUB_REPO . '/releases/latest', array(
		'timeout' => 10,
		'headers' => array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'WP-Pro-Media-Widgets/' . WPPMW_VERSION . '; ' . home_url(),
		),
	) );

	$data = null;
	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $json ) && ! empty( $json['tag_name'] ) && empty( $json['draft'] ) && empty( $json['prerelease'] ) ) {
			$package = '';
			foreach ( (array) ( $json['assets'] ?? array() ) as $asset ) {
				if ( isset( $asset['name'], $asset['browser_download_url'] ) && 'wp-pro-media-widgets.zip' === $asset['name'] ) {
					$package = $asset['browser_download_url'];
					break;
				}
			}
			if ( $package ) {
				$data = array(
					'version'   => ltrim( (string) $json['tag_name'], 'vV' ),
					'package'   => $package,
					'url'       => (string) ( $json['html_url'] ?? 'https://github.com/' . WPPMW_GITHUB_REPO ),
					'notes'     => (string) ( $json['body'] ?? '' ),
					'published' => (string) ( $json['published_at'] ?? '' ),
				);
			}
		}
	}

	// Cache 6 hours on success, 1 hour on failure (GitHub allows 60 anonymous requests/hour).
	set_site_transient( $cache_key, $data ? $data : array( 'version' => '' ), $data ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $data;
}

// WordPress 5.8+ asks this filter for plugins whose "Update URI" host is github.com.
add_filter( 'update_plugins_github.com', function ( $update, $plugin_data, $plugin_file ) {
	if ( plugin_basename( WPPMW_FILE ) !== $plugin_file ) {
		return $update;
	}
	$release = wppmw_github_latest();
	if ( ! $release ) {
		return $update;
	}
	return array(
		'id'           => 'https://github.com/' . WPPMW_GITHUB_REPO,
		'slug'         => 'wp-pro-media-widgets',
		'version'      => $release['version'],
		'url'          => 'https://github.com/' . WPPMW_GITHUB_REPO,
		'package'      => $release['package'],
		'requires'     => '6.0',
		'requires_php' => '7.4',
	);
}, 10, 3 );

// "View details" popup on the Plugins / Updates screens.
add_filter( 'plugins_api', function ( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'wp-pro-media-widgets' !== $args->slug ) {
		return $result;
	}
	$release = wppmw_github_latest();
	$notes   = $release ? $release['notes'] : '';
	return (object) array(
		'name'          => 'WP Pro Media Widgets for Elementor',
		'slug'          => 'wp-pro-media-widgets',
		'version'       => $release ? $release['version'] : WPPMW_VERSION,
		'author'        => '<a href="https://github.com/' . esc_attr( WPPMW_GITHUB_REPO ) . '">WP Pro Design</a>',
		'homepage'      => 'https://github.com/' . WPPMW_GITHUB_REPO,
		'requires'      => '6.0',
		'requires_php'  => '7.4',
		'last_updated'  => $release ? $release['published'] : '',
		'download_link' => $release ? $release['package'] : '',
		'sections'      => array(
			'description' => '<p>Media widgets for Elementor: <strong>Justified Media Carousel</strong> (images and videos at one height, each as wide as its own ratio, infinite loop) and <strong>Media Box</strong> (an image or video sized by width, height or aspect ratio per device, with autoplay / hover / click-to-play, link or lightbox, and custom-field sources).</p>',
			'changelog'   => $notes ? wpautop( esc_html( $notes ) ) : '<p>See <a href="https://github.com/' . esc_attr( WPPMW_GITHUB_REPO ) . '/releases">GitHub Releases</a>.</p>',
		),
	);
}, 10, 3 );

// Make sure the updated files land in the same folder, whatever the zip's top folder is called.
add_filter( 'upgrader_source_selection', function ( $source, $remote_source, $upgrader, $hook_extra = array() ) {
	global $wp_filesystem;
	if ( empty( $hook_extra['plugin'] ) || plugin_basename( WPPMW_FILE ) !== $hook_extra['plugin'] || ! $wp_filesystem ) {
		return $source;
	}
	$wanted = trailingslashit( $remote_source ) . 'wp-pro-media-widgets/';
	if ( untrailingslashit( $source ) === untrailingslashit( $wanted ) ) {
		return $source;
	}
	return $wp_filesystem->move( $source, $wanted, true ) ? $wanted : $source;
}, 10, 4 );

add_action( 'upgrader_process_complete', function () {
	delete_site_transient( 'wppmw_github_release' );
} );

// "Check for updates" link under the plugin name.
add_filter( 'plugin_row_meta', function ( $meta, $file ) {
	if ( plugin_basename( WPPMW_FILE ) === $file && current_user_can( 'update_plugins' ) ) {
		$url    = wp_nonce_url( admin_url( 'plugins.php?wppmw_check_update=1' ), 'wppmw_check_update' );
		$meta[] = '<a href="' . esc_url( $url ) . '">Check for updates</a>';
	}
	return $meta;
}, 20, 2 );

add_action( 'admin_init', function () {
	if ( empty( $_GET['wppmw_check_update'] ) || ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	check_admin_referer( 'wppmw_check_update' );
	delete_site_transient( 'wppmw_github_release' );
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	wp_safe_redirect( admin_url( 'plugins.php?wppmw_checked=1' ) );
	exit;
} );

add_action( 'admin_notices', function () {
	if ( empty( $_GET['wppmw_checked'] ) ) {
		return;
	}
	$release = wppmw_github_latest();
	if ( $release && version_compare( $release['version'], WPPMW_VERSION, '>' ) ) {
		$msg = 'WP Pro Media Widgets for Elementor ' . esc_html( $release['version'] ) . ' is available — use "Update now" below.';
	} else {
		$msg = 'WP Pro Media Widgets for Elementor is up to date (' . esc_html( WPPMW_VERSION ) . ').';
	}
	echo '<div class="notice notice-info is-dismissible"><p>' . $msg . '</p></div>';
} );
