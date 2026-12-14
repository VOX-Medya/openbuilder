<?php
/**
 * OR set of display rule groups.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\DisplayConditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mirrors the premium `Classes\Or_Condition`: any AND group may pass; no
 * groups pass.
 */
class Or_Condition {

	/**
	 * AND groups.
	 *
	 * @var And_Condition[]
	 */
	private $and_conditions;

	/**
	 * Constructor.
	 *
	 * @param Conditions_Manager $conditions_manager Registry.
	 * @param array              $sets               Groups of rules.
	 */
	public function __construct( $conditions_manager, $sets ) {
		$this->and_conditions = array();
		foreach ( (array) $sets as $set ) {
			$this->and_conditions[] = new And_Condition( $conditions_manager, $set );
		}
	}

	/**
	 * Whether any group passes.
	 *
	 * @return bool
	 */
	public function check() {
		if ( empty( $this->and_conditions ) ) {
			return true;
		}
		foreach ( $this->and_conditions as $condition ) {
			if ( $condition->check() ) {
				return true;
			}
		}
		return false;
	}
}
