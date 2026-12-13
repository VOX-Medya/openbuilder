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
 * Archive of a term whose direct parent is the given term.
 */
class Child_Of_Term extends Taxonomy {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'child_of_' . $this->taxonomy->name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		/* translators: %s: singular taxonomy label. */
		return sprintf( __( 'Direct child %s of', 'openbuilder' ), $this->taxonomy->labels->singular_name );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of the parent term.
	 */
	public function check( $args ) {
		$id      = isset( $args['id'] ) ? (int) $args['id'] : 0;
		$current = get_queried_object();

		return $this->is_term() && $id === (int) $current->parent;
	}
}
