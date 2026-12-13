<?php
/**
 * Transition properties for atomic styles.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor only prints `transition: all …` on its own; saved transitions on
 * single properties (color, transform, padding…) printed too before.
 */
class Transitions {

	/**
	 * Extra properties a transition may target.
	 */
	const PROPERTIES = array(
		'margin',
		'margin-block-end',
		'margin-inline-start',
		'margin-inline-end',
		'margin-block-start',
		'padding',
		'padding-block-end',
		'padding-inline-start',
		'padding-inline-end',
		'padding-block-start',
		'flex',
		'flex-grow',
		'flex-shrink',
		'flex-basis',
		'width',
		'height',
		'max-height',
		'max-width',
		'min-height',
		'min-width',
		'top',
		'left',
		'bottom',
		'right',
		'z-index',
		'color',
		'font-size',
		'line-height',
		'letter-spacing',
		'word-spacing',
		'font-variation-settings',
		'-webkit-text-stroke-color',
		'background-color',
		'background-position',
		'box-shadow',
		'border',
		'border-radius',
		'border-color',
		'border-width',
		'opacity',
		'transform',
		'filter',
	);

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_filter( 'elementor/atomic-widgets/styles/transitions/allowed-properties', array( $this, 'allowed_properties' ) );
	}

	/**
	 * Adds the extra properties.
	 *
	 * @param array $properties Allowed properties.
	 * @return array
	 */
	public function allowed_properties( $properties ) {
		return array_merge( (array) $properties, self::PROPERTIES );
	}
}
