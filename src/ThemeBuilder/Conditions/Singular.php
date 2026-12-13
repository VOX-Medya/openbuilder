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
 * Any single view, including 404.
 */
class Singular extends Condition {

	/**
	 * Nested condition names.
	 *
	 * @var string[]
	 */
	protected $sub_conditions = array( 'front_page' );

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
		return 60;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'singular';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Singular', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all_label() {
		return __( 'All Singular', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_sub_conditions() {
		$post_types               = ConditionsManager::public_post_types();
		$post_types['attachment'] = get_post_type_object( 'attachment' )->label;

		foreach ( array_keys( $post_types ) as $post_type ) {
			$this->add_sub_condition( new Post( $post_type ) );
		}

		$this->sub_conditions[] = 'child_of';
		$this->sub_conditions[] = 'any_child_of';
		$this->sub_conditions[] = 'by_author';
		$this->sub_conditions[] = 'not_found404';
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		return ( is_singular() && ! is_embed() ) || is_404() || ConditionsManager::is_missing_term_or_author_archive();
	}
}
