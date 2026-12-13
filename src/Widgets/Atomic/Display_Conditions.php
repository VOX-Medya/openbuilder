<?php
/**
 * Display conditions on atomic elements.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

use Elementor\Modules\AtomicWidgets\PropsResolver\Props_Resolver_Context;
use Elementor\Modules\AtomicWidgets\PropsResolver\Transformer_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the `display-conditions` prop to atomic elements and skips elements
 * whose rules fail, with the rule checker of the classic display conditions.
 */
class Display_Conditions {

	const KEY = 'display-conditions';

	/**
	 * Ids of elements hidden by their rules.
	 *
	 * @var string[]
	 */
	private $hidden = array();

	/**
	 * Rule checker.
	 *
	 * @var object|null
	 */
	private $checker = null;

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_filter( 'elementor/atomic-widgets/props-schema', array( $this, 'add_prop' ) );
		add_action( 'elementor/atomic-widgets/settings/transformers/register', array( $this, 'register_transformers' ) );

		if ( ! class_exists( '\OpenBuilder\Widgets\Effects\Display_Conditions_Checker' ) ) {
			return;
		}
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
		add_action( 'elementor/frontend/after_render', array( $this, 'after_render' ) );
	}

	/**
	 * Adds the prop to every atomic element schema.
	 *
	 * @param array $schema Props schema.
	 * @return array
	 */
	public function add_prop( $schema ) {
		$prop = Display_Conditions_Prop_Type::make();
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$prop->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		$schema[ self::KEY ] = $prop;
		return $schema;
	}

	/**
	 * Transformers: the list stays an array, each group decodes its JSON rules.
	 *
	 * @param \Elementor\Modules\AtomicWidgets\PropsResolver\Transformers_Registry $registry Registry.
	 */
	public function register_transformers( $registry ) {
		$registry->register( Display_Conditions_Prop_Type::get_key(), new Display_Conditions_Transformer() );
		$registry->register( Condition_Group_Prop_Type::get_key(), new Condition_Group_Transformer() );
	}

	/**
	 * Rule groups saved on an element.
	 *
	 * @param array $settings Raw element settings.
	 * @return array
	 */
	public static function groups( array $settings ) {
		if ( ! isset( $settings[ self::KEY ]['value'] ) ) {
			return array();
		}

		$resolved = \Elementor\Modules\AtomicWidgets\PropsResolver\Render_Props_Resolver::for_settings()->resolve(
			array( self::KEY => Display_Conditions_Prop_Type::make() ),
			array( self::KEY => $settings[ self::KEY ] )
		);

		$groups = isset( $resolved[ self::KEY ] ) && is_array( $resolved[ self::KEY ] ) ? $resolved[ self::KEY ] : array();

		// A flat list of rules is one group.
		foreach ( $groups as $group ) {
			if ( ! is_array( $group ) || ! isset( $group['condition'] ) ) {
				return $groups;
			}
		}
		return $groups ? array( $groups ) : array();
	}

	/**
	 * Skips the element (and its children) when its rules fail.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 */
	public function before_render( $element ) {
		$settings = $element->get_settings_for_display();
		if ( ! is_array( $settings ) || ! isset( $settings[ self::KEY ] ) || \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}

		$groups = self::groups( $settings );
		if ( ! $groups ) {
			return;
		}

		if ( null === $this->checker ) {
			$this->checker = new \OpenBuilder\Widgets\Effects\Display_Conditions_Checker();
		}
		if ( $this->checker->check_groups( $groups ) ) {
			return;
		}

		add_filter( 'elementor/element/get_child_type', '__return_false' );
		add_filter( 'elementor/frontend/' . $element->get_type() . '/should_render', '__return_false' );
		$this->hidden[] = $element->get_id();
	}

	/**
	 * Restores rendering after a hidden element.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 */
	public function after_render( $element ) {
		if ( ! in_array( $element->get_id(), $this->hidden, true ) ) {
			return;
		}
		remove_filter( 'elementor/element/get_child_type', '__return_false' );
		remove_filter( 'elementor/frontend/' . $element->get_type() . '/should_render', '__return_false' );
	}
}
