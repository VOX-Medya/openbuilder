<?php
/**
 * Base for actions after submit.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One action after submit: its settings section and what it does.
 */
abstract class Action_Base {

	/**
	 * Why the last run did nothing, for the submissions log.
	 *
	 * @var string
	 */
	public $skipped = '';

	/**
	 * Saved action name (in `submit_actions`).
	 *
	 * @return string
	 */
	abstract public function get_name();

	/**
	 * Registrar ID, which defaults to the saved action name.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->get_name();
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Runs the action. Throw to report a failure.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record  $record  Record.
	 * @param \OpenBuilder\Widgets\Forms\Ajax_Handler $handler Response.
	 */
	abstract public function run( $record, $handler );

	/**
	 * Adds the settings section to the form widget.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form $form Widget.
	 */
	abstract public function register_settings_section( $form );

	/**
	 * Strips secrets from an exported element.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	public function on_export( $element ) {
		return $element;
	}

	/**
	 * Opens the settings section, shown when the action is selected.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form $form  Widget.
	 * @param string                          $id    Section ID.
	 * @param string                          $label Label.
	 */
	protected function start_section( $form, $id, $label ) {
		$form->start_controls_section(
			$id,
			array(
				'label'     => $label,
				'condition' => array( 'submit_actions' => $this->get_name() ),
			)
		);
	}

	/**
	 * Adds a plain text setting.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form $form  Widget.
	 * @param string                          $id    Control ID.
	 * @param string                          $label Label.
	 * @param array                           $extra Extra arguments.
	 */
	protected function text( $form, $id, $label, $extra = array() ) {
		$form->add_control(
			$id,
			array_merge(
				array(
					'label'   => $label,
					'type'    => \Elementor\Controls_Manager::TEXT,
					'ai'      => array( 'active' => false ),
					'dynamic' => array( 'active' => true ),
				),
				$extra
			)
		);
	}
}
