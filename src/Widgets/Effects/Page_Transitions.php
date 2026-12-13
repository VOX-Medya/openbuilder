<?php
/**
 * Page transitions and preloader (site settings).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use Elementor\Controls_Manager;
use Elementor\Controls_Stack;
use Elementor\Group_Control_Background;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces the free plugin's Page Transitions teaser in Site Settings with the
 * real controls (`settings_page_transitions_*`), prints the
 * `<e-page-transition>` element after `<body>` and loads the
 * `page-transitions` script that defines it.
 */
class Page_Transitions {

	const TAB    = 'settings-page-transitions';
	const PREFIX = 'settings_page_transitions_';

	/**
	 * Hooks into WordPress and Elementor.
	 */
	public function register() {
		if ( ! class_exists( '\\Elementor\\Core\\Kits\\Documents\\Tabs\\Settings_Page_Transitions' ) ) {
			return;
		}

		Elementor_Ready::run( array( $this, 'add_hooks' ) );
	}

	/**
	 * Hooks, added with Elementor so control and output order match.
	 */
	public function add_hooks() {
		add_action( 'elementor/element/after_section_end', array( $this, 'replace_teaser' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_body_open', array( $this, 'print_element' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
	}

	/**
	 * Editor: connects the Preview buttons to the element (Elementor Pro's own editor script does that when it is active).
	 */
	public function enqueue_editor_script() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}
		wp_enqueue_script( 'openbuilder-page-transitions-editor', \OpenBuilder\Support\Assets::src( 'assets/js/editor/page-transitions.js' ), array( 'elementor-editor' ), OPENBUILDER_VERSION, true );
	}

	/**
	 * Control ID with the tab prefix.
	 *
	 * @param string $id Short ID.
	 * @return string
	 */
	private function id( $id ) {
		return self::PREFIX . $id;
	}

	/**
	 * Swaps the teaser for the controls.
	 *
	 * @param Controls_Stack $stack      Kit.
	 * @param string         $section_id Section that just ended.
	 */
	public function replace_teaser( Controls_Stack $stack, $section_id ) {
		if ( 'section_page_transitions_teaser' !== $section_id ) {
			return;
		}

		\Elementor\Plugin::$instance->controls_manager->remove_control_from_stack(
			$stack->get_unique_name(),
			array( 'section_page_transitions_teaser', 'page_transitions_teaser' )
		);

		$this->add_transition_controls( $stack );
		$this->add_preloader_controls( $stack );
	}

	/**
	 * Duration slider (s / ms).
	 *
	 * @param string $label   Label.
	 * @param int    $default Default in ms.
	 * @return array
	 */
	private function duration( $label, $default ) {
		return array(
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array(
				'unit' => 'ms',
				'size' => $default,
			),
			'range'      => array(
				's'  => array(
					'max' => 5,
				),
				'ms' => array(
					'max' => 5000,
				),
			),
		);
	}

	/**
	 * Preview button.
	 *
	 * @param Controls_Stack $stack  Kit.
	 * @param string         $prefix Button prefix.
	 */
	private function add_preview_button( Controls_Stack $stack, $prefix ) {
		$stack->add_control(
			$this->id( $prefix . '_play_button' ),
			array(
				'type'        => Controls_Manager::BUTTON,
				'label_block' => true,
				'text'        => esc_html__( 'Preview', 'openbuilder' ),
				'button_type' => 'default e-page-transition-preview',
				'separator'   => 'before',
				'event'       => 'elementorPageTransitions:animate',
				'condition'   => array(
					$this->id( 'entrance_animation' ) . '!' => '',
				),
			)
		);
	}

	/**
	 * Transition section.
	 *
	 * @param Controls_Stack $stack Kit.
	 */
	private function add_transition_controls( Controls_Stack $stack ) {
		$stack->start_controls_section(
			'section_page_transitions',
			array(
				'label' => esc_html__( 'Page Transitions', 'openbuilder' ),
				'tab'   => self::TAB,
			)
		);

		$stack->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => $this->id( 'background' ),
				'exclude'        => array( 'image', 'video' ),
				'fields_options' => array(
					'background' => array(
						'label'       => esc_html__( 'Overlay background', 'openbuilder' ),
						'default'     => 'classic',
						'description' => esc_html__( 'Shown behind the loading animation while the next page opens.', 'openbuilder' ),
					),
					'color'      => array(
						'default' => '#FFBC7D',
					),
				),
				'selector'       => '{{WRAPPER}} e-page-transition',
			)
		);

		// The overlay animates out when a page opens and in when it is left,
		// so "fade-out" is what visitors see as the page fading in.
		$directions = array(
			''      => '',
			'-down' => esc_html__( 'down', 'openbuilder' ),
			'-right' => esc_html__( 'right', 'openbuilder' ),
			'-up'   => esc_html__( 'up', 'openbuilder' ),
			'-left' => esc_html__( 'left', 'openbuilder' ),
		);

		$entrance = array( '' => esc_html__( 'None', 'openbuilder' ) );
		$exit     = array( '' => esc_html__( 'None', 'openbuilder' ) );
		foreach ( $directions as $suffix => $direction ) {
			/* translators: %s: direction such as "down", may be empty. */
			$entrance[ 'fade-out' . $suffix ] = trim( sprintf( esc_html__( 'Fade in %s', 'openbuilder' ), $direction ) );
			/* translators: %s: direction such as "down", may be empty. */
			$exit[ 'fade-in' . $suffix ] = trim( sprintf( esc_html__( 'Fade out %s', 'openbuilder' ), $direction ) );
		}
		$entrance['zoom-out'] = esc_html__( 'Zoom in', 'openbuilder' );
		$exit['zoom-in']      = esc_html__( 'Zoom out', 'openbuilder' );
		foreach ( $directions as $suffix => $direction ) {
			if ( '' === $suffix ) {
				continue;
			}
			/* translators: %s: direction such as "down". */
			$entrance[ 'slide-out' . $suffix ] = sprintf( esc_html__( 'Slide in %s', 'openbuilder' ), $direction );
			/* translators: %s: direction such as "down". */
			$exit[ 'slide-in' . $suffix ] = sprintf( esc_html__( 'Slide out %s', 'openbuilder' ), $direction );
		}

		$stack->add_responsive_control(
			$this->id( 'entrance_animation' ),
			array(
				'label'       => esc_html__( 'Entrance animation', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'label_block' => true,
				'options'     => $entrance,
				'selectors'   => array(
					'{{WRAPPER}}' => '--e-page-transition-entrance-animation: e-page-transition-{{VALUE}}',
				),
			)
		);

		$stack->add_responsive_control(
			$this->id( 'exit_animation' ),
			array(
				'label'       => esc_html__( 'Exit animation', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'label_block' => true,
				'options'     => $exit,
				'selectors'   => array(
					'{{WRAPPER}}' => '--e-page-transition-exit-animation: e-page-transition-{{VALUE}}',
				),
				'condition'   => array(
					$this->id( 'entrance_animation' ) . '!' => '',
				),
			)
		);

		$stack->add_control(
			$this->id( 'animation_duration' ),
			array_merge(
				$this->duration( esc_html__( 'Animation duration', 'openbuilder' ), 1500 ),
				array(
					'condition' => array(
						$this->id( 'entrance_animation' ) . '!' => '',
					),
					'selectors' => array(
						'{{WRAPPER}}' => '--e-page-transition-animation-duration: {{SIZE}}{{UNIT}}',
					),
				)
			)
		);

		$this->add_preview_button( $stack, 'page_transition' );

		$stack->end_controls_section();
	}

	/**
	 * Preloader section.
	 *
	 * @param Controls_Stack $stack Kit.
	 */
	private function add_preloader_controls( Controls_Stack $stack ) {
		$type = $this->id( 'preloader_type' );

		$stack->start_controls_section(
			'section_preloader',
			array(
				'label' => esc_html__( 'Preloader', 'openbuilder' ),
				'tab'   => self::TAB,
			)
		);

		$stack->add_control(
			$type,
			array(
				'label'   => esc_html__( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''          => esc_html__( 'None', 'openbuilder' ),
					'animation' => esc_html__( 'Animation', 'openbuilder' ),
					'icon'      => esc_html__( 'Icon', 'openbuilder' ),
					'image'     => esc_html__( 'Image', 'openbuilder' ),
				),
			)
		);

		$stack->add_control(
			$this->id( 'preloader_icon' ),
			array(
				'label'            => esc_html__( 'Icon', 'openbuilder' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => 'icon',
				'default'          => array(
					'value'   => 'fas fa-spinner',
					'library' => 'fa-solid',
				),
				'condition'        => array(
					$type => 'icon',
				),
			)
		);

		$stack->add_control(
			$this->id( 'preloader_image' ),
			array(
				'label'     => esc_html__( 'Image', 'openbuilder' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => array(
					$type => 'image',
				),
				'dynamic'   => array(
					'active' => true,
				),
			)
		);

		$loaders = array(
			'circle'                   => esc_html__( 'Circle', 'openbuilder' ),
			'circle-dashed'            => esc_html__( 'Dashed circle', 'openbuilder' ),
			'bouncing-dots'            => esc_html__( 'Bouncing dots', 'openbuilder' ),
			'pulsing-dots'             => esc_html__( 'Pulsing dots', 'openbuilder' ),
			'pulse'                    => esc_html__( 'Pulse', 'openbuilder' ),
			'overlap'                  => esc_html__( 'Overlap', 'openbuilder' ),
			'spinners'                 => esc_html__( 'Spinners', 'openbuilder' ),
			'nested-spinners'          => esc_html__( 'Nested spinners', 'openbuilder' ),
			'opposing-nested-spinners' => esc_html__( 'Opposing nested spinners', 'openbuilder' ),
			'opposing-nested-rings'    => esc_html__( 'Opposing nested rings', 'openbuilder' ),
			'progress-bar'             => esc_html__( 'Progress bar', 'openbuilder' ),
			'two-way-progress-bar'     => esc_html__( 'Two way progress bar', 'openbuilder' ),
			'repeating-bar'            => esc_html__( 'Repeating bar', 'openbuilder' ),
		);

		$stack->add_control(
			$this->id( 'preloader_animation_type' ),
			array(
				'label'     => esc_html__( 'Animation', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'circle',
				'options'   => $loaders,
				'condition' => array(
					$type => 'animation',
				),
			)
		);

		$stack->add_control(
			$this->id( 'preloader_animation' ),
			array(
				'label'     => esc_html__( 'Animation', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''           => esc_html__( 'None', 'openbuilder' ),
					'eicon-spin' => esc_html__( 'Spin', 'openbuilder' ),
					'bounce'     => esc_html__( 'Bounce', 'openbuilder' ),
					'flash'      => esc_html__( 'Flash', 'openbuilder' ),
					'pulse'      => esc_html__( 'Pulse', 'openbuilder' ),
					'rubberBand' => esc_html__( 'Rubber band', 'openbuilder' ),
					'shake'      => esc_html__( 'Shake', 'openbuilder' ),
					'headShake'  => esc_html__( 'Head shake', 'openbuilder' ),
					'swing'      => esc_html__( 'Swing', 'openbuilder' ),
					'tada'       => esc_html__( 'Tada', 'openbuilder' ),
					'wobble'     => esc_html__( 'Wobble', 'openbuilder' ),
					'jello'      => esc_html__( 'Jello', 'openbuilder' ),
				),
				'condition' => array(
					$type => array( 'icon', 'image' ),
				),
				'selectors' => array(
					'{{WRAPPER}}' => '--e-preloader-animation: {{VALUE}}',
				),
			)
		);

		$with_speed = array_diff( array_keys( $loaders ), array( 'pulse', 'overlap' ) );

		$stack->add_control(
			$this->id( 'preloader_animation_duration' ),
			array_merge(
				$this->duration( esc_html__( 'Animation duration', 'openbuilder' ), 1500 ),
				array(
					'conditions' => array(
						'relation' => 'or',
						'terms'    => array(
							array(
								'name'     => $type,
								'operator' => 'in',
								'value'    => array( 'image', 'icon' ),
							),
							array(
								'relation' => 'and',
								'terms'    => array(
									array(
										'name'     => $type,
										'operator' => '=',
										'value'    => 'animation',
									),
									array(
										'name'     => $this->id( 'preloader_animation_type' ),
										'operator' => 'in',
										'value'    => array_values( $with_speed ),
									),
								),
							),
						),
					),
					'selectors'  => array(
						'{{WRAPPER}}' => '--e-preloader-animation-duration: {{SIZE}}{{UNIT}}',
					),
				)
			)
		);

		$stack->add_control(
			$this->id( 'preloader_delay' ),
			array_merge(
				$this->duration( esc_html__( 'Delay before showing', 'openbuilder' ), 0 ),
				array(
					'condition' => array(
						$type . '!' => '',
					),
					'selectors' => array(
						'{{WRAPPER}}' => '--e-preloader-delay: {{SIZE}}{{UNIT}}',
					),
				)
			)
		);

		$stack->add_control(
			$this->id( 'text_heading' ),
			array(
				'label'     => esc_html__( 'Style', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'condition' => array(
					$type . '!' => '',
				),
			)
		);

		$stack->add_control(
			$this->id( 'preloader_color' ),
			array(
				'label'     => esc_html__( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFF',
				'condition' => array(
					$type => array( 'icon', 'animation' ),
				),
				'selectors' => array(
					'{{WRAPPER}}' => '--e-preloader-color: {{VALUE}}',
				),
			)
		);

		$stack->add_responsive_control(
			$this->id( 'preloader_size' ),
			array(
				'label'      => esc_html__( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array(
					'size' => 20,
				),
				'range'      => array(
					'px'  => array(
						'max' => 300,
					),
					'em'  => array(
						'max' => 30,
					),
					'rem' => array(
						'max' => 30,
					),
				),
				'condition'  => array(
					$type => array( 'icon', 'animation' ),
				),
				'selectors'  => array(
					'{{WRAPPER}}' => '--e-preloader-size: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$stack->add_responsive_control(
			$this->id( 'preloader_rotate' ),
			array(
				'label'      => esc_html__( 'Rotate', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'deg', 'grad', 'rad', 'turn' ),
				'default'    => array(
					'unit' => 'deg',
					'size' => 0,
				),
				'condition'  => array(
					$type => 'icon',
					$this->id( 'preloader_animation' ) . '!' => array( 'eicon-spin', 'bounce', 'pulse', 'rubberBand', 'shake', 'headShake', 'swing', 'tada', 'wobble', 'jello' ),
				),
				'selectors'  => array(
					'{{WRAPPER}}' => '--e-preloader-rotate: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$widths = array(
			'preloader_width'     => array( esc_html__( 'Width', 'openbuilder' ), '--e-preloader-width' ),
			'preloader_max_width' => array( esc_html__( 'Max width', 'openbuilder' ), '--e-preloader-max-width' ),
		);
		foreach ( $widths as $id => $width ) {
			$stack->add_responsive_control(
				$this->id( $id ),
				array(
					'label'          => $width[0],
					'type'           => Controls_Manager::SLIDER,
					'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'default'        => array(
						'unit' => '%',
					),
					'tablet_default' => array(
						'unit' => '%',
					),
					'mobile_default' => array(
						'unit' => '%',
					),
					'range'          => array(
						'%'   => array(
							'min' => 1,
							'max' => 100,
						),
						'px'  => array(
							'min' => 1,
							'max' => 1000,
						),
						'em'  => array(
							'max' => 100,
						),
						'rem' => array(
							'max' => 100,
						),
						'vw'  => array(
							'min' => 1,
							'max' => 100,
						),
					),
					'condition'      => array(
						$type => 'image',
					),
					'selectors'      => array(
						'{{WRAPPER}}' => $width[1] . ': {{SIZE}}{{UNIT}}',
					),
				)
			);
		}

		$stack->add_responsive_control(
			$this->id( 'preloader_opacity' ),
			array(
				'label'     => esc_html__( 'Opacity', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0,
						'max'  => 1,
						'step' => 0.1,
					),
				),
				'condition' => array(
					$type => 'image',
				),
				'selectors' => array(
					'{{WRAPPER}}' => '--e-preloader-opacity: {{SIZE}}',
				),
			)
		);

		$this->add_preview_button( $stack, 'preloader' );

		$stack->end_controls_section();
	}

	/**
	 * Setting from the active kit, as displayed (conditions applied).
	 *
	 * @param string $id Short control ID.
	 * @return mixed
	 */
	private function setting( $id ) {
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit_for_frontend();
		return $kit ? $kit->get_settings_for_display( $this->id( $id ) ) : null;
	}

	/**
	 * Whether this request shows the transition element.
	 *
	 * @return bool
	 */
	private function should_render() {
		if ( \Elementor\Plugin::$instance->frontend->is_static_render_mode() ) {
			return false;
		}

		$enabled = (bool) $this->setting( 'entrance_animation' ) || (bool) $this->setting( 'preloader_type' );

		return $enabled && ( is_singular() || is_archive() ) && ! is_paged();
	}

	/**
	 * Enqueues the element script, and instant.page for faster navigation.
	 */
	public function enqueue_scripts() {
		if ( ! $this->should_render() && ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return;
		}

		wp_enqueue_script( 'instant-page', OPENBUILDER_URL . 'assets/lib/instant-page/instant-page.min.js', array(), '5.1.0', true );
		add_filter( 'script_loader_tag', array( $this, 'module_type' ), 10, 2 );

		wp_enqueue_script( 'page-transitions', \OpenBuilder\Support\Assets::src( 'assets/js/frontend/effects-page-transitions.js' ), array(), OPENBUILDER_VERSION, false );
	}

	/**
	 * Marks the instant.page script as an ES module.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public function module_type( $tag, $handle ) {
		if ( 'instant-page' === $handle ) {
			$tag = str_replace( 'text/javascript', 'module', $tag );
		}
		return $tag;
	}

	/**
	 * Prints `<e-page-transition>` right after `<body>`.
	 */
	public function print_element() {
		if ( ! $this->should_render() ) {
			return;
		}

		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();

		foreach ( array( 'preloader_type', 'preloader_icon', 'preloader_image', 'preloader_animation_type' ) as $setting ) {
			$value = $this->setting( $setting );
			if ( empty( $value ) ) {
				continue;
			}

			$attribute = str_replace( '_', '-', $setting );
			if ( 'preloader-image' === $attribute ) {
				$attribute = 'preloader-image-url';
				$value     = $value['url'];
			}

			$kit->add_render_attribute( self::TAB, $attribute, $value );
		}

		$kit->add_render_attribute( self::TAB, 'class', \Elementor\Plugin::$instance->preview->is_preview_mode() ? 'e-page-transition--entered' : 'e-page-transition--entering' );
		// Links into wp-admin are never animated.
		$kit->add_render_attribute( self::TAB, 'exclude', '^' . preg_quote( get_admin_url(), '/' ) );

		$icon = $this->setting( 'preloader_icon' );
		?>
		<e-page-transition <?php $kit->print_render_attribute_string( self::TAB ); ?>>
			<?php
			if ( ! empty( $icon ) && \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_font_icon_svg' ) ) {
				// Named slot: the whitespace around the icon never counts as the icon.
				Icons_Manager::render_icon(
					$icon,
					array(
						'class' => 'e-page-transition--preloader',
						'slot'  => 'icon',
					)
				);
			}
			?>
		</e-page-transition>
		<?php
	}
}
