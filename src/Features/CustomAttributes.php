<?php
/**
 * Custom HTML attributes on element wrappers.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Features;

use Elementor\Controls_Manager;
use Elementor\Controls_Stack;
use Elementor\Element_Base;
use Elementor\Utils;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the `_attributes` setting ("key|value" per line) and adds the
 * attributes to the element wrapper, skipping the ones Elementor relies on.
 */
class CustomAttributes {

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/element/after_section_end', array( $this, 'replace_teaser' ), 10, 2 );
		add_action( 'elementor/element/after_add_attributes', array( $this, 'render_attributes' ) );
	}

	/**
	 * Attributes that must never be overridden.
	 *
	 * @return string[]
	 */
	private function blocked_attributes() {
		static $blocked = null;
		if ( null === $blocked ) {
			$blocked = array( 'id', 'class', 'data-id', 'data-settings', 'data-element_type', 'data-widget_type', 'data-model-cid' );

			/** Filters reserved attribute names while the pro-hooks module is active. */
			$blocked = ProHooks::filter( 'elementor_pro/element/attributes/black_list', $blocked );
		}
		return $blocked;
	}

	/**
	 * Swaps the teaser section for the real control.
	 *
	 * @param Controls_Stack $stack      Element.
	 * @param string         $section_id Section that just ended.
	 */
	public function replace_teaser( Controls_Stack $stack, $section_id ) {
		if ( 'section_custom_attributes_pro' !== $section_id || ! $stack instanceof Element_Base ) {
			return;
		}

		$controls = \Elementor\Plugin::$instance->controls_manager;
		$teaser   = $controls->get_control_from_stack( $stack->get_unique_name(), 'section_custom_attributes_pro' );
		if ( is_wp_error( $teaser ) || empty( $teaser ) ) {
			return;
		}

		$controls->remove_control_from_stack( $stack->get_unique_name(), array( 'section_custom_attributes_pro', 'custom_attributes_pro' ) );

		$stack->start_controls_section(
			'_section_attributes',
			array(
				'label' => esc_html__( 'Attributes', 'openbuilder' ),
				'tab'   => $teaser['tab'],
			)
		);

		$stack->add_control(
			'_attributes',
			array(
				'label'       => esc_html__( 'Custom Attributes', 'openbuilder' ),
				'type'        => Controls_Manager::TEXTAREA,
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
				'placeholder' => esc_html__( 'key|value', 'openbuilder' ),
				'description' => esc_html__( 'One attribute per line. Separate the name and the value with |.', 'openbuilder' ),
				'classes'     => 'elementor-control-direction-ltr',
			)
		);

		$stack->end_controls_section();
	}

	/**
	 * Adds the attributes to the wrapper.
	 *
	 * @param Element_Base $element Element.
	 */
	public function render_attributes( Element_Base $element ) {
		$settings = $element->get_settings_for_display();
		if ( empty( $settings['_attributes'] ) ) {
			return;
		}

		$blocked = $this->blocked_attributes();
		foreach ( Utils::parse_custom_attributes( $settings['_attributes'], "\n" ) as $name => $value ) {
			if ( ! in_array( $name, $blocked, true ) ) {
				$element->add_render_attribute( '_wrapper', $name, $value );
			}
		}
	}
}
