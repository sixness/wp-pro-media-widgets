<?php
/**
 * wp-admin › WP Pro Widgets: every widget of this plugin in one place, with an on/off switch, a live preview with
 * sample photos, and a link to its guide on wpprodesign.com.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once WPPMW_PATH . 'includes/preview.php';

const WPPMW_GUIDE = 'https://wpprodesign.com/plugins/wp-pro-media-widgets';

/** Is a widget offered in the Elementor panel? Only the names of switched-off widgets are saved, so new ones start on. */
function wppmw_widget_on( $slug ) {
	return ! in_array( $slug, (array) get_option( 'wppmw_off', array() ), true );
}

/** Groups in the side list. */
function wppmw_groups() {
	return array(
		'gallery' => 'Gallery',
		'media'   => 'Image & Video',
		'story'   => 'Story',
		'map'     => 'Map',
		'menu'    => 'Menu',
	);
}

/** slug => array( name, one line, group, part of the guide page ). */
function wppmw_cards() {
	return array(
		'justified-carousel' => array( 'Justified Media Carousel', 'Images and videos at one height, each as wide as its own ratio.', 'gallery', '#section4' ),
		'gallery-carousel'   => array( 'Thumbnail Gallery Carousel', 'One large photo with thumbnails or dots. Made for room photos.', 'gallery', '#section10' ),
		'masonry-gallery'    => array( 'Masonry Gallery', 'Photos of different sizes packed together, with filters and a lightbox.', 'gallery', '#section13' ),
		'media-box'          => array( 'Media Box', 'An image or video in a frame of any ratio, playing by itself or on click.', 'media', '#section6' ),
		'timeline-slider'    => array( 'Timeline Slider', 'Slides that tell a story by time or step, such as a day at the resort.', 'story', '#section12' ),
		'scroll-scenes'      => array( 'Scroll Scenes', 'A full-screen background stays in place while the scenes scroll over it.', 'story', '' ),
		'interactive-map'    => array( 'Interactive Map', 'A map with points to click. Each one shows its photo and details.', 'map', '#section1' ),
		'animated-menu'      => array( 'Animated Menu', 'A menu button that opens a full screen, drawer or sheet menu.', 'menu', '#section11' ),
	);
}

/** The name Elementor knows a widget by. The first one kept its name from version 1.0.0. */
function wppmw_widget_name( $slug ) {
	return 'justified-carousel' === $slug ? 'wpp-justified-carousel' : 'wppmw-' . $slug;
}

/** Address of a widget's preview page in wp-admin. */
function wppmw_view_url( $slug ) {
	return admin_url( 'admin.php?page=wppmw&widget=' . $slug );
}

/** slug => number of pages, posts and templates that use it (kept for five minutes). */
function wppmw_usage() {
	$use = get_transient( 'wppmw_usage' );
	if ( is_array( $use ) ) {
		return $use;
	}
	global $wpdb;
	$sum = array();
	foreach ( array_keys( wppmw_widgets() ) as $slug ) {
		$sum[] = $wpdb->prepare( 'SUM( m.meta_value LIKE %s )', '%' . $wpdb->esc_like( '"widgetType":"' . wppmw_widget_name( $slug ) . '"' ) . '%' );
	}
	// phpcs:ignore WordPress.DB -- every part is prepared above.
	$row = $wpdb->get_row( 'SELECT ' . implode( ', ', $sum ) . " FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_elementor_data' AND p.post_type <> 'revision' AND p.post_status IN ( 'publish', 'draft', 'private', 'future', 'pending' )", ARRAY_N );
	$use = array();
	foreach ( array_keys( wppmw_widgets() ) as $i => $slug ) {
		$use[ $slug ] = $row ? (int) $row[ $i ] : 0;
	}
	set_transient( 'wppmw_usage', $use, 5 * MINUTE_IN_SECONDS );
	return $use;
}

/* ---------- Page ---------- */

add_action(
	'admin_menu',
	function () {
		$hook = add_menu_page( 'WP Pro Widgets', 'WP Pro Widgets', 'manage_options', 'wppmw', 'wppmw_dashboard', 'dashicons-screenoptions', 59 );
		add_action(
			'admin_enqueue_scripts',
			function ( $now ) use ( $hook ) {
				if ( $now !== $hook ) {
					return;
				}
				wp_enqueue_style( 'wppmw-dashboard', WPPMW_URL . 'assets/css/dashboard.css', array(), WPPMW_VERSION );
				wp_enqueue_script( 'wppmw-dashboard', WPPMW_URL . 'assets/js/dashboard.js', array(), WPPMW_VERSION, true );
				// Notices of other plugins stay on the other admin pages.
				remove_all_actions( 'admin_notices' );
				remove_all_actions( 'all_admin_notices' );
				wp_localize_script( 'wppmw-dashboard', 'wppmwDash', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wppmw_switch' ) ) );
			}
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( WPPMW_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wppmw' ) ) . '">Widgets</a>' );
		return $links;
	}
);

add_action(
	'wp_ajax_wppmw_switch',
	function () {
		check_ajax_referer( 'wppmw_switch' );
		$slug = isset( $_POST['widget'] ) ? sanitize_key( wp_unslash( $_POST['widget'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! isset( wppmw_widgets()[ $slug ] ) ) {
			wp_send_json_error( null, 403 );
		}
		$off = array_diff( (array) get_option( 'wppmw_off', array() ), array( $slug ) );
		if ( empty( $_POST['on'] ) ) {
			$off[] = $slug;
		}
		update_option( 'wppmw_off', array_values( $off ) );
		wp_send_json_success( array( 'on' => wppmw_widget_on( $slug ) ) );
	}
);

function wppmw_dashboard() {
	$cards = wppmw_cards();
	$view  = isset( $_GET['widget'] ) ? sanitize_key( wp_unslash( $_GET['widget'] ) ) : '';
	if ( isset( $cards[ $view ] ) ) {
		wppmw_view( $view, $cards );
		return;
	}
	$groups = wppmw_groups();
	$use    = wppmw_usage();
	$count  = array_count_values( array_column( $cards, 2 ) );
	$ready  = did_action( 'elementor/loaded' );
	?>
	<div class="wrap wppmw-d">
		<h1>WP Pro Widgets <span class="wppmw-d__ver"><?php echo esc_html( WPPMW_VERSION ); ?></span></h1>
		<p class="wppmw-d__lead">Choose the widgets to show in the Elementor panel. Pages that already use a widget keep it when you turn it off.</p>
		<?php if ( ! $ready ) : ?>
			<div class="notice notice-warning inline"><p>Turn on the Elementor plugin to use the widgets and previews.</p></div>
		<?php endif; ?>
		<div class="wppmw-d__box">
			<nav class="wppmw-d__side" aria-label="Categories">
				<strong>Categories</strong>
				<button type="button" class="is-on" aria-pressed="true" data-group=""><span>All widgets</span><b><?php echo count( $cards ); ?></b></button>
				<?php foreach ( $groups as $key => $g ) : ?>
					<button type="button" aria-pressed="false" data-group="<?php echo esc_attr( $key ); ?>"><span><?php echo esc_html( $g ); ?></span><b><?php echo (int) ( isset( $count[ $key ] ) ? $count[ $key ] : 0 ); ?></b></button>
				<?php endforeach; ?>
				<a href="https://wpprodesign.com/plugins" target="_blank" rel="noopener"><span>More WP Pro plugins</span><i class="dashicons dashicons-external" aria-hidden="true"></i></a>
			</nav>
			<div class="wppmw-d__grid">
				<?php
				foreach ( $cards as $slug => $c ) :
					$on  = wppmw_widget_on( $slug );
					$n   = isset( $use[ $slug ] ) ? $use[ $slug ] : 0;
					?>
					<article class="wppmw-d__card<?php echo $on ? '' : ' is-off'; ?>" data-widget="<?php echo esc_attr( $slug ); ?>" data-group="<?php echo esc_attr( $c[2] ); ?>">
						<div class="wppmw-d__pic">
							<img src="<?php echo esc_url( WPPMW_URL . 'assets/img/thumbs/' . $slug . '-1.webp?v=' . WPPMW_VERSION ); ?>" alt="" width="640" height="420" loading="lazy">
							<div class="wppmw-d__act">
								<a class="wppmw-d__view" href="<?php echo esc_url( wppmw_view_url( $slug ) ); ?>">Preview</a>
								<a href="<?php echo esc_url( WPPMW_GUIDE . $c[3] ); ?>" target="_blank" rel="noopener">Details</a>
							</div>
						</div>
						<div class="wppmw-d__txt">
							<h2><a href="<?php echo esc_url( wppmw_view_url( $slug ) ); ?>"><?php echo esc_html( $c[0] ); ?></a></h2>
							<label class="wppmw-d__sw"><input type="checkbox" role="switch" <?php checked( $on ); ?> aria-label="<?php echo esc_attr( $c[0] ); ?>"><i></i></label>
							<p><?php echo esc_html( $c[1] ); ?></p>
							<small><?php echo $n ? esc_html( sprintf( 1 === $n ? 'Used in %d page or template' : 'Used in %d pages and templates', $n ) ) : 'Not used on this site yet'; ?></small>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<p class="wppmw-d__msg" role="status" aria-live="polite"></p>
	</div>
	<?php
}

/** One widget: what it does, then the real widget in a frame with ready styles and screen sizes. */
function wppmw_view( $slug, $cards ) {
	$c      = $cards[ $slug ];
	$groups = wppmw_groups();
	$use    = wppmw_usage();
	$n      = isset( $use[ $slug ] ) ? $use[ $slug ] : 0;
	$ready  = did_action( 'elementor/loaded' );
	$thumb  = WPPMW_URL . 'assets/img/thumbs/' . $slug . '-';
	$styles = wppmw_preview_styles( $slug );
	$widget = $ready ? \Elementor\Plugin::$instance->widgets_manager->get_widget_types( wppmw_widget_name( $slug ) ) : null;
	$slugs  = array_keys( $cards );
	$at     = array_search( $slug, $slugs, true );
	$prev   = $slugs[ ( $at + count( $slugs ) - 1 ) % count( $slugs ) ];
	$next   = $slugs[ ( $at + 1 ) % count( $slugs ) ];
	?>
	<div class="wrap wppmw-d wppmw-v">
		<h1 class="screen-reader-text"><?php echo esc_html( $c[0] ); ?></h1>
		<div class="wppmw-v__hero">
			<div>
				<nav class="wppmw-v__crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wppmw' ) ); ?>">Widgets</a> / <span><?php echo esc_html( $groups[ $c[2] ] ); ?></span></nav>
				<h2><?php echo esc_html( $c[0] ); ?></h2>
				<p class="wppmw-v__kind">Widget for Elementor</p>
				<p class="wppmw-v__btns"><a href="#wppmw-demo"><i class="dashicons dashicons-visibility" aria-hidden="true"></i>Demo</a><a href="<?php echo esc_url( WPPMW_GUIDE . $c[3] ); ?>" target="_blank" rel="noopener"><i class="dashicons dashicons-media-document" aria-hidden="true"></i>Details on WP Pro</a></p>
				<p class="wppmw-v__lead"><?php echo esc_html( $c[1] ); ?></p>
				<ul>
					<?php foreach ( wppmw_points( $slug ) as $point ) : ?>
						<li><?php echo esc_html( $point ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p class="wppmw-v__state" data-widget="<?php echo esc_attr( $slug ); ?>"><label class="wppmw-d__sw"><input type="checkbox" role="switch" <?php checked( wppmw_widget_on( $slug ) ); ?> aria-label="<?php echo esc_attr( $c[0] ); ?>"><i></i></label><span>Show in the Elementor panel<small><?php echo $n ? esc_html( sprintf( 1 === $n ? 'Used in %d page or template' : 'Used in %d pages and templates', $n ) ) : 'Not used on this site yet'; ?></small></span></p>
			</div>
			<div class="wppmw-v__art" aria-hidden="true"><img src="<?php echo esc_url( $thumb . '1.webp?v=' . WPPMW_VERSION ); ?>" alt="" width="640" height="420"><?php if ( isset( $styles[1] ) ) : ?><img src="<?php echo esc_url( $thumb . '2.webp?v=' . WPPMW_VERSION ); ?>" alt="" width="640" height="420"><?php endif; ?></div>
		</div>
		<p class="wppmw-d__msg" role="status" aria-live="polite"></p>
		<?php if ( ! $widget ) : ?>
			<div class="notice notice-warning inline"><p>Turn on Elementor and its Container feature to see the preview.</p></div>
		<?php else : ?>
		<div class="wppmw-v__demo" id="wppmw-demo">
			<div class="wppmw-v__side">
				<strong>Choose style</strong>
				<div class="wppmw-v__list">
				<?php
				foreach ( $styles as $i => $st ) :
					$src = wp_nonce_url( add_query_arg( array( 'wppmw_preview' => $slug, 'style' => $i ), home_url( '/' ) ), 'wppmw_preview' );
					?>
					<button type="button" class="<?php echo $i ? '' : 'is-on'; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>" data-src="<?php echo esc_url( $src ); ?>" data-set="<?php echo esc_attr( wppmw_style_note( $widget, $st[1] ) ); ?>"><img src="<?php echo esc_url( $thumb . ( $i + 1 ) . '.webp?v=' . WPPMW_VERSION ); ?>" alt="" width="640" height="420" loading="lazy"><span><?php echo esc_html( $st[0] ); ?></span></button>
				<?php endforeach; ?>
				</div>
			</div>
			<div class="wppmw-v__main">
				<div class="wppmw-v__bar">
					<button type="button" data-step="-1" aria-label="Previous style"><i class="dashicons dashicons-arrow-left-alt"></i></button>
					<button type="button" data-step="1" aria-label="Next style"><i class="dashicons dashicons-arrow-right-alt"></i></button>
					<span class="wppmw-v__size"><button type="button" class="is-on" data-w="1280" aria-label="Desktop"><i class="dashicons dashicons-desktop"></i></button><button type="button" data-w="820" aria-label="Tablet"><i class="dashicons dashicons-tablet"></i></button><button type="button" data-w="390" aria-label="Mobile"><i class="dashicons dashicons-smartphone"></i></button></span>
					<a class="wppmw-v__open" target="_blank" href="#">Open full page</a>
				</div>
				<div class="wppmw-v__stage"><iframe title="Preview"></iframe></div>
				<p class="wppmw-v__set"><b>Settings of this style</b> <span></span></p>
			</div>
		</div>
		<p class="wppmw-d__lead">The photos come with the plugin. The main colours and fonts come from this site.</p>
		<?php endif; ?>
		<nav class="wppmw-v__more" aria-label="More widgets"><a href="<?php echo esc_url( wppmw_view_url( $prev ) ); ?>"><small>Previous</small><?php echo esc_html( $cards[ $prev ][0] ); ?></a><a href="<?php echo esc_url( admin_url( 'admin.php?page=wppmw' ) ); ?>">All widgets</a><a href="<?php echo esc_url( wppmw_view_url( $next ) ); ?>"><small>Next</small><?php echo esc_html( $cards[ $next ][0] ); ?></a></nav>
	</div>
	<?php
}

/** Three things each widget does. */
function wppmw_points( $slug ) {
	$all = array(
		'justified-carousel' => array( 'Mix images, YouTube, Vimeo and video files in one slider', 'Portrait and landscape photos share one height, with no cropping', 'Drag or swipe, autoplay, and run to the edge of the screen' ),
		'gallery-carousel'   => array( 'Takes photos from the ACF gallery field of each room', 'Shows a row of thumbnails or dots', 'Opens the photo in a lightbox on click' ),
		'masonry-gallery'    => array( 'Photos of different sizes that end on one line', 'Filter buttons and captions', 'Videos can sit between the photos' ),
		'media-box'          => array( 'Set your own frame ratio for images and videos', 'Videos play by themselves, on hover or on click', 'Takes the image or video from an ACF field' ),
		'timeline-slider'    => array( 'Each slide has a time, title, text, and an image or video', 'Click a time to jump to its slide', 'The edge of the next slide shows there is more' ),
		'scroll-scenes'      => array( 'Put any widget in each scene', 'Use an image or a video as the background', 'Backgrounds fade or wipe as you scroll' ),
		'interactive-map'    => array( 'Use the hotel\'s own map and drag the points into place', 'Type the content, or take it from posts such as attractions', 'Show the card beside the map, below it, or split with a large photo' ),
		'animated-menu'      => array( 'Uses your WordPress menus, with sub-menus', '8 ways to open and 4 icon animations', 'Add text and a button under the menu' ),
	);
	return isset( $all[ $slug ] ) ? $all[ $slug ] : array();
}

/** "Arrows: Always · Dots: On" from the settings of a style, in the words of the Elementor panel. */
function wppmw_style_note( $widget, $set ) {
	$all = $widget->get_controls();
	$out = array();
	foreach ( $set as $key => $value ) {
		if ( ! is_string( $value ) || ! isset( $all[ $key ] ) || ! in_array( $all[ $key ]['type'], array( 'select', 'choose', 'switcher' ), true ) ) {
			continue;
		}
		$name = 'switcher' === $all[ $key ]['type'] ? ( 'yes' === $value ? 'On' : 'Off' ) : $value;
		if ( isset( $all[ $key ]['options'][ $value ] ) ) {
			$name = $all[ $key ]['options'][ $value ];
			$name = is_array( $name ) ? $name['title'] : $name;
		}
		$out[] = $all[ $key ]['label'] . ': ' . $name;
	}
	return $out ? implode( ' · ', $out ) : 'Default settings';
}
