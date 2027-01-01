<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

/**
 * Thumbnail Gallery Carousel: one large image at a time with a row of thumbnails under it.
 * Images from a gallery (or a dynamic tag) or from a custom field of the current post, so it works in pages,
 * single templates and loop items.
 */
class WPPMW_Gallery_Carousel extends Widget_Base {

	public function get_name() {
		return 'wppmw-gallery-carousel';
	}

	public function get_title() {
		return esc_html__( 'Thumbnail Gallery Carousel', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'gallery-carousel' );
	}

	public function get_icon() {
		return 'eicon-slider-push';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'gallery', 'carousel', 'slider', 'thumbnail', 'thumbnails', 'images', 'lightbox', 'acf', 'custom field', 'room', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-lightbox', 'wppmw-gallery-carousel' );
	}

	public function get_script_depends() {
		return array( 'wppmw-lightbox', 'wppmw-gallery-carousel' );
	}

	private static function ratio_options( $with_original = false ) {
		$o = array(
			'3 / 2'  => '3:2',
			'4 / 3'  => '4:3',
			'16 / 9' => '16:9',
			'21 / 9' => '21:9',
			'1 / 1'  => '1:1',
			'4 / 5'  => '4:5',
			'3 / 4'  => '3:4',
			'2 / 3'  => '2:3',
			'custom' => esc_html__( 'Custom', 'wp-pro-media-widgets' ),
		);
		return $o;
	}

	protected function register_controls() {

		/* ================= Content: Images ================= */
		$this->start_controls_section( 'section_images', array( 'label' => esc_html__( 'Images', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Images from', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'gallery',
				'options' => array(
					'gallery' => esc_html__( 'Gallery (or a dynamic tag)', 'wp-pro-media-widgets' ),
					'field'   => esc_html__( 'Custom field', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'gallery',
			array(
				'label'       => esc_html__( 'Images', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::GALLERY,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'Pick images, or use the dynamic tag icon for e.g. an ACF Gallery field.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'source' => 'gallery' ),
			)
		);

		$this->add_control(
			'gallery_field',
			array(
				'label'       => esc_html__( 'Field name', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'e.g. room_images',
				'description' => esc_html__( 'Meta key / ACF field name of a gallery (ACF, Meta Box, JetEngine, Pods or post meta). Also works with a list of IDs like 12,34,56 or a single image field.', 'wp-pro-media-widgets' ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'source' => 'field' ),
			)
		);

		$this->add_control(
			'field_from',
			array(
				'label'     => esc_html__( 'Read the field from', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'current',
				'options'   => array(
					'current' => esc_html__( 'Current post (page, single template or loop item)', 'wp-pro-media-widgets' ),
					'post'    => esc_html__( 'A specific post ID', 'wp-pro-media-widgets' ),
					'option'  => esc_html__( 'Options page (ACF) / site option', 'wp-pro-media-widgets' ),
				),
				'condition' => array( 'source' => 'field' ),
			)
		);

		$this->add_control(
			'field_post_id',
			array(
				'label'     => esc_html__( 'Post ID', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'source' => 'field', 'field_from' => 'post' ),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => esc_html__( 'Large image size', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '2048x2048',
				'options'   => array(
					'medium_large' => 'Medium large',
					'large'        => 'Large',
					'1536x1536'    => '1536',
					'2048x2048'    => '2048',
					'full'         => 'Full',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'thumb_size',
			array(
				'label'   => esc_html__( 'Thumbnail image size', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'medium',
				'options' => array(
					'thumbnail'    => 'Thumbnail',
					'medium'       => 'Medium',
					'medium_large' => 'Medium large',
					'large'        => 'Large',
				),
			)
		);

		$this->add_control(
			'on_click',
			array(
				'label'   => esc_html__( 'Click on the large image', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lightbox',
				'options' => array(
					'lightbox' => esc_html__( 'Open lightbox (with previous / next)', 'wp-pro-media-widgets' ),
					'none'     => esc_html__( 'Nothing', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Slider ================= */
		$this->start_controls_section( 'section_slider', array( 'label' => esc_html__( 'Slider', 'wp-pro-media-widgets' ) ) );

		$this->add_responsive_control(
			'ratio',
			array(
				'label'     => esc_html__( 'Large image ratio', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '3 / 2',
				'options'   => self::ratio_options(),
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-r: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'ratio_custom',
			array(
				'label'       => esc_html__( 'Custom ratio', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '5 / 4',
				'description' => esc_html__( 'Width / height, e.g. 5 / 4 or 2.35 / 1.', 'wp-pro-media-widgets' ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'ratio' => 'custom' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-r: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'height',
			array(
				'label'       => esc_html__( 'Height (instead of the ratio)', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'vh', 'px', 'custom' ),
				'range'       => array(
					'vh' => array( 'min' => 20, 'max' => 100 ),
					'px' => array( 'min' => 200, 'max' => 1200 ),
				),
				'default'     => array( 'unit' => 'vh', 'size' => '' ),
				'description' => esc_html__( 'Leave empty to use the ratio. 100 vh fills the screen, e.g. for a page hero.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-h: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'fit',
			array(
				'label'   => esc_html__( 'Image fit', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => array(
					'cover'   => esc_html__( 'Fill the box (crop)', 'wp-pro-media-widgets' ),
					'contain' => esc_html__( 'Whole image (letterbox)', 'wp-pro-media-widgets' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-fit: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'effect',
			array(
				'label'     => esc_html__( 'Transition', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'slide',
				'toggle'    => false,
				'options'   => array(
					'slide' => array( 'title' => esc_html__( 'Slide', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-stretch' ),
					'fade'  => array( 'title' => esc_html__( 'Fade', 'wp-pro-media-widgets' ), 'icon' => 'eicon-flash' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'   => esc_html__( 'Transition time (ms)', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 3000,
				'step'    => 50,
				'default' => 500,
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => esc_html__( 'Loop', 'wp-pro-media-widgets' ),
				'description'  => esc_html__( 'After the last image comes the first again.', 'wp-pro-media-widgets' ),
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
				'description'  => esc_html__( 'Stops while the visitor drags or uses the keyboard, and when the gallery is off-screen.', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => esc_html__( 'Seconds per image', 'wp-pro-media-widgets' ),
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

		/* ================= Content: Arrows ================= */
		$this->start_controls_section( 'section_arrows', array( 'label' => esc_html__( 'Arrows', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'arrows',
			array(
				'label'   => esc_html__( 'Arrows on the large image', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'always' => esc_html__( 'Always', 'wp-pro-media-widgets' ),
					'hover'  => esc_html__( 'On mouse over (always on touch screens)', 'wp-pro-media-widgets' ),
					'float'  => esc_html__( 'Float: follow the mouse', 'wp-pro-media-widgets' ),
					'none'   => esc_html__( 'Hidden', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'arrows_float_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The arrow takes the place of the mouse pointer over the large image: click the left half for the previous image, the right half for the next. The click changes the image, so with a mouse the lightbox does not open. Touch screens show normal arrows at the edges.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'arrows' => 'float' ),
			)
		);

		$this->add_control(
			'arrow_style',
			array(
				'label'   => esc_html__( 'Arrow icon', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'site',
				'options' => wppmw_arrow_options(),
				'description' => esc_html__( 'Used for the large image and the thumbnail row.', 'wp-pro-media-widgets' ),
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
				'condition'   => array( 'arrow_style' => 'custom' ),
			)
		);

		$this->add_control(
			'arrow_prev_icon',
			array(
				'label'       => esc_html__( 'Previous arrow', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => esc_html__( 'Leave empty to use the next arrow, mirrored. Uploading SVG needs Elementor → Settings → Advanced → Enable Unfiltered File Uploads. Draw it in one colour; the arrow colour (Style tab) is applied to it.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'arrow_style' => 'custom' ),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Dots ================= */
		$this->start_controls_section( 'section_dots', array( 'label' => esc_html__( 'Dots', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'dots',
			array(
				'label'        => esc_html__( 'Dots on the large image', 'wp-pro-media-widgets' ),
				'description'  => esc_html__( 'One per image, at the bottom. Handy when the thumbnails are off, e.g. on a room card.', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'dot_style',
			array(
				'label'     => 'Dot style',
				'type'      => Controls_Manager::SELECT,
				'default'   => 'site',
				'options'   => wppmw_dot_options(),
				'condition' => array( 'dots' => 'yes' ),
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
				'condition'   => array( 'dots' => 'yes', 'dot_style' => 'custom' ),
			)
		);
		$this->end_controls_section();

		/* ================= Content: Thumbnails ================= */
		$this->start_controls_section( 'section_thumbs', array( 'label' => esc_html__( 'Thumbnails', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'thumbs',
			array(
				'label'        => esc_html__( 'Show thumbnails', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_responsive_control(
			'thumb_width',
			array(
				'label'          => esc_html__( 'Thumbnail width', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', '%', 'vw' ),
				'range'          => array(
					'px' => array( 'min' => 40, 'max' => 400 ),
					'%'  => array( 'min' => 5, 'max' => 50 ),
				),
				'default'        => array( 'unit' => 'px', 'size' => 160 ),
				'tablet_default' => array( 'unit' => 'px', 'size' => 120 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 84 ),
				'selectors'      => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tw: {{SIZE}}{{UNIT}};' ),
				'condition'      => array( 'thumbs' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'thumb_ratio',
			array(
				'label'     => esc_html__( 'Thumbnail ratio', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16 / 9',
				'options'   => self::ratio_options(),
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tr: {{VALUE}};' ),
				'condition' => array( 'thumbs' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'thumb_ratio_custom',
			array(
				'label'       => esc_html__( 'Custom thumbnail ratio', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '5 / 4',
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'thumbs' => 'yes', 'thumb_ratio' => 'custom' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tr: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'thumb_gap',
			array(
				'label'          => esc_html__( 'Space between thumbnails', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'        => array( 'unit' => 'px', 'size' => 14 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'      => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tgap: {{SIZE}}{{UNIT}};' ),
				'condition'      => array( 'thumbs' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'thumb_spacing',
			array(
				'label'          => esc_html__( 'Space above thumbnails', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'        => array( 'unit' => 'px', 'size' => 10 ),
				'selectors'      => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tspace: {{SIZE}}{{UNIT}};' ),
				'condition'      => array( 'thumbs' => 'yes' ),
			)
		);

		$this->add_control(
			'thumb_arrows',
			array(
				'label'        => esc_html__( 'Arrows when thumbnails overflow', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'thumbs' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ================= Style: Large image ================= */
		$this->start_controls_section(
			'section_style_main',
			array(
				'label' => esc_html__( 'Large image', 'wp-pro-media-widgets' ),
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
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'main_bg',
			array(
				'label'       => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Seen while images load, and around images with "Whole image" fit.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-bg: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ================= Style: Arrows ================= */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label' => esc_html__( 'Arrows (large image)', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => esc_html__( 'Icon size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-as: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_box',
			array(
				'label'       => esc_html__( 'Button size', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 24, 'max' => 160 ) ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-ab: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_offset',
			array(
				'label'      => esc_html__( 'Distance from the edge', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => -80, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-ao: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'arrow_radius',
			array(
				'label'      => esc_html__( 'Button corner radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-ar: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'arrow_blur',
			array(
				'label'       => esc_html__( 'Blur behind the button', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'description' => esc_html__( 'Frosted glass look; use it with a see-through background.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-blur: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'tabs_arrow' );

		$this->start_controls_tab( 'tab_arrow_normal', array( 'label' => esc_html__( 'Normal', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'arrow_color',
			array(
				'label'     => esc_html__( 'Icon colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-ac: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg',
			array(
				'label'     => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-abg: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_arrow_hover', array( 'label' => esc_html__( 'Hover', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'arrow_hover_color',
			array(
				'label'     => esc_html__( 'Icon colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-ach: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_hover_bg',
			array(
				'label'     => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-abgh: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ================= Style: Dots ================= */
		$this->start_controls_section(
			'section_style_dots',
			array(
				'label'     => esc_html__( 'Dots', 'wp-pro-media-widgets' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'dots' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'dot_w',
			array(
				'label'      => esc_html__( 'Width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 2, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-dw: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'dot_h',
			array(
				'label'      => esc_html__( 'Height', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-dh: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'dot_gap',
			array(
				'label'      => esc_html__( 'Space between', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-dg: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'dot_offset',
			array(
				'label'      => esc_html__( 'Distance from the bottom', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-do: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'dot_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-dr: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'dot_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-dc: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'dot_color_active',
			array(
				'label'     => esc_html__( 'Colour, current image', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-dca: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ================= Style: Thumbnails ================= */
		$this->start_controls_section(
			'section_style_thumbs',
			array(
				'label'     => esc_html__( 'Thumbnails', 'wp-pro-media-widgets' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'thumbs' => 'yes' ),
			)
		);

		$this->add_control(
			'thumb_opacity',
			array(
				'label'       => esc_html__( 'Other thumbnails: opacity', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'default'     => array( 'size' => 0.4 ),
				'description' => esc_html__( 'The current thumbnail is always fully visible.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-to: {{SIZE}};' ),
			)
		);

		$this->add_control(
			'thumb_hover_opacity',
			array(
				'label'     => esc_html__( 'Other thumbnails: opacity on hover', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'default'   => array( 'size' => 0.8 ),
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-toh: {{SIZE}};' ),
			)
		);

		$this->add_responsive_control(
			'thumb_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tradius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'thumb_border_width',
			array(
				'label'      => esc_html__( 'Current thumbnail: border width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tbw: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'thumb_border_color',
			array(
				'label'     => esc_html__( 'Current thumbnail: border colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-tbc: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'heading_thumb_arrows',
			array(
				'label'     => esc_html__( 'Thumbnail row arrows', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'thumb_arrows' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'tnav_size',
			array(
				'label'      => esc_html__( 'Icon size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-ns: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'thumb_arrows' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'tnav_width',
			array(
				'label'      => esc_html__( 'Button width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 16, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-nw: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'thumb_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'tnav_color',
			array(
				'label'     => esc_html__( 'Icon colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-nc: {{VALUE}};' ),
				'condition' => array( 'thumb_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'tnav_bg',
			array(
				'label'     => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-gc' => '--wppmw-gc-nbg: {{VALUE}};' ),
				'condition' => array( 'thumb_arrows' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The images, as attachment ID + URL.
	 *
	 * @return array<int,array{id:int,url:string}>
	 */
	private function images( $s ) {
		if ( isset( $s['source'] ) && 'field' === $s['source'] ) {
			return wppmw_field_gallery(
				isset( $s['gallery_field'] ) ? $s['gallery_field'] : '',
				isset( $s['field_from'] ) ? $s['field_from'] : 'current',
				isset( $s['field_post_id'] ) ? (int) $s['field_post_id'] : 0
			);
		}
		$out = array();
		$raw = isset( $s['gallery'] ) && is_array( $s['gallery'] ) ? $s['gallery'] : array();
		foreach ( $raw as $item ) {
			$m = wppmw_field_media( $item );
			if ( $m['id'] || $m['url'] ) {
				$out[] = $m;
			}
		}
		return $out;
	}

	private static function img_tag( $img, $size, $attrs ) {
		if ( $img['id'] ) {
			$html = wp_get_attachment_image( $img['id'], $size, false, $attrs );
			if ( $html ) {
				return $html;
			}
		}
		if ( ! $img['url'] ) {
			return '';
		}
		$a = '';
		foreach ( $attrs as $k => $v ) {
			$a .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
		return '<img src="' . esc_url( $img['url'] ) . '"' . $a . '>';
	}

	protected function render() {
		$s    = wppmw_site_nav( $this->get_settings_for_display(), 'chevron' );
		$imgs = $this->images( $s );
		if ( ! $imgs ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="wppmw-gc-empty">' . esc_html__( 'Thumbnail Gallery Carousel: add images (or check the custom field name).', 'wp-pro-media-widgets' ) . '</div>';
			}
			return;
		}

		$n        = count( $imgs );
		$size     = ! empty( $s['image_size'] ) ? $s['image_size'] : '2048x2048';
		$tsize    = ! empty( $s['thumb_size'] ) ? $s['thumb_size'] : 'medium';
		$lightbox = ! isset( $s['on_click'] ) || 'none' !== $s['on_click'];
		$effect   = isset( $s['effect'] ) && 'fade' === $s['effect'] ? 'fade' : 'slide';
		$arrows   = isset( $s['arrows'] ) && in_array( $s['arrows'], array( 'always', 'hover', 'float', 'none' ), true ) ? $s['arrows'] : 'hover';
		$thumbs   = ( ! isset( $s['thumbs'] ) || 'yes' === $s['thumbs'] ) && $n > 1;
		$speed    = isset( $s['speed'] ) && is_numeric( $s['speed'] ) ? max( 0, min( 3000, (int) $s['speed'] ) ) : 500;
		$delay    = isset( $s['autoplay_delay'] ) && is_numeric( $s['autoplay_delay'] ) ? max( 1, min( 60, (float) $s['autoplay_delay'] ) ) : 5;
		$yes      = function ( $key, $default = '' ) use ( $s ) {
			return 'yes' === ( isset( $s[ $key ] ) ? $s[ $key ] : $default ) ? 'yes' : 'no';
		};

		list( $prev_icon, $next_icon ) = wppmw_arrow_pair(
			isset( $s['arrow_style'] ) ? $s['arrow_style'] : 'chevron',
			isset( $s['arrow_next_icon'] ) ? $s['arrow_next_icon'] : array(),
			isset( $s['arrow_prev_icon'] ) ? $s['arrow_prev_icon'] : array()
		);

		printf(
			'<div class="wppmw-gc" data-effect="%s" data-speed="%d" data-loop="%s" data-autoplay="%s" data-delay="%d" data-hover-pause="%s" data-arrows="%s" data-lightbox="%s" data-count="%d" style="--wppmw-gc-speed:%dms" role="region" aria-roledescription="carousel" aria-label="%s">',
			esc_attr( $effect ),
			(int) $speed,
			esc_attr( $yes( 'loop', 'yes' ) ),
			esc_attr( $yes( 'autoplay' ) ),
			(int) round( $delay * 1000 ),
			esc_attr( $yes( 'autoplay_hover', 'yes' ) ),
			esc_attr( $n > 1 ? $arrows : 'none' ),
			$lightbox ? 'yes' : 'no',
			(int) $n,
			(int) $speed,
			esc_attr__( 'Image gallery', 'wp-pro-media-widgets' )
		);

		echo '<div class="wppmw-gc__main">';
		echo '<div class="wppmw-gc__viewport" tabindex="0" aria-live="polite">';
		echo '<div class="wppmw-gc__track">';
		foreach ( $imgs as $i => $img ) {
			$full = $img['id'] ? wp_get_attachment_image_url( $img['id'], 'full' ) : $img['url'];
			$alt  = $img['id'] ? (string) get_post_meta( $img['id'], '_wp_attachment_image_alt', true ) : '';
			$tag  = self::img_tag(
				$img,
				$size,
				array(
					'loading'   => 0 === $i ? 'eager' : 'lazy',
					'decoding'  => 'async',
					'draggable' => 'false',
					'class'     => 'wppmw-gc__img',
				)
			);
			if ( '' === $tag ) {
				continue;
			}
			if ( $lightbox && $full ) {
				$tag = '<a class="wppmw-gc__open" href="' . esc_url( $full ) . '" data-elementor-open-lightbox="no" data-e-disable-page-transition="true" aria-label="' . esc_attr( sprintf( /* translators: %d: image number */ __( 'Open image %d larger', 'wp-pro-media-widgets' ), $i + 1 ) ) . '">' . $tag . '</a>';
			}
			printf(
				'<div class="wppmw-gc__slide%1$s" role="group" aria-roledescription="slide" aria-label="%2$s" data-full="%3$s" data-alt="%4$s"%5$s>%6$s</div>',
				0 === $i ? ' is-active' : '',
				esc_attr( sprintf( '%d / %d', $i + 1, $n ) ),
				esc_url( $full ? $full : '' ),
				esc_attr( $alt ),
				0 === $i ? '' : ' aria-hidden="true"',
				$tag // phpcs:ignore WordPress.Security.EscapeOutput -- built by wp_get_attachment_image / escaped above.
			);
		}
		echo '</div></div>';

		if ( 'none' !== $arrows && $n > 1 ) {
			if ( 'float' === $arrows ) {
				$prev_float = '<span class="wppmw-gc__float">' . $prev_icon . '</span>';
				$next_float = '<span class="wppmw-gc__float">' . $next_icon . '</span>';
			}
			echo '<button type="button" class="wppmw-gc__arrow wppmw-gc__arrow--prev" aria-label="' . esc_attr__( 'Previous image', 'wp-pro-media-widgets' ) . '">' . ( isset( $prev_float ) ? $prev_float : $prev_icon ) . '</button>'; // phpcs:ignore
			echo '<button type="button" class="wppmw-gc__arrow wppmw-gc__arrow--next" aria-label="' . esc_attr__( 'Next image', 'wp-pro-media-widgets' ) . '">' . ( isset( $next_float ) ? $next_float : $next_icon ) . '</button>'; // phpcs:ignore
		}
		if ( 'yes' === $yes( 'dots' ) && $n > 1 ) {
			echo '<div class="wppmw-gc__dots" data-dot-style="' . esc_attr( $s['dot_style'] ) . '">';
			for ( $i = 0; $i < $n; $i++ ) {
				printf(
					'<button type="button" class="wppmw-gc__dot%1$s" aria-label="%2$s"%3$s>%4$s</button>',
					0 === $i ? ' is-active' : '',
					esc_attr( sprintf( /* translators: %d: image number */ __( 'Show image %d', 'wp-pro-media-widgets' ), $i + 1 ) ),
					0 === $i ? ' aria-current="true"' : '',
					$s['dot_html'] // phpcs:ignore WordPress.Security.EscapeOutput -- an icon made by Elementor, or an SVG cleaned on upload.
				);
			}
			echo '</div>';
		}
		echo '</div>';

		if ( $thumbs ) {
			printf( '<div class="wppmw-gc__thumbs" data-arrows="%s">', esc_attr( $yes( 'thumb_arrows', 'yes' ) ) );
			echo '<div class="wppmw-gc__strip">';
			foreach ( $imgs as $i => $img ) {
				$t = self::img_tag(
					$img,
					$tsize,
					array(
						'loading'   => 'lazy',
						'decoding'  => 'async',
						'draggable' => 'false',
						'alt'       => '',
					)
				);
				printf(
					'<button type="button" class="wppmw-gc__thumb%1$s" data-index="%2$d" aria-label="%3$s"%4$s>%5$s</button>',
					0 === $i ? ' is-active' : '',
					(int) $i,
					esc_attr( sprintf( /* translators: %d: image number */ __( 'Show image %d', 'wp-pro-media-widgets' ), $i + 1 ) ),
					0 === $i ? ' aria-current="true"' : '',
					$t // phpcs:ignore WordPress.Security.EscapeOutput
				);
			}
			echo '</div>';
			echo '<button type="button" class="wppmw-gc__tnav wppmw-gc__tnav--prev" tabindex="-1" aria-label="' . esc_attr__( 'Scroll thumbnails left', 'wp-pro-media-widgets' ) . '">' . $prev_icon . '</button>'; // phpcs:ignore
			echo '<button type="button" class="wppmw-gc__tnav wppmw-gc__tnav--next" tabindex="-1" aria-label="' . esc_attr__( 'Scroll thumbnails right', 'wp-pro-media-widgets' ) . '">' . $next_icon . '</button>'; // phpcs:ignore
			echo '</div>';
		}

		echo '</div>';
	}
}
