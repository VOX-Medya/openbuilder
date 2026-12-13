<?php
/**
 * Sticky sections, containers and widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use Elementor\Controls_Manager;
use Elementor\Element_Base;
use Elementor\Element_Section;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the `sticky*` controls to the Motion Effects section of sections,
 * containers and widgets. The values reach the page through each element's
 * `data-settings`; `assets/js/frontend/effects-sticky.js` (handle `e-sticky`)
 * does the pinning.
 */
class Sticky {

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
		foreach ( array( 'section', 'container', 'common' ) as $stack ) {
			add_action( "elementor/element/{$stack}/section_effects/after_section_start", array( $this, 'register_controls' ) );
		}
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_preview_style' ) );
	}

	/**
	 * Breakpoint keys from the largest screen to the smallest, desktop included.
	 *
	 * @return string[]
	 */
	public static function devices() {
		$breakpoints = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();
		$devices     = array_reverse( array_keys( $breakpoints ) );
		$position    = in_array( 'widescreen', $devices, true ) ? 1 : 0;
		array_splice( $devices, $position, 0, array( 'desktop' ) );
		return $devices;
	}

	/**
	 * Device select options.
	 *
	 * @return array<string, string>
	 */
	public static function device_options() {
		$breakpoints = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();
		$options     = array();
		foreach ( self::devices() as $device ) {
			$options[ $device ] = 'desktop' === $device ? esc_html__( 'Desktop', 'openbuilder' ) : $breakpoints[ $device ]->get_label();
		}
		return $options;
	}

	/**
	 * Adds the controls.
	 *
	 * @param Element_Base $element Section, container or the widgets' common stack.
	 */
	public function register_controls( Element_Base $element ) {
		$active = array(
			'sticky!' => '',
		);

		$element->add_control(
			'sticky',
			array(
				'label'              => esc_html__( 'Sticky', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'options'            => array(
					''       => esc_html__( 'Off', 'openbuilder' ),
					'top'    => esc_html__( 'Top', 'openbuilder' ),
					'bottom' => esc_html__( 'Bottom', 'openbuilder' ),
				),
				'separator'          => 'before',
				'render_type'        => 'none',
				'frontend_available' => true,
				'assets'             => array(
					'styles'  => array( self::asset_rule( 'e-sticky' ) ),
					'scripts' => array( self::asset_rule( 'e-sticky' ) ),
				),
			)
		);

		$element->add_control(
			'sticky_on',
			array(
				'label'              => esc_html__( 'Sticky on', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT2,
				'multiple'           => true,
				'label_block'        => true,
				'default'            => self::devices(),
				'options'            => self::device_options(),
				'condition'          => $active,
				'render_type'        => 'none',
				'frontend_available' => true,
			)
		);

		$numbers = array(
			'sticky_offset'             => array( esc_html__( 'Distance from edge', 'openbuilder' ), 500 ),
			'sticky_effects_offset'     => array( esc_html__( 'Scroll before effects start', 'openbuilder' ), 1000 ),
			'sticky_anchor_link_offset' => array( esc_html__( 'Anchor link offset', 'openbuilder' ), 500 ),
		);
		foreach ( $numbers as $id => $number ) {
			$element->add_responsive_control(
				$id,
				array(
					'label'              => $number[0],
					'type'               => Controls_Manager::NUMBER,
					'default'            => 0,
					'min'                => 0,
					'max'                => $number[1],
					'required'           => true,
					'condition'          => $active,
					'render_type'        => 'none',
					'frontend_available' => true,
				)
			);
		}

		$element->add_control(
			'anchor_offset_description',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Other sticky elements may need the same anchor offset so links land below all of them.', 'openbuilder' ),
				'content_classes' => 'elementor-control-field-description',
				'condition'       => $active,
			)
		);

		if ( $this->supports_parent( $element ) ) {
			$condition = $active;
			// Inner sections are created in JS in the editor, so the control is
			// shown on every section there and only inner ones use it.
			if ( $element instanceof Element_Section && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$condition['isInner'] = true;
			}

			$element->add_control(
				'sticky_parent',
				array(
					'label'              => esc_html__( 'Stay inside parent', 'openbuilder' ),
					'type'               => Controls_Manager::SWITCHER,
					'condition'          => $condition,
					'render_type'        => 'none',
					'frontend_available' => true,
				)
			);
		}

		$element->add_control(
			'sticky_divider',
			array(
				'type' => Controls_Manager::DIVIDER,
			)
		);
	}

	/**
	 * Whether the element can stay inside its parent column or container.
	 *
	 * @param Element_Base $element Element.
	 * @return bool
	 */
	private function supports_parent( Element_Base $element ) {
		if ( $element instanceof Element_Section || $element instanceof Widget_Base ) {
			return true;
		}
		return \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' )
			&& $element instanceof \Elementor\Includes\Elements\Container;
	}

	/**
	 * Asset rule: load the handle when sticky is on.
	 *
	 * @param string $handle Handle.
	 * @return array
	 */
	private static function asset_rule( $handle ) {
		return array(
			'name'       => $handle,
			'conditions' => array(
				'terms' => array(
					array(
						'name'     => 'sticky',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		);
	}

	/**
	 * Editor preview always has the stylesheet.
	 */
	public function enqueue_preview_style() {
		wp_enqueue_style( 'e-sticky' );
	}
}
