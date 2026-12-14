<?php
/**
 * AND set of display rules.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\DisplayConditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mirrors the premium `Classes\And_Condition`: every rule must pass; a rule
 * the registry does not know passes.
 */
class And_Condition {

	/**
	 * Registry.
	 *
	 * @var Conditions_Manager
	 */
	private $conditions_manager;

	/**
	 * Rules.
	 *
	 * @var array
	 */
	private $conditions;

	/**
	 * Constructor.
	 *
	 * @param Conditions_Manager $conditions_manager Registry.
	 * @param array              $conditions         Rules.
	 */
	public function __construct( $conditions_manager, $conditions ) {
		$this->conditions_manager = $conditions_manager;
		$this->conditions         = $conditions;
	}

	/**
	 * Whether all rules pass.
	 *
	 * @return bool
	 */
	public function check() {
		foreach ( (array) $this->conditions as $options ) {
			$instance = is_array( $options ) && isset( $options['condition'] ) ? $this->conditions_manager->get_condition( $options['condition'] ) : false;
			if ( $instance && ! $instance->check( $options ) ) {
				return false;
			}
		}
		return true;
	}
}
