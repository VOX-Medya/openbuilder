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
 * Single view of a post of one type written by the given author.
 */
class Post_Type_By_Author extends Condition {

	/**
	 * Post type object.
	 *
	 * @var \WP_Post_Type
	 */
	protected $post_type;

	/**
	 * Constructor.
	 *
	 * @param \WP_Post_Type $post_type Post type.
	 */
	public function __construct( $post_type ) {
		$this->post_type = $post_type;
	}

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
		return $this->post_type->name . '_by_author';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		/* translators: %s: post type label. */
		return sprintf( __( '%s By Author', 'openbuilder' ), $this->post_type->label );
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
		return is_singular( $this->post_type->name ) && (string) get_post_field( 'post_author' ) === $id;
	}
}
