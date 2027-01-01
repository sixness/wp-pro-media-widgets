<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

/**
 * Timeline Slider: slides with an image on one side and text on the other, moved by a timeline
 * (07:00 — 10:00 — 15:00, or step names). The neighbouring slides can show on the left, right or both sides (offset).
 * Every slide field takes dynamic tags, so it works in pages, single templates and loop items.
 */
class WPPMW_Timeline_Slider extends Widget_Base {

	public function get_name() {
		return 'wppmw-timeline-slider';
	}

	public function get_title() {
		return esc_html__( 'Timeline Slider', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'timeline-slider' );
	}

	public function get_icon() {
		return 'eicon-time-line';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'timeline', 'slider', 'carousel', 'steps', 'process', 'schedule', 'story', 'experience', 'offset', 'tabs', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-lightbox', 'wppmw-timeline-slider' );
	}

	public function get_script_depends() {
		return array( 'wppmw-lightbox', 'wppmw-timeline-slider' );
	}

	/** A colour control that sets one CSS variable. */
	private function color( $id, $label, $var, $condition = array() ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wppmw-ts' => $var . ': {{VALUE}};' ),
				'condition' => $condition,
			)
		);
	}

	/** A responsive size control that sets one CSS variable. */
	private function size( $id, $label, $var, $min, $max, $args = array() ) {
		$this->add_responsive_control(
			$id,
			array_merge(
				array(
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => $min, 'max' => $max ) ),
					'selectors'  => array( '{{WRAPPER}} .wppmw-ts' => $var . ': {{SIZE}}{{UNIT}};' ),
				),
				$args
			)
		);
	}

	private function typography( $name, $class ) {
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $name,
				'selector' => '{{WRAPPER}} .wppmw-ts ' . $class,
			)
		);
	}

	private function style_section( $id, $label, $condition = array() ) {
		$this->start_controls_section(
			$id,
			array(
				'label'     => $label,
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			)
		);
	}

	protected function register_controls() {

		/* ================= Content: Slides ================= */
		$this->start_controls_section( 'section_slides', array( 'label' => esc_html__( 'Slides', 'wp-pro-media-widgets' ) ) );

		$r = new Repeater();
		$r->add_control(
			'label',
			array(
				'label'       => esc_html__( 'Timeline label', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '07:00',
				'description' => esc_html__( 'Short: a time, a number or a step name.', 'wp-pro-media-widgets' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'media_type',
			array(
				'label'   => esc_html__( 'Type', 'wp-pro-media-widgets' ),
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
					'url'     => esc_html__( 'URL (YouTube, Vimeo, MP4)', 'wp-pro-media-widgets' ),
					'library' => esc_html__( 'Media Library', 'wp-pro-media-widgets' ),
				),
				'condition' => array( 'media_type' => 'video' ),
			)
		);
		$r->add_control(
			'video_url',
			array(
				'label'       => esc_html__( 'Video URL', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://vimeo.com/…',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'media_type' => 'video', 'video_source' => 'url' ),
			)
		);
		$r->add_control(
			'video_file',
			array(
				'label'       => esc_html__( 'Video file', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'media_type' => 'video', 'video_source' => 'library' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'       => esc_html__( 'Image / video cover', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'For a video: shown until it plays, and instead of it when there is no video. Optional for YouTube / Vimeo (their thumbnail is used).', 'wp-pro-media-widgets' ),
			)
		);
		$r->add_control(
			'position',
			array(
				'label'   => esc_html__( 'Focus point', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '50% 50%',
				'options' => array(
					'50% 50%'  => esc_html__( 'Centre', 'wp-pro-media-widgets' ),
					'50% 0%'   => esc_html__( 'Top', 'wp-pro-media-widgets' ),
					'50% 100%' => esc_html__( 'Bottom', 'wp-pro-media-widgets' ),
					'0% 50%'   => esc_html__( 'Left', 'wp-pro-media-widgets' ),
					'25% 50%'  => esc_html__( 'Centre left', 'wp-pro-media-widgets' ),
					'75% 50%'  => esc_html__( 'Centre right', 'wp-pro-media-widgets' ),
					'100% 50%' => esc_html__( 'Right', 'wp-pro-media-widgets' ),
				),
			)
		);
		$r->add_control(
			'eyebrow',
			array(
				'label'     => esc_html__( 'Small heading', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => esc_html__( 'Title', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => esc_html__( 'Slide title', 'wp-pro-media-widgets' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => esc_html__( 'Text', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::WYSIWYG,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link_text',
			array(
				'label'   => esc_html__( 'Link text', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'   => esc_html__( 'Link', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'slides',
			array(
				'label'       => esc_html__( 'Slides', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ label }}} {{{ title }}}',
				'default'     => array(
					array( 'label' => '07:00', 'title' => esc_html__( 'First slide', 'wp-pro-media-widgets' ), 'text' => '<p>' . esc_html__( 'A short description of this moment or step.', 'wp-pro-media-widgets' ) . '</p>' ),
					array( 'label' => '10:00', 'title' => esc_html__( 'Second slide', 'wp-pro-media-widgets' ), 'text' => '<p>' . esc_html__( 'A short description of this moment or step.', 'wp-pro-media-widgets' ) . '</p>' ),
					array( 'label' => '15:00', 'title' => esc_html__( 'Third slide', 'wp-pro-media-widgets' ), 'text' => '<p>' . esc_html__( 'A short description of this moment or step.', 'wp-pro-media-widgets' ) . '</p>' ),
				),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => esc_html__( 'Image size', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1536x1536',
				'options'   => array(
					'large'     => 'Large',
					'1536x1536' => '1536',
					'2048x2048' => '2048',
					'full'      => 'Full',
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => esc_html__( 'Title HTML tag', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ),
			)
		);
		$this->add_control(
			'aria_label',
			array(
				'label'       => esc_html__( 'Name for screen readers', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. How it works', 'wp-pro-media-widgets' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'video_play',
			array(
				'label'       => esc_html__( 'Videos play', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'     => esc_html__( 'By themselves (muted, loop)', 'wp-pro-media-widgets' ),
					'lightbox' => esc_html__( 'On click, in a lightbox with sound', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'Only the current slide plays, and only while it is on screen.', 'wp-pro-media-widgets' ),
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		/* ================= Content: Layout ================= */
		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Layout', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'offset_side',
			array(
				'label'       => esc_html__( 'Offset', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'right',
				'options'     => array(
					'none'  => esc_html__( 'None', 'wp-pro-media-widgets' ),
					'left'  => esc_html__( 'Left', 'wp-pro-media-widgets' ),
					'right' => esc_html__( 'Right', 'wp-pro-media-widgets' ),
					'both'  => esc_html__( 'Both', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'The side where the previous / next slide shows.', 'wp-pro-media-widgets' ),
			)
		);
		foreach ( array(
			'offset_left'  => array( esc_html__( 'Offset size, left', 'wp-pro-media-widgets' ), '--ts-ol', array( 'left', 'both' ) ),
			'offset_right' => array( esc_html__( 'Offset size, right', 'wp-pro-media-widgets' ), '--ts-or', array( 'right', 'both' ) ),
		) as $id => $o ) {
			$this->size(
				$id,
				$o[0],
				$o[1],
				0,
				500,
				array(
					'size_units'     => array( 'px', '%', 'vw' ),
					'range'          => array(
						'px' => array( 'min' => 0, 'max' => 500 ),
						'%'  => array( 'min' => 0, 'max' => 33 ),
						'vw' => array( 'min' => 0, 'max' => 33 ),
					),
					'default'        => array( 'unit' => 'px', 'size' => 180 ),
					'tablet_default' => array( 'unit' => 'px', 'size' => 80 ),
					'mobile_default' => array( 'unit' => 'px', 'size' => 28 ),
					'condition'      => array( 'offset_side' => $o[2] ),
				)
			);
		}
		$this->size( 'gap', esc_html__( 'Space between slides', 'wp-pro-media-widgets' ), '--ts-gap', 0, 80 );
		$this->add_control(
			'side',
			array(
				'label'   => esc_html__( 'Image side', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'left',
				'toggle'  => false,
				'options' => array(
					'left'  => array( 'title' => esc_html__( 'Left', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-left' ),
					'right' => array( 'title' => esc_html__( 'Right', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-right' ),
				),
			)
		);
		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => esc_html__( 'Image width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 20, 'max' => 80 ) ),
				'default'    => array( 'unit' => '%', 'size' => 55 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-ts' => '--ts-iw: {{SIZE}}%; --ts-iwn: calc({{SIZE}} / 100);' ),
			)
		);
		$this->size(
			'height',
			esc_html__( 'Height', 'wp-pro-media-widgets' ),
			'--ts-h',
			200,
			1000,
			array(
				'size_units'     => array( 'px', 'vh', 'vw' ),
				'default'        => array( 'unit' => 'px', 'size' => 600 ),
				'tablet_default' => array( 'unit' => 'px', 'size' => 520 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 300 ),
				'description'    => esc_html__( 'Minimum height of the slides; when the image is above the text, the height of the image.', 'wp-pro-media-widgets' ),
			)
		);
		$this->add_control(
			'stack',
			array(
				'label'   => esc_html__( 'Image above the text on', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'mobile',
				'options' => array(
					'mobile' => esc_html__( 'Mobile', 'wp-pro-media-widgets' ),
					'tablet' => esc_html__( 'Tablet and mobile', 'wp-pro-media-widgets' ),
					'none'   => esc_html__( 'Never', 'wp-pro-media-widgets' ),
				),
			)
		);
		$this->add_control(
			'valign',
			array(
				'label'   => esc_html__( 'Text position', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => esc_html__( 'Top', 'wp-pro-media-widgets' ),
					'center' => esc_html__( 'Middle', 'wp-pro-media-widgets' ),
				),
			)
		);
		$this->end_controls_section();

		/* ================= Content: Slider ================= */
		$this->start_controls_section( 'section_slider', array( 'label' => esc_html__( 'Timeline & arrows', 'wp-pro-media-widgets' ) ) );

		$switch = function ( $id, $label, $default, $extra = array() ) {
			$this->add_control(
				$id,
				array_merge(
					array(
						'label'        => $label,
						'type'         => Controls_Manager::SWITCHER,
						'default'      => $default,
						'return_value' => 'yes',
					),
					$extra
				)
			);
		};

		$switch( 'timeline', esc_html__( 'Timeline', 'wp-pro-media-widgets' ), 'yes', array( 'description' => esc_html__( 'Uses the Timeline label of each slide (empty = its number).', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'arrows',
			array(
				'label'     => esc_html__( 'Arrows', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'always',
				'options'   => array(
					'always' => esc_html__( 'Always', 'wp-pro-media-widgets' ),
					'hover'  => esc_html__( 'On mouse over (always on touch screens)', 'wp-pro-media-widgets' ),
					'float'  => esc_html__( 'Float: follow the mouse', 'wp-pro-media-widgets' ),
					'none'   => esc_html__( 'Hidden', 'wp-pro-media-widgets' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'arrows_float_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The arrow takes the place of the mouse pointer over the slides: click the left half for the previous slide, the right half for the next. Links, play buttons, the timeline and dragging work as before. Touch screens show normal arrows at the edges.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'arrows' => 'float' ),
			)
		);
		$this->add_control(
			'arrow_style',
			array(
				'label'     => esc_html__( 'Arrow icon', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'site',
				'options'   => wppmw_arrow_options(),
				'condition' => array( 'arrows!' => 'none' ),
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
				'condition'   => array( 'arrows!' => 'none', 'arrow_style' => 'custom' ),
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
				'condition'   => array( 'arrows!' => 'none', 'arrow_style' => 'custom' ),
			)
		);
		$switch( 'loop', esc_html__( 'Loop', 'wp-pro-media-widgets' ), 'yes', array( 'separator' => 'before', 'description' => esc_html__( 'After the last slide comes the first again, so the offset always has a slide to show.', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'speed',
			array(
				'label'   => esc_html__( 'Transition time (ms)', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 3000,
				'step'    => 50,
				'default' => 700,
			)
		);
		$switch( 'autoplay', esc_html__( 'Autoplay', 'wp-pro-media-widgets' ), '' );
		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => esc_html__( 'Seconds per slide', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 60,
				'step'      => 0.5,
				'default'   => 6,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		$switch( 'autoplay_hover', esc_html__( 'Pause on hover', 'wp-pro-media-widgets' ), 'yes', array( 'condition' => array( 'autoplay' => 'yes' ) ) );
		$this->end_controls_section();

		/* ================= Style: Slide ================= */
		$this->style_section( 'section_style_slide', esc_html__( 'Slide', 'wp-pro-media-widgets' ) );
		$this->color( 'panel_bg', esc_html__( 'Text background', 'wp-pro-media-widgets' ), '--ts-bg' );
		$this->size( 'padding_x', esc_html__( 'Text padding, left and right', 'wp-pro-media-widgets' ), '--ts-px', 0, 200, array(
			'default'        => array( 'unit' => 'px', 'size' => 64 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 36 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 24 ),
		) );
		$this->size( 'padding_y', esc_html__( 'Text padding, top', 'wp-pro-media-widgets' ), '--ts-py', 0, 200, array(
			'default'        => array( 'unit' => 'px', 'size' => 72 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 48 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 36 ),
		) );
		$this->size( 'radius', esc_html__( 'Corner radius', 'wp-pro-media-widgets' ), '--ts-radius', 0, 60 );
		$this->end_controls_section();

		/* ================= Style: Text ================= */
		$this->style_section( 'section_style_text', esc_html__( 'Text', 'wp-pro-media-widgets' ) );
		foreach ( array(
			array( 'eyebrow', esc_html__( 'Small heading', 'wp-pro-media-widgets' ), '--ts-eyebrow', '.wppmw-ts__eyebrow' ),
			array( 'title', esc_html__( 'Title', 'wp-pro-media-widgets' ), '--ts-title', '.wppmw-ts__title' ),
			array( 'text', esc_html__( 'Text', 'wp-pro-media-widgets' ), '--ts-text', '.wppmw-ts__text' ),
			array( 'link', esc_html__( 'Link', 'wp-pro-media-widgets' ), '--ts-link', '.wppmw-ts__link' ),
		) as $i => $t ) {
			$this->add_control( 'h_' . $t[0], array( 'label' => $t[1], 'type' => Controls_Manager::HEADING, 'separator' => $i ? 'before' : 'none' ) );
			$this->color( $t[0] . '_color', esc_html__( 'Colour', 'wp-pro-media-widgets' ), $t[2] );
			if ( 'link' === $t[0] ) {
				$this->color( 'link_hover', esc_html__( 'Colour on hover', 'wp-pro-media-widgets' ), '--ts-linkh' );
			}
			$this->typography( $t[0] . '_typo', $t[3] );
		}
		$this->add_control( 'h_marker', array( 'label' => esc_html__( 'Mark before the title', 'wp-pro-media-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'marker',
			array(
				'label'   => esc_html__( 'Shape', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'diamond',
				'options' => array(
					'none'    => esc_html__( 'None', 'wp-pro-media-widgets' ),
					'diamond' => esc_html__( 'Diamond', 'wp-pro-media-widgets' ),
					'square'  => esc_html__( 'Square', 'wp-pro-media-widgets' ),
					'dot'     => esc_html__( 'Dot', 'wp-pro-media-widgets' ),
					'custom'  => esc_html__( 'Custom: icon library or upload SVG', 'wp-pro-media-widgets' ),
				),
			)
		);
		$this->add_control(
			'marker_icon',
			array(
				'label'       => esc_html__( 'Icon', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'condition'   => array( 'marker' => 'custom' ),
			)
		);
		$this->color( 'marker_color', esc_html__( 'Colour', 'wp-pro-media-widgets' ), '--ts-marker', array( 'marker!' => 'none' ) );
		$this->size( 'marker_size', esc_html__( 'Size', 'wp-pro-media-widgets' ), '--ts-ms', 4, 60, array( 'condition' => array( 'marker!' => 'none' ) ) );
		$this->end_controls_section();

		/* ================= Style: Timeline ================= */
		$this->style_section( 'section_style_timeline', esc_html__( 'Timeline', 'wp-pro-media-widgets' ), array( 'timeline' => 'yes' ) );
		$this->color( 'tl_color', esc_html__( 'Label colour', 'wp-pro-media-widgets' ), '--ts-tl' );
		$this->color( 'tl_active', esc_html__( 'Current and hover', 'wp-pro-media-widgets' ), '--ts-tla' );
		$this->color( 'tl_line', esc_html__( 'Line colour', 'wp-pro-media-widgets' ), '--ts-line' );
		$this->typography( 'tl_typo', '.wppmw-ts__step' );
		$this->size( 'tl_bottom', esc_html__( 'Distance from the bottom', 'wp-pro-media-widgets' ), '--ts-tlb', 12, 160, array(
			'default'        => array( 'unit' => 'px', 'size' => 56 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 28 ),
		) );
		$this->end_controls_section();

		/* ================= Style: Arrows ================= */
		$this->style_section( 'section_style_arrows', esc_html__( 'Arrows', 'wp-pro-media-widgets' ), array( 'arrows!' => 'none' ) );
		$this->size( 'arrow_size', esc_html__( 'Icon size', 'wp-pro-media-widgets' ), '--ts-as', 8, 120 );
		$this->size( 'arrow_box', esc_html__( 'Button size', 'wp-pro-media-widgets' ), '--ts-ab', 24, 160 );
		$this->size( 'arrow_offset', esc_html__( 'Distance from the edge', 'wp-pro-media-widgets' ), '--ts-ao', -80, 400, array( 'size_units' => array( 'px', '%' ) ) );
		$this->size( 'arrow_radius', esc_html__( 'Button corner radius', 'wp-pro-media-widgets' ), '--ts-ar', 0, 80, array( 'size_units' => array( 'px', '%' ) ) );
		$this->start_controls_tabs( 'tabs_arrow' );
		$this->start_controls_tab( 'tab_arrow_normal', array( 'label' => esc_html__( 'Normal', 'wp-pro-media-widgets' ) ) );
		$this->color( 'arrow_color', esc_html__( 'Icon colour', 'wp-pro-media-widgets' ), '--ts-ac' );
		$this->color( 'arrow_bg', esc_html__( 'Background', 'wp-pro-media-widgets' ), '--ts-abg' );
		$this->color( 'arrow_border', esc_html__( 'Border colour', 'wp-pro-media-widgets' ), '--ts-abc' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_arrow_hover', array( 'label' => esc_html__( 'Hover', 'wp-pro-media-widgets' ) ) );
		$this->color( 'arrow_hover_color', esc_html__( 'Icon colour', 'wp-pro-media-widgets' ), '--ts-ach' );
		$this->color( 'arrow_hover_bg', esc_html__( 'Background', 'wp-pro-media-widgets' ), '--ts-abgh' );
		$this->color( 'arrow_hover_border', esc_html__( 'Border colour', 'wp-pro-media-widgets' ), '--ts-abch' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ================= Style: Play button ================= */
		$this->style_section( 'section_style_play', esc_html__( 'Play button', 'wp-pro-media-widgets' ), array( 'video_play' => 'lightbox' ) );
		$this->size( 'play_size', esc_html__( 'Size', 'wp-pro-media-widgets' ), '--ts-pb', 32, 160 );
		$this->color( 'play_color', esc_html__( 'Icon colour', 'wp-pro-media-widgets' ), '--ts-pc' );
		$this->color( 'play_bg', esc_html__( 'Background', 'wp-pro-media-widgets' ), '--ts-pbg' );
		$this->end_controls_section();
	}

	/** A slide whose dynamic fields are all empty (e.g. on a post without that data) is left out. */
	private static function has_content( $item ) {
		foreach ( array( 'title', 'text', 'eyebrow', 'video_url' ) as $key ) {
			if ( isset( $item[ $key ] ) && is_string( $item[ $key ] ) && '' !== trim( wp_strip_all_tags( $item[ $key ] ) ) ) {
				return true;
			}
		}
		return ! empty( $item['image']['url'] ) || ! empty( $item['image']['id'] ) || ! empty( $item['video_file']['url'] ) || ! empty( $item['video_file']['id'] );
	}

	protected function render() {
		$s      = wppmw_site_nav( $this->get_settings_for_display(), 'chevron' );
		$slides = isset( $s['slides'] ) && is_array( $s['slides'] ) ? array_values( array_filter( $s['slides'], array( __CLASS__, 'has_content' ) ) ) : array();
		$n      = count( $slides );
		if ( ! $n ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="wppmw-ts-empty">' . esc_html__( 'Timeline Slider: add slides.', 'wp-pro-media-widgets' ) . '</div>';
			}
			return;
		}

		$pick   = function ( $key, $allowed, $default ) use ( $s ) {
			return isset( $s[ $key ] ) && in_array( $s[ $key ], $allowed, true ) ? $s[ $key ] : $default;
		};
		$yes    = function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) && 'yes' === $s[ $key ];
		};
		$tag    = $pick( 'title_tag', array( 'h2', 'h3', 'h4', 'p' ), 'h3' );
		$marker = $pick( 'marker', array( 'none', 'diamond', 'square', 'dot', 'custom' ), 'diamond' );
		$icon   = 'custom' === $marker ? wppmw_icon_html( isset( $s['marker_icon'] ) ? $s['marker_icon'] : array() ) : '';
		if ( 'custom' === $marker && '' === $icon ) {
			$marker = 'none';
		}
		$speed = isset( $s['speed'] ) && is_numeric( $s['speed'] ) ? max( 0, min( 3000, (int) $s['speed'] ) ) : 700;
		$delay = isset( $s['autoplay_delay'] ) && is_numeric( $s['autoplay_delay'] ) ? max( 1, min( 60, (float) $s['autoplay_delay'] ) ) : 6;
		$arrows = $pick( 'arrows', array( 'always', 'hover', 'float', 'none' ), 'always' );
		$line   = $yes( 'timeline' ) && $n > 1;

		printf(
			'<div class="wppmw-ts" data-count="%d" data-side="%s" data-offset="%s" data-arrows="%s" data-stack="%s" data-valign="%s" data-timeline="%s" data-loop="%s" data-speed="%d" data-autoplay="%s" data-delay="%d" data-hover-pause="%s" role="region" aria-roledescription="carousel" aria-label="%s">',
			(int) $n,
			esc_attr( $pick( 'side', array( 'left', 'right' ), 'left' ) ),
			esc_attr( $pick( 'offset_side', array( 'none', 'left', 'right', 'both' ), 'right' ) ),
			esc_attr( $arrows ),
			esc_attr( $pick( 'stack', array( 'mobile', 'tablet', 'none' ), 'mobile' ) ),
			esc_attr( $pick( 'valign', array( 'top', 'center' ), 'top' ) ),
			$line ? 'yes' : 'no',
			$yes( 'loop' ) ? 'yes' : 'no',
			(int) $speed,
			$yes( 'autoplay' ) ? 'yes' : 'no',
			(int) round( $delay * 1000 ),
			$yes( 'autoplay_hover' ) ? 'yes' : 'no',
			esc_attr( ! empty( $s['aria_label'] ) ? $s['aria_label'] : __( 'Timeline', 'wp-pro-media-widgets' ) )
		);

		echo '<div class="wppmw-ts__viewport" aria-live="polite"><div class="wppmw-ts__track">';
		foreach ( $slides as $i => $item ) {
			$this->render_slide( $item, $i, $n, $tag, $marker, $icon, ! empty( $s['image_size'] ) ? $s['image_size'] : '1536x1536', $pick( 'video_play', array( 'auto', 'lightbox' ), 'auto' ) );
		}
		echo '</div></div>';

		if ( $line ) {
			echo '<div class="wppmw-ts__timeline" role="group" aria-label="' . esc_attr__( 'Choose a slide', 'wp-pro-media-widgets' ) . '">';
			foreach ( $slides as $i => $item ) {
				$label = isset( $item['label'] ) ? trim( (string) $item['label'] ) : '';
				printf(
					'%1$s<button type="button" class="wppmw-ts__step%2$s"%3$s>%4$s</button>',
					$i ? '<span class="wppmw-ts__line" aria-hidden="true"></span>' : '',
					$i ? '' : ' is-active',
					$i ? '' : ' aria-current="step"',
					esc_html( '' !== $label ? $label : $i + 1 )
				);
			}
			echo '</div>';
		}

		if ( 'none' !== $arrows && $n > 1 ) {
			list( $prev, $next ) = wppmw_arrow_pair(
				isset( $s['arrow_style'] ) ? $s['arrow_style'] : 'chevron',
				isset( $s['arrow_next_icon'] ) ? $s['arrow_next_icon'] : array(),
				isset( $s['arrow_prev_icon'] ) ? $s['arrow_prev_icon'] : array()
			);
			echo '<button type="button" class="wppmw-ts__arrow wppmw-ts__arrow--prev" aria-label="' . esc_attr__( 'Previous slide', 'wp-pro-media-widgets' ) . '">' . $prev . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built-in SVG or Icons_Manager output.
			echo '<button type="button" class="wppmw-ts__arrow wppmw-ts__arrow--next" aria-label="' . esc_attr__( 'Next slide', 'wp-pro-media-widgets' ) . '">' . $next . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'float' === $arrows ) {
				echo '<div class="wppmw-ts__float" aria-hidden="true"><span class="wppmw-ts__arrow"><span>' . $prev . '</span><span>' . $next . '</span></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '</div>';
	}

	private static function video_ratio( $video ) {
		$r = wppmw_video_ratio( $video );
		return $r ? $r : 16 / 9;
	}

	/**
	 * Data attributes for the media box, and its contents: the cover plus a background video, or a play button.
	 *
	 * @return array{0:string,1:string}
	 */
	private static function video_html( $video, $cover, $play, $title ) {
		$file  = 'file' === $video['type'];
		$label = '' !== $title ? wp_strip_all_tags( $title ) : __( 'Video', 'wp-pro-media-widgets' );
		$data  = ' data-video="' . esc_attr( $video['type'] ) . '" data-play="' . esc_attr( $play ) . '"';

		if ( 'lightbox' === $play ) {
			if ( '' === $cover && $file ) {
				$cover = '<video src="' . esc_url( $video['url'] ) . '#t=0.1" muted playsinline preload="metadata" tabindex="-1"></video>';
			}
			return array(
				$data,
				$cover . sprintf(
					'<button type="button" class="wppmw-ts__play" data-lb-type="%1$s" data-lb-src="%2$s" data-lb-ratio="%3$s" aria-label="%4$s"><span class="wppmw-ts__play-in" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span></button>',
					$file ? 'video' : 'iframe',
					esc_url( $file ? $video['url'] : wppmw_embed_url( $video, 'play', array( 'loop' => false ) ) ),
					$file ? '' : esc_attr( round( self::video_ratio( $video ), 4 ) ),
					/* translators: %s: slide title */
					esc_attr( sprintf( __( 'Play video: %s', 'wp-pro-media-widgets' ), $label ) )
				),
			);
		}
		if ( $file ) {
			return array(
				$data,
				'<video src="' . esc_url( $video['url'] ) . '" muted loop playsinline preload="' . ( '' === $cover ? 'metadata' : 'none' ) . '" disablepictureinpicture tabindex="-1" aria-hidden="true"></video>' . $cover,
			);
		}
		return array( $data . ' data-src="' . esc_url( wppmw_embed_url( $video, 'background' ) ) . '" data-title="' . esc_attr( $label ) . '"', $cover );
	}

	private function render_slide( $item, $i, $n, $tag, $marker, $icon, $size, $play ) {
		$get = function ( $key ) use ( $item ) {
			return isset( $item[ $key ] ) && is_string( $item[ $key ] ) ? trim( $item[ $key ] ) : '';
		};

		$img   = wppmw_field_media( isset( $item['image'] ) ? $item['image'] : '' );
		$video = null;
		if ( 'video' === $get( 'media_type' ) ) {
			$file  = 'library' === $get( 'video_source' ) ? wppmw_field_media( isset( $item['video_file'] ) ? $item['video_file'] : '' ) : null;
			$video = wppmw_video_info( $file ? $file['url'] : $get( 'video_url' ) );
			// No cover, or still the placeholder: use the provider's thumbnail.
			if ( $video && ! $img['id'] && ( ! $img['url'] || Utils::get_placeholder_image_src() === $img['url'] ) ) {
				$img['url'] = '';
				if ( 'youtube' === $video['type'] ) {
					$img['url'] = 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg';
				} elseif ( 'vimeo' === $video['type'] ) {
					$meta       = wppmw_vimeo_meta( $video['id'], $video['hash'] );
					$img['url'] = $meta ? $meta['thumb'] : '';
				}
			}
		}
		$attrs = array( 'loading' => 'lazy', 'decoding' => 'async', 'draggable' => 'false' );
		$html  = $img['id'] ? wp_get_attachment_image( $img['id'], $size, false, $attrs ) : '';
		if ( '' === $html && $img['url'] ) {
			$html = '<img src="' . esc_url( $img['url'] ) . '" alt="" loading="lazy" decoding="async" draggable="false">';
		}
		$data = '';
		if ( $video ) {
			list( $data, $html ) = self::video_html( $video, $html, $play, $get( 'title' ) );
		}
		$pos = $get( 'position' );
		$pos = preg_match( '/^\d{1,3}% \d{1,3}%$/', $pos ) ? $pos : '50% 50%';

		printf(
			'<div class="wppmw-ts__slide%1$s" role="group" aria-roledescription="slide" aria-label="%2$s"%3$s>',
			$i ? '' : ' is-active',
			esc_attr( sprintf( '%d / %d', $i + 1, $n ) ),
			$i ? ' aria-hidden="true"' : ''
		);
		echo '<div class="wppmw-ts__media"' . $data . ' style="--ts-pos:' . esc_attr( $pos ) . ( $video && 'file' !== $video['type'] ? ';--ts-vr:' . esc_attr( round( self::video_ratio( $video ), 4 ) ) : '' ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image or escaped above.
		echo '<div class="wppmw-ts__body">';
		if ( '' !== $get( 'eyebrow' ) ) {
			echo '<p class="wppmw-ts__eyebrow">' . esc_html( $get( 'eyebrow' ) ) . '</p>';
		}
		if ( '' !== $get( 'title' ) ) {
			echo '<div class="wppmw-ts__head">';
			if ( 'none' !== $marker ) {
				echo '<span class="wppmw-ts__marker wppmw-ts__marker--' . esc_attr( $marker ) . '" aria-hidden="true">' . $icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			printf( '<%1$s class="wppmw-ts__title">%2$s</%1$s></div>', $tag, wp_kses_post( $get( 'title' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- $tag is from a fixed list.
		}
		if ( '' !== $get( 'text' ) ) {
			echo '<div class="wppmw-ts__text">' . wp_kses_post( $this->parse_text_editor( $get( 'text' ) ) ) . '</div>';
		}
		$link = isset( $item['link'] ) && is_array( $item['link'] ) ? $item['link'] : array();
		if ( '' !== $get( 'link_text' ) && ! empty( $link['url'] ) ) {
			$key = 'link_' . $i;
			$this->add_link_attributes( $key, $link, true ); // true: in a loop the next item replaces, not adds to, this one's
			$this->add_render_attribute( $key, 'class', 'wppmw-ts__link', true );
			echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $get( 'link_text' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div></div>';
	}
}
