<?php
/**
 * 1.15.0 made the widgets' own colours light. Pages built before keep the look they have: the old
 * dark colours that a widget took by itself are written into its settings, once, on the first
 * request after the update. From then on they can be changed in Elementor like any other colour.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'wppmw_keep_old_colours', 99 );

function wppmw_keep_old_colours() {
	// add_option() is false when the option is there already, so this runs for one request only.
	if ( get_option( 'wppmw_light' ) || ! add_option( 'wppmw_light', WPPMW_VERSION ) ) {
		return;
	}
	global $wpdb;
	$names = array( 'interactive-map', 'timeline-slider', 'animated-menu', 'scroll-scenes', 'media-box' );
	$like  = array();
	foreach ( $names as $n ) {
		$like[] = $wpdb->prepare( 'm.meta_value LIKE %s', '%' . $wpdb->esc_like( '"wppmw-' . $n . '"' ) . '%' );
	}
	$ids = $wpdb->get_col( "SELECT DISTINCT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_elementor_data' AND p.post_type <> 'revision' AND (" . implode( ' OR ', $like ) . ')' ); // phpcs:ignore WordPress.DB -- prepared above.
	foreach ( $ids as $id ) {
		$data = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
		if ( ! is_array( $data ) ) {
			continue;
		}
		$new  = wppmw_old_colours_in( $data );
		$json = $new === $data ? '' : wp_json_encode( $new );
		if ( ! $json ) {
			continue;
		}
		update_metadata( 'post', $id, '_elementor_data', wp_slash( $json ) );
		delete_metadata( 'post', $id, '_elementor_css' ); // Elementor writes the page's CSS file again.
		delete_metadata( 'post', $id, '_elementor_element_cache' );
		clean_post_cache( $id );
	}
}

function wppmw_old_colours_in( $els ) {
	foreach ( $els as $k => $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		if ( ! empty( $el['widgetType'] ) && 0 === strpos( $el['widgetType'], 'wppmw-' ) ) {
			$els[ $k ]['settings'] = wppmw_old_colours( substr( $el['widgetType'], 6 ), isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array() );
		}
		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			$els[ $k ]['elements'] = wppmw_old_colours_in( $el['elements'] );
		}
	}
	return $els;
}

/** The settings of one widget, with the colours it had by itself before 1.15.0. */
function wppmw_old_colours( $slug, $s ) {
	$has = function ( $key ) use ( &$s ) {
		return ! empty( $s[ $key ] ) || ! empty( $s['__globals__'][ $key ] ) || ! empty( $s['__dynamic__'][ $key ] );
	};
	$add = function ( $list ) use ( &$s, $has ) {
		foreach ( $list as $key => $value ) {
			if ( ! $has( $key ) ) {
				$s[ $key ] = $value;
			}
		}
	};
	switch ( $slug ) {
		case 'interactive-map':
			$add(
				array(
					'card_bg'      => '#111111',
					'card_padding' => array( 'unit' => 'px', 'top' => '52', 'right' => '32', 'bottom' => '34', 'left' => '32', 'isLinked' => false ),
					'card_align'   => 'center',
					'label_color'  => 'rgba(245,245,245,0.6)',
					'title_color'  => '#C9AE73',
					'text_color'   => 'rgba(245,245,245,0.85)',
					'count_color'  => 'rgba(245,245,245,0.75)',
					'img_border'   => 'rgba(158,132,83,0.35)',
					'btn_color'    => '#F5F5F5',
					'btn_hover'    => '#EBD091',
					'nav_color'    => '#F5F5F5',
					'nav_hover'    => '#EBD091',
					'style1_pin'   => '#8A8478',
					'style2_pin'   => '#6E6A63',
					'style3_pin'   => '#8A8478',
					'style1_pin_a' => '#B8963E',
					'style2_pin_a' => '#B8963E',
					'style3_pin_a' => '#B8963E',
				)
			);
			// The notched and double frames are gone.
			unset( $s['card_skin'], $s['card_outer'], $s['card_line'], $s['card_frame_w'], $s['card_notch'] );
			unset( $s['__globals__']['card_outer'], $s['__globals__']['card_line'] );
			break;
		case 'timeline-slider':
			// The mark, the timeline and a hovered link took the colour of the title.
			foreach ( array( 'tl_color', 'marker_color', 'link_hover' ) as $key ) {
				if ( ! $has( $key ) && $has( 'title_color' ) ) {
					if ( ! empty( $s['__globals__']['title_color'] ) ) {
						$s['__globals__'][ $key ] = $s['__globals__']['title_color'];
					} elseif ( ! empty( $s['title_color'] ) ) {
						$s[ $key ] = $s['title_color'];
					}
				}
			}
			if ( ! $has( 'arrow_hover_bg' ) && ! $has( 'arrow_bg' ) ) {
				$s['arrow_hover_bg'] = 'rgba(16,16,16,0.75)';
			}
			$add(
				array(
					'panel_bg'      => '#101010',
					'eyebrow_color' => 'rgba(255,255,255,0.9)',
					'title_color'   => '#C9AE73',
					'text_color'    => 'rgba(255,255,255,0.82)',
					'link_color'    => '#FFFFFF',
					'link_hover'    => '#C9AE73',
					'marker_color'  => '#C9AE73',
					'tl_color'      => '#C9AE73',
					'tl_active'     => '#FFFFFF',
					'tl_line'       => 'rgba(255,255,255,0.4)',
					'arrow_color'   => '#FFFFFF',
					'arrow_bg'      => 'rgba(16,16,16,0.45)',
					'arrow_border'  => 'rgba(255,255,255,0.7)',
					'play_color'    => '#FFFFFF',
					'play_bg'       => 'rgba(0,0,0,0.45)',
				)
			);
			break;
		case 'animated-menu':
			$add(
				array(
					'panel_bg'          => '#111111',
					'backdrop'          => 'rgba(0,0,0,0.45)',
					'item_color_normal' => '#FFFFFF',
					'cta_color'         => '#111111',
					'cta_bg'            => '#FFFFFF',
				)
			);
			break;
		case 'scroll-scenes':
			if ( ! isset( $s['overlay_all'] ) ) { // An emptied overlay means none.
				$add( array( 'overlay_all' => '#00000059' ) );
			}
			$add( array( 'base_color' => '#101010', 'pause_color' => '#ffffff', 'pause_bg' => '#00000066' ) );
			break;
		case 'media-box':
			// Only where the icon already has a colour of its own, which was chosen for the dark circle.
			if ( $has( 'icon_color' ) || $has( 'icon_bg' ) || $has( 'icon_color_hover' ) || $has( 'icon_bg_hover' ) ) {
				if ( ! $has( 'icon_bg_hover' ) && ! $has( 'icon_bg' ) ) {
					$s['icon_bg_hover'] = 'rgba(0,0,0,0.6)';
				}
				$add( array( 'icon_color' => '#FFFFFF', 'icon_bg' => 'rgba(0,0,0,0.45)' ) );
			}
			break;
	}
	return $s;
}
