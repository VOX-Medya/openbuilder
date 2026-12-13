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
 * Entire site.
 */
class General extends Condition {

	/**
	 * Nested condition names.
	 *
	 * @var string[]
	 */
	protected $sub_conditions = array( 'archive', 'singular' );

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'general';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'general';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'General', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all_label() {
		return __( 'Entire Site', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		return true;
	}
}
