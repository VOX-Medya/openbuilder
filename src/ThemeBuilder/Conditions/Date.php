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
 * Date archives.
 */
class Date extends Condition {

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
		return 'date';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Date Archive', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		return is_date();
	}
}
