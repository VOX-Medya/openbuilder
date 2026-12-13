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
 * Single view of a post that has any child term of the given term.
 */
class In_Sub_Term extends In_Taxonomy {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'in_' . $this->taxonomy->name . '_children';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		/* translators: %s: plural taxonomy label. */
		return sprintf( __( 'In Child %s', 'openbuilder' ), $this->taxonomy->labels->name );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of the parent term.
	 */
	public function check( $args ) {
		$id = isset( $args['id'] ) ? (int) $args['id'] : 0;
		if ( ! is_singular() || ! $id ) {
			return false;
		}

		$children = get_term_children( $id, $this->taxonomy->name );

		return ! empty( $children ) && ! is_wp_error( $children ) && has_term( $children, $this->taxonomy->name );
	}
}
