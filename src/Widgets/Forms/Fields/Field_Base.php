<?php
/**
 * Base for form field types.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One field type: how it renders, validates, cleans and processes its value.
 */
abstract class Field_Base {

	/**
	 * Saved field type.
	 *
	 * @return string
	 */
	abstract public function get_type();

	/**
	 * Prints the field control.
	 *
	 * @param array                                $item  Field settings.
	 * @param int                                  $index Field index.
	 * @param \OpenBuilder\Widgets\Forms\Form      $form  Widget.
	 */
	public function render( $item, $index, $form ) {}

	/**
	 * Adjusts a field before it renders (label, wrapper classes).
	 *
	 * @param array                           $item  Field settings.
	 * @param int                             $index Field index.
	 * @param \OpenBuilder\Widgets\Forms\Form $form  Widget.
	 * @return array
	 */
	public function filter_item( $item, $index, $form ) {
		return $item;
	}

	/**
	 * Script handles the field needs on the page.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array();
	}

	/**
	 * Style handles the field needs on the page.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array();
	}

	/**
	 * Enqueues the field assets.
	 */
	public function enqueue_assets() {
		foreach ( $this->get_script_depends() as $handle ) {
			wp_enqueue_script( $handle );
		}
		foreach ( $this->get_style_depends() as $handle ) {
			wp_enqueue_style( $handle );
		}
	}

	/**
	 * Validates one submitted field.
	 *
	 * @param array        $field   Record field.
	 * @param Form_Record  $record  Record.
	 * @param Ajax_Handler $handler Response.
	 */
	public function validation( $field, Form_Record $record, Ajax_Handler $handler ) {}

	/**
	 * Validates the whole record (spam checks).
	 *
	 * @param Form_Record  $record  Record.
	 * @param Ajax_Handler $handler Response.
	 */
	public function validate_record( Form_Record $record, Ajax_Handler $handler ) {}

	/**
	 * Processes one valid field (file uploads).
	 *
	 * @param array        $field   Record field.
	 * @param Form_Record  $record  Record.
	 * @param Ajax_Handler $handler Response.
	 */
	public function process_field( $field, Form_Record $record, Ajax_Handler $handler ) {}

	/**
	 * Runs once after all fields were processed.
	 *
	 * @param Form_Record  $record  Record.
	 * @param Ajax_Handler $handler Response.
	 */
	public function process_record( Form_Record $record, Ajax_Handler $handler ) {}

	/**
	 * Cleans a submitted value.
	 *
	 * @param string $value Value.
	 * @param array  $field Record field.
	 * @return string
	 */
	public function sanitize_field( $value, $field ) {
		return sanitize_text_field( $value );
	}
}
