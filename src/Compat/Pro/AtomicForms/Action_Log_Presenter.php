<?php
/**
 * Name and label of an action in the submission action log.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\AtomicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\AtomicForm\Actions\Action_Log_Presenter`.
 */
class Action_Log_Presenter {

	/**
	 * Name.
	 *
	 * @var string
	 */
	private $name;

	/**
	 * Label.
	 *
	 * @var string
	 */
	private $label;

	/**
	 * Constructor.
	 *
	 * @param string $name  Action type.
	 * @param string $label Label shown in the log.
	 */
	public function __construct( string $name, string $label ) {
		$this->name  = $name;
		$this->label = $label;
	}

	/**
	 * Action type.
	 *
	 * @return string
	 */
	public function get_name() {
		return $this->name;
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return $this->label;
	}
}
