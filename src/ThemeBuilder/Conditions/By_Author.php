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
 * Single view of any post written by the given author.
 */
class By_Author extends Condition {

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
		return 'by_author';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'By Author', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id_object() {
		return 'author';
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of the author.
	 */
	public function check( $args ) {
		$id = isset( $args['id'] ) ? (string) $args['id'] : '';
		return is_singular() && (string) get_post_field( 'post_author' ) === $id;
	}
}
