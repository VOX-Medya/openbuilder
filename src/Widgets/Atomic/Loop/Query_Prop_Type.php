<?php
/**
 * Prop type of the loop query.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropTypes\Base\Object_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `loop-query` object.
 */
class Query_Prop_Type extends Object_Prop_Type {

	/**
	 * Saved `$$type`.
	 *
	 * @return string
	 */
	public static function get_key(): string {
		return 'loop-query';
	}

	/**
	 * Shape.
	 *
	 * @return array
	 */
	protected function define_shape(): array {
		return Query::schema();
	}
}
