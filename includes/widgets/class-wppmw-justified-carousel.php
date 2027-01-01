<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

/**
 * Justified Media Carousel: images and videos at one height, each as wide as its own aspect ratio.
 */
class WPPMW_Justified_Carousel extends Widget_Base {

	public function get_name() {
		return 'wpp-justified-carousel'; // Same name as v1.0.0, so existing pages keep working.
	}

	public function get_title() {
		return esc_html__( 'Justified Media Carousel', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'justified-carousel' );
	}

	public function get_icon() {
		return 'eicon-media-carousel';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'carousel', 'gallery', 'justified', 'media', 'video', 'vimeo', 'youtube', 'slider', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-justified-carousel' );
	}

	public function get_script_depends() {
		return array( 'wppmw-justified-carousel' );
	}

	protected function register_controls() {

		/* ---------- Items ---------- */
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Items', 'wp-pro-media-widgets' ) ) );

		$rep = new Repeater();

		$rep->add_control(
			'type',
			array(
				'label'   => esc_html__( 'Type', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'image',
				'options' => array(
					'image' => esc_html__( 'Image', 'wp-pro-media-widgets' ),
					'vimeo'   => esc_html__( 'Vimeo video', 'wp-pro-media-widgets' ),
					'youtube' => esc_html__( 'YouTube video', 'wp-pro-media-widgets' ),
					'file'  => esc_html__( 'Video file (MP4)', 'wp-pro-media-widgets' ),
				),
			)
		);

		$rep->add_control(
			'vimeo_url',
			array(
				'label'       => esc_html__( 'Vimeo URL', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://vimeo.com/123456789',
				'label_block' => true,
				'condition'   => array( 'type' => 'vimeo' ),
			)
		);

		$rep->add_control(
			'youtube_url',
			array(
				'label'       => esc_html__( 'YouTube URL', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://www.youtube.com/watch?v=… or /shorts/…',
				'label_block' => true,
				'condition'   => array( 'type' => 'youtube' ),
			)
		);

		$rep->add_control(
			'video_file',
			array(
				'label'       => esc_html__( 'Video file', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'condition'   => array( 'type' => 'file' ),
			)
		);

		$rep->add_control(
			'image',
			array(
				'label'       => esc_html__( 'Image / poster', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => esc_html__( 'For a video this is the cover shown while it loads (optional).', 'wp-pro-media-widgets' ),
			)
		);

		$rep->add_control(
			'ratio',
			array(
				'label'       => esc_html__( 'Aspect ratio (optional)', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'auto — e.g. 9:16, 4:5, 16:9', 'wp-pro-media-widgets' ),
				'description' => esc_html__( 'Leave empty to use the media\'s own ratio.', 'wp-pro-media-widgets' ),
			)
		);

		$rep->add_control(
			'link',
			array(
				'label'     => esc_html__( 'Link (optional)', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Media', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rep->get_controls(),
				'title_field' => '{{{ type === "vimeo" ? "▶ Vimeo " + (vimeo_url||"").replace(/^.*vimeo\\.com\\//, "") : (type === "youtube" ? "▶ YouTube" : (type === "file" ? "▶ MP4" : "🖼 Image")) }}}',
				'default'     => array(
					array( 'type' => 'image' ),
					array( 'type' => 'image' ),
					array( 'type' => 'image' ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------- Layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Layout', 'wp-pro-media-widgets' ) ) );

		$this->add_responsive_control(
			'height',
			array(
				'label'          => esc_html__( 'Item height', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vh', 'vw', 'custom' ),
				'range'          => array(
					'px' => array( 'min' => 120, 'max' => 1200 ),
					'vh' => array( 'min' => 10, 'max' => 100 ),
					'vw' => array( 'min' => 10, 'max' => 100 ),
				),
				'default'        => array( 'unit' => 'px', 'size' => 560 ),
				'tablet_default' => array( 'unit' => 'px', 'size' => 440 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 340 ),
				'selectors'      => array( '{{WRAPPER}} .wppmw' => '--wppmw-h: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'          => esc_html__( 'Space between items', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'em', 'rem', 'vw', 'custom' ),
				'range'          => array(
					'px'  => array( 'min' => 0, 'max' => 200 ),
					'em'  => array( 'min' => 0, 'max' => 10, 'step' => 0.1 ),
					'rem' => array( 'min' => 0, 'max' => 10, 'step' => 0.1 ),
					'vw'  => array( 'min' => 0, 'max' => 20, 'step' => 0.1 ),
				),
				'default'        => array( 'unit' => 'px', 'size' => 30 ),
				'tablet_default' => array( 'unit' => 'px', 'size' => 20 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'      => array( '{{WRAPPER}} .wppmw' => '--wppmw-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'align',
			array(
				'label'   => esc_html__( 'Snap items to', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'start',
				'options' => array(
					'start'  => esc_html__( 'Left edge', 'wp-pro-media-widgets' ),
					'center' => esc_html__( 'Centre', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'bleed',
			array(
				'label'       => esc_html__( 'Stretch to screen edge', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => array(
					'none'  => esc_html__( 'No', 'wp-pro-media-widgets' ),
					'right' => esc_html__( 'Right side', 'wp-pro-media-widgets' ),
					'both'  => esc_html__( 'Both sides', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'The track runs to the edge of the screen while the first item stays lined up with your content.', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'fit_wide',
			array(
				'label'        => esc_html__( 'Shrink items wider than the carousel', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'On narrow screens a wide item gets shorter so it is shown whole, instead of being cropped at the sides.', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_responsive_control(
			'track_padding',
			array(
				'label'       => esc_html__( 'Side padding (inside the track)', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%', 'vw' ),
				'allowed_dimensions' => 'horizontal',
				'condition'   => array( 'bleed' => 'none' ),
				'selectors'   => array(
					'{{WRAPPER}} .wppmw__track' => 'padding-left: {{LEFT}}{{UNIT}}; padding-right: {{RIGHT}}{{UNIT}}; scroll-padding-left: {{LEFT}}{{UNIT}}; scroll-padding-right: {{RIGHT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'   => esc_html__( 'Image size', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => array(
					'medium_large' => 'Medium large',
					'large'        => 'Large',
					'1536x1536'    => '1536',
					'full'         => 'Full',
				),
			)
		);

		$this->end_controls_section();

		/* ---------- Carousel ---------- */
		$this->start_controls_section( 'section_carousel', array( 'label' => esc_html__( 'Carousel', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'loop',
			array(
				'label'        => esc_html__( 'Infinite loop', 'wp-pro-media-widgets' ),
				'description'  => esc_html__( 'Endless: after the last item comes the first again, with no jump back. Off = stops at the ends.', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => esc_html__( 'Autoplay', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Moves to the next item by itself. Stops while the visitor hovers, drags or uses the keyboard, and when the carousel is off-screen.', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => esc_html__( 'Seconds per item', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 60,
				'step'      => 0.5,
				'default'   => 5,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'autoplay_hover',
			array(
				'label'        => esc_html__( 'Pause on hover', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Navigation ---------- */
		$this->start_controls_section( 'section_navigation', array( 'label' => esc_html__( 'Arrows & dots', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'arrows',
			array(
				'label'        => esc_html__( 'Arrows', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'arrow_place',
			array(
				'label'     => esc_html__( 'Arrow position', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'below',
				'options'   => array(
					'below' => esc_html__( 'Below the items', 'wp-pro-media-widgets' ),
					'float' => esc_html__( 'Float: follow the mouse', 'wp-pro-media-widgets' ),
				),
				'condition' => array( 'arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'arrows_float_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The arrow takes the place of the mouse pointer over the items: click the left half for the previous item, the right half for the next. An item with a link keeps its link and the normal pointer. Touch screens show the arrows below the items.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'arrows' => 'yes', 'arrow_place' => 'float' ),
			)
		);

		$this->add_control(
			'arrow_style',
			array(
				'label'     => esc_html__( 'Arrow icon', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'site',
				'options'   => wppmw_arrow_options(),
				'condition' => array( 'arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'arrow_next_icon',
			array(
				'label'       => esc_html__( 'Next arrow', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'default'     => array( 'value' => 'fas fa-chevron-right', 'library' => 'fa-solid' ),
				'condition'   => array( 'arrows' => 'yes', 'arrow_style' => 'custom' ),
			)
		);

		$this->add_control(
			'arrow_prev_icon',
			array(
				'label'       => esc_html__( 'Previous arrow', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => esc_html__( 'Leave empty to use the next arrow, mirrored. Uploading SVG needs Elementor → Settings → Advanced → Enable Unfiltered File Uploads. Draw it in one colour; the arrow colour below is applied to it.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'arrows' => 'yes', 'arrow_style' => 'custom' ),
			)
		);

		$this->add_control(
			'dots',
			array(
				'label'        => esc_html__( 'Dots', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------- Style: items ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Items', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw' => '--wppmw-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Style: arrows & dots ---------- */
		$this->start_controls_section(
			'section_style_nav',
			array(
				'label' => esc_html__( 'Arrows & dots', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'nav_color',
			array(
				'label'       => esc_html__( 'Colour (arrows & dots)', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Used by both, unless you set their own colours below.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw' => '--wppmw-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'nav_spacing',
			array(
				'label'      => esc_html__( 'Space above arrows & dots', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw__nav' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'nav_gap',
			array(
				'label'      => esc_html__( 'Space between arrows and dots', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw__nav' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		/* Arrows */
		$this->add_control(
			'heading_arrows',
			array(
				'label'     => esc_html__( 'Arrows', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => esc_html__( 'Icon size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw' => '--wppmw-arrow-s: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'float_box',
			array(
				'label'      => esc_html__( 'Circle size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw' => '--wppmw-float-s: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'arrows' => 'yes', 'arrow_place' => 'float' ),
			)
		);

		$this->add_control(
			'float_bg',
			array(
				'label'     => esc_html__( 'Circle colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw' => '--wppmw-float-bg: {{VALUE}};' ),
				'condition' => array( 'arrows' => 'yes', 'arrow_place' => 'float' ),
			)
		);

		$this->start_controls_tabs( 'tabs_arrow_colors' );

		$this->start_controls_tab( 'tab_arrow_normal', array( 'label' => esc_html__( 'Normal', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'arrow_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw' => '--wppmw-arrow: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_arrow_hover', array( 'label' => esc_html__( 'Hover', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'arrow_hover_color',
			array(
				'label'       => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Empty = the arrow fades a little on hover.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw' => '--wppmw-arrow-h: {{VALUE}}; --wppmw-arrow-ho: 1;' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		/* Dots */
		$this->add_control(
			'heading_dots',
			array(
				'label'     => esc_html__( 'Dots', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'dot_size',
			array(
				'label'      => esc_html__( 'Dot size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw' => '--wppmw-dot-s: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'dot_spacing',
			array(
				'label'      => esc_html__( 'Space between dots', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw' => '--wppmw-dot-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'dot_style',
			array(
				'label'   => esc_html__( 'Dot style', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'site',
				'options' => wppmw_dot_options(),
			)
		);
		$this->add_control(
			'dot_icon',
			array(
				'label'       => 'Dot icon',
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'default'     => array( 'value' => 'fas fa-star', 'library' => 'fa-solid' ),
				'condition'   => array( 'dot_style' => 'custom' ),
			)
		);

		$this->start_controls_tabs( 'tabs_dot_colors' );

		$this->start_controls_tab( 'tab_dot_normal', array( 'label' => esc_html__( 'Normal', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'dot_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw' => '--wppmw-dot: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_dot_hover', array( 'label' => esc_html__( 'Hover', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'dot_hover_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw' => '--wppmw-dot-h: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_dot_active', array( 'label' => esc_html__( 'Current', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'dot_active_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw' => '--wppmw-dot-a: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'dot_active_size',
			array(
				'label'      => esc_html__( 'Size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 60 ) ),
				'description' => esc_html__( 'Empty = same as the other dots.', 'wp-pro-media-widgets' ),
				'selectors'  => array( '{{WRAPPER}} .wppmw' => '--wppmw-dot-as: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * @return float width / height, or 0 when unknown
	 */
	private function attachment_ratio( $id ) {
		$id = (int) $id;
		if ( ! $id ) {
			return 0;
		}
		$meta = wp_get_attachment_metadata( $id );
		if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			return (float) $meta['width'] / (float) $meta['height'];
		}
		return 0;
	}

	/**
	 * Built-in arrow icons, drawn pointing right (next). Strokes/fills use currentColor.
	 */
	private static function preset_arrow( $style ) {
		$open = '<svg class="wppmw__icon wppmw__icon--%s" viewBox="%s" fill="none" stroke="currentColor" stroke-width="%s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>';
		switch ( $style ) {
			case 'line-bold':
				return sprintf( $open, 'line', '0 0 36 14', '2', '<path d="M1 7h33M28 1l6 6-6 6"/>' );
			case 'arrow':
				return sprintf( $open, 'square', '0 0 24 24', '1.6', '<path d="M4 12h16M14 6l6 6-6 6"/>' );
			case 'chevron':
				return sprintf( $open, 'square', '0 0 24 24', '1.2', '<path d="M8 3l9 9-9 9"/>' );
			case 'chevron-bold':
				return sprintf( $open, 'square', '0 0 24 24', '2.6', '<path d="M8 3l9 9-9 9"/>' );
			case 'triangle':
				return '<svg class="wppmw__icon wppmw__icon--square" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M7 3.5v17L20 12z"/></svg>';
			case 'circle':
				return sprintf( $open, 'square', '0 0 24 24', '1.2', '<circle cx="12" cy="12" r="11"/><path d="M7 12h10M13 8l4 4-4 4"/>' );
			default: // line (v1.0.0 look)
				return '<svg class="wppmw__icon wppmw__icon--line" viewBox="0 0 36 14" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true" focusable="false"><path d="M1 7h33M28 1l6 6-6 6"/></svg>';
		}
	}

	/**
	 * @return array{0:string,1:string} prev and next button contents
	 */
	private function arrow_icons( $s ) {
		$style = isset( $s['arrow_style'] ) ? $s['arrow_style'] : 'line';
		$next  = '';
		$prev  = '';
		if ( 'custom' === $style ) {
			$next = wppmw_icon_html( isset( $s['arrow_next_icon'] ) ? $s['arrow_next_icon'] : array() );
			$prev = wppmw_icon_html( isset( $s['arrow_prev_icon'] ) ? $s['arrow_prev_icon'] : array() );
		}
		if ( '' === $next ) {
			// The site's arrow is the same drawing in every widget.
			$next = empty( $s['arrow_site'] ) ? self::preset_arrow( 'custom' === $style ? 'line' : $style ) : str_replace( 'wppmw-ico', 'wppmw__icon', wppmw_preset_arrow_svg( $style ) );
		}
		$mirror = '<span class="wppmw__mirror">' . $next . '</span>';
		return array( '' !== $prev ? $prev : $mirror, $next );
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$s    = wppmw_site_nav( $s, 'line', 'outline' );
		$size = ! empty( $s['image_size'] ) ? $s['image_size'] : 'large';

		$on    = function ( $key, $default = '' ) use ( $s ) {
			$v = isset( $s[ $key ] ) ? $s[ $key ] : $default;
			return 'yes' === $v ? 'yes' : 'no';
		};
		$bleed = isset( $s['bleed'] ) && in_array( $s['bleed'], array( 'right', 'both' ), true ) ? $s['bleed'] : 'none';
		$float = 'yes' === $on( 'arrows' ) && isset( $s['arrow_place'] ) && 'float' === $s['arrow_place'];
		$delay = isset( $s['autoplay_delay'] ) && is_numeric( $s['autoplay_delay'] ) ? max( 1, min( 60, (float) $s['autoplay_delay'] ) ) : 5;
		printf(
			'<div class="wppmw" data-loop="%s" data-arrows="%s" data-dots="%s" data-align="%s" data-bleed="%s" data-fit="%s" data-autoplay="%s" data-delay="%d" data-hover-pause="%s" data-dot-style="%s"%s role="region" aria-roledescription="carousel" aria-label="%s">',
			esc_attr( $on( 'loop' ) ),
			esc_attr( $on( 'arrows' ) ),
			esc_attr( $on( 'dots' ) ),
			isset( $s['align'] ) && 'center' === $s['align'] ? 'center' : 'start',
			esc_attr( $bleed ),
			esc_attr( $on( 'fit_wide', 'yes' ) ),
			esc_attr( $on( 'autoplay' ) ),
			(int) round( $delay * 1000 ),
			esc_attr( $on( 'autoplay_hover', 'yes' ) ),
			esc_attr( $s['dot_style'] ),
			$float ? ' data-arrow-place="float"' : '',
			esc_attr__( 'Media carousel', 'wp-pro-media-widgets' )
		);
		echo '<div class="wppmw__track" tabindex="0">';

		$figures = array();
		foreach ( $items as $i => $item ) {
			$type   = isset( $item['type'] ) ? $item['type'] : 'image';
			$img_id = ! empty( $item['image']['id'] ) ? (int) $item['image']['id'] : 0;
			$img_u  = ! empty( $item['image']['url'] ) ? $item['image']['url'] : '';
			$ratio  = wppmw_parse_ratio( isset( $item['ratio'] ) ? $item['ratio'] : '' );
			$inner  = '';

			if ( 'vimeo' === $type ) {
				$vm = wppmw_parse_vimeo( isset( $item['vimeo_url'] ) ? $item['vimeo_url'] : '' );
				if ( ! $vm ) {
					continue;
				}
				$meta = wppmw_vimeo_meta( $vm['id'], $vm['hash'] );
				if ( ! $ratio && $meta ) {
					$ratio = $meta['w'] / $meta['h'];
				}
				if ( ! $ratio ) {
					$ratio = $this->attachment_ratio( $img_id );
				}
				$params = array(
					'background' => 1,
					'autoplay'   => 1,
					'loop'       => 1,
					'muted'      => 1,
					'autopause'  => 0,
					'playsinline'=> 1,
					'dnt'        => 1,
				);
				if ( $vm['hash'] ) {
					$params['h'] = $vm['hash'];
				}
				$src    = add_query_arg( $params, 'https://player.vimeo.com/video/' . $vm['id'] );
				$poster = '';
				if ( $img_id ) {
					$poster = wp_get_attachment_image( $img_id, $size, false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
				} elseif ( $img_u ) {
					$poster = '<img src="' . esc_url( $img_u ) . '" alt="" loading="lazy" decoding="async">';
				} elseif ( $meta && $meta['thumb'] ) {
					$poster = '<img src="' . esc_url( $meta['thumb'] ) . '" alt="" loading="lazy" decoding="async">';
				}
				$inner = '<div class="wppmw__media" data-wppmw-src="' . esc_url( $src ) . '" data-wppmw-title="' . esc_attr( sprintf( 'Video %d', $i + 1 ) ) . '">' . $poster . '</div>';

			} elseif ( 'youtube' === $type ) {
				$yt = wppmw_parse_youtube( isset( $item['youtube_url'] ) ? $item['youtube_url'] : '' );
				if ( ! $yt ) {
					continue;
				}
				if ( ! $ratio && $yt['short'] ) {
					$ratio = 9 / 16;
				}
				if ( ! $ratio ) {
					$meta = wppmw_youtube_meta( $yt['id'], $yt['short'] );
					if ( $meta ) {
						$ratio = $meta['w'] / $meta['h'];
					}
				}
				if ( ! $ratio ) {
					$ratio = $this->attachment_ratio( $img_id );
				}
				if ( ! $ratio ) {
					$ratio = 16 / 9;
				}
				$src = add_query_arg(
					array(
						'autoplay'       => 1,
						'mute'           => 1,
						'loop'           => 1,
						'playlist'       => $yt['id'],
						'controls'       => 0,
						'playsinline'    => 1,
						'rel'            => 0,
						'modestbranding' => 1,
						'disablekb'      => 1,
						'fs'             => 0,
						'iv_load_policy' => 3,
					),
					'https://www.youtube-nocookie.com/embed/' . $yt['id']
				);
				if ( $img_id ) {
					$poster = wp_get_attachment_image( $img_id, $size, false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
				} else {
					$thumb  = $img_u ? $img_u : 'https://i.ytimg.com/vi/' . $yt['id'] . '/hqdefault.jpg';
					$poster = '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async">';
				}
				$inner = '<div class="wppmw__media wppmw__media--youtube" data-wppmw-src="' . esc_url( $src ) . '" data-wppmw-title="' . esc_attr( sprintf( 'Video %d', $i + 1 ) ) . '">' . $poster . '</div>';

			} elseif ( 'file' === $type ) {
				$vid_id = ! empty( $item['video_file']['id'] ) ? (int) $item['video_file']['id'] : 0;
				$vid_u  = ! empty( $item['video_file']['url'] ) ? $item['video_file']['url'] : '';
				if ( ! $vid_u ) {
					continue;
				}
				if ( ! $ratio ) {
					$ratio = $this->attachment_ratio( $vid_id );
				}
				if ( ! $ratio ) {
					$ratio = $this->attachment_ratio( $img_id );
				}
				$poster_url = $img_id ? wp_get_attachment_image_url( $img_id, $size ) : $img_u;
				$inner      = sprintf(
					'<video src="%s"%s autoplay muted loop playsinline preload="metadata" disablepictureinpicture aria-hidden="true"></video>',
					esc_url( $vid_u ),
					$poster_url ? ' poster="' . esc_url( $poster_url ) . '"' : ''
				);

			} else {
				if ( ! $img_id && ! $img_u ) {
					continue;
				}
				if ( ! $ratio ) {
					$ratio = $this->attachment_ratio( $img_id );
				}
				$inner = $img_id
					? wp_get_attachment_image( $img_id, $size, false, array( 'loading' => $i < 4 ? 'eager' : 'lazy', 'decoding' => 'async', 'draggable' => 'false' ) )
					: '<img src="' . esc_url( $img_u ) . '" alt="" loading="lazy" decoding="async" draggable="false">';
			}

			if ( ! $ratio ) {
				$ratio = 'image' === $type ? 4 / 3 : 9 / 16;
			}

			$link = isset( $item['link'] ) ? $item['link'] : array();
			if ( ! empty( $link['url'] ) ) {
				$this->add_link_attributes( 'link' . $i, $link );
				$inner = '<a ' . $this->get_render_attribute_string( 'link' . $i ) . '>' . $inner . '</a>';
			}

			$figures[] = array( $type, $ratio, $inner );
		}

		$n = count( $figures );
		foreach ( $figures as $k => $fig ) {
			printf(
				'<figure class="wppmw__item wppmw__item--%1$s" style="--wppmw-r:%2$s" role="group" aria-roledescription="slide" aria-label="%3$s">%4$s</figure>',
				esc_attr( $fig[0] ),
				esc_attr( round( $fig[1], 5 ) ),
				esc_attr( sprintf( '%d / %d', $k + 1, $n ) ),
				$fig[2] // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
			);
		}

		echo '</div>';

		list( $prev_html, $next_html ) = $this->arrow_icons( $s );
		echo '<div class="wppmw__nav">';
		echo '<button type="button" class="wppmw__arrow wppmw__arrow--prev" aria-label="' . esc_attr__( 'Previous', 'wp-pro-media-widgets' ) . '">' . $prev_html . '</button>'; // phpcs:ignore
		echo '<div class="wppmw__dots">' . ( $s['dot_html'] ? '<template>' . $s['dot_html'] . '</template>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- an icon made by Elementor, or an SVG cleaned on upload.
		echo '<button type="button" class="wppmw__arrow wppmw__arrow--next" aria-label="' . esc_attr__( 'Next', 'wp-pro-media-widgets' ) . '">' . $next_html . '</button>'; // phpcs:ignore
		echo '</div>';
		if ( $float ) {
			echo '<div class="wppmw__float" aria-hidden="true"><span class="wppmw__arrow"><span>' . $prev_html . '</span><span>' . $next_html . '</span></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- the same icons as the buttons.
		}
		echo '</div>';
	}
}
