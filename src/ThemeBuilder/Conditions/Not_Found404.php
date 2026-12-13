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
 * The 404 page, also used for archives of terms or authors that do not exist.
 */
class Not_Found404 extends Condition {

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
		return 20;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'not_found404';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( '404 Page', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		return is_404() || ConditionsManager::is_missing_term_or_author_archive();
	}
}
