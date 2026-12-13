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
 * Archive of one post type, with its taxonomies nested under it.
 */
class Post_Type_Archive extends Condition {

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
		return $this->post_type->name . '_archive';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		/* translators: %s: post type label. */
		return sprintf( __( '%s Archive', 'openbuilder' ), $this->post_type->label );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_sub_conditions() {
		foreach ( ConditionsManager::nav_taxonomies( $this->post_type->name ) as $taxonomy ) {
			$this->add_sub_condition( new Taxonomy( $taxonomy ) );

			if ( ! $taxonomy->hierarchical ) {
				continue;
			}

			$this->add_sub_condition( new Child_Of_Term( $taxonomy ) );
			$this->add_sub_condition( new Any_Child_Of_Term( $taxonomy ) );
		}
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		return is_post_type_archive( $this->post_type->name ) || ( 'post' === $this->post_type->name && is_home() );
	}
}
