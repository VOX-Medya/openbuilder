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
 * Archive of a term that has the given term anywhere among its ancestors.
 */
class Any_Child_Of_Term extends Child_Of_Term {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'any_child_of_' . $this->taxonomy->name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		/* translators: %s: singular taxonomy label. */
		return sprintf( __( 'Any child %s of', 'openbuilder' ), $this->taxonomy->labels->singular_name );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of the ancestor term.
	 */
	public function check( $args ) {
		$id      = isset( $args['id'] ) ? (int) $args['id'] : 0;
		$current = get_queried_object();

		if ( ! $this->is_term() || 0 === (int) $current->parent ) {
			return false;
		}

		$guard = 0;
		while ( $current && (int) $current->parent > 0 && $guard < 100 ) {
			if ( $id === (int) $current->parent ) {
				return true;
			}
			$current = get_term_by( 'id', $current->parent, $current->taxonomy );
			++$guard;
		}

		return $current && $id === (int) $current->parent;
	}
}
