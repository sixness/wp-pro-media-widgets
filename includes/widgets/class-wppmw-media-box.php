<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;

/**
 * Media Box: one image or video in a box you size freely (width, height, aspect ratio, per breakpoint).
 * Videos autoplay, play on hover or play on click; the box can link somewhere or open a lightbox.
 * Media and links can come from custom fields.
 */
class WPPMW_Media_Box extends Widget_Base {

	const TD = 'wp-pro-media-widgets';

	public function get_name() {
		return 'wppmw-media-box';
	}

	public function get_title() {
		return esc_html__( 'Media Box', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'media-box' );
	}

	public function get_icon() {
		return 'eicon-youtube';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'image', 'video', 'media', 'box', 'ratio', 'lightbox', 'youtube', 'vimeo', 'mp4', 'acf', 'custom field', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-lightbox', 'wppmw-media-box' );
	}

	public function get_script_depends() {
		return array( 'wppmw-lightbox', 'wppmw-media-box' );
	}

	/** "Media library" / "Custom field" switch for a source control. */
	private function source_control( $key, $label, $extra_options, $condition ) {
		$this->add_control(
			$key,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::SELECT,
				'default'   => 'library',
				'options'   => array_merge(
					array( 'library' => esc_html__( 'Media Library', 'wp-pro-media-widgets' ) ),
					$extra_options,
					array( 'field' => esc_html__( 'Custom field', 'wp-pro-media-widgets' ) )
				),
				'condition' => $condition,
			)
		);
	}

	private function field_key_control( $key, $condition, $help ) {
		$this->add_control(
			$key,
			array(
				'label'       => esc_html__( 'Field name', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'e.g. hero_image',
				'description' => $help,
				'ai'          => array( 'active' => false ),
				'condition'   => $condition,
			)
		);
	}

	protected function register_controls() {
		$field_help_media = esc_html__( 'Meta key / ACF field name. The field can hold an image or file (ID, array or URL).', 'wp-pro-media-widgets' );

		/* ================= Content: Media ================= */
		$this->start_controls_section( 'section_media', array( 'label' => esc_html__( 'Media', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'media_type',
			array(
				'label'   => esc_html__( 'Type', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'image',
				'toggle'  => false,
				'options' => array(
					'image' => array( 'title' => esc_html__( 'Image', 'wp-pro-media-widgets' ), 'icon' => 'eicon-image' ),
					'video' => array( 'title' => esc_html__( 'Video', 'wp-pro-media-widgets' ), 'icon' => 'eicon-video-camera' ),
				),
			)
		);

		/* Image */
		$this->source_control( 'image_source', esc_html__( 'Image from', 'wp-pro-media-widgets' ), array(), array( 'media_type' => 'image' ) );
		$this->field_key_control( 'image_field', array( 'media_type' => 'image', 'image_source' => 'field' ), $field_help_media );
		$this->add_control(
			'image',
			array(
				'label'       => esc_html__( 'Image', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'With "Custom field": shown when the field is empty.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'media_type' => 'image' ),
			)
		);

		/* Video */
		$this->source_control(
			'video_source',
			esc_html__( 'Video from', 'wp-pro-media-widgets' ),
			array( 'url' => esc_html__( 'URL (YouTube, Vimeo, MP4)', 'wp-pro-media-widgets' ) ),
			array( 'media_type' => 'video' )
		);
		$this->add_control(
			'video_file',
			array(
				'label'       => esc_html__( 'Video file', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'media_type' => 'video', 'video_source' => 'library' ),
			)
		);
		$this->add_control(
			'video_url',
			array(
				'label'       => esc_html__( 'Video URL', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://www.youtube.com/watch?v=… / https://vimeo.com/… / …/clip.mp4',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'media_type' => 'video', 'video_source' => 'url' ),
			)
		);
		$this->field_key_control(
			'video_field',
			array( 'media_type' => 'video', 'video_source' => 'field' ),
			esc_html__( 'Meta key / ACF field name. The field can hold a YouTube / Vimeo / MP4 URL (URL or oEmbed field) or a video file.', 'wp-pro-media-widgets' )
		);

		$this->source_control( 'poster_source', esc_html__( 'Cover image from', 'wp-pro-media-widgets' ), array(), array( 'media_type' => 'video' ) );
		$this->field_key_control( 'poster_field', array( 'media_type' => 'video', 'poster_source' => 'field' ), $field_help_media );
		$this->add_control(
			'poster',
			array(
				'label'       => esc_html__( 'Cover image', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'Shown before the video plays. Optional for YouTube / Vimeo (their thumbnail is used).', 'wp-pro-media-widgets' ),
				'condition'   => array( 'media_type' => 'video' ),
			)
		);

		$this->add_control(
			'no_video',
			array(
				'label'       => esc_html__( 'When there\'s no video', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'hide',
				'options'     => array(
					'hide'   => esc_html__( 'Show nothing', 'wp-pro-media-widgets' ),
					'poster' => esc_html__( 'Show the cover image', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'E.g. a custom field that is empty on some posts: those posts show the cover image (from the Media Library or its custom field) in the same box instead.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'media_type' => 'video' ),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => esc_html__( 'Image size', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'large',
				'options'   => $this->image_size_options(),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'alt',
			array(
				'label'       => esc_html__( 'Alt text', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'Empty = the alt text from the Media Library.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'media_type' => 'image' ),
			)
		);

		/* Where custom fields are read from */
		$any_field = array(
			'relation' => 'or',
			'terms'    => array(
				array(
					'terms' => array(
						array( 'name' => 'media_type', 'value' => 'image' ),
						array( 'name' => 'image_source', 'value' => 'field' ),
					),
				),
				array(
					'terms' => array(
						array( 'name' => 'media_type', 'value' => 'video' ),
						array( 'name' => 'video_source', 'value' => 'field' ),
					),
				),
				array(
					'terms' => array(
						array( 'name' => 'media_type', 'value' => 'video' ),
						array( 'name' => 'poster_source', 'value' => 'field' ),
					),
				),
				array( 'name' => 'link_source', 'value' => 'field' ),
			),
		);
		$this->add_control(
			'field_from',
			array(
				'label'       => esc_html__( 'Read custom fields from', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'current',
				'options'     => array(
					'current' => esc_html__( 'Current post (page, single template or loop item)', 'wp-pro-media-widgets' ),
					'post'    => esc_html__( 'A specific post ID', 'wp-pro-media-widgets' ),
					'option'  => esc_html__( 'Options page (ACF) / site option', 'wp-pro-media-widgets' ),
				),
				'separator'   => 'before',
				'conditions'  => $any_field,
			)
		);
		$this->add_control(
			'field_post_id',
			array(
				'label'      => esc_html__( 'Post ID', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::NUMBER,
				'min'        => 1,
				'conditions' => array(
					'relation' => 'and',
					'terms'    => array(
						$any_field,
						array( 'name' => 'field_from', 'value' => 'post' ),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Size ================= */
		$this->start_controls_section( 'section_size', array( 'label' => esc_html__( 'Size', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'size_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Every setting here can differ per device: click the screen icon next to it. Width + ratio gives the height; set Height to ignore the ratio.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_responsive_control(
			'width',
			array(
				'label'      => esc_html__( 'Width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 2000 ),
					'%'  => array( 'min' => 1, 'max' => 100 ),
					'vw' => array( 'min' => 1, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-box-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => esc_html__( 'Max width', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw', 'custom' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 2000 ),
					'%'  => array( 'min' => 1, 'max' => 100 ),
					'vw' => array( 'min' => 1, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .wppmw-box' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$ratios = array(
			'auto'   => esc_html__( 'Media\'s own ratio', 'wp-pro-media-widgets' ),
			'1-1'    => '1:1',
			'4-3'    => '4:3',
			'3-4'    => '3:4',
			'3-2'    => '3:2',
			'2-3'    => '2:3',
			'4-5'    => '4:5',
			'5-4'    => '5:4',
			'16-9'   => '16:9',
			'9-16'   => '9:16',
			'21-9'   => '21:9',
			'custom' => esc_html__( 'Custom', 'wp-pro-media-widgets' ),
		);
		$dict   = array( 'auto' => 'var(--wppmw-box-own, auto)', 'custom' => 'var(--wppmw-box-rc, auto)' );
		foreach ( array_keys( $ratios ) as $k ) {
			if ( ! isset( $dict[ $k ] ) ) {
				$dict[ $k ] = str_replace( '-', ' / ', $k );
			}
		}
		$this->add_responsive_control(
			'ratio',
			array(
				'label'                => esc_html__( 'Aspect ratio', 'wp-pro-media-widgets' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'auto',
				'options'              => $ratios,
				'selectors_dictionary' => $dict,
				'selectors'            => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-box-r: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'ratio_custom',
			array(
				'label'       => esc_html__( 'Custom ratio', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '5/2',
				'description' => esc_html__( 'Used when Aspect ratio is "Custom" — width / height, e.g. 5/2 or 1.85.', 'wp-pro-media-widgets' ),
				'ai'          => array( 'active' => false ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-box-rc: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'height',
			array(
				'label'       => esc_html__( 'Height', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh', 'vw', '%', 'em', 'rem', 'custom' ),
				'range'       => array(
					'px' => array( 'min' => 20, 'max' => 1600 ),
					'vh' => array( 'min' => 1, 'max' => 100 ),
					'vw' => array( 'min' => 1, 'max' => 100 ),
					'%'  => array( 'min' => 1, 'max' => 100 ),
				),
				'description' => esc_html__( 'Empty = from the width and ratio. % needs a parent with a set height.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-box-h: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => esc_html__( 'Alignment', 'wp-pro-media-widgets' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'wp-pro-media-widgets' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array( '{{WRAPPER}} .wppmw-box' => '{{VALUE}}' ),
			)
		);

		$this->add_responsive_control(
			'fit',
			array(
				'label'     => esc_html__( 'Fill the box', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => esc_html__( 'Cover (crop to fill)', 'wp-pro-media-widgets' ),
					'contain' => esc_html__( 'Contain (show whole)', 'wp-pro-media-widgets' ),
					'fill'    => esc_html__( 'Stretch', 'wp-pro-media-widgets' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-box-fit: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'position',
			array(
				'label'     => esc_html__( 'Focus point', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => array(
					'center center' => esc_html__( 'Center', 'wp-pro-media-widgets' ),
					'center top'    => esc_html__( 'Top', 'wp-pro-media-widgets' ),
					'center bottom' => esc_html__( 'Bottom', 'wp-pro-media-widgets' ),
					'left center'   => esc_html__( 'Left', 'wp-pro-media-widgets' ),
					'right center'  => esc_html__( 'Right', 'wp-pro-media-widgets' ),
					'left top'      => esc_html__( 'Top left', 'wp-pro-media-widgets' ),
					'right top'     => esc_html__( 'Top right', 'wp-pro-media-widgets' ),
					'left bottom'   => esc_html__( 'Bottom left', 'wp-pro-media-widgets' ),
					'right bottom'  => esc_html__( 'Bottom right', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'Which part stays in view when the image is cropped. YouTube / Vimeo always stay centred.', 'wp-pro-media-widgets' ),
				'selectors' => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-box-pos: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Video playback ================= */
		$this->start_controls_section(
			'section_playback',
			array(
				'label'     => esc_html__( 'Video playback', 'wp-pro-media-widgets' ),
				'condition' => array( 'media_type' => 'video' ),
			)
		);

		$this->add_control(
			'play_mode',
			array(
				'label'   => esc_html__( 'Play', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'  => esc_html__( 'Autoplay (muted, loop)', 'wp-pro-media-widgets' ),
					'hover' => esc_html__( 'On mouse over (muted)', 'wp-pro-media-widgets' ),
					'click' => esc_html__( 'On click', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'On touch screens "On mouse over" plays on tap.', 'wp-pro-media-widgets' ),
			)
		);

		$this->add_control(
			'click_target',
			array(
				'label'     => esc_html__( 'Click plays the video', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'options'   => array(
					'inline'   => esc_html__( 'In the box', 'wp-pro-media-widgets' ),
					'lightbox' => esc_html__( 'In a lightbox', 'wp-pro-media-widgets' ),
				),
				'condition' => array( 'play_mode' => 'click' ),
			)
		);

		$this->add_control(
			'click_again',
			array(
				'label'       => esc_html__( 'Clicking again', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'reset',
				'options'     => array(
					'reset'  => esc_html__( 'Stops and goes back to the cover', 'wp-pro-media-widgets' ),
					'pause'  => esc_html__( 'Pauses / resumes', 'wp-pro-media-widgets' ),
					'player' => esc_html__( 'Uses the player\'s own controls', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'What a click does while the video plays in the box. "Stops" and "Pauses" hide the player\'s controls so the whole box stays clickable.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'play_mode' => 'click', 'click_target' => 'inline' ),
			)
		);

		$this->add_control(
			'click_muted',
			array(
				'label'        => esc_html__( 'Start muted', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'play_mode' => 'click' ),
			)
		);

		$this->add_control(
			'click_controls',
			array(
				'label'        => esc_html__( 'Player controls', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'conditions'   => array(
					'relation' => 'and',
					'terms'    => array(
						array( 'name' => 'play_mode', 'value' => 'click' ),
						array(
							'relation' => 'or',
							'terms'    => array(
								array( 'name' => 'click_target', 'value' => 'lightbox' ),
								array( 'name' => 'click_again', 'value' => 'player' ),
							),
						),
					),
				),
			)
		);

		$this->add_control(
			'click_loop',
			array(
				'label'        => esc_html__( 'Loop', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'play_mode' => 'click' ),
			)
		);

		$this->add_control(
			'hover_reset',
			array(
				'label'        => esc_html__( 'Back to start when the mouse leaves', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'MP4 files only.', 'wp-pro-media-widgets' ),
				'condition'    => array( 'play_mode' => 'hover' ),
			)
		);

		$this->add_control(
			'show_icon',
			array(
				'label'        => esc_html__( 'Play icon', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
				'condition'    => array( 'play_mode!' => 'auto' ),
			)
		);

		$this->add_control(
			'play_icon',
			array(
				'label'       => esc_html__( 'Icon', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'default'     => array( 'value' => 'fas fa-play', 'library' => 'fa-solid' ),
				'description' => esc_html__( 'Pick from the icon library or Upload SVG (needs Elementor → Settings → Advanced → Enable Unfiltered File Uploads).', 'wp-pro-media-widgets' ),
				'condition'   => array( 'play_mode!' => 'auto', 'show_icon' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ================= Content: Link ================= */
		$this->start_controls_section( 'section_link', array( 'label' => esc_html__( 'Link / lightbox', 'wp-pro-media-widgets' ) ) );

		$this->add_control(
			'link_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'A video set to "On click" uses the click to play, so it has no link.', 'wp-pro-media-widgets' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'media_type' => 'video', 'play_mode' => 'click' ),
			)
		);

		$this->add_control(
			'on_click',
			array(
				'label'   => esc_html__( 'On click', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'     => esc_html__( 'Nothing', 'wp-pro-media-widgets' ),
					'link'     => esc_html__( 'Open a link', 'wp-pro-media-widgets' ),
					'lightbox' => esc_html__( 'Open in a lightbox', 'wp-pro-media-widgets' ),
				),
			)
		);

		$this->add_control(
			'link_source',
			array(
				'label'     => esc_html__( 'Link from', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'static',
				'options'   => array(
					'static' => esc_html__( 'URL below', 'wp-pro-media-widgets' ),
					'field'  => esc_html__( 'Custom field', 'wp-pro-media-widgets' ),
					'post'   => esc_html__( 'Current post\'s page', 'wp-pro-media-widgets' ),
				),
				'condition' => array( 'on_click' => 'link' ),
			)
		);

		$this->add_control(
			'link',
			array(
				'label'       => esc_html__( 'Link', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'With "Custom field": used when the field is empty. Its new-tab / nofollow options always apply.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'on_click' => 'link', 'link_source!' => 'post' ),
			)
		);

		$this->field_key_control(
			'link_field',
			array( 'on_click' => 'link', 'link_source' => 'field' ),
			esc_html__( 'Meta key / ACF field name holding a URL (URL, page link or link field).', 'wp-pro-media-widgets' )
		);

		$this->add_control(
			'lightbox_media',
			array(
				'label'       => esc_html__( 'Lightbox shows', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'same',
				'options'     => array(
					'same'  => esc_html__( 'This media, full size', 'wp-pro-media-widgets' ),
					'video' => esc_html__( 'Another video (URL)', 'wp-pro-media-widgets' ),
				),
				'description' => esc_html__( 'A video in the lightbox plays with sound and controls.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'on_click' => 'lightbox' ),
			)
		);

		$this->add_control(
			'lightbox_video',
			array(
				'label'       => esc_html__( 'Lightbox video URL', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'YouTube / Vimeo / MP4',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'on_click' => 'lightbox', 'lightbox_media' => 'video' ),
			)
		);

		$this->add_control(
			'lightbox_bg',
			array(
				'label'     => esc_html__( 'Lightbox background', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.9)',
				'alpha'     => true,
				'separator' => 'before',
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array( 'name' => 'on_click', 'value' => 'lightbox' ),
						array(
							'terms' => array(
								array( 'name' => 'media_type', 'value' => 'video' ),
								array( 'name' => 'play_mode', 'value' => 'click' ),
								array( 'name' => 'click_target', 'value' => 'lightbox' ),
							),
						),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ================= Style: Box ================= */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => esc_html__( 'Box', 'wp-pro-media-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => esc_html__( 'Border radius', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => 'border', 'selector' => '{{WRAPPER}} .wppmw-box' ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'shadow', 'selector' => '{{WRAPPER}} .wppmw-box' ) );

		$this->add_control(
			'box_bg',
			array(
				'label'       => esc_html__( 'Background', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Seen around the media with "Contain".', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-box' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'hover_zoom',
			array(
				'label'        => esc_html__( 'Zoom on hover', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		/* ================= Style: Play icon ================= */
		$this->start_controls_section(
			'section_style_icon',
			array(
				'label'     => esc_html__( 'Play icon', 'wp-pro-media-widgets' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'media_type' => 'video', 'play_mode!' => 'auto', 'show_icon' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-icon-s: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_bg_size',
			array(
				'label'       => esc_html__( 'Background size', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
				'description' => esc_html__( '0 = no background shape.', 'wp-pro-media-widgets' ),
				'selectors'   => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-icon-bs: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_radius',
			array(
				'label'      => esc_html__( 'Background roundness', 'wp-pro-media-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-icon-r: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'tabs_icon' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'wp-pro-media-widgets' ), 'hover' => esc_html__( 'Hover', 'wp-pro-media-widgets' ) ) as $state => $label ) {
			$sfx = 'hover' === $state ? '-h' : '';
			$this->start_controls_tab( 'tab_icon_' . $state, array( 'label' => $label ) );
			$this->add_control(
				'icon_color' . ( $sfx ? '_hover' : '' ),
				array(
					'label'     => esc_html__( 'Icon colour', 'wp-pro-media-widgets' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-icon-c' . $sfx . ': {{VALUE}};' ),
				)
			);
			$this->add_control(
				'icon_bg' . ( $sfx ? '_hover' : '' ),
				array(
					'label'     => esc_html__( 'Background colour', 'wp-pro-media-widgets' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .wppmw-box' => '--wppmw-icon-bg' . $sfx . ': {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function image_size_options() {
		$out = array();
		if ( function_exists( 'wp_get_registered_image_subsizes' ) ) {
			foreach ( wp_get_registered_image_subsizes() as $name => $d ) {
				$out[ $name ] = ucwords( str_replace( array( '_', '-' ), ' ', $name ) ) . ( ! empty( $d['width'] ) ? ' (' . (int) $d['width'] . ( ! empty( $d['height'] ) ? '×' . (int) $d['height'] : '' ) . ')' : '' );
			}
		}
		$out['full'] = esc_html__( 'Full', 'wp-pro-media-widgets' );
		return $out;
	}

	/* ---------------------------------------------------------------- render */

	private function field( $s, $key ) {
		$from = isset( $s['field_from'] ) ? $s['field_from'] : 'current';
		$pid  = isset( $s['field_post_id'] ) ? (int) $s['field_post_id'] : 0;
		return wppmw_field_raw( isset( $s[ $key ] ) ? $s[ $key ] : '', $from, $pid );
	}

	/** Attachment ID + URL from a MEDIA control or its custom field (falling back to the MEDIA control). */
	private function pick_media( $s, $source_key, $field_key, $media_key ) {
		if ( isset( $s[ $source_key ] ) && 'field' === $s[ $source_key ] ) {
			$m = wppmw_field_media( $this->field( $s, $field_key ) );
			if ( $m['id'] || $m['url'] ) {
				return $m;
			}
		}
		$c = isset( $s[ $media_key ] ) && is_array( $s[ $media_key ] ) ? $s[ $media_key ] : array();
		return array(
			'id'  => ! empty( $c['id'] ) ? (int) $c['id'] : 0,
			'url' => ! empty( $c['url'] ) ? (string) $c['url'] : '',
		);
	}

	private static function attachment_ratio( $id ) {
		if ( ! $id ) {
			return 0;
		}
		$m = wp_get_attachment_metadata( $id );
		return ! empty( $m['width'] ) && ! empty( $m['height'] ) ? (float) $m['width'] / (float) $m['height'] : 0;
	}

	private static function is_editor() {
		return class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
	}

	/** The video to show: info array (type, id, url …) + attachment ID for files. */
	private function pick_video( $s ) {
		$src = isset( $s['video_source'] ) ? $s['video_source'] : 'library';
		$id  = 0;
		$url = '';
		if ( 'url' === $src ) {
			$url = isset( $s['video_url'] ) ? (string) $s['video_url'] : '';
		} elseif ( 'field' === $src ) {
			$raw = $this->field( $s, 'video_field' );
			if ( is_string( $raw ) && wppmw_video_info( $raw ) && ! is_numeric( $raw ) ) {
				$url = $raw;
			} else {
				$m   = wppmw_field_media( $raw );
				$id  = $m['id'];
				$url = $m['url'];
			}
		} else {
			$id  = ! empty( $s['video_file']['id'] ) ? (int) $s['video_file']['id'] : 0;
			$url = ! empty( $s['video_file']['url'] ) ? (string) $s['video_file']['url'] : '';
		}
		$info = wppmw_video_info( $url );
		if ( $info ) {
			$info['att'] = $id;
		}
		return $info;
	}

	private function link_url( $s ) {
		$src = isset( $s['link_source'] ) ? $s['link_source'] : 'static';
		if ( 'post' === $src ) {
			$p = get_permalink();
			return $p ? $p : '';
		}
		if ( 'field' === $src ) {
			$raw = $this->field( $s, 'link_field' );
			if ( is_array( $raw ) && ! empty( $raw['url'] ) ) {
				return (string) $raw['url'];
			}
			if ( is_numeric( $raw ) && (int) $raw > 0 ) {
				$p = get_permalink( (int) $raw ); // ACF post object / page link stored as an ID
				if ( $p ) {
					return $p;
				}
			}
			if ( is_string( $raw ) && '' !== trim( $raw ) ) {
				return trim( $raw );
			}
		}
		return ! empty( $s['link']['url'] ) ? (string) $s['link']['url'] : '';
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$type  = isset( $s['media_type'] ) && 'video' === $s['media_type'] ? 'video' : 'image';
		$size  = ! empty( $s['image_size'] ) ? $s['image_size'] : 'large';
		$own   = 0;
		$inner = '';
		$attrs = array(
			'class'      => array( 'wppmw-box', 'wppmw-box--' . $type ),
			'data-wppmw' => 'media-box',
		);
		if ( ! empty( $s['hover_zoom'] ) && 'yes' === $s['hover_zoom'] ) {
			$attrs['class'][] = 'wppmw-box--zoom';
		}
		$lightbox = null; // array( type, src, ratio )
		$play     = 'auto';
		$video    = null;
		$fallback = null; // cover image shown instead of a missing video

		if ( 'video' === $type ) {
			$video = $this->pick_video( $s );
			if ( ! $video && isset( $s['no_video'] ) && 'poster' === $s['no_video'] ) {
				$cover = $this->pick_media( $s, 'poster_source', 'poster_field', 'poster' );
				if ( $cover['id'] || $cover['url'] ) {
					$fallback         = $cover;
					$type             = 'image';
					$attrs['class'][1] = 'wppmw-box--image';
					$attrs['class'][]  = 'wppmw-box--fallback';
				}
			}
		}

		if ( 'image' === $type ) {
			$img = $fallback ? $fallback : $this->pick_media( $s, 'image_source', 'image_field', 'image' );
			if ( ! $img['id'] && ! $img['url'] ) {
				if ( ! self::is_editor() ) {
					return;
				}
				$img['url'] = \Elementor\Utils::get_placeholder_image_src();
			}
			$own = self::attachment_ratio( $img['id'] );
			$alt = ! $fallback && isset( $s['alt'] ) && '' !== trim( (string) $s['alt'] ) ? trim( (string) $s['alt'] ) : null;
			if ( $img['id'] ) {
				$a = array( 'class' => 'wppmw-box__media', 'decoding' => 'async' );
				if ( null !== $alt ) {
					$a['alt'] = $alt;
				}
				$inner = wp_get_attachment_image( $img['id'], $size, false, $a );
			}
			if ( '' === $inner ) {
				$inner = sprintf( '<img class="wppmw-box__media" src="%s" alt="%s" loading="lazy" decoding="async">', esc_url( $img['url'] ), esc_attr( (string) $alt ) );
			}
			$full     = $img['id'] ? wp_get_attachment_image_url( $img['id'], 'full' ) : $img['url'];
			$lightbox = array( 'image', $full ? $full : $img['url'], $own );

		} else {
			$play  = isset( $s['play_mode'] ) && in_array( $s['play_mode'], array( 'hover', 'click' ), true ) ? $s['play_mode'] : 'auto';
			if ( ! $video ) {
				if ( self::is_editor() ) {
					$msg = isset( $s['no_video'] ) && 'poster' === $s['no_video']
						? esc_html__( 'Media Box: no video and no cover image here (check the custom field names).', 'wp-pro-media-widgets' )
						: esc_html__( 'Media Box: add a video (or check the custom field name).', 'wp-pro-media-widgets' );
					echo '<div class="wppmw-box wppmw-box--empty">' . $msg . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
				}
				return;
			}
			$poster = $this->pick_media( $s, 'poster_source', 'poster_field', 'poster' );
			$p_url  = $poster['id'] ? wp_get_attachment_image_url( $poster['id'], $size ) : $poster['url'];
			$own    = 'file' === $video['type'] ? self::attachment_ratio( $video['att'] ) : wppmw_video_ratio( $video );
			if ( ! $own ) {
				$own = self::attachment_ratio( $poster['id'] );
			}
			if ( ! $own ) {
				$own = 16 / 9;
			}
			if ( ! $p_url && 'youtube' === $video['type'] ) {
				$p_url = 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg';
			}
			if ( ! $p_url && 'vimeo' === $video['type'] ) {
				$vm    = wppmw_vimeo_meta( $video['id'], $video['hash'] );
				$p_url = $vm && $vm['thumb'] ? $vm['thumb'] : '';
			}
			$opts = array(
				'loop'     => ! empty( $s['click_loop'] ) && 'yes' === $s['click_loop'],
				'controls' => ! isset( $s['click_controls'] ) || 'yes' === $s['click_controls'],
				'muted'    => ! empty( $s['click_muted'] ) && 'yes' === $s['click_muted'],
			);
			// In the box, "stop" / "pause" on the next click need the whole box clickable: no player controls.
			$again = 'player';
			if ( 'click' === $play && ( ! isset( $s['click_target'] ) || 'lightbox' !== $s['click_target'] ) ) {
				$again = isset( $s['click_again'] ) && in_array( $s['click_again'], array( 'pause', 'player' ), true ) ? $s['click_again'] : 'reset';
			}
			$box_opts = 'player' === $again ? $opts : array_merge( $opts, array( 'controls' => false ) );

			$attrs['data-play']  = $play;
			$attrs['data-video'] = $video['type'];
			if ( 'hover' === $play && ! empty( $s['hover_reset'] ) && 'yes' === $s['hover_reset'] ) {
				$attrs['data-reset'] = 'yes';
			}
			if ( 'click' === $play ) {
				$attrs['data-click'] = isset( $s['click_target'] ) && 'lightbox' === $s['click_target'] ? 'lightbox' : 'inline';
				if ( 'inline' === $attrs['data-click'] ) {
					$attrs['data-again'] = $again;
					$attrs['data-loop']  = $opts['loop'] ? 'yes' : 'no';
				}
			}

			$poster_html = $p_url ? sprintf( '<img class="wppmw-box__poster" src="%s" alt="" loading="lazy" decoding="async">', esc_url( $p_url ) ) : '';

			if ( 'file' === $video['type'] ) {
				$click = 'click' === $play;
				$inner = sprintf(
					'<video class="wppmw-box__media" src="%1$s"%2$s %3$s playsinline preload="%4$s" disablepictureinpicture></video>',
					esc_url( $video['url'] ),
					$p_url ? ' poster="' . esc_url( $p_url ) . '"' : '',
					'auto' === $play ? 'autoplay muted loop' : ( $click ? ( $opts['loop'] ? 'loop' : '' ) . ( $opts['muted'] ? ' muted' : '' ) : 'muted loop' ),
					'auto' === $play ? 'metadata' : ( $click ? 'none' : 'metadata' )
				);
				if ( $click ) {
					$attrs['data-controls'] = $box_opts['controls'] ? 'yes' : 'no';
				}
			} else {
				$bg    = wppmw_embed_url( $video, 'background' );
				$on    = wppmw_embed_url( $video, 'play', $box_opts );
				$inner = sprintf(
					'<div class="wppmw-box__embed" data-src="%s" data-ratio="%s" data-title="%s"></div>%s',
					esc_url( 'click' === $play ? $on : $bg ),
					esc_attr( round( $own, 5 ) ),
					esc_attr__( 'Video', 'wp-pro-media-widgets' ),
					$poster_html
				);
			}
			$lb_src = 'file' === $video['type'] ? $video['url'] : wppmw_embed_url( $video, 'play', array_merge( $opts, array( 'muted' => false, 'controls' => true ) ) );
			$lightbox = array( 'file' === $video['type'] ? 'video' : 'iframe', $lb_src, $own );

			if ( 'auto' !== $play && ( ! isset( $s['show_icon'] ) || 'yes' === $s['show_icon'] ) ) {
				$icon = '';
				if ( ! empty( $s['play_icon']['value'] ) ) {
					ob_start();
					Icons_Manager::render_icon( $s['play_icon'], array( 'aria-hidden' => 'true' ) );
					$icon = trim( (string) ob_get_clean() );
				}
				if ( '' === $icon ) {
					$icon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>';
				}
				$inner .= '<span class="wppmw-box__icon" aria-hidden="true"><span class="wppmw-box__icon-in">' . $icon . '</span></span>';
			}
		}

		/* Size: the media's own ratio is the default; Elementor's selectors set the rest. */
		$attrs['style'] = '--wppmw-box-own:' . ( $own ? round( $own, 5 ) : 'auto' ) . ';';
		if ( ! $own ) {
			$attrs['class'][] = 'wppmw-box--natural';
		}

		/* Click behaviour */
		$tag       = 'div';
		$click_lb  = 'video' === $type && 'click' === $play;
		$on_click  = $click_lb ? 'none' : ( isset( $s['on_click'] ) ? $s['on_click'] : 'none' );
		$lb_bg     = ! empty( $s['lightbox_bg'] ) ? $s['lightbox_bg'] : '';
		if ( 'lightbox' === $on_click && isset( $s['lightbox_media'] ) && 'video' === $s['lightbox_media'] ) {
			$lv = wppmw_video_info( isset( $s['lightbox_video'] ) ? $s['lightbox_video'] : '' );
			if ( $lv ) {
				$r        = 'file' === $lv['type'] ? 16 / 9 : wppmw_video_ratio( $lv );
				$lightbox = array( 'file' === $lv['type'] ? 'video' : 'iframe', 'file' === $lv['type'] ? $lv['url'] : wppmw_embed_url( $lv, 'play', array( 'loop' => false ) ), $r ? $r : 16 / 9 );
			}
		}
		if ( 'link' === $on_click ) {
			$url = $this->link_url( $s );
			if ( '' !== $url ) {
				$tag          = 'a';
				$link         = isset( $s['link'] ) && is_array( $s['link'] ) ? $s['link'] : array();
				$link['url']  = $url;
				$this->add_link_attributes( 'box', $link );
			}
		} elseif ( 'lightbox' === $on_click && $lightbox && $lightbox[1] ) {
			$tag                          = 'a';
			$attrs['href']                = $lightbox[1];
			$attrs['data-wppmw-lightbox'] = $lightbox[0];
			$attrs['data-e-disable-page-transition'] = 'true';
			$attrs['data-lb-ratio']       = $lightbox[2] ? round( $lightbox[2], 5 ) : '';
			$attrs['aria-label']          = 'image' === $type ? esc_html__( 'Open image', 'wp-pro-media-widgets' ) : esc_html__( 'Open video', 'wp-pro-media-widgets' );
		}
		if ( $click_lb && 'lightbox' === $attrs['data-click'] ) {
			$attrs['data-lb-type']  = $lightbox[0];
			$attrs['data-lb-src']   = $lightbox[1];
			$attrs['data-lb-ratio'] = round( $lightbox[2], 5 );
		}
		if ( $lb_bg ) {
			$attrs['data-lb-bg'] = $lb_bg;
		}
		if ( $click_lb ) {
			$attrs['role']       = 'button';
			$attrs['tabindex']   = '0';
			$attrs['aria-label'] = esc_html__( 'Play video', 'wp-pro-media-widgets' );
		}

		$this->add_render_attribute( 'box', $attrs );
		printf( '<%1$s %2$s>%3$s</%1$s>', $tag, $this->get_render_attribute_string( 'box' ), $inner ); // phpcs:ignore WordPress.Security.EscapeOutput -- attributes escaped by Elementor, inner built from escaped parts.
	}
}
