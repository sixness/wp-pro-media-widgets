<?php
/**
 * Plugin Name:       WP Pro Media Widgets for Elementor
 * Description:       Media widgets for Elementor by WP Pro Design: Justified Media Carousel (images and videos at one height, each as wide as its own ratio), Thumbnail Gallery Carousel (a large image with a thumbnail row, slide or fade), Timeline Slider (slides with an image or video and text, moved by a timeline, with the neighbouring slides showing at the sides), Masonry Gallery (photos at their own ratio with YouTube / Vimeo videos between them, filter buttons and a shared lightbox), Scroll Scenes (a full-screen image or video background that stays in place while scenes, each a container for any widgets, scroll over it) and Media Box (an image or video in a box sized by width, height or aspect ratio per device, with autoplay / hover / click-to-play, link or lightbox, and custom-field sources).
 * Version:           1.15.1
 * Last Updated:      2027-01-01
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            WP Pro Design
 * Plugin URI:        https://github.com/sixness/wp-pro-media-widgets
 * Update URI:        https://github.com/sixness/wp-pro-media-widgets
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-pro-media-widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPPMW_VERSION', '1.15.1' );
define( 'WPPMW_GITHUB_REPO', 'sixness/wp-pro-media-widgets' );
define( 'WPPMW_FILE', __FILE__ );
define( 'WPPMW_URL', plugin_dir_url( __FILE__ ) );
define( 'WPPMW_PATH', plugin_dir_path( __FILE__ ) );

require_once WPPMW_PATH . 'includes/helpers.php';
require_once WPPMW_PATH . 'includes/site-nav.php';
require_once WPPMW_PATH . 'includes/upgrade.php';
require_once WPPMW_PATH . 'includes/updater.php';
require_once WPPMW_PATH . 'includes/dashboard.php';

/**
 * The widgets in this plugin. To add one: put its class in includes/widgets/, its CSS/JS in assets/css|js/
 * named after the slug, and add a line here.
 *
 * slug => array( class, file, has_css, has_js )
 */
function wppmw_widgets() {
	return array(
		'justified-carousel' => array( 'WPPMW_Justified_Carousel', 'class-wppmw-justified-carousel.php', true, true ),
		'media-box'          => array( 'WPPMW_Media_Box', 'class-wppmw-media-box.php', true, true ),
		'interactive-map'    => array( 'WPPMW_Interactive_Map', 'class-wppmw-interactive-map.php', true, true ),
		'gallery-carousel'   => array( 'WPPMW_Gallery_Carousel', 'class-wppmw-gallery-carousel.php', true, true ),
		'timeline-slider'    => array( 'WPPMW_Timeline_Slider', 'class-wppmw-timeline-slider.php', true, true ),
		'masonry-gallery'    => array( 'WPPMW_Masonry_Gallery', 'class-wppmw-masonry-gallery.php', true, true ),
		'animated-menu'      => array( 'WPPMW_Animated_Menu', 'class-wppmw-animated-menu.php', true, true ),
		'scroll-scenes'      => array( 'WPPMW_Scroll_Scenes', 'class-wppmw-scroll-scenes.php', true, true ),
	);
}

add_action( 'wp_enqueue_scripts', 'wppmw_register_assets' );
add_action( 'elementor/frontend/after_register_scripts', 'wppmw_register_assets' );
add_action( 'elementor/frontend/after_register_styles', 'wppmw_register_assets' );

/**
 * Registers each widget's own CSS/JS as "wppmw-{slug}"; Elementor loads them only where the widget is used.
 */
function wppmw_register_assets() {
	// Shared by several widgets.
	if ( ! wp_style_is( 'wppmw-lightbox', 'registered' ) ) {
		wp_register_style( 'wppmw-lightbox', WPPMW_URL . 'assets/css/lightbox.css', array(), WPPMW_VERSION );
		wp_register_script( 'wppmw-lightbox', WPPMW_URL . 'assets/js/lightbox.js', array(), WPPMW_VERSION, true );
		wppmw_lightbox_arrows();
	}
	foreach ( wppmw_widgets() as $slug => $w ) {
		$handle = 'wppmw-' . $slug;
		if ( $w[2] && ! wp_style_is( $handle, 'registered' ) ) {
			wp_register_style( $handle, WPPMW_URL . 'assets/css/' . $slug . '.css', array(), WPPMW_VERSION );
		}
		if ( $w[3] && ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, WPPMW_URL . 'assets/js/' . $slug . '.js', array(), WPPMW_VERSION, true );
		}
	}
}

add_action(
	'elementor/elements/categories_registered',
	function ( $manager ) {
		$manager->add_category(
			'wp-pro',
			array(
				'title' => esc_html__( 'WP Pro', 'wp-pro-media-widgets' ),
				'icon'  => 'eicon-favorite',
			)
		);
	}
);

/**
 * The old single-widget plugin "WP Pro – Justified Media Carousel" registers the same widget name.
 */
function wppmw_old_plugin_active() {
	return defined( 'WPP_JC_VERSION' );
}

/**
 * Scroll Scenes holds containers, so it needs Elementor's Nested Elements (on by default with Container).
 */
function wppmw_nesting_available() {
	return class_exists( '\\Elementor\\Modules\\NestedElements\\Base\\Widget_Nested_Base' )
		&& \Elementor\Plugin::$instance->experiments->is_feature_active( 'nested-elements' );
}

add_action(
	'elementor/editor/before_enqueue_scripts',
	function () {
		if ( wppmw_nesting_available() ) {
			wp_enqueue_script( 'wppmw-editor-nested', WPPMW_URL . 'assets/js/editor-nested.js', array( 'nested-elements' ), WPPMW_VERSION, true );
		}
	},
	20
);

add_action(
	'elementor/widgets/register',
	function ( $widgets_manager ) {
		foreach ( wppmw_widgets() as $slug => $w ) {
			if ( 'justified-carousel' === $slug && wppmw_old_plugin_active() ) {
				continue; // Old plugin still active: let it keep the widget until it's deactivated.
			}
			if ( 'scroll-scenes' === $slug && ! wppmw_nesting_available() ) {
				continue; // Needs Elementor's containers and nested elements.
			}
			require_once WPPMW_PATH . 'includes/widgets/' . $w[1];
			$widgets_manager->register( new $w[0]() );
		}
	}
);

add_action(
	'admin_notices',
	function () {
		if ( ! wppmw_old_plugin_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WP Pro Media Widgets for Elementor now includes Justified Media Carousel. Please deactivate the old "WP Pro – Justified Media Carousel" plugin (pages that use it keep working), then go to Elementor → Tools and click Regenerate CSS & Data.', 'wp-pro-media-widgets' ) . '</p></div>';
	}
);
