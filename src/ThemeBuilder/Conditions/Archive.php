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
 * Any archive, the blog page and search results.
 */
class Archive extends Condition {

	/**
	 * Nested condition names.
	 *
	 * @var string[]
	 */
	protected $sub_conditions = array( 'author', 'date', 'search' );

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
		return 80;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'archive';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Archives', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all_label() {
		return __( 'All Archives', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_sub_conditions() {
		foreach ( ConditionsManager::public_post_types() as $post_type => $label ) {
			if ( ! get_post_type_archive_link( $post_type ) ) {
				continue;
			}
			$this->add_sub_condition( new Post_Type_Archive( $post_type ) );
		}
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		$is_archive = is_archive() || is_home() || is_search();

		// Shop pages are handled by the WooCommerce templates.
		if ( $is_archive && class_exists( 'woocommerce' ) && function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			$is_archive = false;
		}

		if ( $is_archive && ( is_404() || ConditionsManager::is_missing_term_or_author_archive() ) ) {
			$is_archive = false;
		}

		return $is_archive;
	}
}
