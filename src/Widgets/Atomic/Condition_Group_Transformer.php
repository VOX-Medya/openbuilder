<?php
/**
 * Transformer for one display condition group.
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
 * Decodes the JSON rules of a group.
 */
class Condition_Group_Transformer extends Transformer_Base {

	/**
	 * {@inheritdoc}
	 *
	 * @param mixed                  $value   JSON strings.
	 * @param Props_Resolver_Context $context Context.
	 */
	public function transform( $value, Props_Resolver_Context $context ) {
		if ( ! is_array( $value ) || ! $value ) {
			return null;
		}
		return array_map(
			function ( $rule ) {
				return is_string( $rule ) ? json_decode( $rule, true ) : null;
			},
			$value
		);
	}
}
