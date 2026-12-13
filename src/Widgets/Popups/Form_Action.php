<?php
/**
 * Form action that opens or closes a popup after a successful submission.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups;

use Elementor\Controls_Manager;
use OpenBuilder\Widgets\Forms\Actions\Action_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "popup" action of the form widget. Settings: `popup_action`,
 * `popup_action_popup_id`, `popup_action_do_not_show_again`.
 */
class Form_Action extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'popup';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Popup', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_popup', $this->get_label() );

		$form->add_control(
			'popup_action',
			array(
				'label'   => __( 'Action', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''      => __( 'Choose', 'openbuilder' ),
					'open'  => __( 'Open a popup', 'openbuilder' ),
					'close' => __( 'Close this popup', 'openbuilder' ),
				),
			)
		);

		$form->add_control(
			'popup_action_popup_id',
			array(
				'label'        => __( 'Popup', 'openbuilder' ),
				'type'         => Module::query_control_type(),
				'label_block'  => true,
				'autocomplete' => Module::popup_autocomplete(),
				'condition'    => array( 'popup_action' => 'open' ),
			)
		);

		$form->add_control(
			'popup_action_do_not_show_again',
			array(
				'label'     => __( 'Never show it again', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'popup_action' => 'close' ),
			)
		);

		$form->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	public function on_export( $element ) {
		unset(
			$element['settings']['popup_action'],
			$element['settings']['popup_action_popup_id'],
			$element['settings']['popup_action_do_not_show_again']
		);
		return $element;
	}

	/**
	 * Adds `popup` to the response; the browser opens or closes it.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record  $record  Record.
	 * @param \OpenBuilder\Widgets\Forms\Ajax_Handler $handler Response.
	 */
	public function run( $record, $handler ) {
		$action = $record->get_form_settings( 'popup_action' );
		if ( empty( $action ) ) {
			return;
		}

		$data = array( 'action' => $action );

		if ( 'open' === $action ) {
			$popup_id = $record->get_form_settings( 'popup_action_popup_id' );
			if ( empty( $popup_id ) ) {
				return;
			}
			$data['id'] = $popup_id;
		} else {
			$data['do_not_show_again'] = $record->get_form_settings( 'popup_action_do_not_show_again' );
		}

		$handler->add_response_data( 'popup', $data );
	}

	/**
	 * Puts the popup a form opens on the page, ready to show.
	 *
	 * @param array $settings Form settings.
	 */
	public static function print_popup_for_form( $settings ) {
		if ( empty( $settings['submit_actions'] ) || ! is_array( $settings['submit_actions'] ) || ! in_array( 'popup', $settings['submit_actions'], true ) ) {
			return;
		}
		if ( empty( $settings['popup_action'] ) || 'open' !== $settings['popup_action'] || empty( $settings['popup_action_popup_id'] ) ) {
			return;
		}
		Module::add_popup_to_location( $settings['popup_action_popup_id'] );
	}
}
