<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Animated Menu: a menu button (hamburger that morphs into X / arrow / minus) that opens a WordPress menu
 * in one of several animated panels — fullscreen overlay, circle expand, side drawer, bottom sheet,
 * drop-down, curtain split or blur zoom — with staggered items and accordion sub-menus.
 */
class WPPMW_Animated_Menu extends Widget_Base {

	public function get_name() {
		return 'wppmw-animated-menu';
	}

	public function get_title() {
		return esc_html__( 'Animated Menu', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'animated-menu' );
	}

	public function get_icon() {
		return 'eicon-menu-bar';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'menu', 'hamburger', 'nav', 'navigation', 'overlay', 'drawer', 'off canvas', 'mobile menu', 'animated', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-animated-menu' );
	}

	public function get_script_depends() {
		return array( 'wppmw-animated-menu' );
	}

	private function menu_options() {
		$out = array( '' => esc_html__( '— Select a menu —', 'wp-pro-media-widgets' ) );
		foreach ( (array) wp_get_nav_menus() as $m ) {
			$out[ $m->term_id ] = $m->name;
		}
		return $out;
	}

	protected function register_controls() {

		/* ================= Content: Menu ================= */
		$this->start_controls_section( 'section_menu', array( 'label' => esc_html__( 'Menu', 'wp-pro-media-widgets' ) ) );

		$menus = $this->menu_options();
		$this->add_control(
			'menu',
			array(
				'label'       => esc_html__( 'Menu', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $menus,
				'default'     => '',
				'description' => count( $menus ) > 1
					? esc_html__( 'Edit the links in Appearance → Menus. With WPML, each language shows its own translated menu.', 'wp-pro-media-widgets' )
					: esc_html__( 'No menus yet: create one in Appearance → Menus.', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'submenus',
			array(
				'label'        => esc_html__( 'Show sub-menus', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Sub-menu items open under their parent (accordion).', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'close_on_click',
			array(
				'label'        => esc_html__( 'Close when a link is clicked', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Useful for links to sections on the same page (#about).', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'heading_extra',
			array(
				'label'     => esc_html__( 'Under the menu', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'extra_text',
			array(
				'label'       => esc_html__( 'Text', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'placeholder' => esc_html__( 'e.g. phone, email or address', 'wp-pro-media-widgets' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => esc_html__( 'Button', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Book now', 'wp-pro-media-widgets' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_link',
			array(
				'label'     => esc_html__( 'Button link', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'button_text!' => '' ),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Menu button ================= */
		$this->start_controls_section( 'section_toggle', array( 'label' => esc_html__( 'Menu button', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'morph',
			array(
				'label'   => esc_html__( 'When open, the lines turn into', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'x',
				'options' => array(
					'x'      => esc_html__( 'X', 'wp-pro-media-widgets' ),
					'spin'   => esc_html__( 'X with a spin', 'wp-pro-media-widgets' ),
					'arrow'  => esc_html__( 'Arrow', 'wp-pro-media-widgets' ),
					'minus'  => esc_html__( 'One line (minus)', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'lines',
			array(
				'label'   => esc_html__( 'Lines', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'3'     => esc_html__( '3 lines', 'wp-pro-media-widgets' ),
					'2'     => esc_html__( '2 lines', 'wp-pro-media-widgets' ),
					'3-short' => esc_html__( '3 lines, middle shorter', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'label',
			array(
				'label'       => esc_html__( 'Text', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Menu (optional)', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'label_open',
			array(
				'label'       => esc_html__( 'Text when open', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Close', 'wp-pro-media-widgets' ),
				'condition'   => array( 'label!' => '' ),
			)
		);

		$this->add_control(
			'label_position',
			array(
				'label'     => esc_html__( 'Text position', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'after',
				'toggle'    => false,
				'options'   => array(
					'before' => array( 'title' => esc_html__( 'Before the lines', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-left' ),
					'after'  => array( 'title' => esc_html__( 'After the lines', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-right' ),
				),
				'condition' => array( 'label!' => '' ),
			)
		);

		$this->add_responsive_control(
			'toggle_align',
			array(
				'label'                => esc_html__( 'Alignment', 'wp-pro-media-widgets' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .wppmw-am' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Animation ================= */
		$this->start_controls_section( 'section_anim', array( 'label' => esc_html__( 'Animation', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'style',
			array(
				'label'   => esc_html__( 'Menu opens as', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'overlay',
				'options' => array(
					'overlay'      => esc_html__( 'Fullscreen overlay (fade)', 'wp-pro-media-widgets' ),
					'circle'       => esc_html__( 'Circle expand (from the button)', 'wp-pro-media-widgets' ),
					'drawer-right' => esc_html__( 'Side drawer from the right', 'wp-pro-media-widgets' ),
					'drawer-left'  => esc_html__( 'Side drawer from the left', 'wp-pro-media-widgets' ),
					'sheet'        => esc_html__( 'Bottom sheet', 'wp-pro-media-widgets' ),
					'dropdown'     => esc_html__( 'Drop-down from the top', 'wp-pro-media-widgets' ),
					'curtain'      => esc_html__( 'Curtain (two halves meet)', 'wp-pro-media-widgets' ),
					'blur'         => esc_html__( 'Blur zoom (glass)', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'duration',
			array(
				'label'      => esc_html__( 'Speed (ms)', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 150, 'max' => 1500, 'step' => 50 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 550 ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-am, .wppmw-am-panel[data-for="{{ID}}"]' => '--am-dur: {{SIZE}}ms;' ),
			)
		);

		$this->add_control(
			'items_anim',
			array(
				'label'   => esc_html__( 'Menu items come in', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'up',
				'options' => array(
					'up'    => esc_html__( 'One by one, from below', 'wp-pro-media-widgets' ),
					'side'  => esc_html__( 'One by one, from the side', 'wp-pro-media-widgets' ),
					'fade'  => esc_html__( 'One by one, fade', 'wp-pro-media-widgets' ),
					'mask'  => esc_html__( 'One by one, text rises from a mask', 'wp-pro-media-widgets' ),
					'none'  => esc_html__( 'All at once', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'stagger',
			array(
				'label'      => esc_html__( 'Delay between items (ms)', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 250, 'step' => 10 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 60 ),
				'condition'  => array( 'items_anim!' => 'none' ),
			)
		);

		$this->add_control(
			'editor_open',
			array(
				'label'        => esc_html__( 'Keep open in the editor', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Shows the open menu while you style it. Visitors still start with it closed.', 'wp-pro-media-widgets' ),
				'separator'    => 'before',
			)
		);

		$this->end_controls_section();

		/* ================= Style: Menu button ================= */
		$this->start_controls_section(
			'section_style_toggle',
			array(
				'label' => esc_html__( 'Menu button', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$sel = '{{WRAPPER}} .wppmw-am, .wppmw-am-panel[data-for="{{ID}}"]';

		$this->add_responsive_control(
			'line_width',
			array(
				'label'      => esc_html__( 'Line width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 80 ) ),
				'selectors'  => array( $sel => '--am-lw: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'line_thick',
			array(
				'label'      => esc_html__( 'Line thickness', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 8, 'step' => 0.5 ) ),
				'selectors'  => array( $sel => '--am-lt: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'line_gap',
			array(
				'label'      => esc_html__( 'Space between lines', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 2, 'max' => 20 ) ),
				'selectors'  => array( $sel => '--am-lg: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'btn_size',
			array(
				'label'       => esc_html__( 'Button size', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 24, 'max' => 120 ) ),
				'description' => esc_html__( 'The clickable square around the lines.', 'wp-pro-media-widgets' ),
				'selectors'   => array( $sel => '--am-bs: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( $sel => '--am-br: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'label_typo',
				'label'     => esc_html__( 'Text typography', 'wp-pro-media-widgets' ),
				'selector'  => '{{WRAPPER}} .wppmw-am__label, .wppmw-am-panel[data-for="{{ID}}"] .wppmw-am__label',
				'condition' => array( 'label!' => '' ),
			)
		);

		$this->start_controls_tabs( 'tabs_toggle' );
		foreach ( array( 'closed' => esc_html__( 'Closed', 'wp-pro-media-widgets' ), 'open' => esc_html__( 'Open', 'wp-pro-media-widgets' ) ) as $st => $lab ) {
			$sfx = 'open' === $st ? '-o' : '';
			$this->start_controls_tab( 'tab_toggle_' . $st, array( 'label' => $lab ) );
			$this->add_control(
				'toggle_color_' . $st,
				array(
					'label'     => esc_html__( 'Lines & text colour', 'wp-pro-media-widgets' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => '--am-c' . $sfx . ': {{VALUE}};' ),
				)
			);
			$this->add_control(
				'toggle_bg_' . $st,
				array(
					'label'     => esc_html__( 'Background', 'wp-pro-media-widgets' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => '--am-bg' . $sfx . ': {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ================= Style: Panel ================= */
		$this->start_controls_section(
			'section_style_panel',
			array(
				'label' => esc_html__( 'Menu panel', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$psel = '.wppmw-am-panel[data-for="{{ID}}"]';

		$this->add_control(
			'panel_bg',
			array(
				'label'     => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $psel => '--am-pbg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'backdrop',
			array(
				'label'       => esc_html__( 'Page shade', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Covers the page behind a drawer, sheet or drop-down.', 'wp-pro-media-widgets' ),
				'selectors'   => array( $psel => '--am-shade: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => esc_html__( 'Drawer width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw', '%' ),
				'range'      => array( 'px' => array( 'min' => 220, 'max' => 900 ), 'vw' => array( 'min' => 20, 'max' => 100 ) ),
				'selectors'  => array( $psel => '--am-pw: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'style' => array( 'drawer-left', 'drawer-right' ) ),
			)
		);

		$this->add_responsive_control(
			'panel_max_height',
			array(
				'label'      => esc_html__( 'Max height', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh', 'px' ),
				'range'      => array( 'vh' => array( 'min' => 20, 'max' => 100 ) ),
				'selectors'  => array( $psel => '--am-ph: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'style' => array( 'sheet', 'dropdown' ) ),
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'selectors'  => array( $psel => '--am-pr: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'style' => array( 'drawer-left', 'drawer-right', 'sheet', 'dropdown' ) ),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => esc_html__( 'Padding', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'vw', '%' ),
				'selectors'  => array( $psel . ' .wppmw-am-panel__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'panel_align',
			array(
				'label'                => esc_html__( 'Items alignment', 'wp-pro-media-widgets' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'wp-pro-media-widgets' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'wp-pro-media-widgets' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'wp-pro-media-widgets' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => '--am-ta: left; --am-ai: flex-start;',
					'center' => '--am-ta: center; --am-ai: center;',
					'right'  => '--am-ta: right; --am-ai: flex-end;',
				),
				'selectors'            => array( $psel => '{{VALUE}}' ),
			)
		);

		$this->add_responsive_control(
			'panel_valign',
			array(
				'label'                => esc_html__( 'Vertical position', 'wp-pro-media-widgets' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'top'    => array( 'title' => esc_html__( 'Top', 'wp-pro-media-widgets' ), 'icon' => 'eicon-v-align-top' ),
					'middle' => array( 'title' => esc_html__( 'Middle', 'wp-pro-media-widgets' ), 'icon' => 'eicon-v-align-middle' ),
					'bottom' => array( 'title' => esc_html__( 'Bottom', 'wp-pro-media-widgets' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'selectors_dictionary' => array(
					'top'    => 'flex-start',
					'middle' => 'center',
					'bottom' => 'flex-end',
				),
				'selectors'            => array( $psel => '--am-jc: {{VALUE}};' ),
				'condition'            => array( 'style' => array( 'overlay', 'circle', 'curtain', 'blur', 'drawer-left', 'drawer-right' ) ),
			)
		);

		$this->end_controls_section();

		/* ================= Style: Menu items ================= */
		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => esc_html__( 'Menu items', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typo',
				'selector' => $psel . ' .wppmw-am-list > li > a',
			)
		);

		$this->add_responsive_control(
			'item_space',
			array(
				'label'      => esc_html__( 'Space between items', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( $psel => '--am-is: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'tabs_items' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'wp-pro-media-widgets' ), 'hover' => esc_html__( 'Hover', 'wp-pro-media-widgets' ), 'current' => esc_html__( 'Current page', 'wp-pro-media-widgets' ) ) as $st => $lab ) {
			$this->start_controls_tab( 'tab_items_' . $st, array( 'label' => $lab ) );
			$this->add_control(
				'item_color_' . $st,
				array(
					'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $psel => '--am-ic' . ( 'normal' === $st ? '' : ( 'hover' === $st ? '-h' : '-a' ) ) . ': {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_control(
			'item_hover_fx',
			array(
				'label'     => esc_html__( 'Hover effect', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'underline',
				'options'   => array(
					'none'      => esc_html__( 'Colour only', 'wp-pro-media-widgets' ),
					'underline' => esc_html__( 'Line grows under the text', 'wp-pro-media-widgets' ),
					'shift'     => esc_html__( 'Text moves a little', 'wp-pro-media-widgets' ),
					'dim'       => esc_html__( 'Other items fade', 'wp-pro-media-widgets' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'heading_sub',
			array(
				'label'     => esc_html__( 'Sub-menu items', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'submenus' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'sub_typo',
				'selector'  => $psel . ' .wppmw-am-list .sub-menu a',
				'condition' => array( 'submenus' => 'yes' ),
			)
		);

		$this->add_control(
			'sub_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $psel => '--am-sc: {{VALUE}};' ),
				'condition' => array( 'submenus' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ================= Style: Under the menu ================= */
		$this->start_controls_section(
			'section_style_extra',
			array(
				'label' => esc_html__( 'Under the menu', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'extra_typo',
				'label'    => esc_html__( 'Text typography', 'wp-pro-media-widgets' ),
				'selector' => $psel . ' .wppmw-am-extra__text',
			)
		);

		$this->add_control(
			'extra_color',
			array(
				'label'     => esc_html__( 'Text colour', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $psel => '--am-xc: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typo',
				'label'    => esc_html__( 'Button typography', 'wp-pro-media-widgets' ),
				'selector' => $psel . ' .wppmw-am-extra__btn',
			)
		);

		$this->add_control(
			'cta_color',
			array(
				'label'     => esc_html__( 'Button text', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $psel => '--am-btc: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cta_bg',
			array(
				'label'     => esc_html__( 'Button background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $psel => '--am-btb: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** The hamburger lines (also cloned into the panel as its close button by the script). */
	private function toggle_inner( $s ) {
		$lines = isset( $s['lines'] ) && '2' === $s['lines'] ? 2 : 3;
		$html  = '<span class="wppmw-am__lines" aria-hidden="true">';
		for ( $i = 0; $i < $lines; $i++ ) {
			$html .= '<span class="wppmw-am__line"></span>';
		}
		$html .= '</span>';
		$label = isset( $s['label'] ) ? trim( (string) $s['label'] ) : '';
		if ( '' !== $label ) {
			$open  = isset( $s['label_open'] ) && '' !== trim( (string) $s['label_open'] ) ? trim( (string) $s['label_open'] ) : $label;
			$lab   = sprintf(
				'<span class="wppmw-am__label"><span class="wppmw-am__label-closed">%s</span><span class="wppmw-am__label-open" aria-hidden="true">%s</span></span>',
				esc_html( $label ),
				esc_html( $open )
			);
			$html  = ( isset( $s['label_position'] ) && 'before' === $s['label_position'] ) ? $lab . $html : $html . $lab;
		}
		return $html;
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$id    = $this->get_id();
		$style = isset( $s['style'] ) ? (string) $s['style'] : 'overlay';
		$allow = array( 'overlay', 'circle', 'drawer-right', 'drawer-left', 'sheet', 'dropdown', 'curtain', 'blur' );
		if ( ! in_array( $style, $allow, true ) ) {
			$style = 'overlay';
		}
		$morph   = isset( $s['morph'] ) && in_array( $s['morph'], array( 'x', 'spin', 'arrow', 'minus' ), true ) ? $s['morph'] : 'x';
		$lines   = isset( $s['lines'] ) && in_array( $s['lines'], array( '2', '3', '3-short' ), true ) ? $s['lines'] : '3';
		$items   = isset( $s['items_anim'] ) && in_array( $s['items_anim'], array( 'up', 'side', 'fade', 'mask', 'none' ), true ) ? $s['items_anim'] : 'up';
		$stagger = isset( $s['stagger']['size'] ) && is_numeric( $s['stagger']['size'] ) ? (int) $s['stagger']['size'] : 60;
		$hover   = isset( $s['item_hover_fx'] ) && in_array( $s['item_hover_fx'], array( 'none', 'underline', 'shift', 'dim' ), true ) ? $s['item_hover_fx'] : 'underline';
		$panel_id = 'wppmw-am-panel-' . $id;
		$editor   = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		$menu = '';
		if ( ! empty( $s['menu'] ) ) {
			$menu = wp_nav_menu(
				array(
					'menu'        => (int) $s['menu'],
					'container'   => false,
					'menu_class'  => 'wppmw-am-list',
					'menu_id'     => 'wppmw-am-list-' . $id,
					'depth'       => isset( $s['submenus'] ) && 'yes' === $s['submenus'] ? 0 : 1,
					'echo'        => false,
					'fallback_cb' => '__return_empty_string',
				)
			);
		}
		if ( ! $menu ) {
			if ( ! $editor ) {
				return;
			}
			$menu = '<ul class="wppmw-am-list"><li class="menu-item current-menu-item"><a href="#">' . esc_html__( 'Home', 'wp-pro-media-widgets' ) . '</a></li><li class="menu-item"><a href="#">' . esc_html__( 'Rooms', 'wp-pro-media-widgets' ) . '</a></li><li class="menu-item"><a href="#">' . esc_html__( 'Dining', 'wp-pro-media-widgets' ) . '</a></li><li class="menu-item"><a href="#">' . esc_html__( 'Contact', 'wp-pro-media-widgets' ) . '</a></li></ul><p class="wppmw-am-note">' . esc_html__( 'Pick a menu in Content › Menu.', 'wp-pro-media-widgets' ) . '</p>';
		}

		$toggle = $this->toggle_inner( $s );

		printf(
			'<div class="wppmw-am" data-wppmw="animated-menu" data-panel="%1$s" data-lines="%2$s" data-morph="%3$s">',
			esc_attr( $panel_id ),
			esc_attr( $lines ),
			esc_attr( $morph )
		);
		printf(
			'<button type="button" class="wppmw-am__toggle" aria-expanded="false" aria-controls="%1$s" aria-label="%2$s">%3$s</button>',
			esc_attr( $panel_id ),
			esc_attr__( 'Open menu', 'wp-pro-media-widgets' ),
			$toggle // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in toggle_inner().
		);

		// The panel is moved to the end of <body> by the script, so fixed positioning and stacking work
		// inside any header, sticky container or transformed parent.
		printf(
			'<div id="%1$s" class="wppmw-am-panel" data-for="%2$s" data-style="%3$s" data-items="%4$s" data-hover="%5$s" data-close-on-click="%6$s" data-editor-open="%7$s" data-lines="%8$s" data-morph="%9$s" style="--am-stagger:%10$dms" role="dialog" aria-modal="true" aria-label="%11$s" hidden>',
			esc_attr( $panel_id ),
			esc_attr( $id ),
			esc_attr( $style ),
			esc_attr( $items ),
			esc_attr( $hover ),
			isset( $s['close_on_click'] ) && 'yes' !== $s['close_on_click'] ? 'no' : 'yes',
			$editor && ! empty( $s['editor_open'] ) && 'yes' === $s['editor_open'] ? 'yes' : 'no',
			esc_attr( $lines ),
			esc_attr( $morph ),
			max( 0, min( 400, $stagger ) ),
			esc_attr__( 'Menu', 'wp-pro-media-widgets' )
		);
		echo '<div class="wppmw-am-panel__shade" aria-hidden="true"></div>';
		if ( 'curtain' === $style ) {
			echo '<div class="wppmw-am-panel__half wppmw-am-panel__half--a" aria-hidden="true"></div><div class="wppmw-am-panel__half wppmw-am-panel__half--b" aria-hidden="true"></div>';
		}
		printf(
			'<button type="button" class="wppmw-am__toggle wppmw-am__close" aria-label="%1$s">%2$s</button>',
			esc_attr__( 'Close menu', 'wp-pro-media-widgets' ),
			$toggle // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in toggle_inner().
		);
		echo '<div class="wppmw-am-panel__box">';
		if ( 'sheet' === $style ) {
			echo '<span class="wppmw-am-panel__grip" aria-hidden="true"></span>';
		}
		echo '<nav class="wppmw-am-panel__inner" aria-label="' . esc_attr__( 'Menu', 'wp-pro-media-widgets' ) . '">';
		echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_nav_menu output.

		$text = isset( $s['extra_text'] ) ? trim( (string) $s['extra_text'] ) : '';
		$btn  = isset( $s['button_text'] ) ? trim( (string) $s['button_text'] ) : '';
		if ( '' !== $text || '' !== $btn ) {
			echo '<div class="wppmw-am-extra">';
			if ( '' !== $text ) {
				echo '<div class="wppmw-am-extra__text">' . nl2br( esc_html( $text ) ) . '</div>';
			}
			if ( '' !== $btn ) {
				$link = isset( $s['button_link'] ) && is_array( $s['button_link'] ) ? $s['button_link'] : array();
				if ( ! empty( $link['url'] ) ) {
					$this->add_link_attributes( 'am_btn', $link );
				}
				$this->add_render_attribute( 'am_btn', 'class', 'wppmw-am-extra__btn' );
				printf( '<a %1$s>%2$s</a>', $this->get_render_attribute_string( 'am_btn' ), esc_html( $btn ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}
		echo '</nav></div></div></div>';
	}
}
