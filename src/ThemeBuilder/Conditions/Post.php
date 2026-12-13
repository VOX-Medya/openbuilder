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
 * Single view of one post type, optionally one post.
 */
class Post extends Condition {

	/**
	 * Post type object.
	 *
	 * @var \WP_Post_Type
	 */
	protected $post_type;

	/**
	 * Constructor.
	 *
	 * @param string $post_type Post type name.
	 */
	public function __construct( $post_type ) {
		$this->post_type = get_post_type_object( $post_type );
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
		return $this->post_type->name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return $this->post_type->labels->singular_name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all_label() {
		return $this->post_type->label;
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
		return array( 'post_type' => $this->post_type->name );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_sub_conditions() {
		foreach ( ConditionsManager::nav_taxonomies( $this->post_type->name ) as $taxonomy ) {
			$this->add_sub_condition( new In_Taxonomy( $taxonomy ) );

			if ( $taxonomy->hierarchical ) {
				$this->add_sub_condition( new In_Sub_Term( $taxonomy ) );
			}
		}

		$this->add_sub_condition( new Post_Type_By_Author( $this->post_type ) );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of a post, or empty for any post of this type.
	 */
	public function check( $args ) {
		if ( isset( $args['id'] ) ) {
			$id = (int) $args['id'];
			if ( $id ) {
				return is_singular() && get_queried_object_id() === $id;
			}
		}

		return is_singular( $this->post_type->name );
	}
}
