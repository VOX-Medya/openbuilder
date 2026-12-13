<?php
/**
 * The repeated item template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-collection-loop-item`.
 */
class Item extends Part {

	const ELEMENT_TYPE    = 'e-collection-loop-item';
	const TEMPLATE        = 'item';
	const APPLY_ONCE      = 'alternate_apply_once';
	const REPEAT_EVERY    = 'alternate_repeat_every';
	const STATIC_POSITION = 'alternate_static_position';
	const REPEAT_DISABLED = 0;
	const REPEAT_ALL      = 1;
	const MAX_ALTERNATES  = 5;

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Loop Item', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-loop-item';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return Non_Overridable::schema(
			array(
				'classes'             => Classes_Prop_Type::make()->default( array() ),
				'attributes'          => Attributes_Prop_Type::make(),
				self::APPLY_ONCE      => Boolean_Prop_Type::make()->default( false ),
				self::REPEAT_EVERY    => Number_Prop_Type::make()->default( self::REPEAT_DISABLED ),
				self::STATIC_POSITION => Boolean_Prop_Type::make()->default( false ),
			)
		);
	}
}
