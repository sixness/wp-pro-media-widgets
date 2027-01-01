<?php
/**
 * One arrow and one dot for the whole site: wp-admin › WP Pro Widgets › Arrows & dots.
 * Widgets whose arrow or dot is "Site default" follow it, or every widget when that is chosen.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Choices of a widget's "Arrow icon". */
function wppmw_arrow_options() {
	return array(
		'site'         => 'Site default (WP Pro Widgets › Arrows & dots)',
		'chevron'      => 'Chevron, thin',
		'chevron-bold' => 'Chevron, bold',
		'arrow'        => 'Short arrow',
		'line'         => 'Long arrow, thin',
		'line-bold'    => 'Long arrow, bold',
		'triangle'     => 'Triangle',
		'circle'       => 'Arrow in a circle',
		'custom'       => 'Custom: icon library or upload SVG',
	);
}

/** Choices of a widget's "Dot style". */
function wppmw_dot_options() {
	return array(
		'site'    => 'Site default (WP Pro Widgets › Arrows & dots)',
		'outline' => 'Outline, current one filled',
		'filled'  => 'All filled',
		'bar'     => 'Short lines',
		'square'  => 'Squares',
		'diamond' => 'Diamonds',
		'custom'  => 'Custom: icon library or upload SVG',
	);
}

/** The saved choice: arrow, next, prev (SVG code), dot, dot_svg, all. Empty arrow or dot = each widget's own. */
function wppmw_nav_saved() {
	$o = get_option( 'wppmw_nav', array() );
	return array_merge( array( 'arrow' => '', 'next' => '', 'prev' => '', 'dot' => '', 'dot_svg' => '', 'all' => 0 ), is_array( $o ) ? $o : array() );
}

/**
 * Widget settings with the site's arrow and dot filled in.
 *
 * @param array  $s     settings for display
 * @param string $arrow the widget's own arrow when the site has none
 * @param string $dot   the widget's own dot when the site has none
 */
function wppmw_site_nav( $s, $arrow, $dot = 'filled' ) {
	// The samples in the preview always show their own style.
	$site = apply_filters( 'wppmw_site_nav', wppmw_nav_saved() );
	$own  = ! isset( $s['arrow_style'] ) || 'site' === $s['arrow_style'];
	if ( ! empty( $site['arrow'] ) && ( $own || $site['all'] ) ) {
		$s['arrow_site']      = true;
		$s['arrow_style']     = $site['arrow'];
		$s['arrow_next_icon'] = array( 'svg' => $site['next'] );
		$s['arrow_prev_icon'] = array( 'svg' => $site['prev'] );
	} elseif ( $own ) {
		$s['arrow_style'] = $arrow;
	}
	$own = ! isset( $s['dot_style'] ) || 'site' === $s['dot_style'];
	if ( ! empty( $site['dot'] ) && ( $own || $site['all'] ) ) {
		$s['dot_style'] = $site['dot'];
		$s['dot_icon']  = array( 'svg' => $site['dot_svg'] );
	} elseif ( $own ) {
		$s['dot_style'] = $dot;
	}
	$s['dot_html'] = 'custom' === $s['dot_style'] ? wppmw_icon_html( isset( $s['dot_icon'] ) ? $s['dot_icon'] : array() ) : '';
	if ( 'custom' === $s['dot_style'] && '' === $s['dot_html'] ) {
		$s['dot_style'] = $dot;
	}
	return $s;
}

/** SVG code from an upload: scripts and outside links removed, size left to CSS. "" when it isn't a usable SVG. */
function wppmw_clean_svg( $code ) {
	if ( strlen( $code ) > 50000 || false === stripos( $code, '<svg' ) || ! class_exists( '\Elementor\Core\Utils\Svg\Svg_Sanitizer' ) ) {
		return '';
	}
	$code = ( new \Elementor\Core\Utils\Svg\Svg_Sanitizer() )->sanitize( $code );
	$doc  = new DOMDocument();
	if ( ! $code || ! @$doc->loadXML( $code, LIBXML_NONET ) || ! $doc->documentElement || 'svg' !== strtolower( $doc->documentElement->localName ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return '';
	}
	$svg = $doc->documentElement;
	$w   = (float) $svg->getAttribute( 'width' );
	$h   = (float) $svg->getAttribute( 'height' );
	if ( ! $svg->getAttribute( 'viewBox' ) ) {
		if ( ! $w || ! $h ) {
			return '';
		}
		$svg->setAttribute( 'viewBox', "0 0 $w $h" );
	}
	$svg->removeAttribute( 'width' );
	$svg->removeAttribute( 'height' );
	$svg->removeAttribute( 'id' );
	$svg->removeAttribute( 'class' );
	$svg->setAttribute( 'aria-hidden', 'true' );
	return (string) $doc->saveXML( $svg );
}

/* The lightbox of the gallery widgets uses the site's arrow too. */
function wppmw_lightbox_arrows() {
	$site = apply_filters( 'wppmw_site_nav', wppmw_nav_saved() );
	if ( ! empty( $site['arrow'] ) ) {
		$pair = wppmw_arrow_pair( $site['arrow'], array( 'svg' => $site['next'] ), array( 'svg' => $site['prev'] ) );
		wp_add_inline_script( 'wppmw-lightbox', 'window.wppmwArrows=' . wp_json_encode( $pair, JSON_HEX_TAG ) . ';', 'before' );
	}
}

/* ---------- Settings page ---------- */

/** Saves the form; runs before the page is printed. */
function wppmw_nav_save() {
	if ( ! isset( $_POST['wppmw_nav'] ) ) {
		return;
	}
	check_admin_referer( 'wppmw_nav' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', '', array( 'response' => 403 ) );
	}
	$old  = wppmw_nav_saved();
	$new  = $old;
	$bad  = false;
	$pick = function ( $name, $options ) {
		$v = isset( $_POST[ $name ] ) ? sanitize_key( wp_unslash( $_POST[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return 'site' !== $v && isset( $options[ $v ] ) ? $v : '';
	};
	$new['arrow'] = $pick( 'arrow', wppmw_arrow_options() );
	$new['dot']   = $pick( 'dot', wppmw_dot_options() );
	$new['all']   = empty( $_POST['all'] ) ? 0 : 1;
	foreach ( array( 'next', 'prev', 'dot_svg' ) as $key ) {
		if ( ! empty( $_POST[ 'remove_' . $key ] ) ) {
			$new[ $key ] = '';
		}
		if ( ! empty( $_FILES[ $key ]['tmp_name'] ) && is_uploaded_file( $_FILES[ $key ]['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$svg = $_FILES[ $key ]['size'] > 50000 ? '' : wppmw_clean_svg( (string) file_get_contents( $_FILES[ $key ]['tmp_name'] ) ); // phpcs:ignore WordPress
			if ( '' === $svg ) {
				$bad = true;
			} else {
				$new[ $key ] = $svg;
			}
		}
	}
	// "Your SVG" without a file would show nothing.
	if ( ( 'custom' === $new['arrow'] && '' === $new['next'] ) || ( 'custom' === $new['dot'] && '' === $new['dot_svg'] ) ) {
		$bad = true;
	}
	if ( ! $bad ) {
		update_option( 'wppmw_nav', $new );
		if ( did_action( 'elementor/loaded' ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache(); // Elementor keeps finished widgets in its cache.
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=wppmw&tab=arrows&done=' . ( $bad ? 'svg' : 'yes' ) ) );
	exit;
}

function wppmw_nav_page() {
	$o      = wppmw_nav_saved();
	$done   = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$tile   = function ( $group, $value, $label, $icon ) use ( $o ) {
		printf(
			'<label class="wppmw-n__tile"><input type="radio" name="%1$s" value="%2$s"%3$s><span><i class="wppmw-n__ico" aria-hidden="true">%4$s</i>%5$s</span></label>',
			esc_attr( $group ),
			esc_attr( $value ),
			checked( $o[ $group ], $value, false ),
			$icon, // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG, or cleaned on upload.
			esc_html( $label )
		);
	};
	$file   = function ( $key, $label, $note ) use ( $o ) {
		printf(
			'<div class="wppmw-n__file"><label><b>%1$s</b><input type="file" name="%2$s" accept=".svg,image/svg+xml"></label><small>%3$s</small>%4$s</div>',
			esc_html( $label ),
			esc_attr( $key ),
			esc_html( $note ),
			$o[ $key ] ? '<div class="wppmw-n__now"><i class="wppmw-n__ico">' . $o[ $key ] . '</i><span>In use</span><label><input type="checkbox" name="remove_' . esc_attr( $key ) . '" value="1"> Remove</label></div>' : '' // phpcs:ignore WordPress.Security.EscapeOutput
		);
	};
	$dots   = function ( $style, $svg = '' ) {
		return '<span class="wppmw-n__dots" data-dot="' . esc_attr( $style ) . '"><u class="is-on">' . $svg . '</u><u>' . $svg . '</u><u>' . $svg . '</u></span>';
	};
	$labels = wppmw_arrow_options();
	$dlabel = wppmw_dot_options();
	?>
	<div class="wrap wppmw-d wppmw-n">
		<p class="wppmw-v__crumb"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wppmw' ) ); ?>">WP Pro Widgets</a> / Arrows &amp; dots</p>
		<h1>Arrows &amp; dots</h1>
		<p class="wppmw-d__lead">One arrow and one dot for the whole site. Size and colour stay with each widget.</p>
		<?php if ( 'yes' === $done ) : ?>
			<p class="wppmw-n__note">Saved. If the site has a page cache, clear it to see the change.</p>
		<?php elseif ( 'svg' === $done ) : ?>
			<p class="wppmw-n__note is-bad">Not saved. Choose an SVG file under 50 KB, drawn as shapes, for each "Your SVG".</p>
		<?php endif; ?>
		<form class="wppmw-n__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin.php?page=wppmw&tab=arrows' ) ); ?>">
			<?php wp_nonce_field( 'wppmw_nav' ); ?>
			<input type="hidden" name="wppmw_nav" value="1">
			<div class="wppmw-n__main">
				<fieldset>
					<legend>Arrow</legend>
					<div class="wppmw-n__tiles">
						<?php
						$tile( 'arrow', '', "Each widget's own", '<em>Auto</em>' );
						foreach ( array_diff_key( $labels, array( 'site' => 1, 'custom' => 1 ) ) as $key => $label ) {
							$tile( 'arrow', $key, $label, wppmw_preset_arrow_svg( $key ) );
						}
						$tile( 'arrow', 'custom', 'Your SVG', $o['next'] ? $o['next'] : '<em>SVG</em>' );
						?>
					</div>
					<div class="wppmw-n__files" data-for="arrow">
						<?php
						$file( 'next', 'Next arrow (SVG)', 'Pointing right, in one colour.' );
						$file( 'prev', 'Previous arrow (SVG)', 'Optional. Empty = the next arrow, mirrored.' );
						?>
					</div>
				</fieldset>
				<fieldset>
					<legend>Dots</legend>
					<div class="wppmw-n__tiles">
						<?php
						$tile( 'dot', '', "Each widget's own", '<em>Auto</em>' );
						foreach ( array_diff_key( $dlabel, array( 'site' => 1, 'custom' => 1 ) ) as $key => $label ) {
							$tile( 'dot', $key, $label, $dots( $key ) );
						}
						$tile( 'dot', 'custom', 'Your SVG', $o['dot_svg'] ? $dots( 'custom', $o['dot_svg'] ) : '<em>SVG</em>' );
						?>
					</div>
					<div class="wppmw-n__files" data-for="dot">
						<?php $file( 'dot_svg', 'Dot (SVG)', 'One small shape in one colour.' ); ?>
					</div>
				</fieldset>
				<fieldset>
					<legend>Use on</legend>
					<label class="wppmw-n__row"><input type="radio" name="all" value="0"<?php checked( ! $o['all'] ); ?>><span><b>Widgets set to Site default</b>Every widget whose arrow or dot nobody has changed. A widget with its own choice keeps it.</span></label>
					<label class="wppmw-n__row"><input type="radio" name="all" value="1"<?php checked( (bool) $o['all'] ); ?>><span><b>Every widget</b>Also the ones with their own choice. Their choice comes back when you switch this off.</span></label>
				</fieldset>
				<button type="submit" class="wppmw-n__save">Save changes</button>
			</div>
			<aside class="wppmw-n__side">
				<div class="wppmw-n__view" style="background-image:url(<?php echo esc_url( WPPMW_URL . 'assets/img/demo/3.webp' ); ?>)">
					<span class="wppmw-n__prev"></span><span class="wppmw-n__next"></span><span class="wppmw-n__bottom"></span>
				</div>
				<p>Used in Justified Media Carousel, Thumbnail Gallery Carousel, Timeline Slider, Interactive Map and the lightbox. Dots: the two carousels.</p>
			</aside>
		</form>
	</div>
	<?php
}
