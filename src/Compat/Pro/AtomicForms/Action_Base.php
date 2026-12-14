<?php
/**
 * Base of an atomic form action written for the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\AtomicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\AtomicForm\Actions\Action_Base`: custom actions extend it, register an instance
 * on `elementor_pro/atomic_forms/actions/register` and run after the form is submitted.
 */
abstract class Action_Base {

	/**
	 * Action type, the value the form's "actions after submit" holds (for example `my-crm`).
	 *
	 * @return string
	 */
	abstract public function get_type(): string;

	/**
	 * Runs the action.
	 *
	 * @param array $form_data       Sanitized values by field ID.
	 * @param array $widget_settings The form's settings.
	 * @param array $context         post_id, form_id, form_name, action_type, submission_id (once collected) and more.
	 * @return array `status` (success or failed) with `message` or `error`; an optional `log` goes to the action log only.
	 */
	abstract public function execute( array $form_data, array $widget_settings, array $context ): array;

	/**
	 * Validates the form's settings for this action.
	 *
	 * @param array $widget_settings Settings.
	 * @return bool|\WP_Error
	 */
	protected function validate_settings( array $widget_settings ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Part of the premium class contract; subclasses use the settings.
		return true;
	}

	/**
	 * A success result.
	 *
	 * @param string $message         Message.
	 * @param array  $additional_data Extra values.
	 * @return array
	 */
	protected function success( string $message, array $additional_data = array() ): array {
		return array_merge(
			array(
				'status'  => 'success',
				'message' => $message,
			),
			$additional_data
		);
	}

	/**
	 * A failure result.
	 *
	 * @param string $error           Error.
	 * @param array  $additional_data Extra values.
	 * @return array
	 */
	protected function failure( string $error, array $additional_data = array() ): array {
		return array_merge(
			array(
				'status' => 'failed',
				'error'  => $error,
			),
			$additional_data
		);
	}
}
