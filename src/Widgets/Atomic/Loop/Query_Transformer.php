<?php
/**
 * Keeps the resolved loop query settings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropsResolver\Props_Resolver_Context;
use Elementor\Modules\AtomicWidgets\PropsResolver\Transformer_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `{ query_id, settings }`.
 */
class Query_Transformer extends Transformer_Base {

	/**
	 * {@inheritdoc}
	 *
	 * @param mixed                  $value   Resolved shape.
	 * @param Props_Resolver_Context $context Context.
	 */
	public function transform( $value, Props_Resolver_Context $context ) {
		$value = is_array( $value ) ? $value : array();
		return array(
			'query_id'          => isset( $value['query_id'] ) ? $value['query_id'] : '',
			Query::SETTINGS_KEY => $value,
		);
	}
}
