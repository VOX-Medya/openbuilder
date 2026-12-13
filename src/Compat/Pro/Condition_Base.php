<?php
/**
 * Base class for theme conditions written for the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro;

use OpenBuilder\ThemeBuilder\Conditions\Condition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base`.
 * A condition built on it is added with
 * `$manager->get_condition( 'general' )->register_sub_condition( new My_Condition() )`
 * on `elementor/theme/register_conditions`.
 */
abstract class Condition_Base extends Condition {

	/**
	 * Constructor.
	 *
	 * @param array $data Unused, kept for the premium signature.
	 */
	public function __construct( array $data = array() ) {
		unset( $data );
	}

	/**
	 * Condition group.
	 *
	 * @return string
	 */
	public static function get_type() {
		return 'general';
	}

	/**
	 * Name with the type, as the premium add-on builds it.
	 *
	 * @return string
	 */
	public function get_unique_name() {
		return 'condition_' . $this->get_name();
	}
}
