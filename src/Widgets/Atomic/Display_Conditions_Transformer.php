<?php
/**
 * Transformer for the display conditions list.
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
 * Keeps the resolved groups, or an empty list.
 */
class Display_Conditions_Transformer extends Transformer_Base {

	/**
	 * {@inheritdoc}
	 *
	 * @param mixed                  $value   Resolved groups.
	 * @param Props_Resolver_Context $context Context.
	 */
	public function transform( $value, Props_Resolver_Context $context ) {
		return is_array( $value ) && $value ? $value : array();
	}
}
