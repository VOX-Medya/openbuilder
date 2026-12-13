<?php
/**
 * Whether an atomic loop is rendering its items.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets other parts (field tags) know they render inside a loop item.
 */
class Loop_Context {

	/**
	 * Render context key of the loop.
	 */
	const KEY = 'collection-loop';

	/**
	 * Whether a loop render context is open.
	 *
	 * @return bool
	 */
	public static function is_active() {
		$class = '\Elementor\Modules\AtomicWidgets\Elements\Base\Render_Context';
		return class_exists( $class ) && ! empty( $class::get( self::KEY ) );
	}
}
