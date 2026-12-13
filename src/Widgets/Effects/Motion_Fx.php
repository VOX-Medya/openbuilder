<?php
/**
 * Motion effects on elements and backgrounds.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use Elementor\Controls_Manager;
use Elementor\Element_Base;
use Elementor\Element_Column;
use Elementor\Element_Section;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `motion_fx` group control, adds it to the Motion Effects
 * section (prefix `motion_fx`) and to backgrounds (prefix
 * `background_motion_fx`), and loads `ob-effects-motion-fx` on pages that use it.
 */
class Motion_Fx {

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		Elementor_Ready::run( array( $this, 'add_hooks' ) );
	}

	/**
	 * Adds the element hooks.
	 */
	public function add_hooks() {
		add_action( 'elementor/controls/register', array( $this, 'register_group' ) );

		foreach ( array( 'section', 'container', 'column', 'common' ) as $stack ) {
			add_action( "elementor/element/{$stack}/section_effects/after_section_start", array( $this, 'add_to_element' ) );
			add_action( "elementor/element/{$stack}/section_effects/before_section_end", array( $this, 'remove_teasers' ) );
		}

		add_action( 'elementor/element/section/section_background/before_section_end', array( $this, 'add_to_background' ) );
		add_action( 'elementor/element/container/section_background/before_section_end', array( $this, 'add_to_background' ) );
		add_action( 'elementor/element/column/section_style/before_section_end', array( $this, 'add_to_background' ) );

		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_preview_style' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_load_script' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'load_script' ) );
		add_action( 'wp_footer', array( $this, 'load_script_with_style' ), 19 );
	}

	/**
	 * Registers the group control.
	 *
	 * @param \Elementor\Controls_Manager $controls_manager Controls manager.
	 */
	public function register_group( $controls_manager ) {
		$controls_manager->add_group_control( Motion_Fx_Group::get_type(), new Motion_Fx_Group() );
	}

	/**
	 * Adds element motion effects.
	 *
	 * @param Element_Base $element Element or common widget stack.
	 */
	public function add_to_element( Element_Base $element ) {
		$exclude  = array();
		$selector = '{{WRAPPER}}';

		if ( $element instanceof Element_Section ) {
			$exclude[] = 'motion_fx_mouse';
		} elseif ( $element instanceof Element_Column ) {
			$selector .= ' > .elementor-widget-wrap';
		} elseif ( $element instanceof Widget_Base ) {
			$selector = defined( get_class( $element ) . '::WRAPPER_SELECTOR' ) ? $element::WRAPPER_SELECTOR : $selector . ' > .elementor-widget-container';
		}

		$element->add_group_control(
			Motion_Fx_Group::get_type(),
			array(
				'name'     => 'motion_fx',
				'selector' => $selector,
				'exclude'  => $exclude,
			)
		);

		$this->add_asset_control( $element, '', ! in_array( 'motion_fx_mouse', $exclude, true ) );
	}

	/**
	 * Removes the free plugin's upgrade teasers that these controls replace.
	 *
	 * @param Element_Base $element Element.
	 */
	public function remove_teasers( Element_Base $element ) {
		$controls = $element->get_controls();
		foreach ( array( 'scrolling_effects_pro', 'mouse_effects_pro', 'sticky_pro', 'motion_effects_promotion_divider' ) as $id ) {
			if ( isset( $controls[ $id ] ) ) {
				$element->remove_control( $id );
			}
		}
	}

	/**
	 * Adds background motion effects next to the background controls.
	 *
	 * @param Element_Base $element Section, container or column.
	 */
	public function add_to_background( Element_Base $element ) {
		$element->start_injection(
			array(
				'of' => 'background_bg_width_mobile',
			)
		);

		$element->add_group_control(
			Motion_Fx_Group::get_type(),
			array(
				'name'    => 'background_motion_fx',
				'exclude' => array(
					'rotateZ_effect',
					'tilt_effect',
					'transform_origin_x',
					'transform_origin_y',
				),
			)
		);

		$visible = array(
			'separator'  => 'before',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'  => 'background_background',
						'value' => 'classic',
					),
					array(
						'terms' => array(
							array(
								'name'  => 'background_background',
								'value' => 'gradient',
							),
							array(
								'name'     => 'background_color',
								'operator' => '!==',
								'value'    => '',
							),
							array(
								'name'     => 'background_color_b',
								'operator' => '!==',
								'value'    => '',
							),
						),
					),
				),
			),
		);

		$element->update_control( 'background_motion_fx_motion_fx_scrolling', $visible );
		$element->update_control( 'background_motion_fx_motion_fx_mouse', $visible );

		$element->end_injection();

		$this->add_asset_control( $element, 'background_', true );
	}

	/**
	 * Hidden control whose asset rule loads `e-motion-fx` when effects are on.
	 *
	 * @param Element_Base $element    Element.
	 * @param string       $prefix     '' or 'background_'.
	 * @param bool         $with_mouse Whether mouse effects count.
	 */
	private function add_asset_control( Element_Base $element, $prefix, $with_mouse ) {
		$terms = array(
			array(
				'name'     => $prefix . 'motion_fx_motion_fx_scrolling',
				'operator' => '===',
				'value'    => 'yes',
			),
		);
		if ( $with_mouse ) {
			$terms[] = array(
				'name'     => $prefix . 'motion_fx_motion_fx_mouse',
				'operator' => '===',
				'value'    => 'yes',
			);
		}

		$conditions = array(
			'relation' => 'or',
			'terms'    => $terms,
		);

		if ( '' !== $prefix ) {
			$conditions = array(
				'terms' => array(
					array(
						'name'     => 'background_background',
						'operator' => '===',
						'value'    => 'classic',
					),
					$conditions,
				),
			);
		}

		$element->add_control(
			$prefix . 'handle_motion_fx_asset_loading',
			array(
				'type'   => Controls_Manager::HIDDEN,
				'assets' => array(
					'styles' => array(
						array(
							'name'       => 'e-motion-fx',
							'conditions' => $conditions,
						),
					),
				),
			)
		);
	}

	/**
	 * Editor preview always has the stylesheet.
	 */
	public function enqueue_preview_style() {
		wp_enqueue_style( 'e-motion-fx' );
	}

	/**
	 * Loads the script when an element with effects renders.
	 *
	 * @param Element_Base $element Element.
	 */
	public function maybe_load_script( $element ) {
		$settings = $element->get_data( 'settings' );
		if ( ! is_array( $settings ) ) {
			return;
		}
		foreach ( array( 'motion_fx_motion_fx_scrolling', 'motion_fx_motion_fx_mouse', 'background_motion_fx_motion_fx_scrolling', 'background_motion_fx_motion_fx_mouse' ) as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				$this->load_script();
				return;
			}
		}
	}

	/**
	 * Loads the script on pages whose saved asset list has the stylesheet
	 * (elements served from Elementor's element cache skip `before_render`).
	 */
	public function load_script_with_style() {
		if ( wp_style_is( 'e-motion-fx', 'enqueued' ) || wp_style_is( 'e-motion-fx', 'done' ) ) {
			$this->load_script();
		}
	}

	/**
	 * Enqueues the motion effects script.
	 */
	public function load_script() {
		wp_enqueue_script( 'ob-effects-motion-fx' );
	}
}
