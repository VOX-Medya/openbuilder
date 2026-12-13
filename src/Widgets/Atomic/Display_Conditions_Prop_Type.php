<?php
/**
 * Prop type: display conditions of an atomic element.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

use Elementor\Modules\AtomicWidgets\PropTypes\Base\Array_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A list of condition groups; the element shows when any group passes.
 */
class Display_Conditions_Prop_Type extends Array_Prop_Type {

	/**
	 * Saved `$$type`.
	 *
	 * @return string
	 */
	public static function get_key(): string {
		return 'display-conditions';
	}

	/**
	 * Items are condition groups.
	 *
	 * @return \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type
	 */
	protected function define_item_type(): \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type {
		return Condition_Group_Prop_Type::make();
	}
}
