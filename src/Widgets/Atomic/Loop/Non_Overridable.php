<?php
/**
 * Marks loop props as not overridable in component instances.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropTypes\Base\Array_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Base\Object_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the component "ignore" meta recursively.
 */
class Non_Overridable {

	/**
	 * Applies to a schema.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( array $schema ) {
		foreach ( $schema as $key => $prop ) {
			if ( $prop instanceof \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type ) {
				$schema[ $key ] = self::prop( $prop );
			}
		}
		return $schema;
	}

	/**
	 * Applies to one prop type.
	 *
	 * @param \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type $prop Prop type.
	 * @return \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type
	 */
	public static function prop( $prop ) {
		if ( $prop instanceof Object_Prop_Type ) {
			$prop->set_shape( self::schema( $prop->get_shape() ) );
		}
		if ( $prop instanceof Array_Prop_Type ) {
			$prop->set_item_type( self::prop( $prop->get_item_type() ) );
		}
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$prop->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		return $prop;
	}
}
