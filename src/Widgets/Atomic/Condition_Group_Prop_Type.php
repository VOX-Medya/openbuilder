<?php
/**
 * Prop type: one group of display condition rules (all must pass).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

use Elementor\Modules\AtomicWidgets\PropTypes\Base\Array_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each item is one rule, stored as a JSON string.
 */
class Condition_Group_Prop_Type extends Array_Prop_Type {

	/**
	 * Saved `$$type`.
	 *
	 * @return string
	 */
	public static function get_key(): string {
		return 'condition-group';
	}

	/**
	 * Items are JSON strings.
	 *
	 * @return \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type
	 */
	protected function define_item_type(): \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type {
		return String_Prop_Type::make();
	}
}
