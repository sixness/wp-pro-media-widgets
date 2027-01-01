<?php
/**
 * The real widgets with sample content, shown in the frame of wp-admin › WP Pro Widgets. Only for administrators.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['wppmw_preview'] ) ) {
			return;
		}
		$slug = sanitize_key( wp_unslash( $_GET['wppmw_preview'] ) );
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, 'wppmw_preview' ) || ! isset( wppmw_widgets()[ $slug ] ) || ! did_action( 'elementor/loaded' ) ) {
			wp_die( 'Not available.', '', array( 'response' => 403 ) );
		}
		nocache_headers();
		wppmw_preview_page( $slug, isset( $_GET['style'] ) ? absint( $_GET['style'] ) : 0 );
		exit;
	},
	0
);

function wppmw_preview_page( $slug, $style ) {
	$el     = \Elementor\Plugin::$instance;
	$kit_id = $el->kits_manager->get_active_id();
	$styles = array( 'elementor-frontend' );
	$js     = array();
	$html   = '';
	$css    = '';
	add_filter( 'pre_wp_nav_menu', 'wppmw_preview_menu' );

	$el->frontend->register_styles();
	$el->frontend->register_scripts();
	wppmw_register_assets();
	$widget = $el->widgets_manager->get_widget_types( wppmw_widget_name( $slug ) );
	$node   = $widget ? $el->elements_manager->create_element_instance( wppmw_preview_data( $slug, $style ) ) : null;
	if ( $node ) {
		ob_start();
		$node->print_element();
		$html   = ob_get_clean();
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
		$sheet->add_tree( $node );
		if ( $lean ) {
			\Elementor\Core\Frontend\Performance::set_use_style_controls( false );
		}
		$css    = (string) $sheet->get_stylesheet();
		$styles = array_merge( $styles, $widget->get_style_depends() );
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
		. '.wppmw-p--animated-menu{display:flex;justify-content:flex-end;background:#16302f url(' . esc_url( WPPMW_URL . 'assets/img/demo/3.webp' ) . ') center/cover}'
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

/** Ready styles of a widget: array( name, settings that differ from the sample ). The first one is the sample itself. */
function wppmw_preview_styles( $slug ) {
	$video = array( 'url' => WPPMW_URL . 'assets/img/demo/demo.mp4', 'id' => '' );
	$all   = array(
		'justified-carousel' => array(
			array( 'Line arrows', array( 'arrow_style' => 'line', 'dot_style' => 'outline' ) ),
			array( 'Centred, filled dots', array( 'align' => 'center', 'arrow_style' => 'chevron', 'dot_style' => 'filled' ) ),
			array( 'Edge to edge, autoplay', array( 'bleed' => 'both', 'autoplay' => 'yes', 'arrows' => '' ) ),
		),
		'gallery-carousel'   => array(
			array( 'Thumbnails', array( 'thumbs' => 'yes', 'arrows' => 'always' ) ),
			array( 'Dots only', array( 'thumbs' => '', 'dots' => 'yes', 'arrows' => 'always', 'arrow_style' => 'circle' ) ),
			array( 'Fade, autoplay', array( 'thumbs' => '', 'dots' => 'yes', 'arrows' => 'none', 'effect' => 'fade', 'autoplay' => 'yes' ) ),
		),
		'masonry-gallery'    => array(
			array( 'Filter buttons', array( 'show_filter' => 'yes' ) ),
			array( 'Captions under', array( 'show_filter' => '', 'captions' => 'under' ) ),
			array( 'Captions on hover', array( 'show_filter' => '', 'captions' => 'over' ) ),
		),
		'media-box'          => array(
			array( 'Image, zoom on hover', array( 'media_type' => 'image', 'hover_zoom' => 'yes', 'on_click' => 'lightbox' ) ),
			array( 'Video, click to play', array( 'media_type' => 'video', 'video_source' => 'library', 'video_file' => $video, 'play_mode' => 'click', 'click_loop' => 'yes' ) ),
			array( 'Video, plays by itself', array( 'media_type' => 'video', 'video_source' => 'library', 'video_file' => $video, 'play_mode' => 'auto' ) ),
		),
		'timeline-slider'    => array(
			array( 'Next slide shows', array( 'offset_side' => 'right', 'side' => 'left' ) ),
			array( 'Image on the right', array( 'offset_side' => 'left', 'side' => 'right', 'arrow_style' => 'line' ) ),
			array( 'Full width', array( 'offset_side' => 'none', 'side' => 'left', 'arrow_style' => 'circle' ) ),
		),
		'scroll-scenes'      => array(
			array( 'Fade with the scroll', array( 'effect' => 'scroll' ) ),
			array( 'Fade by itself', array( 'effect' => 'fade' ) ),
			array( 'Wipe up', array( 'effect' => 'wipe' ) ),
		),
		'interactive-map'    => array(
			array( 'Numbers, card on the right', array( 'marker_shape' => 'number', 'card_position' => 'right', 'card_skin' => 'notched' ) ),
			array( 'Pins, framed card', array( 'marker_shape' => 'pin', 'card_position' => 'left', 'card_skin' => 'framed' ) ),
			array( 'Photo, map and text', array( 'marker_shape' => 'number', 'card_position' => 'split', 'card_skin' => 'plain' ) ),
		),
		'animated-menu'      => array(
			array( 'Fullscreen', array( 'style' => 'overlay' ) ),
			array( 'Side drawer', array( 'style' => 'drawer-right' ) ),
			array( 'Circle', array( 'style' => 'circle', 'panel_bg' => '#1D5A55' ) ),
			array( 'Glass', array( 'style' => 'blur' ) ),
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
			$set = array( 'map_image' => $img( 'map' ), 'map_alt' => 'Sample map', 'note' => '' );
			foreach ( array( array( 'Beach', 'Soft sand and calm water a few steps from your room.', 3, 47, 35 ), array( 'Sunset Pool', 'The best seat for the end of the day.', 1, 51, 66 ), array( 'Spa', 'Quiet rooms facing the garden.', 4, 33, 34 ), array( 'Garden Walk', 'An easy path under the palm trees.', 6, 80, 62 ) ) as $i => $t ) {
				$set['markers'][] = array( '_id' => 'demo00' . $i, 'name' => $t[0], 'label' => '', 'text' => $t[1], 'image' => $img( $t[2] ), 'link' => array( 'url' => '' ), 'marker_style' => '1', 'pos_x' => $pct( $t[3] ), 'pos_y' => $pct( $t[4] ) );
			}
			break;
		case 'animated-menu':
			$set = array( 'menu' => '1', 'toggle_color_closed' => '#FFFFFF', 'toggle_color_open' => '#FFFFFF' );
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
