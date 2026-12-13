<?php
/**
 * Custom attributes on atomic elements.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor saves the `attributes` prop but prints nothing for it on its own.
 * This prints the saved key="value" pairs, with Elementor's own rules for
 * which names and values are allowed.
 */
class Attributes {

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type' ) ) {
			return;
		}
		add_action( 'elementor/atomic-widgets/settings/transformers/register', array( $this, 'register_transformer' ), 20 );
	}

	/**
	 * Replaces the empty transformer.
	 *
	 * @param \Elementor\Modules\AtomicWidgets\PropsResolver\Transformers_Registry $registry Registry.
	 */
	public function register_transformer( $registry ) {
		$registry->register( \Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type::get_key(), new Attributes_Transformer() );
	}
}
