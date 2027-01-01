<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use Elementor\Modules\NestedElements\Controls\Control_Nested_Repeater;
use Elementor\Repeater;
use Elementor\Utils;

/**
 * Scroll Scenes: a full-screen background that stays in place while the scenes scroll over it. Each scene has its own
 * image or video background, and is an Elementor container that takes any widgets.
 */
class WPPMW_Scroll_Scenes extends Widget_Nested_Base {

	public function get_name() {
		return 'wppmw-scroll-scenes';
	}

	public function get_title() {
		return esc_html__( 'Scroll Scenes', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'scroll-scenes' );
	}

	public function get_icon() {
		return 'eicon-parallax';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'scroll', 'scene', 'sticky', 'parallax', 'background', 'video', 'story', 'fullscreen', 'nested', 'wpp', 'wp pro' );
	}

	public function get_style_depends(): array {
		return array( 'wppmw-scroll-scenes' );
	}

	public function get_script_depends(): array {
		return array( 'wppmw-scroll-scenes' );
	}

	/* ---------- Nested containers ---------- */

	private function scene_container( $index ) {
		return array(
			'elType'   => 'container',
			'settings' => array(
				/* translators: %d: scene number. */
				'_title'               => sprintf( __( 'Scene #%d', 'wp-pro-media-widgets' ), $index ),
				'content_width'        => 'full',
				'flex_justify_content' => 'center',
				'flex_align_items'     => 'center',
			),
		);
	}

	protected function get_default_children_elements() {
		return array( $this->scene_container( 1 ), $this->scene_container( 2 ) );
	}

	protected function get_default_repeater_title_setting_key() {
		return 'scene_title';
	}

	protected function get_default_children_title() {
		/* translators: %d: scene number. */
		return esc_html__( 'Scene #%d', 'wp-pro-media-widgets' );
	}

	protected function get_default_children_placeholder_selector() {
		return '.wppmw-ss__scenes';
	}

	/* ---------- Controls ---------- */

	protected function register_controls() {

		$this->start_controls_section( 'section_scenes', array( 'label' => esc_html__( 'Scenes', 'wp-pro-media-widgets' ) ) );

		$r = new Repeater();
		$r->add_control(
			'scene_title',
			array(
				'label'       => esc_html__( 'Name', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Scene', 'wp-pro-media-widgets' ),
				'description' => esc_html__( 'Only for you, not shown on the page.', 'wp-pro-media-widgets' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'bg_type',
			array(
				'label'   => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'image',
				'toggle'  => false,
				'options' => array(
					'image' => array( 'title' => esc_html__( 'Image', 'wp-pro-media-widgets' ), 'icon' => 'eicon-image-bold' ),
					'video' => array( 'title' => esc_html__( 'Video', 'wp-pro-media-widgets' ), 'icon' => 'eicon-video-camera' ),
				),
			)
		);
		$r->add_control(
			'video_source',
			array(
				'label'     => esc_html__( 'Video from', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'url',
				'options'   => array(
					'url'     => esc_html__( 'URL (YouTube, Vimeo or MP4)', 'wp-pro-media-widgets' ),
					'library' => esc_html__( 'Media Library', 'wp-pro-media-widgets' ),
				),
				'condition' => array( 'bg_type' => 'video' ),
			)
		);
		$r->add_control(
			'video_url',
			array(
				'label'       => esc_html__( 'Video URL', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://vimeo.com/… / https://youtu.be/… / .mp4',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'bg_type' => 'video', 'video_source' => 'url' ),
			)
		);
		$r->add_control(
			'video_file',
			array(
				'label'       => esc_html__( 'Video file', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'bg_type' => 'video', 'video_source' => 'library' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'       => esc_html__( 'Image / video cover', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => '' ),
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'For a video: shown until it plays, when there is no video, and to visitors who ask for less motion.', 'wp-pro-media-widgets' ),
			)
		);
		$r->add_responsive_control(
			'position',
			array(
				'label'     => esc_html__( 'Focus point', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''              => esc_html__( 'Centre', 'wp-pro-media-widgets' ),
					'center top'    => esc_html__( 'Top', 'wp-pro-media-widgets' ),
					'center bottom' => esc_html__( 'Bottom', 'wp-pro-media-widgets' ),
					'left center'   => esc_html__( 'Left', 'wp-pro-media-widgets' ),
					'right center'  => esc_html__( 'Right', 'wp-pro-media-widgets' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppmw-ss__layer{{CURRENT_ITEM}}' => '--ss-pos: {{VALUE}};' ),
			)
		);
		$r->add_control(
			'overlay',
			array(
				'label'       => esc_html__( 'Overlay colour', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Lower its opacity in the colour picker. Empty = the overlay of all scenes (Style).', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-ss__layer{{CURRENT_ITEM}}' => '--ss-overlay: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'scenes',
			array(
				'label'       => esc_html__( 'Scenes', 'wp-pro-media-widgets' ),
				'type'        => Control_Nested_Repeater::CONTROL_TYPE,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array( 'scene_title' => __( 'Scene #1', 'wp-pro-media-widgets' ), 'bg_type' => 'image', 'image' => array( 'url' => Utils::get_placeholder_image_src() ) ),
					array( 'scene_title' => __( 'Scene #2', 'wp-pro-media-widgets' ), 'bg_type' => 'video' ),
				),
				'title_field' => '{{{ scene_title }}}',
				'button_text' => esc_html__( 'Add scene', 'wp-pro-media-widgets' ),
			)
		);
		$this->add_control(
			'scenes_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Each scene is a container: drop any widgets or containers into it on the page, or pick it in the Structure panel.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'image',
				'default' => 'full',
				'exclude' => array( 'custom' ),
			)
		);
		$this->end_controls_section();

		/* ================= Scroll ================= */
		$this->start_controls_section( 'section_scroll', array( 'label' => esc_html__( 'Scroll', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'effect',
			array(
				'label'       => esc_html__( 'Background change', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'scroll',
				'options'     => array(
					'scroll' => esc_html__( 'Fade with the scroll', 'wp-pro-media-widgets' ),
					'fade'   => esc_html__( 'Fade by itself', 'wp-pro-media-widgets' ),
					'wipe'   => esc_html__( 'Wipe up with the scroll', 'wp-pro-media-widgets' ),
					'cut'    => esc_html__( 'No effect', 'wp-pro-media-widgets' ),
				),
				'render_type' => 'template',
			)
		);
		$this->add_control(
			'fade_time',
			array(
				'label'      => esc_html__( 'Fade time (seconds)', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0.1, 'max' => 5, 'step' => 0.1 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 1.4 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-ss' => '--ss-fade: {{SIZE}}s;' ),
				'condition'  => array( 'effect' => 'fade' ),
			)
		);
		$this->add_control(
			'switch_at',
			array(
				'label'       => esc_html__( 'Change when the next scene reaches (% of the screen from the top)', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 10, 'max' => 95 ) ),
				'default'     => array( 'unit' => '%', 'size' => 50 ),
				'condition'   => array( 'effect!' => 'wipe' ),
				'render_type' => 'template',
			)
		);
		$this->add_responsive_control(
			'scene_height',
			array(
				'label'          => esc_html__( 'Scene height', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'vh', 'svh', 'px', 'custom' ),
				'range'          => array(
					'vh'  => array( 'min' => 50, 'max' => 300 ),
					'svh' => array( 'min' => 50, 'max' => 300 ),
					'px'  => array( 'min' => 300, 'max' => 2000 ),
				),
				'default'        => array( 'unit' => 'vh', 'size' => 100 ),
				'description'    => esc_html__( 'At least this high; a scene with more content grows. Higher = the scene stays longer.', 'wp-pro-media-widgets' ),
				'selectors'      => array( '{{WRAPPER}} .wppmw-ss' => '--ss-h: {{SIZE}}{{UNIT}};' ),
				'separator'      => 'before',
			)
		);
		$this->add_control(
			'stretch',
			array(
				'label'        => esc_html__( 'Full screen width', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Reaches both screen edges, also inside a container with padding or a boxed width.', 'wp-pro-media-widgets' ),
				'render_type'  => 'template',
			)
		);
		$this->add_control(
			'pause_button',
			array(
				'label'        => esc_html__( 'Pause button for videos', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'A small button in the corner that stops the background video (asked for by accessibility rules when a video runs longer than 5 seconds).', 'wp-pro-media-widgets' ),
				'render_type'  => 'template',
			)
		);
		$this->add_control(
			'sticky_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'If the background scrolls away instead of staying, a parent container has Overflow: Hidden. Set it to Default.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* ================= Style ================= */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'overlay_all',
			array(
				'label'     => esc_html__( 'Overlay colour, all scenes', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF73',
				'selectors' => array( '{{WRAPPER}} .wppmw-ss' => '--ss-overlay-all: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'base_color',
			array(
				'label'       => esc_html__( 'Colour behind the media', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'default'     => '#F1F0ED',
				'description' => esc_html__( 'Seen while an image loads.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-ss' => '--ss-base: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'pause_color',
			array(
				'label'     => esc_html__( 'Pause button colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1F2124',
				'selectors' => array( '{{WRAPPER}} .wppmw-ss' => '--ss-pause: {{VALUE}};' ),
				'condition' => array( 'pause_button' => 'yes' ),
			)
		);
		$this->add_control(
			'pause_bg',
			array(
				'label'     => esc_html__( 'Pause button background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-ss' => '--ss-pause-bg: {{VALUE}};' ),
				'condition' => array( 'pause_button' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/* ---------- Page ---------- */

	/** The video of a scene, or null. */
	private static function scene_video( $item ) {
		if ( ! isset( $item['bg_type'] ) || 'video' !== $item['bg_type'] ) {
			return null;
		}
		if ( isset( $item['video_source'] ) && 'library' === $item['video_source'] ) {
			$file = wppmw_field_media( isset( $item['video_file'] ) ? $item['video_file'] : '' );
			return wppmw_video_info( $file['url'] ? $file['url'] : ( $file['id'] ? wp_get_attachment_url( $file['id'] ) : '' ) );
		}
		return wppmw_video_info( isset( $item['video_url'] ) && is_string( $item['video_url'] ) ? $item['video_url'] : '' );
	}

	private static function layer( $item, $i, $size ) {
		$video = self::scene_video( $item );
		$img   = wppmw_field_media( isset( $item['image'] ) ? $item['image'] : '' );
		if ( $video && ! $img['id'] && ! $img['url'] ) {
			if ( 'youtube' === $video['type'] ) {
				$img['url'] = 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg';
			} elseif ( 'vimeo' === $video['type'] ) {
				$meta       = wppmw_vimeo_meta( $video['id'], $video['hash'] );
				$img['url'] = $meta ? $meta['thumb'] : '';
			}
		}
		$attr = array( 'class' => 'wppmw-ss__media', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '100vw' );
		$html = '';
		if ( $img['id'] ) {
			$html = wp_get_attachment_image( $img['id'], $size, false, $attr );
		}
		if ( ! $html && $img['url'] ) {
			$html = '<img class="wppmw-ss__media" src="' . esc_url( $img['url'] ) . '" alt="" loading="lazy" decoding="async">';
		}
		$data = '';
		if ( $video && 'file' === $video['type'] ) {
			$data  = ' data-video="file"';
			$html .= '<video class="wppmw-ss__media wppmw-ss__video" data-src="' . esc_url( $video['url'] ) . '" muted loop playsinline preload="none" disablepictureinpicture tabindex="-1"></video>';
		} elseif ( $video ) {
			$ratio = wppmw_video_ratio( $video );
			$data  = ' data-video="' . esc_attr( $video['type'] ) . '" data-ratio="' . esc_attr( round( $ratio ? $ratio : 16 / 9, 4 ) ) . '" data-src="' . esc_url( wppmw_embed_url( $video, 'background' ) ) . '"';
		}
		return sprintf(
			'<div class="wppmw-ss__layer elementor-repeater-item-%1$s%2$s"%3$s>%4$s</div>',
			esc_attr( isset( $item['_id'] ) ? $item['_id'] : $i ),
			0 === $i ? ' is-on' : '',
			$data, // Escaped above.
			$html
		);
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$scenes = ! empty( $s['scenes'] ) && is_array( $s['scenes'] ) ? array_values( $s['scenes'] ) : array();
		if ( ! $scenes ) {
			return;
		}
		$effect = isset( $s['effect'] ) && in_array( $s['effect'], array( 'scroll', 'fade', 'wipe', 'cut' ), true ) ? $s['effect'] : 'scroll';
		$at     = isset( $s['switch_at']['size'] ) && is_numeric( $s['switch_at']['size'] ) ? (float) $s['switch_at']['size'] : 50;
		$size   = ! empty( $s['image_size'] ) ? $s['image_size'] : 'full';
		$video  = false;

		echo '<div class="wppmw-ss' . ( 'yes' === $s['stretch'] ? ' wppmw-ss--full' : '' ) . '" data-effect="' . esc_attr( $effect ) . '" data-at="' . esc_attr( $at ) . '">';
		echo '<div class="wppmw-ss__bg"><div class="wppmw-ss__stage"><div class="wppmw-ss__layers" aria-hidden="true">';
		foreach ( $scenes as $i => $item ) {
			$video = $video || self::scene_video( $item );
			echo self::layer( $item, $i, $size ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in layer().
		}
		echo '</div></div></div><div class="wppmw-ss__scenes">';
		foreach ( $scenes as $i => $item ) {
			$this->print_child( $i );
		}
		echo '</div>';
		if ( $video && 'yes' === $s['pause_button'] ) {
			$this->pause_html();
		}
		echo '</div>';
	}

	private function pause_html() {
		?>
		<div class="wppmw-ss__ctl"><button type="button" class="wppmw-ss__pause" hidden aria-pressed="false" aria-label="<?php echo esc_attr__( 'Pause the background video', 'wp-pro-media-widgets' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="a" d="M8 5v14M16 5v14"/><path class="b" d="M8 5l11 7-11 7z"/></svg></button></div>
		<?php
	}

	/* ---------- Editor ---------- */

	protected function content_template() {
		?>
		<#
		var scenes = settings.scenes || [];
		var effect = settings.effect || 'scroll';
		var at = settings.switch_at && settings.switch_at.size ? settings.switch_at.size : 50;
		var anyVideo = false;
		var info = function( u ) {
			var m;
			u = String( u || '' ).trim();
			if ( ! u ) { return null; }
			if ( m = u.match( /(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:shorts\/|embed\/|live\/|v\/|.*[?&]v=))([\w-]{11})/i ) ) {
				return { type: 'youtube', src: 'https://www.youtube-nocookie.com/embed/' + m[1] + '?autoplay=1&mute=1&controls=0&playsinline=1&rel=0&enablejsapi=1&loop=1&playlist=' + m[1] };
			}
			if ( m = u.match( /vimeo\.com\/(?:.*?\/)?(?:video\/)?(\d{5,})(?:\/([0-9a-f]{6,}))?/i ) ) {
				return { type: 'vimeo', src: 'https://player.vimeo.com/video/' + m[1] + '?background=1&autoplay=1&loop=1&muted=1&autopause=0&dnt=1' + ( m[2] ? '&h=' + m[2] : '' ) };
			}
			return /^(https?:)?\/\//i.test( u ) ? { type: 'file', src: u } : null;
		};
		#>
		<div class="wppmw-ss<# if ( 'yes' === settings.stretch ) { #> wppmw-ss--full<# } #>" data-effect="{{ effect }}" data-at="{{ at }}">
			<div class="wppmw-ss__bg"><div class="wppmw-ss__stage"><div class="wppmw-ss__layers" aria-hidden="true">
				<# _.each( scenes, function( item, i ) {
					var v = 'video' === item.bg_type ? info( 'library' === item.video_source ? ( item.video_file && item.video_file.url ) : item.video_url ) : null;
					if ( v ) { anyVideo = true; }
					var img = item.image && item.image.url ? item.image.url : '';
				#>
				<div class="wppmw-ss__layer elementor-repeater-item-{{ item._id }}<# if ( ! i ) { #> is-on<# } #>"<# if ( v ) { #> data-video="{{ v.type }}" data-src="{{ v.src }}" data-ratio="1.7778"<# } #>>
					<# if ( img ) { #><img class="wppmw-ss__media" src="{{ img }}" alt=""><# } #>
					<# if ( v && 'file' === v.type ) { #><video class="wppmw-ss__media wppmw-ss__video" data-src="{{ v.src }}" muted loop playsinline preload="none" tabindex="-1"></video><# } #>
				</div>
				<# } ); #>
			</div></div></div>
			<div class="wppmw-ss__scenes"></div>
			<# if ( anyVideo && 'yes' === settings.pause_button ) { #><?php $this->pause_html(); ?><# } #>
		</div>
		<?php
	}
}
