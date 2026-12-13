<?php
/**
 * Display condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single view of a post that has the given post among its ancestors (or any ancestor when 0).
 */
class Any_Child_Of extends Child_Of {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'any_child_of';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Any Child Of', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of the ancestor post.
	 */
	public function check( $args ) {
		if ( ! is_singular() ) {
			return false;
		}

		$id      = isset( $args['id'] ) ? (int) $args['id'] : 0;
		$parents = array_map( 'intval', get_post_ancestors( get_the_ID() ) );

		return ( ( 0 === $id && ! empty( $parents ) ) || in_array( $id, $parents, true ) );
	}
}
