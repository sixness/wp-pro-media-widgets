<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

/**
 * Interactive Map: markers on a map image, linked to an info card (click a marker → the card shows that place).
 * In the Elementor editor, markers can be dragged to a new spot, and Alt/Option + click on the map adds one.
 */
class WPPMW_Interactive_Map extends Widget_Base {

	public function get_name() {
		return 'wppmw-interactive-map';
	}

	public function get_title() {
		return esc_html__( 'Interactive Map', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'interactive-map' );
	}

	public function get_icon() {
		return 'eicon-google-maps';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'map', 'marker', 'pin', 'hotspot', 'location', 'attractions', 'places', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-interactive-map' );
	}

	public function get_script_depends() {
		return array( 'wppmw-interactive-map' );
	}

	private function t( $s ) {
		return esc_html( $s );
	}

	protected function register_controls() {

		/* ================= Content: Map ================= */
		$this->start_controls_section( 'section_map', array( 'label' => $this->t( 'Map' ) ) );

		$this->add_control(
			'map_image',
			array(
				'label'   => $this->t( 'Map image' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
			)
		);
		$this->add_control(
			'map_size',
			array(
				'label'   => $this->t( 'Image size' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'full',
				'options' => $this->image_size_options(),
			)
		);
		$this->add_control(
			'map_alt',
			array(
				'label'       => $this->t( 'Map alt text' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => $this->t( 'Illustrated map of the area' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'note',
			array(
				'label'       => $this->t( 'Note on the map' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Illustrative map, not to scale',
				'label_block' => true,
			)
		);
		$this->add_control( 'heading', array( 'label' => $this->t( 'Title above the map' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'dynamic' => array( 'active' => true ), 'separator' => 'before' ) );
		$this->add_control( 'heading_tag', array( 'label' => $this->t( 'Title HTML tag' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p', 'div' => 'div' ), 'condition' => array( 'heading!' => '' ) ) );
		$this->end_controls_section();

		/* ================= Content: Markers ================= */
		$this->start_controls_section( 'section_markers', array( 'label' => $this->t( 'Markers' ) ) );

		$this->add_control(
			'markers_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => $this->t( 'In the preview: drag a marker to move it. Alt (Option) + click on the map adds a marker there.' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$rep = new Repeater();
		$rep->add_control(
			'content_from',
			array(
				'label'       => $this->t( 'Content from' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'here',
				'options'     => array(
					'here' => $this->t( 'Typed here' ),
					'post' => $this->t( 'A post' ),
				),
				'description' => $this->t( 'A post: its title, excerpt and featured image are used, so edit them on the post.' ),
			)
		);
		$rep->add_control(
			'post_id',
			array(
				'label'       => $this->t( 'Post' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->post_options(),
				'label_block' => true,
				'condition'   => array( 'content_from' => 'post' ),
			)
		);
		$rep->add_control( 'name', array( 'label' => $this->t( 'Name' ), 'type' => Controls_Manager::TEXT, 'default' => 'Place name', 'label_block' => true, 'dynamic' => array( 'active' => true ), 'condition' => array( 'content_from!' => 'post' ) ) );
		$rep->add_control( 'label', array( 'label' => $this->t( 'Small label' ), 'type' => Controls_Manager::TEXT, 'placeholder' => 'Temple', 'dynamic' => array( 'active' => true ) ) );
		$rep->add_control(
			'marker_style',
			array(
				'label'   => $this->t( 'Marker style' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1',
				'options' => array(
					'1' => $this->t( 'Style 1' ),
					'2' => $this->t( 'Style 2' ),
					'3' => $this->t( 'Style 3' ),
				),
			)
		);
		$rep->add_control(
			'pos_x',
			array(
				'label'      => $this->t( 'Left (%)' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100, 'step' => 0.1 ) ),
				'default'    => array( 'unit' => '%', 'size' => 50 ),
			)
		);
		$rep->add_control(
			'pos_y',
			array(
				'label'      => $this->t( 'Top (%)' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100, 'step' => 0.1 ) ),
				'default'    => array( 'unit' => '%', 'size' => 50 ),
			)
		);
		$rep->add_control(
			'name_side',
			array(
				'label'       => $this->t( 'Name on the map' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'ur',
				'options'     => array(
					'ur' => $this->t( 'Above, right' ),
					'ul' => $this->t( 'Above, left' ),
					'dr' => $this->t( 'Below, right' ),
					'dl' => $this->t( 'Below, left' ),
					'r'  => $this->t( 'Right' ),
					'l'  => $this->t( 'Left' ),
				),
				'description' => $this->t( 'For the marker shape "Dot with a line to its name".' ),
			)
		);
		$rep->add_control( 'image', array( 'label' => $this->t( 'Card image' ), 'type' => Controls_Manager::MEDIA, 'dynamic' => array( 'active' => true ), 'separator' => 'before', 'condition' => array( 'content_from!' => 'post' ) ) );
		$rep->add_control( 'text', array( 'label' => $this->t( 'Description' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'dynamic' => array( 'active' => true ), 'condition' => array( 'content_from!' => 'post' ) ) );
		$rep->add_control( 'link', array( 'label' => $this->t( 'Button link' ), 'type' => Controls_Manager::URL, 'placeholder' => 'https://maps.google.com/…', 'dynamic' => array( 'active' => true ), 'condition' => array( 'content_from!' => 'post' ) ) );
		$rep->add_control( 'link_text', array( 'label' => $this->t( 'Button text (optional)' ), 'type' => Controls_Manager::TEXT, 'placeholder' => $this->t( 'Uses the card setting' ) ) );

		$this->add_control(
			'markers',
			array(
				'label'       => $this->t( 'Markers' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rep->get_controls(),
				// A post marker shows the post's title, looked up in the Post list.
				'title_field' => '<# var wppmwF = _.findWhere( _.values( ( ( elementor.widgetsCache["wppmw-interactive-map"] || {} ).controls || {} ).markers ? elementor.widgetsCache["wppmw-interactive-map"].controls.markers.fields : {} ), { name: "post_id" } ); #>{{{ "post" === content_from ? ( ( wppmwF && wppmwF.options[ post_id ] ) || "Post" ) : name }}}',
				'default'     => array(
					array( 'name' => 'Place one', 'label' => 'Place', 'pos_x' => array( 'unit' => '%', 'size' => 35 ), 'pos_y' => array( 'unit' => '%', 'size' => 40 ) ),
					array( 'name' => 'Place two', 'label' => 'Place', 'pos_x' => array( 'unit' => '%', 'size' => 62 ), 'pos_y' => array( 'unit' => '%', 'size' => 58 ) ),
				),
			)
		);

		$this->add_control(
			'post_link',
			array(
				'label'       => $this->t( 'Button link of post markers' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'permalink',
				'options'     => array(
					'permalink' => $this->t( 'The post itself' ),
					'field'     => $this->t( 'A custom field of the post' ),
					'none'      => $this->t( 'No button' ),
				),
				'description' => $this->t( 'For markers whose content comes from a post.' ),
			)
		);
		$this->add_control(
			'post_link_field',
			array(
				'label'       => $this->t( 'Field name of the link' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'e.g. attractions_link',
				'description' => $this->t( 'Posts where this field is empty show no button.' ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'post_link' => 'field' ),
			)
		);
		$this->add_control(
			'marker_shape',
			array(
				'label'     => $this->t( 'Marker shape' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'pin',
				'options'   => array(
					'pin'    => $this->t( 'Pin with an icon, or your image' ),
					'number' => $this->t( 'Circle with its number (1, 2, 3…)' ),
					'dot'    => $this->t( 'Dot with a line to its name' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'active_index',
			array(
				'label'       => $this->t( 'Marker shown first' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'default'     => 1,
				'description' => $this->t( 'Its number in the list above.' ),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => $this->t( 'Show a place on' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'click',
				'options' => array(
					'click' => $this->t( 'Click / tap' ),
					'hover' => $this->t( 'Mouse over (tap on touch screens)' ),
				),
			)
		);
		$this->add_control( 'autoplay', array( 'label' => $this->t( 'Go through places automatically' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes' ) );
		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => $this->t( 'Seconds per place' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 60,
				'default'   => 6,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		foreach ( array( '1', '2', '3' ) as $n ) {
			$this->add_control(
				'style' . $n . '_icon',
				array(
					'label'       => sprintf( $this->t( 'Style %s: icon in the pin' ), $n ),
					'type'        => Controls_Manager::ICONS,
					'skin'        => 'inline',
					'label_block' => false,
					'separator'   => '1' === $n ? 'before' : 'none',
					'condition'   => array( 'marker_shape' => 'pin' ),
					'default'     => array( 'value' => '1' === $n ? 'fas fa-vihara' : ( '2' === $n ? 'fas fa-hotel' : 'fas fa-star' ), 'library' => 'fa-solid' ),
				)
			);
			$this->add_control(
				'style' . $n . '_image',
				array(
					'label'       => sprintf( $this->t( 'Style %s: image marker (optional)' ), $n ),
					'type'        => Controls_Manager::MEDIA,
					'condition'   => array( 'marker_shape' => 'pin' ),
					'description' => $this->t( 'Replaces the built-in pin with your own picture (PNG/SVG). Its tip should be at the bottom centre.' ),
				)
			);
			$this->add_control(
				'style' . $n . '_image_active',
				array(
					'label'     => sprintf( $this->t( 'Style %s: image when selected (optional)' ), $n ),
					'type'      => Controls_Manager::MEDIA,
					'condition' => array( 'style' . $n . '_image[url]!' => '', 'marker_shape' => 'pin' ),
				)
			);
		}

		$this->end_controls_section();

		/* ================= Content: Card ================= */
		$this->start_controls_section( 'section_card', array( 'label' => $this->t( 'Info card & layout' ) ) );

		$this->add_control(
			'card_position',
			array(
				'label'   => $this->t( 'Card position' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => array(
					'right' => $this->t( 'Right of the map' ),
					'left'  => $this->t( 'Left of the map' ),
					'below' => $this->t( 'Below the map' ),
					'split' => $this->t( 'Text below the map, large image beside' ),
					'none'  => $this->t( 'No card (markers only)' ),
				),
			)
		);
		$this->add_responsive_control(
			'card_width',
			array(
				'label'      => $this->t( 'Card column width' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array( '%' => array( 'min' => 15, 'max' => 60 ), 'px' => array( 'min' => 220, 'max' => 700 ) ),
				'default'    => array( 'unit' => '%', 'size' => 29 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-map-card-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'card_position' => array( 'right', 'left', 'split' ) ),
			)
		);
		$this->add_responsive_control(
			'card_max',
			array(
				'label'      => $this->t( 'Card max width' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 240, 'max' => 800 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 420 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-map-card-max: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'card_position!' => array( 'none', 'split' ) ),
			)
		);
		$this->add_responsive_control(
			'map_padding',
			array(
				'label'       => $this->t( 'Padding around the map and text' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%', 'vw' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-map__side' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'   => array( 'card_position' => 'split' ),
			)
		);
		$this->add_control(
			'split_image_stacked',
			array(
				'label'        => $this->t( 'Large image when stacked' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'label_on'     => $this->t( 'Show' ),
				'label_off'    => $this->t( 'Hide' ),
				'description'  => $this->t( 'On screens where the image goes below the map.' ),
				'condition'    => array( 'card_position' => 'split', 'stack!' => 'none' ),
			)
		);
		$this->add_control(
			'split_zoom',
			array(
				'label'        => $this->t( 'Zoom the large image on mouse over' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'card_position' => 'split' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => $this->t( 'Space between map and card' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 160 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 40 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-map-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'card_position!' => 'none' ),
			)
		);
		$this->add_control(
			'stack',
			array(
				'label'     => $this->t( 'Card goes below the map on' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'tablet',
				'options'   => array(
					'tablet' => $this->t( 'Tablet and mobile' ),
					'mobile' => $this->t( 'Mobile only' ),
					'none'   => $this->t( 'Never' ),
				),
				'condition' => array( 'card_position' => array( 'right', 'left', 'split' ) ),
			)
		);

		$this->add_control( 'show_label', array( 'label' => $this->t( 'Small label' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes', 'separator' => 'before', 'condition' => array( 'card_position!' => 'none' ) ) );
		$this->add_control( 'title_tag', array( 'label' => $this->t( 'Name HTML tag' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p', 'div' => 'div' ), 'condition' => array( 'card_position!' => 'none' ) ) );
		$this->add_control( 'show_image', array( 'label' => $this->t( 'Image' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes', 'condition' => array( 'card_position!' => 'none' ) ) );
		$this->add_control(
			'image_ratio',
			array(
				'label'     => $this->t( 'Image ratio' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '16/9',
				'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-map-img-r: {{VALUE}};' ),
				'condition' => array( 'card_position!' => 'none', 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'card_image_size',
			array(
				'label'     => $this->t( 'Image size' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => $this->image_size_options(),
				'condition' => array( 'card_position!' => 'none', 'show_image' => 'yes' ),
			)
		);
		$this->add_control( 'divider', array( 'label' => $this->t( 'Divider image (optional)' ), 'type' => Controls_Manager::MEDIA, 'condition' => array( 'card_position!' => 'none' ) ) );
		$this->add_control( 'button_text', array( 'label' => $this->t( 'Button text' ), 'type' => Controls_Manager::TEXT, 'default' => 'See Google Map', 'condition' => array( 'card_position!' => 'none' ) ) );
		$this->add_control( 'show_nav', array( 'label' => $this->t( 'Previous / next buttons' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes', 'condition' => array( 'card_position!' => 'none' ) ) );
		$nav = array( 'card_position!' => 'none', 'show_nav' => 'yes' );
		$this->add_control( 'arrow_style', array( 'label' => $this->t( 'Arrow icon' ), 'type' => Controls_Manager::SELECT, 'default' => 'site', 'options' => wppmw_arrow_options(), 'condition' => $nav ) );
		$this->add_control( 'arrow_next_icon', array( 'label' => $this->t( 'Next arrow' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'default' => array( 'value' => 'fas fa-chevron-right', 'library' => 'fa-solid' ), 'condition' => $nav + array( 'arrow_style' => 'custom' ) ) );
		$this->add_control( 'arrow_prev_icon', array( 'label' => $this->t( 'Previous arrow' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'description' => $this->t( 'Leave empty to use the next arrow, mirrored.' ), 'condition' => $nav + array( 'arrow_style' => 'custom' ) ) );
		$this->add_control( 'show_counter', array( 'label' => $this->t( 'Counter (1 / 10)' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes', 'condition' => array( 'card_position!' => 'none' ) ) );

		$this->end_controls_section();

		/* ================= Style: Markers ================= */
		$this->start_controls_section( 'style_markers', array( 'label' => $this->t( 'Markers' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_responsive_control(
			'pin_size',
			array(
				'label'      => $this->t( 'Size' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 120 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 32 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-pin-s: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'pin_size_active',
			array(
				'label'      => $this->t( 'Size when selected' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 160 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 44 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-pin-as: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'pin_icon_scale',
			array(
				'label'     => $this->t( 'Icon size in the pin (%)' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 20, 'max' => 80 ) ),
				'default'   => array( 'size' => 44 ),
				'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-pin-is: {{SIZE}}%;' ),
			)
		);
		$this->add_control(
			'pin_hover',
			array(
				'label'   => $this->t( 'Hover effect' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lift',
				'options' => array(
					'lift'   => $this->t( 'Lift up' ),
					'grow'   => $this->t( 'Grow' ),
					'shadow' => $this->t( 'Shadow only' ),
					'none'   => $this->t( 'None' ),
				),
			)
		);
		$this->add_control(
			'pin_blend',
			array(
				'label'       => $this->t( 'Image marker blending' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'normal',
				'options'     => array(
					'normal'   => $this->t( 'Normal' ),
					'multiply' => $this->t( 'Multiply (hides a white background)' ),
					'darken'   => $this->t( 'Darken' ),
				),
				'description' => $this->t( 'For marker pictures that have a white or light background on a light map.' ),
			)
		);
		$this->add_control(
			'pin_hover_active_color',
			array(
				'label'        => $this->t( 'Use the selected colours on hover' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'pin_speed',
			array(
				'label'     => $this->t( 'Animation speed (ms)' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 300,
				'min'       => 0,
				'max'       => 2000,
				'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-pin-t: {{VALUE}}ms;' ),
			)
		);

		$defaults = array(
			'1' => array( '#1F2124', '#D9822B' ),
			'2' => array( '#6B6E73', '#D9822B' ),
			'3' => array( '#9A9CA0', '#D9822B' ),
		);
		foreach ( array( '1', '2', '3' ) as $n ) {
			$this->add_control( 'style' . $n . '_heading', array( 'label' => sprintf( $this->t( 'Style %s' ), $n ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->add_control( 'style' . $n . '_pin', array( 'label' => $this->t( 'Pin colour' ), 'type' => Controls_Manager::COLOR, 'default' => $defaults[ $n ][0], 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-s' . $n . '-pin: {{VALUE}};' ) ) );
			$this->add_control( 'style' . $n . '_ic', array( 'label' => $this->t( 'Icon colour' ), 'type' => Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-s' . $n . '-ic: {{VALUE}};' ) ) );
			$this->add_control( 'style' . $n . '_pin_a', array( 'label' => $this->t( 'Pin colour, selected' ), 'type' => Controls_Manager::COLOR, 'default' => $defaults[ $n ][1], 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-s' . $n . '-pin-a: {{VALUE}};' ) ) );
			$this->add_control( 'style' . $n . '_ic_a', array( 'label' => $this->t( 'Icon colour, selected' ), 'type' => Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-s' . $n . '-ic-a: {{VALUE}};' ) ) );
		}

		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'num_typo', 'label' => $this->t( 'Number typography' ), 'selector' => '{{WRAPPER}} .wppmw-map__num', 'condition' => array( 'marker_shape' => 'number' ) ) );

		$dot = array( 'marker_shape' => 'dot' );
		$this->add_control( 'name_heading', array( 'label' => $this->t( 'Name on the map' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => $dot ) );
		$this->add_control( 'name_color', array( 'label' => $this->t( 'Colour' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-name: {{VALUE}};' ), 'condition' => $dot ) );
		$this->add_control( 'name_line', array( 'label' => $this->t( 'Line colour' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-name-line: {{VALUE}};' ), 'condition' => $dot ) );
		$this->add_responsive_control( 'name_length', array( 'label' => $this->t( 'Line length' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 12, 'max' => 160 ) ), 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-name-l: {{SIZE}}px;' ), 'condition' => $dot ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'name_typo', 'selector' => '{{WRAPPER}} .wppmw-map__name', 'condition' => $dot ) );

		$this->add_control( 'note_heading', array( 'label' => $this->t( 'Note on the map' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'note_color', array( 'label' => $this->t( 'Colour' ), 'type' => Controls_Manager::COLOR, 'default' => '#8A8478', 'selectors' => array( '{{WRAPPER}} .wppmw-map__note' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'note_typo', 'selector' => '{{WRAPPER}} .wppmw-map__note' ) );

		$this->end_controls_section();

		/* ================= Style: Title above the map ================= */
		$this->start_controls_section( 'style_heading', array( 'label' => $this->t( 'Title above the map' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'heading!' => '' ) ) );
		$this->add_control( 'heading_color', array( 'label' => $this->t( 'Colour' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .wppmw-map__heading' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'heading_typo', 'selector' => '{{WRAPPER}} .wppmw-map__heading' ) );
		$this->add_responsive_control(
			'heading_align',
			array(
				'label'     => $this->t( 'Alignment' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => 'Left', 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => 'Centre', 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => 'Right', 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppmw-map__heading' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'heading_space',
			array(
				'label'     => $this->t( 'Space below' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors' => array( '{{WRAPPER}} .wppmw-map__heading' => 'margin-bottom: {{SIZE}}px;' ),
			)
		);
		$this->end_controls_section();

		/* ================= Style: Card ================= */
		$this->start_controls_section( 'style_card', array( 'label' => $this->t( 'Info card' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'card_position!' => 'none' ) ) );

		$this->add_control( 'card_bg', array( 'label' => $this->t( 'Background' ), 'type' => Controls_Manager::COLOR, 'default' => '#F6F5F2', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-card-bg: {{VALUE}};' ) ) );
		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => $this->t( 'Padding' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array( 'top' => 28, 'right' => 28, 'bottom' => 28, 'left' => 28, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-map__card-in' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'card_align',
			array(
				'label'     => $this->t( 'Alignment' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => 'Left', 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => 'Centre', 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => 'Right', 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'selectors' => array( '{{WRAPPER}} .wppmw-map__slide' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_valign',
			array(
				'label'   => $this->t( 'Card vertical position' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center',
				'options' => array( 'start' => $this->t( 'Top' ), 'center' => $this->t( 'Middle' ), 'end' => $this->t( 'Bottom' ) ),
				'selectors' => array( '{{WRAPPER}} .wppmw-map' => 'align-items: {{VALUE}};' ),
			)
		);

		$texts = array(
			'label' => array( $this->t( 'Small label' ), '.wppmw-map__label', '#6B6E73' ),
			'title' => array( $this->t( 'Name' ), '.wppmw-map__title', '#1F2124' ),
			'text'  => array( $this->t( 'Description' ), '.wppmw-map__text', '#4A4D52' ),
			'count' => array( $this->t( 'Counter' ), '.wppmw-map__count', '#6B6E73' ),
		);
		foreach ( $texts as $k => $t ) {
			$this->add_control( $k . '_heading', array( 'label' => $t[0], 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->add_control( $k . '_color', array( 'label' => $this->t( 'Colour' ), 'type' => Controls_Manager::COLOR, 'default' => $t[2], 'selectors' => array( '{{WRAPPER}} ' . $t[1] => 'color: {{VALUE}};' ) ) );
			$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $k . '_typo', 'selector' => '{{WRAPPER}} ' . $t[1] ) );
			if ( 'title' === $k ) {
				$this->add_control( 'title_upper', array( 'label' => $this->t( 'Name in capital letters' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => '' ) );
			}
		}

		$this->add_control( 'img_border', array( 'label' => $this->t( 'Image border colour' ), 'type' => Controls_Manager::COLOR, 'default' => 'rgba(0,0,0,0)', 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .wppmw-map__media' => 'border-color: {{VALUE}};' ) ) );
		$this->add_control(
			'divider_w',
			array(
				'label'     => $this->t( 'Divider width' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 40, 'max' => 400 ) ),
				'default'   => array( 'unit' => 'px', 'size' => 170 ),
				'selectors' => array( '{{WRAPPER}} .wppmw-map__divider' => 'width: min({{SIZE}}px, 70%);' ),
			)
		);

		$this->add_control( 'text_line', array( 'label' => $this->t( 'Line above the text' ), 'type' => Controls_Manager::COLOR, 'description' => $this->t( 'A thin line between the map and the text. Empty = no line.' ), 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-side-line: {{VALUE}};' ), 'condition' => array( 'card_position' => 'split' ) ) );
		$this->add_control( 'btn_heading', array( 'label' => $this->t( 'Button' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'btn_skin', array( 'label' => $this->t( 'Button style' ), 'type' => Controls_Manager::SELECT, 'default' => 'box', 'options' => array( 'box' => $this->t( 'Box with a border' ), 'line' => $this->t( 'Text with a line under it' ) ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'btn_typo', 'selector' => '{{WRAPPER}} .wppmw-map__btn' ) );
		$this->add_control( 'btn_color', array( 'label' => $this->t( 'Text & border' ), 'type' => Controls_Manager::COLOR, 'default' => '#1F2124', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-btn: {{VALUE}};' ) ) );
		$this->add_control( 'btn_hover', array( 'label' => $this->t( 'Text & border on hover' ), 'type' => Controls_Manager::COLOR, 'default' => '#B86A1E', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-btn-h: {{VALUE}};' ) ) );

		$this->add_control( 'nav_heading', array( 'label' => $this->t( 'Previous / next' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'nav_size',
			array(
				'label'     => $this->t( 'Size' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 24, 'max' => 72 ) ),
				'default'   => array( 'unit' => 'px', 'size' => 36 ),
				'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-nav-s: {{SIZE}}px;' ),
			)
		);
		$this->add_control( 'nav_color', array( 'label' => $this->t( 'Colour' ), 'type' => Controls_Manager::COLOR, 'default' => '#1F2124', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-nav: {{VALUE}};' ) ) );
		$this->add_control( 'nav_hover', array( 'label' => $this->t( 'Colour on hover' ), 'type' => Controls_Manager::COLOR, 'default' => '#B86A1E', 'selectors' => array( '{{WRAPPER}} .wppmw-map' => '--wppmw-nav-h: {{VALUE}};' ) ) );

		$this->end_controls_section();
	}

	/** Posts of public types, for the Post list of a marker. Only needed in the editor. */
	private function post_options() {
		if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return array();
		}
		static $out = null;
		if ( null === $out ) {
			$out   = array();
			$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment', 'elementor_library', 'e-landing-page', 'e-floating-buttons' ) );
			foreach ( get_posts( array( 'post_type' => array_values( $types ), 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'type title', 'order' => 'ASC', 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) ) as $p ) {
				$type            = get_post_type_object( $p->post_type );
				$out[ $p->ID ] = $p->post_title . ' (' . ( $type ? $type->labels->singular_name : $p->post_type ) . ')';
			}
		}
		return $out;
	}

	/**
	 * The markers to show, each with its place in the repeater (k). A post marker gets its text from the post;
	 * it is left out when the post is not published, or not picked yet.
	 */
	private function markers( $s ) {
		$out  = array();
		$from = isset( $s['post_link'] ) ? $s['post_link'] : 'permalink';
		foreach ( isset( $s['markers'] ) && is_array( $s['markers'] ) ? array_values( $s['markers'] ) : array() as $k => $m ) {
			$m['k'] = $k;
			if ( isset( $m['content_from'] ) && 'post' === $m['content_from'] ) {
				$p = ! empty( $m['post_id'] ) ? get_post( (int) $m['post_id'] ) : null;
				if ( ! $p || 'publish' !== $p->post_status || ! is_post_type_viewable( $p->post_type ) ) {
					continue;
				}
				$url = 'permalink' === $from ? get_permalink( $p ) : '';
				if ( 'field' === $from && ! empty( $s['post_link_field'] ) ) {
					$raw = wppmw_field_raw( $s['post_link_field'], 'post', $p->ID );
					$url = is_array( $raw ) ? ( isset( $raw['url'] ) ? $raw['url'] : '' ) : trim( (string) $raw );
				}
				$m['name']  = get_the_title( $p );
				$m['text']  = post_password_required( $p ) ? '' : ( '' !== trim( $p->post_excerpt ) ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), 40 ) );
				$m['image'] = array( 'id' => (int) get_post_thumbnail_id( $p ), 'url' => (string) get_the_post_thumbnail_url( $p, 'full' ) );
				$m['link']  = array( 'url' => $url );
			}
			$out[] = $m;
		}
		return $out;
	}

	private function image_size_options() {
		$out = array();
		foreach ( get_intermediate_image_sizes() as $s ) {
			$out[ $s ] = ucwords( str_replace( array( '_', '-' ), ' ', $s ) );
		}
		$out['full'] = esc_html__( 'Full', 'wp-pro-media-widgets' );
		return $out;
	}

	private static function pct( $v, $fallback ) {
		$n = is_array( $v ) && isset( $v['size'] ) && '' !== $v['size'] ? (float) $v['size'] : $fallback;
		return max( 0, min( 100, round( $n, 2 ) ) );
	}

	private static function icon_html( $icon ) {
		if ( empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		return trim( (string) ob_get_clean() );
	}

	private static function img( $media, $size, $attrs = array() ) {
		$id  = ! empty( $media['id'] ) ? (int) $media['id'] : 0;
		$url = ! empty( $media['url'] ) ? $media['url'] : '';
		if ( $id ) {
			$html = wp_get_attachment_image( $id, $size, false, $attrs );
			if ( $html ) {
				return $html;
			}
		}
		if ( ! $url ) {
			return '';
		}
		$a = '';
		foreach ( $attrs as $k => $v ) {
			$a .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
		return '<img src="' . esc_url( $url ) . '"' . $a . '>';
	}

	protected function render() {
		$s       = wppmw_site_nav( $this->get_settings_for_display(), 'small' );
		$markers = $this->markers( $s );
		$n       = count( $markers );
		$pos     = isset( $s['card_position'] ) ? $s['card_position'] : 'right';
		$has     = 'none' !== $pos && $n > 0;
		$split   = 'split' === $pos;
		$dots    = isset( $s['marker_shape'] ) && 'dot' === $s['marker_shape'];
		$number  = isset( $s['marker_shape'] ) && 'number' === $s['marker_shape'];
		$active  = max( 0, min( $n - 1, (int) ( isset( $s['active_index'] ) ? $s['active_index'] : 1 ) - 1 ) );
		$delay   = isset( $s['autoplay_delay'] ) && is_numeric( $s['autoplay_delay'] ) ? max( 2, min( 60, (float) $s['autoplay_delay'] ) ) : 6;
		$uid     = 'wppmw-map-' . $this->get_id();

		$styles = array();
		foreach ( array( '1', '2', '3' ) as $k ) {
			$styles[ $k ] = array(
				'icon' => self::icon_html( isset( $s[ 'style' . $k . '_icon' ] ) ? $s[ 'style' . $k . '_icon' ] : array() ),
				'img'  => ! empty( $s[ 'style' . $k . '_image' ]['url'] ) ? $s[ 'style' . $k . '_image' ] : null,
				'imga' => ! empty( $s[ 'style' . $k . '_image_active' ]['url'] ) ? $s[ 'style' . $k . '_image_active' ] : null,
			);
		}

		printf(
			'<div class="wppmw-map wppmw-map--card-%1$s wppmw-map--stack-%2$s wppmw-map--hover-%3$s%4$s%10$s%11$s" data-wppmw="interactive-map" data-active="%5$d" data-trigger="%6$s" data-autoplay="%7$s" data-delay="%8$d" id="%9$s">',
			esc_attr( $pos ),
			esc_attr( isset( $s['stack'] ) ? $s['stack'] : 'tablet' ),
			esc_attr( isset( $s['pin_hover'] ) ? $s['pin_hover'] : 'lift' ),
			( ! isset( $s['pin_hover_active_color'] ) || 'yes' === $s['pin_hover_active_color'] ) ? ' wppmw-map--hover-color' : '',
			(int) $active,
			esc_attr( isset( $s['trigger'] ) && 'hover' === $s['trigger'] ? 'hover' : 'click' ),
			esc_attr( isset( $s['autoplay'] ) && 'yes' === $s['autoplay'] ? 'yes' : 'no' ),
			(int) ( $delay * 1000 ),
			esc_attr( $uid ),
			isset( $s['pin_blend'] ) && in_array( $s['pin_blend'], array( 'multiply', 'darken' ), true ) ? ' wppmw-map--blend-' . $s['pin_blend'] : '',
			( isset( $s['btn_skin'] ) && 'line' === $s['btn_skin'] ? ' wppmw-map--btn-line' : '' )
			. ( isset( $s['title_upper'] ) && 'yes' === $s['title_upper'] ? ' wppmw-map--title-upper' : '' )
			. ( $split && isset( $s['split_image_stacked'] ) && 'yes' !== $s['split_image_stacked'] ? ' wppmw-map--stack-no-image' : '' )
			. ( $split && isset( $s['split_zoom'] ) && 'yes' === $s['split_zoom'] ? ' wppmw-map--zoom' : '' )
		);

		$heading = '';
		if ( ! empty( $s['heading'] ) ) {
			$htag    = isset( $s['heading_tag'] ) && in_array( $s['heading_tag'], array( 'h2', 'h3', 'h4', 'p', 'div' ), true ) ? $s['heading_tag'] : 'h2';
			$heading = '<' . $htag . ' class="wppmw-map__heading">' . esc_html( $s['heading'] ) . '</' . $htag . '>';
		}
		if ( $split ) {
			echo '<div class="wppmw-map__side">';
		}
		echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.

		/* Map */
		echo '<div class="wppmw-map__stage">';
		echo self::img( // phpcs:ignore WordPress.Security.EscapeOutput
			isset( $s['map_image'] ) ? $s['map_image'] : array(),
			isset( $s['map_size'] ) ? $s['map_size'] : 'full',
			array(
				'class'     => 'wppmw-map__img',
				'alt'       => isset( $s['map_alt'] ) ? $s['map_alt'] : '',
				'loading'   => 'lazy',
				'decoding'  => 'async',
				'draggable' => 'false',
			)
		);
		$pin_svg = '<svg class="wppmw-map__pin-shape" viewBox="0 0 32 44" aria-hidden="true" focusable="false"><path d="M16 0C7.16 0 0 7.05 0 15.75 0 27.6 16 44 16 44s16-16.4 16-28.25C32 7.05 24.84 0 16 0z"/></svg>';
		foreach ( $markers as $i => $m ) {
			$st  = isset( $m['marker_style'] ) && isset( $styles[ $m['marker_style'] ] ) ? $m['marker_style'] : '1';
			$x   = self::pct( isset( $m['pos_x'] ) ? $m['pos_x'] : null, 50 );
			$y   = self::pct( isset( $m['pos_y'] ) ? $m['pos_y'] : null, 50 );
			$nm  = isset( $m['name'] ) ? $m['name'] : '';
			$cls = 'wppmw-map__pin wppmw-map__pin--s' . $st . ( $i === $active ? ' is-active' : '' );
			if ( $number ) {
				$inner = '<span class="wppmw-map__num">' . (int) ( $i + 1 ) . '</span>';
				$cls  .= ' wppmw-map__pin--num';
			} elseif ( $dots ) {
				$side  = isset( $m['name_side'] ) && in_array( $m['name_side'], array( 'ur', 'ul', 'dr', 'dl', 'r', 'l' ), true ) ? $m['name_side'] : 'ur';
				$inner = '<span class="wppmw-map__dot"></span>' . ( '' !== $nm ? '<span class="wppmw-map__lead" aria-hidden="true"></span><span class="wppmw-map__name" aria-hidden="true">' . esc_html( $nm ) . '</span>' : '' );
				$cls  .= ' wppmw-map__pin--dot is-' . $side;
			} elseif ( $styles[ $st ]['img'] ) {
				$inner  = '<span class="wppmw-map__pin-img">' . self::img( $styles[ $st ]['img'], 'full', array( 'alt' => '', 'draggable' => 'false' ) ) . '</span>';
				$inner .= $styles[ $st ]['imga'] ? '<span class="wppmw-map__pin-img wppmw-map__pin-img--a">' . self::img( $styles[ $st ]['imga'], 'full', array( 'alt' => '', 'draggable' => 'false' ) ) . '</span>' : '';
				$cls   .= ' wppmw-map__pin--image' . ( $styles[ $st ]['imga'] ? ' has-active-img' : '' );
			} else {
				$inner = $pin_svg . ( '' !== $styles[ $st ]['icon'] ? '<span class="wppmw-map__pin-icon">' . $styles[ $st ]['icon'] . '</span>' : '' );
			}
			printf(
				'<button type="button" class="%1$s" style="left:%2$s%%;top:%3$s%%" data-i="%4$d" data-k="%9$d" aria-label="%5$s" aria-pressed="%6$s"%7$s title="%5$s">%8$s</button>',
				esc_attr( $cls ),
				esc_attr( $x ),
				esc_attr( $y ),
				(int) $i,
				esc_attr( $nm ),
				$i === $active ? 'true' : 'false',
				$has ? ' aria-controls="' . esc_attr( $uid . '-card' ) . '"' : '',
				$inner, // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
				(int) $m['k']
			);
		}
		if ( ! empty( $s['note'] ) ) {
			echo '<p class="wppmw-map__note">' . esc_html( $s['note'] ) . '</p>';
		}
		echo '</div>';

		/* Card */
		if ( $has ) {
			$tag     = isset( $s['title_tag'] ) && in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'p', 'div' ), true ) ? $s['title_tag'] : 'h3';
			$isize   = ! empty( $s['card_image_size'] ) ? $s['card_image_size'] : 'medium_large';
			$divider = ! empty( $s['divider']['url'] ) ? self::img( $s['divider'], 'full', array( 'class' => 'wppmw-map__divider', 'alt' => '', 'loading' => 'lazy' ) ) : '';
			$btn_def = isset( $s['button_text'] ) ? $s['button_text'] : '';

			echo '<div class="wppmw-map__card" id="' . esc_attr( $uid . '-card' ) . '">';
			echo '<div class="wppmw-map__card-in">';
			echo '<div class="wppmw-map__slides" aria-live="polite">';
			foreach ( $markers as $i => $m ) {
				$on = $i === $active;
				echo '<div class="wppmw-map__slide' . ( $on ? ' is-active' : '' ) . '" data-i="' . (int) $i . '"' . ( $on ? '' : ' aria-hidden="true"' ) . '>';
				if ( ( ! isset( $s['show_label'] ) || 'yes' === $s['show_label'] ) && ! empty( $m['label'] ) ) {
					echo '<p class="wppmw-map__label">' . esc_html( $m['label'] ) . '</p>';
				}
				printf( '<%1$s class="wppmw-map__title">%2$s</%1$s>', esc_html( $tag ), esc_html( isset( $m['name'] ) ? $m['name'] : '' ) );
				if ( ! $split && ( ! isset( $s['show_image'] ) || 'yes' === $s['show_image'] ) && ! empty( $m['image']['url'] ) ) {
					echo '<div class="wppmw-map__media">' . self::img( $m['image'], $isize, array( 'alt' => isset( $m['name'] ) ? $m['name'] : '', 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</div>'; // phpcs:ignore
				}
				echo $divider; // phpcs:ignore
				if ( ! empty( $m['text'] ) ) {
					echo '<p class="wppmw-map__text">' . esc_html( $m['text'] ) . '</p>';
				}
				$txt = ! empty( $m['link_text'] ) ? $m['link_text'] : $btn_def;
				if ( ! empty( $m['link']['url'] ) && '' !== $txt ) {
					$this->add_link_attributes( 'lnk' . $i, $m['link'] );
					$this->add_render_attribute( 'lnk' . $i, 'class', 'wppmw-map__btn' );
					if ( ! $on ) {
						$this->add_render_attribute( 'lnk' . $i, 'tabindex', '-1' );
					}
					echo '<a ' . $this->get_render_attribute_string( 'lnk' . $i ) . '>' . esc_html( $txt ) . ' <svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><path d="M2 8L8 2M3.5 2H8v4.5" stroke="currentColor" stroke-width="1.2" fill="none"/></svg></a>'; // phpcs:ignore
				}
				echo '</div>';
			}
			echo '</div>';

			$nav = ! isset( $s['show_nav'] ) || 'yes' === $s['show_nav'];
			$cnt = ! isset( $s['show_counter'] ) || 'yes' === $s['show_counter'];
			if ( ( $nav || $cnt ) && $n > 1 ) {
				echo '<div class="wppmw-map__nav">';
				if ( $nav ) {
					list( $prev, $next ) = 'small' === $s['arrow_style'] ? array( '<svg width="7" height="12" viewBox="0 0 8 14" aria-hidden="true"><path d="M7 1L1 7l6 6" stroke="currentColor" stroke-width="1.4" fill="none"/></svg>', '<svg width="7" height="12" viewBox="0 0 8 14" aria-hidden="true"><path d="M1 1l6 6-6 6" stroke="currentColor" stroke-width="1.4" fill="none"/></svg>' ) : wppmw_arrow_pair( $s['arrow_style'], isset( $s['arrow_next_icon'] ) ? $s['arrow_next_icon'] : array(), isset( $s['arrow_prev_icon'] ) ? $s['arrow_prev_icon'] : array() );
					echo '<button type="button" class="wppmw-map__arrow wppmw-map__arrow--prev" aria-label="' . esc_attr__( 'Previous place', 'wp-pro-media-widgets' ) . '" aria-controls="' . esc_attr( $uid . '-card' ) . '">' . $prev . '</button>';
					echo '<button type="button" class="wppmw-map__arrow wppmw-map__arrow--next" aria-label="' . esc_attr__( 'Next place', 'wp-pro-media-widgets' ) . '" aria-controls="' . esc_attr( $uid . '-card' ) . '">' . $next . '</button>';
				}
				if ( $cnt ) {
					echo '<span class="wppmw-map__count"><span class="wppmw-map__count-now">' . (int) ( $active + 1 ) . '</span> / ' . (int) $n . '</span>';
				}
				echo '</div>';
			}
			echo '</div></div>';
		}

		/* Large image beside the map */
		if ( $split ) {
			echo '</div>';
			if ( ! isset( $s['show_image'] ) || 'yes' === $s['show_image'] ) {
				echo '<div class="wppmw-map__photos">';
				foreach ( $markers as $i => $m ) {
					$on = $i === $active;
					echo '<div class="wppmw-map__photo' . ( $on ? ' is-active' : '' ) . '"' . ( $on ? '' : ' aria-hidden="true"' ) . '>';
					if ( ! empty( $m['image']['url'] ) ) {
						echo self::img( $m['image'], ! empty( $s['card_image_size'] ) ? $s['card_image_size'] : 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) + ( empty( $m['image']['id'] ) ? array( 'alt' => $m['name'] ) : array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					echo '</div>';
				}
				echo '</div>';
			}
		}

		echo '</div>';
	}
}
