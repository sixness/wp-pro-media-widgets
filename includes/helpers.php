<?php
/**
 * Shared helpers for WP Pro Media Widgets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Vimeo ID from a URL (vimeo.com/123, vimeo.com/123/abcdef, player.vimeo.com/video/123?h=abc).
 *
 * @return array{id:string,hash:string}|null
 */
function wppmw_parse_vimeo( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return null;
	}
	if ( preg_match( '~vimeo\.com/(?:.*?/)?(?:video/)?(\d{5,})(?:/([0-9a-f]{6,}))?~i', $url, $m ) ) {
		$hash = isset( $m[2] ) ? $m[2] : '';
		if ( '' === $hash ) {
			$q = wp_parse_url( $url, PHP_URL_QUERY );
			if ( $q ) {
				parse_str( $q, $qs );
				if ( ! empty( $qs['h'] ) ) {
					$hash = preg_replace( '/[^0-9a-f]/i', '', $qs['h'] );
				}
			}
		}
		return array( 'id' => $m[1], 'hash' => $hash );
	}
	return null;
}

/**
 * YouTube ID from watch?v=, youtu.be/, /shorts/, /embed/, /live/ URLs, or a bare 11-character ID.
 *
 * @return array{id:string,short:bool}|null
 */
function wppmw_parse_youtube( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return null;
	}
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $url ) ) {
		return array( 'id' => $url, 'short' => false );
	}
	if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:shorts|embed|live|v)/|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m ) ) {
		return array( 'id' => $m[1], 'short' => false !== stripos( $url, '/shorts/' ) );
	}
	if ( preg_match( '~youtube\.com/.*[?&]v=([A-Za-z0-9_-]{11})~i', $url, $m ) ) {
		return array( 'id' => $m[1], 'short' => false );
	}
	return null;
}

/**
 * Width/height (and thumbnail) of a video, from the provider's oEmbed, cached (hit 30 days, miss 1 hour).
 *
 * @param string $endpoint oEmbed URL including the encoded video URL.
 * @return array{w:int,h:int,thumb:string}|null
 */
function wppmw_oembed_meta( $endpoint ) {
	$key    = 'wppmw_oe_' . md5( $endpoint );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached['w'] ? $cached : null;
	}
	$res  = wp_remote_get(
		$endpoint,
		array(
			'timeout' => 6,
			'headers' => array( 'Referer' => home_url( '/' ) ),
		)
	);
	$meta = array( 'w' => 0, 'h' => 0, 'thumb' => '' );
	if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! empty( $data['width'] ) && ! empty( $data['height'] ) ) {
			$meta = array(
				'w'     => (int) $data['width'],
				'h'     => (int) $data['height'],
				'thumb' => isset( $data['thumbnail_url'] ) ? esc_url_raw( $data['thumbnail_url'] ) : '',
			);
		}
	}
	set_transient( $key, $meta, $meta['w'] ? 30 * DAY_IN_SECONDS : HOUR_IN_SECONDS );
	return $meta['w'] ? $meta : null;
}

function wppmw_vimeo_meta( $id, $hash = '' ) {
	$video_url = 'https://vimeo.com/' . $id . ( $hash ? '/' . $hash : '' );
	return wppmw_oembed_meta( 'https://vimeo.com/api/oembed.json?width=1920&url=' . rawurlencode( $video_url ) );
}

function wppmw_youtube_meta( $id, $short = false ) {
	$video_url = $short ? 'https://www.youtube.com/shorts/' . $id : 'https://www.youtube.com/watch?v=' . $id;
	return wppmw_oembed_meta( 'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( $video_url ) );
}

/**
 * "9:16", "9/16", "0.5625" or "1080x1920" → width / height as float.
 */
function wppmw_parse_ratio( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return 0;
	}
	if ( preg_match( '/^(\d+(?:\.\d+)?)\s*[:\/x×]\s*(\d+(?:\.\d+)?)$/iu', $value, $m ) && (float) $m[2] > 0 ) {
		return (float) $m[1] / (float) $m[2];
	}
	if ( is_numeric( $value ) && (float) $value > 0 ) {
		return (float) $value;
	}
	return 0;
}

/**
 * What a video URL is: YouTube, Vimeo, or a plain file (MP4/WebM/MOV).
 *
 * @return array{type:string,id:string,hash:string,short:bool,url:string}|null
 */
function wppmw_video_info( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return null;
	}
	$yt = wppmw_parse_youtube( $url );
	if ( $yt && ( false !== stripos( $url, 'youtu' ) || preg_match( '/^[A-Za-z0-9_-]{11}$/', $url ) ) ) {
		return array( 'type' => 'youtube', 'id' => $yt['id'], 'hash' => '', 'short' => $yt['short'], 'url' => $url );
	}
	$vm = wppmw_parse_vimeo( $url );
	if ( $vm ) {
		return array( 'type' => 'vimeo', 'id' => $vm['id'], 'hash' => $vm['hash'], 'short' => false, 'url' => $url );
	}
	if ( preg_match( '~^(https?:)?//|^/~i', $url ) || preg_match( '~\.(mp4|m4v|webm|ogv|mov)(\?|#|$)~i', $url ) ) {
		return array( 'type' => 'file', 'id' => '', 'hash' => '', 'short' => false, 'url' => $url );
	}
	return null;
}

/**
 * Embed URL for a YouTube / Vimeo video.
 *
 * @param array  $v    From wppmw_video_info().
 * @param string $mode "background" = muted, looping, no controls (autoplay / hover);
 *                     "play" = starts with sound and shows the player's controls (click to play, lightbox).
 * @param array  $o    loop (bool), controls (bool), muted (bool) — for "play" mode.
 */
function wppmw_embed_url( $v, $mode = 'background', $o = array() ) {
	$o    = wp_parse_args( $o, array( 'loop' => true, 'controls' => true, 'muted' => false ) );
	$bg   = 'background' === $mode;
	$loop = $bg || $o['loop'];
	if ( 'youtube' === $v['type'] ) {
		$args = array(
			'autoplay'       => 1,
			'mute'           => $bg || $o['muted'] ? 1 : 0,
			'controls'       => $bg || ! $o['controls'] ? 0 : 1,
			'playsinline'    => 1,
			'rel'            => 0,
			'modestbranding' => 1,
			'iv_load_policy' => 3,
			'enablejsapi'    => 1,
		);
		if ( $loop ) {
			$args['loop']     = 1;
			$args['playlist'] = $v['id'];
		}
		if ( $bg ) {
			$args['disablekb'] = 1;
			$args['fs']        = 0;
		}
		return add_query_arg( $args, 'https://www.youtube-nocookie.com/embed/' . $v['id'] );
	}
	$args = $bg
		? array( 'background' => 1, 'autoplay' => 1, 'loop' => 1, 'muted' => 1, 'autopause' => 0 )
		: array( 'autoplay' => 1, 'loop' => $loop ? 1 : 0, 'muted' => $o['muted'] ? 1 : 0, 'controls' => $o['controls'] ? 1 : 0, 'title' => 0, 'byline' => 0, 'portrait' => 0 );
	$args['playsinline'] = 1;
	$args['dnt']         = 1;
	if ( $v['hash'] ) {
		$args['h'] = $v['hash'];
	}
	return add_query_arg( $args, 'https://player.vimeo.com/video/' . $v['id'] );
}

/**
 * Width / height of a YouTube or Vimeo video (cached oEmbed), or 0.
 */
function wppmw_video_ratio( $v ) {
	if ( 'youtube' === $v['type'] ) {
		if ( $v['short'] ) {
			return 9 / 16;
		}
		$m = wppmw_youtube_meta( $v['id'], false );
	} elseif ( 'vimeo' === $v['type'] ) {
		$m = wppmw_vimeo_meta( $v['id'], $v['hash'] );
	} else {
		return 0;
	}
	return $m ? $m['w'] / $m['h'] : 0;
}

/**
 * Raw value of a custom field.
 *
 * Works with plain post meta and the fields of ACF, JetEngine, Meta Box, Pods and similar plugins, which store
 * an image/file field as the attachment ID and a URL/oEmbed field as the URL.
 *
 * @param string $key  Field name (meta key).
 * @param string $from "current" (the post being shown: the page, a single template, or a loop item),
 *                     "post" (a given post ID) or "option" (ACF options page, or a site option).
 * @param int    $post_id For "post".
 * @return mixed
 */
function wppmw_field_raw( $key, $from = 'current', $post_id = 0 ) {
	$key = trim( (string) $key );
	if ( '' === $key ) {
		return '';
	}
	if ( 'option' === $from ) {
		if ( function_exists( 'get_field' ) ) {
			$v = get_field( $key, 'option', false );
			if ( null !== $v && '' !== $v && false !== $v ) {
				return $v;
			}
		}
		$v = get_option( 'options_' . $key, '' );
		return '' !== $v ? $v : get_option( $key, '' );
	}
	$id = 'post' === $from ? (int) $post_id : (int) get_the_ID();
	if ( ! $id ) {
		return '';
	}
	$v = get_post_meta( $id, $key, true );
	if ( ( '' === $v || false === $v ) && function_exists( 'get_field' ) ) {
		$v = get_field( $key, $id, false );
	}
	return $v;
}

/**
 * Normalises a field value to an attachment ID and/or URL.
 * Accepts an ID, a URL, an ACF image/file array, a {id,url} array, or "12,34" (first of a gallery).
 *
 * @return array{id:int,url:string}
 */
function wppmw_field_media( $raw ) {
	$out = array( 'id' => 0, 'url' => '' );
	if ( is_array( $raw ) ) {
		if ( isset( $raw['ID'] ) || isset( $raw['id'] ) ) {
			$out['id'] = (int) ( isset( $raw['ID'] ) ? $raw['ID'] : $raw['id'] );
		}
		if ( ! empty( $raw['url'] ) && is_string( $raw['url'] ) ) {
			$out['url'] = $raw['url'];
		}
		if ( ! $out['id'] && ! $out['url'] ) {
			$first = reset( $raw );
			return false === $first ? $out : wppmw_field_media( $first );
		}
	} elseif ( is_numeric( $raw ) ) {
		$out['id'] = (int) $raw;
	} elseif ( is_string( $raw ) ) {
		$raw = trim( $raw );
		if ( preg_match( '/^\d+(\s*,\s*\d+)+$/', $raw ) ) {
			$out['id'] = (int) $raw;
		} elseif ( '' !== $raw ) {
			$out['url'] = $raw;
			if ( 0 === strpos( $raw, home_url() ) || 0 === strpos( $raw, '/' ) ) {
				$out['id'] = (int) attachment_url_to_postid( $raw );
			}
		}
	}
	if ( $out['id'] && ! $out['url'] ) {
		$out['url'] = (string) wp_get_attachment_url( $out['id'] );
		if ( ! $out['url'] ) {
			$out['id'] = 0;
		}
	}
	return $out;
}

/**
 * A gallery from a custom field: attachment IDs (or URLs) in order.
 *
 * Reads ACF / Meta Box / JetEngine / Pods / post-meta galleries: an array of IDs, ACF image arrays or
 * {id,url} arrays, "12,34,56", one ID per meta row (Meta Box "image_advanced"), or a single image.
 *
 * @param string $key     Field name (meta key).
 * @param string $from    "current", "post" or "option" (see wppmw_field_raw()).
 * @param int    $post_id For "post".
 * @return array<int,array{id:int,url:string}>
 */
function wppmw_field_gallery( $key, $from = 'current', $post_id = 0 ) {
	$raw = wppmw_field_raw( $key, $from, $post_id );

	// Meta Box / Pods can store one image per meta row: get_post_meta( single ) only returns the first.
	if ( 'option' !== $from && ( is_numeric( $raw ) || ( is_string( $raw ) && '' !== $raw && ! preg_match( '/,/', $raw ) ) ) ) {
		$id = 'post' === $from ? (int) $post_id : (int) get_the_ID();
		if ( $id ) {
			$rows = get_post_meta( $id, trim( (string) $key ), false );
			if ( is_array( $rows ) && count( $rows ) > 1 ) {
				$raw = $rows;
			}
		}
	}

	if ( is_string( $raw ) ) {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return array();
		}
		$raw = preg_match( '/^\d+(\s*,\s*\d+)*$/', $raw ) ? array_map( 'trim', explode( ',', $raw ) ) : array( $raw );
	} elseif ( is_numeric( $raw ) ) {
		$raw = array( $raw );
	} elseif ( is_array( $raw ) && ( isset( $raw['ID'] ) || isset( $raw['url'] ) ) && ! isset( $raw[0] ) ) {
		$raw = array( $raw ); // a single ACF image array
	}
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$out = array();
	foreach ( $raw as $item ) {
		$m = wppmw_field_media( $item );
		if ( $m['id'] || $m['url'] ) {
			$out[] = $m;
		}
	}
	return $out;
}

/**
 * Built-in arrow icons, drawn pointing right (next). Strokes / fills use currentColor.
 */
function wppmw_preset_arrow_svg( $style ) {
	$open = '<svg class="wppmw-ico wppmw-ico--%s" viewBox="%s" fill="none" stroke="currentColor" stroke-width="%s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>';
	switch ( $style ) {
		case 'line':
			return sprintf( $open, 'line', '0 0 36 14', '1.2', '<path d="M1 7h33M28 1l6 6-6 6"/>' );
		case 'line-bold':
			return sprintf( $open, 'line', '0 0 36 14', '2', '<path d="M1 7h33M28 1l6 6-6 6"/>' );
		case 'arrow':
			return sprintf( $open, 'square', '0 0 24 24', '1.6', '<path d="M4 12h16M14 6l6 6-6 6"/>' );
		case 'chevron-bold':
			return sprintf( $open, 'square', '0 0 24 24', '2.6', '<path d="M8 3l9 9-9 9"/>' );
		case 'triangle':
			return '<svg class="wppmw-ico wppmw-ico--square" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M7 3.5v17L20 12z"/></svg>';
		case 'circle':
			return sprintf( $open, 'square', '0 0 24 24', '1.2', '<circle cx="12" cy="12" r="11"/><path d="M7 12h10M13 8l4 4-4 4"/>' );
		default: // chevron
			return sprintf( $open, 'square', '0 0 24 24', '1.6', '<path d="M8 3l9 9-9 9"/>' );
	}
}

/**
 * An Elementor ICONS value (icon library or uploaded SVG) as HTML, or "".
 */
function wppmw_icon_html( $icon ) {
	if ( isset( $icon['svg'] ) ) {
		return (string) $icon['svg']; // From Arrows & dots: cleaned when it was uploaded.
	}
	if ( empty( $icon['value'] ) || ! class_exists( '\Elementor\Icons_Manager' ) ) {
		return '';
	}
	ob_start();
	\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
	return trim( (string) ob_get_clean() );
}

/**
 * Previous / next arrow contents: a preset, or the custom icons (the previous one falls back to the next, mirrored).
 *
 * @return array{0:string,1:string}
 */
function wppmw_arrow_pair( $style, $next_icon = array(), $prev_icon = array() ) {
	$next = '';
	$prev = '';
	if ( 'custom' === $style ) {
		$next = wppmw_icon_html( $next_icon );
		$prev = wppmw_icon_html( $prev_icon );
	}
	if ( '' === $next ) {
		$next = wppmw_preset_arrow_svg( 'custom' === $style ? 'chevron' : $style );
	}
	return array( '' !== $prev ? $prev : '<span class="wppmw-mirror">' . $next . '</span>', $next );
}
