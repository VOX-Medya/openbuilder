<?php
/**
 * Activity Log action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes a form submission entry in the Activity Log plugin.
 */
class Activity_Log extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'activity-log';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Activity Log', 'openbuilder' );
	}

	/**
	 * No settings: the entry is written with the form name only.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form $form Widget.
	 */
	public function register_settings_section( $form ) {}

	/**
	 * {@inheritdoc}
	 */
	public function run( $record, $handler ) {
		if ( ! class_exists( 'AAL_Main' ) || ! function_exists( 'aal_insert_log' ) ) {
			$this->skipped = __( 'Skipped: the Activity Log plugin is not active.', 'openbuilder' );
			return;
		}

		$form_name = (string) $record->get_form_settings( 'form_name' );

		aal_insert_log(
			array(
				'action'         => 'submitted',
				'object_type'    => 'Form',
				'object_subtype' => $form_name,
				'object_id'      => 0,
				'object_name'    => $form_name,
			)
		);
	}
}
