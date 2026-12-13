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
 * Author archives, optionally one author.
 */
class Author extends Condition {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'archive';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_priority() {
		return 70;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Author Archive', 'openbuilder' );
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
	 * @param array $args `id` of an author or empty for all.
	 */
	public function check( $args ) {
		$id = isset( $args['id'] ) ? $args['id'] : '';
		return is_author( $id );
	}
}
