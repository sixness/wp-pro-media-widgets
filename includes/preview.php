<?php
/**
 * The real widgets with sample content, shown in the frame of wp-admin › WP Pro Widgets. For administrators, and for visitors
 * where the shortcode [wppmw_demo] is used.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Address of a sample: for administrators with a nonce, or open to visitors where the demo shortcode is used. */
function wppmw_demo_url( $slug, $style, $public = false ) {
	$url = add_query_arg( array( 'wppmw_preview' => $slug, 'style' => $style ), home_url( '/' ) );
	return $public ? add_query_arg( 'key', wppmw_demo_key( $slug ), $url ) : wp_nonce_url( $url, 'wppmw_preview' );
}

/** Only the demo shortcode prints this key, so samples stay closed on sites that don't use it. */
function wppmw_demo_key( $slug ) {
	return substr( wp_hash( 'wppmw_demo_' . $slug ), 0, 16 );
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['wppmw_preview'] ) || ! is_string( $_GET['wppmw_preview'] ) ) {
			return;
		}
		$slug  = sanitize_key( wp_unslash( $_GET['wppmw_preview'] ) );
		$get   = function ( $name ) {
			return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
		};
		$admin = current_user_can( 'manage_options' ) && wp_verify_nonce( $get( '_wpnonce' ), 'wppmw_preview' );
		$open  = hash_equals( wppmw_demo_key( $slug ), $get( 'key' ) );
		if ( ( ! $admin && ! $open ) || ! isset( wppmw_widgets()[ $slug ] ) || ! did_action( 'elementor/loaded' ) ) {
			wp_die( 'Not available.', '', array( 'response' => 403 ) );
		}
		if ( $admin ) {
			nocache_headers();
		}
		header( 'X-Robots-Tag: noindex' );
		wppmw_preview_page( $slug, absint( $get( 'style' ) ) );
		exit;
	},
	0
);

/* [wppmw_demo widget="media-box"]: the demo of a widget on a normal page. */
add_shortcode(
	'wppmw_demo',
	function ( $atts ) {
		$atts   = shortcode_atts( array( 'widget' => '' ), $atts );
		$slug   = sanitize_key( $atts['widget'] );
		$widget = did_action( 'elementor/loaded' ) && isset( wppmw_cards()[ $slug ] ) ? \Elementor\Plugin::$instance->widgets_manager->get_widget_types( wppmw_widget_name( $slug ) ) : null;
		if ( ! $widget ) {
			return '';
		}
		wp_enqueue_style( 'wppmw-dashboard', WPPMW_URL . 'assets/css/dashboard.css', array( 'dashicons' ), WPPMW_VERSION );
		wp_enqueue_script( 'wppmw-dashboard', WPPMW_URL . 'assets/js/dashboard.js', array(), WPPMW_VERSION, true );
		ob_start();
		echo '<div class="wppmw-d wppmw-v wppmw-pub">';
		wppmw_demo_box( $slug, true );
		echo '</div>';
		return ob_get_clean();
	}
);

/* [wppmw_cards link="/widgets/" skip="media-box" max="4"]: the widgets as cards that link to {link}{name}. */
add_shortcode(
	'wppmw_cards',
	function ( $atts ) {
		$atts   = shortcode_atts( array( 'link' => '/widgets/', 'skip' => '', 'max' => 0 ), $atts );
		$cards  = array_diff_key( wppmw_cards(), array( sanitize_key( $atts['skip'] ) => 1 ) );
		$groups = wppmw_groups();
		if ( isset( wppmw_cards()[ $atts['skip'] ] ) ) {
			// The same group first.
			$same = wppmw_cards()[ $atts['skip'] ][2];
			$cards = array_filter( $cards, function ( $c ) use ( $same ) { return $c[2] === $same; } ) + $cards;
		}
		if ( (int) $atts['max'] > 0 ) {
			$cards = array_slice( $cards, 0, (int) $atts['max'], true );
		}
		wp_enqueue_style( 'wppmw-dashboard', WPPMW_URL . 'assets/css/dashboard.css', array( 'dashicons' ), WPPMW_VERSION );
		$out = '<div class="wppmw-d wppmw-pub"><div class="wppmw-c">';
		foreach ( $cards as $slug => $c ) {
			$out .= sprintf(
				'<a href="%1$s"><img src="%2$s" alt="" width="640" height="420" loading="lazy"><strong>%3$s</strong><small>%4$s</small></a>',
				esc_url( trailingslashit( $atts['link'] ) . sanitize_title( $c[0] ) . '/' ),
				esc_url( WPPMW_URL . 'assets/img/thumbs/' . $slug . '-1.webp?v=' . WPPMW_VERSION ),
				esc_html( $c[0] ),
				esc_html( $groups[ $c[2] ] )
			);
		}
		return $out . '</div></div>';
	}
);

function wppmw_preview_page( $slug, $style ) {
	$el     = \Elementor\Plugin::$instance;
	$kit_id = $el->kits_manager->get_active_id();
	$styles = array( 'elementor-frontend' );
	$js     = array();
	$html   = '';
	$css    = '';
	add_filter( 'pre_wp_nav_menu', 'wppmw_preview_menu' );
	add_filter( 'wppmw_site_nav', '__return_empty_array' );

	$el->frontend->register_styles();
	$el->frontend->register_scripts();
	wppmw_register_assets();
	$widget = $el->widgets_manager->get_widget_types( wppmw_widget_name( $slug ) );
	if ( $widget ) {
		// The CSS first: Elementor keeps the list of settings it makes here, with the style settings in it.
		$sheet  = new class( 0 ) extends \Elementor\Core\Files\CSS\Post {
			public function add_tree( $node ) {
				$this->render_styles( $node );
				foreach ( $node->get_children() as $child ) {
					$this->add_tree( $child );
				}
			}
		};
		// Elementor leaves style settings out of the front end unless it is writing a CSS file.
		$lean = class_exists( '\Elementor\Core\Frontend\Performance' ) && method_exists( '\Elementor\Core\Frontend\Performance', 'set_use_style_controls' );
		if ( $lean ) {
			\Elementor\Core\Frontend\Performance::set_use_style_controls( true );
		}
		$mode = $el->breakpoints->get_responsive_control_duplication_mode();
		$el->breakpoints->set_responsive_control_duplication_mode( 'on' ); // Tablet and mobile values, as in Elementor's own CSS files.
		$sheet->add_tree( $el->elements_manager->create_element_instance( wppmw_preview_data( $slug, $style ) ) );
		$el->breakpoints->set_responsive_control_duplication_mode( $mode );
		if ( $lean ) {
			\Elementor\Core\Frontend\Performance::set_use_style_controls( false );
		}
		if ( 'interactive-map' === $slug ) {
			$el->frontend->enqueue_font( 'Prata' );
		}
		$css    = (string) $sheet->get_stylesheet();
		ob_start();
		$el->elements_manager->create_element_instance( wppmw_preview_data( $slug, $style ) )->print_element();
		$html   = ob_get_clean();
		$styles = array_merge( $styles, $widget->get_style_depends() );
		// Sites without Elementor's inline SVG icons draw them with the icon font, which Elementor only adds to its own pages.
		foreach ( array( 'fas' => 'solid', 'far' => 'regular', 'fab' => 'brands' ) as $class => $font ) {
			if ( preg_match( '/class="[^"]*\b' . $class . ' fa-/', $html ) ) {
				wp_enqueue_style( 'elementor-icons-fa-' . $font );
				$styles[] = 'elementor-icons-fa-' . $font;
			}
		}
		$js     = $widget->get_script_depends();
	}
	\Elementor\Core\Files\CSS\Post::create( $kit_id )->enqueue();
	$styles[] = 'elementor-post-' . $kit_id;
	$css      = 'body{margin:0;background:#fff}'
		. '.wppmw-p{padding:40px;box-sizing:border-box;min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr);align-content:center}'
		. '.wppmw-p--scroll-scenes{padding:0;display:block}'
		. '.wppmw-p--gallery-carousel{max-width:920px;margin:auto}'
		. '.wppmw-p--media-box{max-width:900px;margin:auto}'
		. '.wppmw-p--justified-carousel{overflow:hidden}'
		. '.wppmw-p--animated-menu{display:flex;justify-content:flex-end;background:#eef3f2 url(' . esc_url( WPPMW_URL . 'assets/img/demo/3.webp' ) . ') center/cover}'
		. '@media(max-width:600px){.wppmw-p:not(.wppmw-p--scroll-scenes){padding:20px}}'
		. $css;
	?>
<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Preview</title>
	<?php
	wp_print_styles( $styles );
	$el->frontend->print_fonts_links();
	?>
<style><?php echo wp_strip_all_tags( $css ); // phpcs:ignore WordPress.Security.EscapeOutput ?></style></head>
<body class="elementor-default elementor-kit-<?php echo (int) $kit_id; ?>"><div class="wppmw-p wppmw-p--<?php echo esc_attr( $slug ); ?> elementor elementor-0">
	<?php
	echo $html ? $html : '<p>Turn on Container and Nested Elements in Elementor to use this widget.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor's own output.
	?>
</div><script>document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a');if(a&&/#$/.test(a.getAttribute('href')||''))e.preventDefault()})</script>
	<?php
	wp_print_scripts( $js );
	if ( 'animated-menu' === $slug ) {
		echo '<script>addEventListener("load",function(){setTimeout(function(){var b=document.querySelector(".wppmw-am__toggle");b&&b.click()},500)})</script>';
	}
	?>
</body></html>
	<?php
}

function wppmw_preview_menu() {
	$out = '<ul class="wppmw-am-list">';
	foreach ( array( 'Home', 'Rooms & Suites', 'Dining', 'Spa', 'Offers', 'Contact' ) as $i => $name ) {
		$out .= '<li class="menu-item' . ( $i ? '' : ' current-menu-item' ) . '"><a href="#">' . esc_html( $name ) . '</a></li>';
	}
	return $out . '</ul>';
}

/** Ready styles of a widget: array( name, settings that differ from the sample, the same
 * settings in the words of the Elementor panel ). The first one is the sample itself. */
function wppmw_preview_styles( $slug ) {
	$video = array( 'url' => WPPMW_URL . 'assets/img/demo/demo.mp4', 'id' => '' );
	$all   = array(
		'justified-carousel' => array(
			array( 'Line arrows', array( 'arrow_style' => 'line', 'dot_style' => 'outline' ), 'Arrow icon: Long arrow, thin · Dot style: Outline, current one filled' ),
			array( 'Centred, filled dots', array( 'align' => 'center', 'arrow_style' => 'chevron', 'dot_style' => 'filled' ), 'Snap items to: Centre · Arrow icon: Chevron, thin · Dot style: All filled' ),
			array( 'Edge to edge, autoplay', array( 'bleed' => 'both', 'autoplay' => 'yes', 'arrows' => '' ), 'Stretch to screen edge: Both sides · Autoplay: On · Arrows: Off' ),
			array( 'Arrow follows the mouse', array( 'arrow_place' => 'float', 'arrow_style' => 'line' ), 'Arrow position: Float: follow the mouse · Arrow icon: Long arrow, thin. Move the mouse over the photos' ),
		),
		'gallery-carousel'   => array(
			array( 'Thumbnails', array( 'thumbs' => 'yes', 'arrows' => 'always' ), 'Show thumbnails: On · Arrows on the large image: Always' ),
			array( 'Dots only', array( 'thumbs' => '', 'dots' => 'yes', 'arrows' => 'always', 'arrow_style' => 'circle' ), 'Show thumbnails: Off · Dots on the large image: On · Arrows on the large image: Always · Arrow icon: Arrow in a circle' ),
			array( 'Fade, autoplay', array( 'thumbs' => '', 'dots' => 'yes', 'arrows' => 'none', 'effect' => 'fade', 'autoplay' => 'yes' ), 'Show thumbnails: Off · Dots on the large image: On · Arrows on the large image: Hidden · Transition: Fade · Autoplay: On' ),
			array( 'Arrow follows the mouse', array( 'thumbs' => 'yes', 'arrows' => 'float', 'arrow_style' => 'line' ), 'Arrows on the large image: Float: follow the mouse · Arrow icon: Long arrow, thin. Move the mouse over the large photo' ),
		),
		'masonry-gallery'    => array(
			array( 'Filter buttons', array( 'show_filter' => 'yes' ), 'Filter buttons: On · The pool at sunset is a video: Play by itself: On' ),
			array( 'Captions under', array( 'show_filter' => '', 'captions' => 'under' ), 'Filter buttons: Off · Captions: Under the picture · The pool at sunset is a video: Play by itself: On' ),
			array( 'Captions on hover', array( 'show_filter' => '', 'captions' => 'over' ), 'Filter buttons: Off · Captions: On the picture, on mouse over · The pool at sunset is a video: Play by itself: On' ),
		),
		'media-box'          => array(
			array( 'Image, zoom on hover', array( 'media_type' => 'image', 'hover_zoom' => 'yes', 'on_click' => 'lightbox' ), 'Type: Image · Zoom on hover: On · On click: Open in a lightbox' ),
			array( 'Video, click to play', array( 'media_type' => 'video', 'video_source' => 'library', 'video_file' => $video, 'play_mode' => 'click', 'click_loop' => 'yes' ), 'Type: Video · Video from: Media Library · Play: On click · Loop: On' ),
			array( 'Video, plays by itself', array( 'media_type' => 'video', 'video_source' => 'library', 'video_file' => $video, 'play_mode' => 'auto' ), 'Type: Video · Video from: Media Library · Play: Autoplay (muted, loop)' ),
		),
		'timeline-slider'    => array(
			array( 'Next slide shows', array( 'offset_side' => 'right', 'side' => 'left' ), 'Offset: Right · Image side: Left' ),
			array( 'Image on the right', array( 'offset_side' => 'left', 'side' => 'right', 'arrow_style' => 'line' ), 'Offset: Left · Image side: Right · Arrow icon: Long arrow, thin' ),
			array( 'Full width', array( 'offset_side' => 'none', 'side' => 'left', 'arrow_style' => 'circle' ), 'Offset: None · Image side: Left · Arrow icon: Arrow in a circle' ),
			array( 'Arrow follows the mouse', array( 'offset_side' => 'right', 'side' => 'left', 'arrows' => 'float', 'arrow_style' => 'line' ), 'Arrows: Float: follow the mouse · Arrow icon: Long arrow, thin. Move the mouse over the slides' ),
		),
		'scroll-scenes'      => array(
			array( 'Fade with the scroll', array( 'effect' => 'scroll' ), 'Background change: Fade with the scroll' ),
			array( 'Fade by itself', array( 'effect' => 'fade' ), 'Background change: Fade by itself' ),
			array( 'Wipe up', array( 'effect' => 'wipe' ), 'Background change: Wipe up with the scroll' ),
		),
		'interactive-map'    => array(
			array( 'Names on the map', array( 'marker_shape' => 'dot', 'card_position' => 'right', 'gap' => array( 'unit' => 'px', 'size' => 0 ), 'card_bg' => '#FFFFFF' ), 'Marker shape: Dot with a line to its name · Card position: Right of the map · Space between map and card: 0 · Card background: White' ),
			array( 'Pins, card on the left', array( 'marker_shape' => 'pin', 'card_position' => 'left', 'style1_icon' => array( 'value' => 'fas fa-star', 'library' => 'fa-solid' ) ), 'Marker shape: Pin with an icon, or your image · Card position: Left of the map' ),
			array( 'Numbers, large photo', array( 'marker_shape' => 'number', 'card_position' => 'split', 'card_width' => array( 'unit' => '%', 'size' => 38 ), 'image_ratio' => '3/4', 'show_nav' => '', 'show_counter' => '' ), 'Marker shape: Circle with its number (1, 2, 3…) · Card position: Text below the map, large image beside · Card column width: 38% · Image ratio: 3/4' ),
		),
		'animated-menu'      => array(
			array( 'Fullscreen', array( 'style' => 'overlay' ), 'Menu opens as: Fullscreen overlay (fade)' ),
			array( 'Side drawer', array( 'style' => 'drawer-right' ), 'Menu opens as: Side drawer from the right' ),
			array( 'Circle', array( 'style' => 'circle', 'panel_bg' => '#DDEFEB' ), 'Menu opens as: Circle expand (from the button)' ),
			array( 'Glass', array( 'style' => 'blur' ), 'Menu opens as: Blur zoom (glass)' ),
		),
	);
	return isset( $all[ $slug ] ) ? $all[ $slug ] : array();
}

/** The sample content of a widget in one of its styles, as Elementor saves it. */
function wppmw_preview_data( $slug, $style = 0 ) {
	$img = function ( $n ) {
		return array( 'id' => '', 'url' => WPPMW_URL . 'assets/img/demo/' . $n . '.webp' );
	};
	$pct = function ( $n ) {
		return array( 'unit' => '%', 'size' => $n );
	};
	$kids = array();
	$set  = array();
	switch ( $slug ) {
		case 'justified-carousel':
			foreach ( array( 1 => '3:2', 2 => '4:5', 3 => '3:2', 4 => '4:5', 5 => '4:3', 6 => '8:5' ) as $n => $r ) {
				$set['items'][] = array( '_id' => 'demo00' . $n, 'type' => 'image', 'image' => $img( $n ), 'ratio' => $r );
			}
			break;
		case 'gallery-carousel':
			$set = array( 'source' => 'gallery', 'gallery' => array_map( $img, array( 1, 3, 5, 6, 4 ) ), 'on_click' => 'none' );
			break;
		case 'masonry-gallery':
			foreach ( array( array( 1, 'Resort', 'Sunset by the pool' ), array( 2, 'Rooms', 'Garden room' ), array( 5, 'Resort', 'Sea terrace' ), array( 4, 'Rooms', 'Spa suite' ), array( 6, 'Resort', 'Palm garden' ), array( 3, 'Resort', 'Pool deck' ) ) as $i => $t ) {
				if ( 1 === $t[0] ) { // one video between the photos, playing by itself
					$set['items'][] = array( '_id' => 'demo00' . $i, 'type' => 'video', 'video_url' => WPPMW_URL . 'assets/img/demo/pool.mp4', 'cover' => $img( 1 ), 'ratio' => '3:2', 'autoplay' => 'yes', 'filters' => $t[1], 'caption' => $t[2] );
					continue;
				}
				$set['items'][] = array( '_id' => 'demo00' . $i, 'type' => 'photos', 'photos' => array( $img( $t[0] ) ), 'filters' => $t[1], 'caption' => $t[2] );
			}
			break;
		case 'media-box':
			$set = array( 'media_type' => 'image', 'image' => $img( 3 ), 'poster' => $img( 1 ) );
			break;
		case 'timeline-slider':
			foreach ( array( array( '07:00', 'Sunrise by the pool', 'Start the day with a quiet swim and a view of the sea.', 1 ), array( '12:00', 'Lunch with a view', 'Fresh seafood and salads on the terrace.', 5 ), array( '15:00', 'Time for the spa', 'A slow afternoon with a Thai massage.', 4 ), array( '18:00', 'Walk in the garden', 'Palm trees, soft light and the sound of the waves.', 6 ) ) as $i => $t ) {
				$set['slides'][] = array( '_id' => 'demo00' . $i, 'label' => $t[0], 'media_type' => 'image', 'image' => $img( $t[3] ), 'title' => $t[1], 'text' => '<p>' . $t[2] . '</p>' );
			}
			break;
		case 'scroll-scenes':
			foreach ( array( array( 1, 'Wake up to the sea' ), array( 3, 'Spend the day by the pool' ), array( 2, 'Rest in quiet rooms' ) ) as $i => $t ) {
				$set['scenes'][] = array( '_id' => 'demo00' . $i, 'scene_title' => $t[1], 'bg_type' => 'image', 'image' => $img( $t[0] ) );
				$kids[]          = array(
					'id'       => 'democ0' . $i,
					'elType'   => 'container',
					'isInner'  => true,
					'settings' => array( 'content_width' => 'full', 'min_height' => array( 'unit' => 'vh', 'size' => 100 ), 'flex_justify_content' => 'center', 'flex_align_items' => 'center' ),
					'elements' => array(
						array( 'id' => 'demoh0' . $i, 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => $t[1], 'title_color' => '#FFFFFF', 'align' => 'center', 'typography_typography' => 'custom', 'typography_font_size' => array( 'unit' => 'px', 'size' => 48 ), 'typography_font_size_mobile' => array( 'unit' => 'px', 'size' => 32 ) ), 'elements' => array() ),
					),
				);
			}
			break;
		case 'interactive-map':
			$type = array();
			foreach ( array( 'title' => 24, 'count' => 15 ) as $k => $px ) {
				$type += array( $k . '_typo_typography' => 'custom', $k . '_typo_font_family' => 'Prata', $k . '_typo_font_size' => array( 'unit' => 'px', 'size' => $px ) );
			}
			$set = $type + array( 'map_image' => $img( 'map' ), 'map_alt' => 'Map of Sample Bay', 'note' => '' );
			foreach ( array( array( 'Sunset Beach', '5 minutes on foot', 'Soft sand and calm water, and the best seat for the end of the day.', 3, 66.4, 80.4, 'r' ), array( 'Riverside Café', '10 minutes by bicycle', 'Fresh seafood and cold coconuts where the river turns.', 5, 32.6, 50, 'dl' ), array( 'Palm Garden', '15 minutes by bicycle', 'An easy path under the palm trees.', 6, 43.6, 90.6, 'ur' ), array( 'Spa Village', '3 minutes on foot', 'Quiet rooms facing the garden.', 4, 56.6, 75, 'dl' ), array( 'North Bay Deck', '20 minutes by car', 'A pool with a wide view of the sea.', 1, 62.6, 13.5, 'ul' ) ) as $i => $t ) {
				$set['markers'][] = array( '_id' => 'demo00' . $i, 'name' => $t[0], 'label' => $t[1], 'text' => $t[2], 'image' => $img( $t[3] ), 'link' => array( 'url' => '' ), 'marker_style' => '1', 'pos_x' => $pct( $t[4] ), 'pos_y' => $pct( $t[5] ), 'name_side' => $t[6] );
			}
			break;
		case 'animated-menu':
			$set = array( 'menu' => '1', 'toggle_color_closed' => '#1F2124', 'toggle_bg_closed' => 'rgba(255,255,255,0.9)' );
			break;
	}
	$styles = wppmw_preview_styles( $slug );
	if ( isset( $styles[ $style ] ) ) {
		$set = array_merge( $set, $styles[ $style ][1] );
		if ( 'gallery-carousel' === $slug && 2 === $style ) {
			$set['gallery'] = array_reverse( $set['gallery'] ); // Another first photo, so the styles are easy to tell apart.
		}
	}
	return array( 'id' => 'wppmwpv', 'elType' => 'widget', 'widgetType' => wppmw_widget_name( $slug ), 'settings' => $set, 'elements' => $kids );
}
