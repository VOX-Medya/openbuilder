<?php
/**
 * Form field handling: number fields.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;
use PHPUnit\Framework\TestCase;

/**
 * Number sanitizing and range checks.
 */
class FormsFieldsTest extends TestCase {

	/**
	 * Validates one number field.
	 *
	 * @param mixed $posted   Posted value (null: not posted).
	 * @param array $settings Extra field settings.
	 * @return array Errors by field ID, and the stored value.
	 */
	private function number( $posted, array $settings = array() ) {
		$form    = array(
			'widgetType' => 'form',
			'settings'   => array(
				'form_fields' => array(
					array_merge(
						array(
							'custom_id'   => 'qty',
							'field_type'  => 'number',
							'field_label' => 'Quantity',
						),
						$settings
					),
				),
			),
		);
		$record  = new Form_Record( null === $posted ? array() : array( 'qty' => $posted ), $form );
		$handler = new Ajax_Handler();
		$record->validate( $handler );
		return array( $handler->errors, $record->get_field( null )['qty']['value'] );
	}

	public function test_blank_optional_number_is_not_range_checked_and_stays_blank() {
		list( $errors, $value ) = $this->number( '', array( 'field_min' => '1', 'field_max' => '10' ) );
		$this->assertSame( array(), $errors );
		$this->assertSame( '', $value );

		list( $errors ) = $this->number( null, array( 'field_min' => '1' ) );
		$this->assertSame( array(), $errors );
	}

	public function test_blank_required_number_fails_the_required_check() {
		list( $errors ) = $this->number( '', array( 'required' => 'true' ) );
		$this->assertArrayHasKey( 'qty', $errors );
	}

	public function test_range_is_enforced_and_decimals_are_kept() {
		list( $errors ) = $this->number( '0', array( 'field_min' => '1' ) );
		$this->assertArrayHasKey( 'qty', $errors );

		list( $errors ) = $this->number( '11', array( 'field_max' => '10' ) );
		$this->assertArrayHasKey( 'qty', $errors );

		list( $errors, $value ) = $this->number( '2.5', array( 'field_min' => '1', 'field_max' => '3' ) );
		$this->assertSame( array(), $errors );
		$this->assertSame( '2.5', $value );

		list( $errors ) = $this->number( '10.5', array( 'field_max' => '10' ) );
		$this->assertArrayHasKey( 'qty', $errors, 'A fraction must not be cut down below the maximum.' );
	}

	public function test_zero_is_a_valid_value_and_a_zero_minimum_is_enforced() {
		list( $errors, $value ) = $this->number( '0', array( 'field_min' => '0' ) );
		$this->assertSame( array(), $errors );
		$this->assertSame( '0', $value );

		list( $errors ) = $this->number( '-3', array( 'field_min' => '0' ) );
		$this->assertArrayHasKey( 'qty', $errors );
	}

	public function test_text_in_a_number_field_is_dropped() {
		list( , $value ) = $this->number( 'abc' );
		$this->assertSame( '', $value );
	}
}
