<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

/**
 * Masonry Gallery: photos at their own ratio with YouTube / Vimeo / MP4 videos between them, filter buttons and one
 * lightbox for everything. Videos show a cover; the player loads only when a visitor presses play.
 */
class WPPMW_Masonry_Gallery extends Widget_Base {

	public function get_name() {
		return 'wppmw-masonry-gallery';
	}

	public function get_title() {
		return esc_html__( 'Masonry Gallery', 'wp-pro-media-widgets' );
	}

	/** Off in WP Pro Widgets = not offered in the panel; pages that already use it keep it. */
	public function show_in_panel() {
		return wppmw_widget_on( 'masonry-gallery' );
	}

	public function get_icon() {
		return 'eicon-gallery-masonry';
	}

	public function get_categories() {
		return array( 'wp-pro', 'general' );
	}

	public function get_keywords() {
		return array( 'masonry', 'gallery', 'photos', 'images', 'video', 'youtube', 'vimeo', 'filter', 'lightbox', 'grid', 'wpp', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wppmw-lightbox', 'wppmw-masonry-gallery' );
	}

	public function get_script_depends() {
		return array( 'wppmw-lightbox', 'wppmw-masonry-gallery' );
	}

	protected function register_controls() {

		/* ================= Content: Photos & videos ================= */
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Photos & videos', 'wp-pro-media-widgets' ) ) );

		$r = new Repeater();

		$r->add_control(
			'type',
			array(
				'label'   => esc_html__( 'Type', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'photos',
				'options' => array(
					'photos' => esc_html__( 'Photos', 'wp-pro-media-widgets' ),
					'video'  => esc_html__( 'Video (YouTube, Vimeo or MP4)', 'wp-pro-media-widgets' ),
				),
			)
		);
		$r->add_control(
			'photos',
			array(
				'label'       => esc_html__( 'Photos', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::GALLERY,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'One or many. They appear in this order.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'type' => 'photos' ),
			)
		);
		$r->add_control(
			'video_url',
			array(
				'label'       => esc_html__( 'Video link', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'placeholder' => 'https://www.youtube.com/watch?v=… , /shorts/… , https://vimeo.com/…',
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'type' => 'video' ),
			)
		);
		$r->add_control(
			'cover',
			array(
				'label'       => esc_html__( 'Cover image', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::MEDIA,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'Leave empty to use the picture from YouTube or Vimeo.', 'wp-pro-media-widgets' ),
				'condition'   => array( 'type' => 'video' ),
			)
		);
		$r->add_control(
			'ratio',
			array(
				'label'       => esc_html__( 'Video ratio', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Automatic, or e.g. 9:16', 'wp-pro-media-widgets' ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'type' => 'video' ),
			)
		);
		$r->add_control(
			'autoplay',
			array(
				'label'        => esc_html__( 'Play by itself', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Muted and in a loop, only while it is on the screen. A click still opens the video with sound.', 'wp-pro-media-widgets' ),
				'condition'    => array( 'type' => 'video' ),
			)
		);
		$r->add_control(
			'width',
			array(
				'label'   => esc_html__( 'Width', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''     => esc_html__( 'One column', 'wp-pro-media-widgets' ),
					'full' => esc_html__( 'Full row', 'wp-pro-media-widgets' ),
				),
			)
		);
		$r->add_control(
			'caption',
			array(
				'label'       => esc_html__( 'Caption', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'description' => esc_html__( 'For a row with several photos, the captions come from the Media Library.', 'wp-pro-media-widgets' ),
			)
		);
		$r->add_control(
			'filters',
			array(
				'label'       => esc_html__( 'Filter names', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => esc_html__( 'e.g. Villas, Water', 'wp-pro-media-widgets' ),
				'description' => esc_html__( 'Separate with commas. Each name becomes a filter button.', 'wp-pro-media-widgets' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Rows, in the order they appear', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array( 'type' => 'photos' ) ),
				'title_field' => '{{{ type === "video" ? "▶ " + ( caption || video_url || "Video" ) : "▦ " + ( photos ? photos.length : 0 ) + " · " + ( caption || filters || "Photos" ) }}}',
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => esc_html__( 'Image size', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'large',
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
			'on_click',
			array(
				'label'   => esc_html__( 'Click', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lightbox',
				'options' => array(
					'lightbox' => esc_html__( 'Open photos and videos in the lightbox', 'wp-pro-media-widgets' ),
					'inline'   => esc_html__( 'Photos in the lightbox, videos play in place', 'wp-pro-media-widgets' ),
				),
			)
		);
		$this->end_controls_section();

		/* ================= Content: Filter ================= */
		$this->start_controls_section( 'section_filter', array( 'label' => esc_html__( 'Filter', 'wp-pro-media-widgets' ) ) );
		$this->add_control(
			'show_filter',
			array(
				'label'        => esc_html__( 'Filter buttons', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Shown when at least one row has a filter name.', 'wp-pro-media-widgets' ),
			)
		);
		$this->add_control(
			'all_text',
			array(
				'label'     => esc_html__( 'Text for "all"', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'All', 'wp-pro-media-widgets' ),
				'condition' => array( 'show_filter' => 'yes' ),
			)
		);
		$this->add_control(
			'filter_order',
			array(
				'label'       => esc_html__( 'Order of the buttons', 'wp-pro-media-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => esc_html__( 'e.g. Villas, Food, Water', 'wp-pro-media-widgets' ),
				'description' => esc_html__( 'Optional. Names left out come after these.', 'wp-pro-media-widgets' ),
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'show_filter' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ================= Content: Layout ================= */
		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Layout', 'wp-pro-media-widgets' ) ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Columns', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 3,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .wppmw-mg' => '--wppmw-mg-cols: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'          => esc_html__( 'Space between', 'wp-pro-media-widgets' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'        => array( 'unit' => 'px', 'size' => 20 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 10 ),
				'selectors'      => array( '{{WRAPPER}} .wppmw-mg' => '--wppmw-mg-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'flush',
			array(
				'label'        => esc_html__( 'Even edges', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Trims photos a little so the columns end on one line, above full rows and at the bottom. The lightbox shows the whole photo.', 'wp-pro-media-widgets' ),
			)
		);
		$this->add_control(
			'reveal',
			array(
				'label'        => esc_html__( 'Fade in on scroll', 'wp-pro-media-widgets' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'captions',
			array(
				'label'   => esc_html__( 'Captions', 'wp-pro-media-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'under',
				'options' => array(
					'under' => esc_html__( 'Under the picture', 'wp-pro-media-widgets' ),
					'over'  => esc_html__( 'On the picture, on mouse over', 'wp-pro-media-widgets' ),
					'box'   => esc_html__( 'Only in the lightbox', 'wp-pro-media-widgets' ),
				),
			)
		);
		$this->end_controls_section();

		/* ================= Style ================= */
		$var = function ( $id, $label, $css, $type = 'color', $extra = array() ) {
			$args = array(
				'label'     => $label,
				'type'      => 'color' === $type ? Controls_Manager::COLOR : Controls_Manager::SLIDER,
				'selectors' => array( '{{WRAPPER}} .wppmw-mg' => $css . ': ' . ( 'color' === $type ? '{{VALUE}}' : '{{SIZE}}{{UNIT}}' ) . ';' ),
			);
			if ( 'color' !== $type ) {
				$args['size_units'] = array( 'px' );
				$args['range']      = array( 'px' => array( 'min' => 0, 'max' => 120 ) );
			}
			if ( 'color' === $type ) {
				$this->add_control( $id, array_merge( $args, $extra ) );
			} else {
				$this->add_responsive_control( $id, array_merge( $args, $extra ) );
			}
		};

		$this->start_controls_section( 'style_media', array( 'label' => esc_html__( 'Pictures', 'wp-pro-media-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$var( 'radius', esc_html__( 'Rounded corners', 'wp-pro-media-widgets' ), '--wppmw-mg-radius', 'size' );
		$var( 'placeholder', esc_html__( 'Colour while loading', 'wp-pro-media-widgets' ), '--wppmw-mg-bg' );
		$var( 'play_size', esc_html__( 'Play button size', 'wp-pro-media-widgets' ), '--wppmw-mg-ps', 'size', array( 'separator' => 'before' ) );
		$var( 'play_bg', esc_html__( 'Play button colour', 'wp-pro-media-widgets' ), '--wppmw-mg-pb' );
		$var( 'play_color', esc_html__( 'Play icon colour', 'wp-pro-media-widgets' ), '--wppmw-mg-pc' );
		$var( 'lightbox_bg', esc_html__( 'Lightbox background', 'wp-pro-media-widgets' ), '--wppmw-mg-lb', 'color', array( 'separator' => 'before' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_caption', array( 'label' => esc_html__( 'Captions', 'wp-pro-media-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'captions!' => 'box' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'caption_typography', 'selector' => '{{WRAPPER}} .wppmw-mg .wppmw-mg__cap' ) );
		$var( 'caption_color', esc_html__( 'Colour', 'wp-pro-media-widgets' ), '--wppmw-mg-cc' );
		$this->end_controls_section();

		$this->start_controls_section( 'style_filter', array( 'label' => esc_html__( 'Filter buttons', 'wp-pro-media-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_filter' => 'yes' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'filter_typography', 'selector' => '{{WRAPPER}} .wppmw-mg .wppmw-mg__f' ) );
		$var( 'filter_color', esc_html__( 'Colour', 'wp-pro-media-widgets' ), '--wppmw-mg-fc' );
		$var( 'filter_active', esc_html__( 'Colour when chosen', 'wp-pro-media-widgets' ), '--wppmw-mg-fa' );
		$var( 'filter_gap', esc_html__( 'Space between buttons', 'wp-pro-media-widgets' ), '--wppmw-mg-fg', 'size' );
		$var( 'filter_space', esc_html__( 'Space under the buttons', 'wp-pro-media-widgets' ), '--wppmw-mg-fs', 'size' );
		$this->add_control(
			'filter_align',
			array(
				'label'     => esc_html__( 'Align', 'wp-pro-media-widgets' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => esc_html__( 'Left', 'wp-pro-media-widgets' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Centre', 'wp-pro-media-widgets' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Right', 'wp-pro-media-widgets' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppmw-mg' => '--wppmw-mg-fj: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	private static function names( $text ) {
		return array_values( array_unique( array_filter( array_map( 'trim', explode( ',', (string) $text ) ), 'strlen' ) ) );
	}

	/**
	 * One flat list of tiles from the repeater rows.
	 */
	private function tiles( $s ) {
		$out = array();
		foreach ( isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array() as $row ) {
			$base = array(
				'names'   => self::names( isset( $row['filters'] ) ? $row['filters'] : '' ),
				'full'    => isset( $row['width'] ) && 'full' === $row['width'],
				'caption' => isset( $row['caption'] ) ? trim( (string) $row['caption'] ) : '',
				'video'   => null,
			);
			if ( isset( $row['type'] ) && 'video' === $row['type'] ) {
				$v = wppmw_video_info( isset( $row['video_url'] ) ? $row['video_url'] : '' );
				if ( ! $v ) {
					continue;
				}
				$cover = isset( $row['cover'] ) ? wppmw_field_media( $row['cover'] ) : array( 'id' => 0, 'url' => '' );
				$ratio = wppmw_parse_ratio( isset( $row['ratio'] ) ? $row['ratio'] : '' );
				if ( ! $ratio ) {
					$ratio = wppmw_video_ratio( $v );
				}
				if ( ! $cover['id'] && ! $cover['url'] ) {
					if ( 'youtube' === $v['type'] ) {
						$cover['url'] = 'https://i.ytimg.com/vi/' . $v['id'] . '/hqdefault.jpg'; // always exists; its black bars are cropped by the box
					} elseif ( 'vimeo' === $v['type'] ) {
						$m = wppmw_vimeo_meta( $v['id'], $v['hash'] );
						if ( $m ) {
							$cover['url'] = $m['thumb'];
						}
					}
				}
				$out[] = array_merge( $base, $cover, array( 'video' => $v, 'auto' => isset( $row['autoplay'] ) && 'yes' === $row['autoplay'], 'ratio' => $ratio ? $ratio : 16 / 9 ) );
				continue;
			}
			$photos = isset( $row['photos'] ) && is_array( $row['photos'] ) ? array_values( $row['photos'] ) : array();
			foreach ( $photos as $p ) {
				$p = wppmw_field_media( $p );
				if ( ! $p['id'] && ! $p['url'] ) {
					continue;
				}
				$ratio = 0;
				if ( $p['id'] ) {
					$meta = wp_get_attachment_metadata( $p['id'] );
					if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
						$ratio = $meta['width'] / $meta['height'];
					}
				}
				$t = array_merge( $base, $p, array( 'ratio' => $ratio ) );
				if ( count( $photos ) > 1 || '' === $t['caption'] ) {
					$t['caption'] = $p['id'] ? trim( (string) wp_get_attachment_caption( $p['id'] ) ) : '';
				}
				$out[] = $t;
			}
		}
		return $out;
	}

	private static function img( $t, $size, $sizes, $first ) {
		$attr = array(
			'class'    => 'wppmw-mg__img',
			'loading'  => $first ? 'eager' : 'lazy',
			'decoding' => 'async',
			'sizes'    => $sizes,
		);
		if ( $t['id'] ) {
			$html = wp_get_attachment_image( $t['id'], $size, false, $attr );
			if ( $html ) {
				return $html;
			}
		}
		return $t['url'] ? '<img class="wppmw-mg__img" src="' . esc_url( $t['url'] ) . '" alt="" loading="' . $attr['loading'] . '" decoding="async">' : '';
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$tiles = $this->tiles( $s );
		if ( ! $tiles ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="wppmw-mg-empty">' . esc_html__( 'Masonry Gallery: add photos or a video link.', 'wp-pro-media-widgets' ) . '</div>';
			}
			return;
		}
		$size     = ! empty( $s['image_size'] ) ? $s['image_size'] : 'large';
		$cols     = max( 1, isset( $s['columns'] ) ? (int) $s['columns'] : 3 );
		$cols_m   = max( 1, isset( $s['columns_mobile'] ) ? (int) $s['columns_mobile'] : 2 );
		$captions = isset( $s['captions'] ) && in_array( $s['captions'], array( 'under', 'over', 'box' ), true ) ? $s['captions'] : 'under';
		$inline   = isset( $s['on_click'] ) && 'inline' === $s['on_click'];

		// Filter names, in the chosen order, then as they first appear.
		$used = array();
		foreach ( $tiles as $t ) {
			$used = array_merge( $used, $t['names'] );
		}
		$used  = array_values( array_unique( $used ) );
		$order = array_values( array_intersect( self::names( isset( $s['filter_order'] ) ? $s['filter_order'] : '' ), $used ) );
		$names = array_values( array_unique( array_merge( $order, $used ) ) );

		printf(
			'<div class="wppmw-mg" data-flush="%s" data-reveal="%s" data-captions="%s" data-videos="%s">',
			! isset( $s['flush'] ) || 'yes' === $s['flush'] ? 'yes' : 'no',
			! isset( $s['reveal'] ) || 'yes' === $s['reveal'] ? 'yes' : 'no',
			esc_attr( $captions ),
			$inline ? 'inline' : 'lightbox'
		);

		if ( $names && ( ! isset( $s['show_filter'] ) || 'yes' === $s['show_filter'] ) ) {
			echo '<div class="wppmw-mg__filter" role="group" aria-label="' . esc_attr__( 'Filter the gallery', 'wp-pro-media-widgets' ) . '">';
			echo '<button type="button" class="wppmw-mg__f" data-f="" aria-pressed="true">' . esc_html( ! empty( $s['all_text'] ) ? $s['all_text'] : __( 'All', 'wp-pro-media-widgets' ) ) . '</button>';
			foreach ( $names as $i => $name ) {
				echo '<button type="button" class="wppmw-mg__f" data-f="' . (int) $i . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
			}
			echo '</div>';
		}

		echo '<div class="wppmw-mg__grid">';
		foreach ( $tiles as $i => $t ) {
			$v     = $t['video'];
			$sizes = $t['full'] ? '100vw' : '(max-width: 767px) ' . round( 100 / $cols_m ) . 'vw, ' . round( 100 / $cols ) . 'vw';
			$img   = self::img( $t, $t['full'] ? '2048x2048' : $size, $sizes, $i < $cols );
			$alt   = $t['id'] ? (string) get_post_meta( $t['id'], '_wp_attachment_image_alt', true ) : '';
			$what  = '' !== $t['caption'] ? $t['caption'] : $alt;
			if ( $v ) {
				$kind  = 'file' === $v['type'] ? 'video' : 'iframe';
				$href  = $v['url'];
				$src   = 'file' === $v['type'] ? $v['url'] : wppmw_embed_url( $v, 'play', array( 'loop' => false ) );
				/* translators: %s: caption */
				$label = '' !== $what ? sprintf( __( 'Play video: %s', 'wp-pro-media-widgets' ), $what ) : __( 'Play video', 'wp-pro-media-widgets' );
				if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $href ) ) {
					$href = 'https://www.youtube.com/watch?v=' . $href;
				}
			} else {
				$kind  = 'image';
				$href  = $t['id'] ? wp_get_attachment_image_url( $t['id'], 'full' ) : $t['url'];
				$src   = $href;
				/* translators: %s: caption or number */
				$label = sprintf( __( 'Open photo: %s', 'wp-pro-media-widgets' ), '' !== $what ? $what : $i + 1 );
			}
			printf(
				'<figure class="wppmw-mg__item%1$s"%2$s data-in="%3$s" style="--r:%4$s"><a class="wppmw-mg__open" href="%5$s" data-kind="%6$s" data-src="%7$s" data-alt="%8$s"%13$s aria-label="%9$s" data-elementor-open-lightbox="no" data-e-disable-page-transition="true">%10$s%11$s</a>%12$s</figure>',
				( $v ? ' is-video' : '' ) . ( $t['full'] ? ' is-full' : '' ),
				$t['ratio'] ? ' data-r="' . esc_attr( round( $t['ratio'], 4 ) ) . '"' : '',
				esc_attr( implode( ' ', array_keys( array_intersect( $names, $t['names'] ) ) ) ),
				esc_attr( $t['ratio'] ? round( $t['ratio'], 4 ) : 1.5 ),
				esc_url( (string) $href ),
				esc_attr( $kind ),
				esc_url( (string) $src ),
				esc_attr( $alt ),
				esc_attr( $label ),
				$img, // phpcs:ignore WordPress.Security.EscapeOutput -- built by wp_get_attachment_image / escaped above.
				$v ? '<span class="wppmw-mg__play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.2v13.6L19 12z"/></svg></span>' : '',
				'' !== $t['caption'] ? '<figcaption class="wppmw-mg__cap">' . esc_html( $t['caption'] ) . '</figcaption>' : '',
				$v && ! empty( $t['auto'] ) ? ' data-auto="' . esc_url( 'file' === $v['type'] ? $v['url'] : wppmw_embed_url( $v, 'background' ) ) . '"' : ''
			);
		}
		echo '</div></div>';
	}
}
