<?php
/**
 * Base class for element display conditions written for the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\DisplayConditions;

use Elementor\Controls_Stack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\DisplayConditions\Conditions\Base\Condition_Base`.
 * A rule declares its label, group and controls (`get_options()`); the
 * saved rule is passed to `check()` with one key per control and the rule
 * name under `condition`.
 */
abstract class Condition_Base extends Controls_Stack {

	/**
	 * Isolation adapter the premium add-on hands to its own rules. Third
	 * party rules get none.
	 *
	 * @var object|null
	 */
	protected $wordpress_adapter;

	/**
	 * Constructor.
	 *
	 * @param array $data Settings; the premium registry passes its adapter last.
	 */
	public function __construct( array $data = array() ) {
		$this->wordpress_adapter = array_pop( $data );
		parent::__construct( $data );
	}

	/**
	 * Label shown in the rule list.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Adds the rule's controls with `add_control()`.
	 *
	 * @return mixed
	 */
	abstract public function get_options();

	/**
	 * Group of the rule in the picker.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'other';
	}

	/**
	 * Whether the rule passes.
	 *
	 * @param array $args Saved rule.
	 * @return bool
	 */
	public function check( $args ) {
		unset( $args );
		return true;
	}

	/**
	 * Registers the controls inside one section.
	 */
	protected function register_controls() {
		$this->start_controls_section( '__settings' );
		$this->get_options();
		$this->end_controls_section();
	}

	/**
	 * Config with label and group, as the premium add-on sends it.
	 *
	 * @return array
	 */
	protected function get_initial_config() {
		$config = parent::get_initial_config();

		$config['label'] = $this->get_label();
		$config['group'] = $this->get_group();

		return $config;
	}
}
