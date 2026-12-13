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
 * Single view of a post that has the given term.
 */
class In_Taxonomy extends Condition {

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
		return 'in_' . $this->taxonomy->name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		/* translators: %s: singular taxonomy label. */
		return sprintf( __( 'In %s', 'openbuilder' ), $this->taxonomy->labels->singular_name );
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
	 * {@inheritdoc}
	 *
	 * @param array $args `id` of a term.
	 */
	public function check( $args ) {
		$id = isset( $args['id'] ) ? (int) $args['id'] : 0;
		return is_singular() && has_term( $id, $this->taxonomy->name );
	}
}
