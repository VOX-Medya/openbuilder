<?php
/**
 * Resolves a size variable in atomic styles.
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
 * `var(--label)`, or `repeat(n, 1fr)` for grid tracks.
 */
class Size_Variable_Transformer extends Transformer_Base {

	/**
	 * {@inheritdoc}
	 *
	 * @param mixed                  $value   Variable id.
	 * @param Props_Resolver_Context $context Context.
	 */
	public function transform( $value, Props_Resolver_Context $context ) {
		$all = Variables::all();
		if ( ! is_string( $value ) || ! isset( $all[ $value ] ) ) {
			return null;
		}
		$variable = $all[ $value ];

		$renderer = '\Elementor\Modules\AtomicWidgets\Styles\Grid_Track_Renderer';
		if ( class_exists( $renderer ) && $renderer::is_grid_track_property( $context->get_key() ) ) {
			return $renderer::format_repeat( (int) trim( isset( $variable['value'] ) ? (string) $variable['value'] : '' ) );
		}

		if ( ! empty( $variable['deleted'] ) ) {
			return "var(--{$value})";
		}

		$name = trim( isset( $variable['label'] ) ? (string) $variable['label'] : '' );
		return '' === $name ? null : "var(--{$name})";
	}
}
