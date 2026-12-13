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
 * Archive of a taxonomy, optionally one term.
 */
class Taxonomy extends Condition {

	/**
	 * Taxonomy object.
	 *
	 * @var \WP_Taxonomy
	 */
	protected $taxonomy;

	/**
	 * Constructor.
	 *
	 * @param \WP_Taxonomy $taxonomy Taxonomy.
	 */
	public function __construct( $taxonomy ) {
		$this->taxonomy = $taxonomy;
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
		return $this->taxonomy->name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return $this->taxonomy->label;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id_object() {
		return 'term';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id_query() {
		return array( 'taxonomy' => $this->taxonomy->name );
	}

	/**
	 * Whether the queried object is a term of this taxonomy.
	 *
	 * @return bool
	 */
	protected function is_term() {
		$current = get_queried_object();
		return ( $current && isset( $current->taxonomy ) && $this->taxonomy->name === $current->taxonomy );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of a term, or 0 for any term.
	 */
	public function check( $args ) {
		$id       = isset( $args['id'] ) ? (int) $args['id'] : 0;
		$taxonomy = $this->get_name();

		if ( 'category' === $taxonomy ) {
			return is_category( $id );
		}

		if ( 'post_tag' === $taxonomy ) {
			return is_tag( $id );
		}

		return is_tax( $taxonomy, $id );
	}
}
