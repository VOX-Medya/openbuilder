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
 * Single view of a post whose direct parent is the given post (or any parent when 0).
 */
class Child_Of extends Condition {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'singular';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_priority() {
		return 40;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'child_of';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Direct Child Of', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id_object() {
		return 'post';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id_query() {
		return array(
			'post_type' => array_values(
				get_post_types(
					array(
						'hierarchical' => true,
						'public'       => true,
					)
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of the parent post.
	 */
	public function check( $args ) {
		if ( ! is_singular() ) {
			return false;
		}

		$id        = isset( $args['id'] ) ? (int) $args['id'] : 0;
		$parent_id = wp_get_post_parent_id( get_the_ID() );

		return ( ( 0 === $id && 0 < $parent_id ) || ( $parent_id === $id ) );
	}
}
