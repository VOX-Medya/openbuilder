<?php
/**
 * Atomic form posts are checked against the saved fields before any action runs.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * Required fields, email and number types and the choices of select, radio and checkbox fields.
 */
class FormsAtomicValidationTest extends TestCase {

	/**
	 * Page that holds the form.
	 *
	 * @var int
	 */
	private $page = 0;

	/**
	 * Emails handed to wp_mail.
	 *
	 * @var int
	 */
	private $mails = 0;

	protected function setUp(): void {
		$this->mails = 0;
		add_filter( 'pre_wp_mail', array( $this, 'count_mail' ), 10, 2 );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'count_mail' ), 10 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		if ( $this->page ) {
			wp_delete_post( $this->page, true );
		}
		$_POST = array();
		wp_set_current_user( 0 );
	}

	public function count_mail( $pre, $atts ) {
		++$this->mails;
		return true;
	}

	public function die_handler() {
		return function () {
			throw new RuntimeException( 'wp_die' );
		};
	}

	private static function prop( $type, $value ) {
		return array(
			'$$type' => $type,
			'value'  => $value,
		);
	}

	private function field( $id, $widget, array $settings ) {
		$props = array();
		foreach ( $settings as $key => $value ) {
			if ( is_bool( $value ) ) {
				$props[ $key ] = self::prop( 'boolean', $value );
			} else {
				$props[ $key ] = self::prop( 'string', $value );
			}
		}
		return array(
			'id'         => $id,
			'elType'     => 'widget',
			'widgetType' => $widget,
			'settings'   => $props,
			'elements'   => array(),
			'version'    => '0.0',
		);
	}

	/**
	 * Saves a form page and posts to it.
	 *
	 * @param array $fields Field elements.
	 * @param array $posted Posted fields (id => value, or id => array( value, name )).
	 * @return array The JSON answer.
	 */
	private function submit( array $fields, array $posted ) {
		$this->mails = 0;
		if ( $this->page ) {
			wp_delete_post( $this->page, true );
		}
		$this->page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBATOMIC form',
			)
		);
		update_post_meta( $this->page, '_elementor_edit_mode', 'builder' );
		$form = array(
			'id'         => 'frm1234',
			'elType'     => 'widget',
			'widgetType' => 'e-form',
			'settings'   => array(
				'actions-after-submit' => self::prop( 'string-array', array( self::prop( 'string', 'email' ) ) ),
			),
			'elements'   => $fields,
			'version'    => '0.0',
		);
		update_post_meta( $this->page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );

		$rows = array();
		foreach ( $posted as $id => $value ) {
			$value = (array) $value;
			$rows[] = array(
				'id'    => $id,
				'type'  => isset( $value[1] ) ? $value[1] : 'text',
				'label' => 'Field ' . $id,
				'name'  => $id,
				'value' => $value[0],
			);
		}
		$_POST = array(
			'action'      => 'elementor_pro_atomic_forms_send_form',
			'_nonce'      => wp_create_nonce( 'elementor_pro_atomic_forms_send_form' ),
			'post_id'     => (string) $this->page,
			'form_id'     => 'frm1234',
			'form_name'   => 'Test',
			'form_fields' => wp_slash( $rows ),
		);

		ob_start();
		try {
			( new \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler() )->send();
		} catch ( RuntimeException $e ) {
			unset( $e );
		}
		return json_decode( ob_get_clean(), true );
	}

	public function test_a_post_without_a_required_field_runs_no_action() {
		$answer = $this->submit(
			array(
				$this->field( 'mail1', 'e-form-input', array( 'type' => 'email' ) ),
				$this->field( 'cons1', 'e-form-checkbox', array( 'required' => true, 'value' => 'yes' ) ),
			),
			array(
				'mail1' => 'ada@example.com',
				'cons1' => array( '', 'checkbox' ),
			)
		);
		$this->assertFalse( $answer['success'] );
		$this->assertStringContainsString( 'required', $answer['data']['message'] );
		$this->assertSame( 0, $this->mails );
	}

	public function test_a_required_field_that_was_left_out_of_the_post_is_refused() {
		$answer = $this->submit(
			array(
				$this->field( 'mail1', 'e-form-input', array( 'type' => 'email', 'required' => true ) ),
				$this->field( 'text1', 'e-form-input', array() ),
			),
			array( 'text1' => 'hello' )
		);
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );
	}

	public function test_a_complete_post_goes_through_to_the_actions() {
		$answer = $this->submit(
			array(
				$this->field( 'mail1', 'e-form-input', array( 'type' => 'email', 'required' => true ) ),
				$this->field( 'cons1', 'e-form-checkbox', array( 'required' => true, 'value' => 'yes' ) ),
				$this->field( 'sel1', 'e-form-select', array() ),
			),
			array(
				'mail1' => 'ada@example.com',
				'cons1' => array( 'yes', 'checkbox' ),
				'sel1'  => array( '', 'select' ),
			)
		);
		$this->assertSame( 1, $this->mails );
		$this->assertTrue( $answer['success'] );
	}

	public function test_wrong_email_and_number_values_are_refused() {
		$answer = $this->submit( array( $this->field( 'mail1', 'e-form-input', array( 'type' => 'email' ) ) ), array( 'mail1' => 'not-an-address' ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );

		$answer = $this->submit( array( $this->field( 'num1', 'e-form-input', array( 'type' => 'number' ) ) ), array( 'num1' => 'abc' ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );
	}

	public function test_a_value_that_is_not_a_saved_choice_is_refused() {
		$options = array(
			array( 'key' => 'Red', 'value' => 'red' ),
			array( 'key' => 'Blue', 'value' => '' ),
		);
		$select  = $this->field( 'sel1', 'e-form-select', array() );
		$select['settings']['options'] = self::prop(
			'options',
			array_map(
				function ( $option ) {
					return self::prop( 'key-value', array( 'key' => self::prop( 'string', $option['key'] ), 'value' => self::prop( 'string', $option['value'] ) ) );
				},
				$options
			)
		);

		$answer = $this->submit( array( $select ), array( 'sel1' => array( 'green', 'select' ) ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );

		$answer = $this->submit( array( $select ), array( 'sel1' => array( 'Blue', 'select' ) ) );
		$this->assertTrue( $answer['success'], 'A choice without a value posts its label.' );

		$radio_a = $this->field( 'rad1', 'e-form-radio-button', array( 'name' => 'size', 'value' => 'small', 'required' => true ) );
		$radio_b = $this->field( 'rad2', 'e-form-radio-button', array( 'name' => 'size', 'value' => 'large' ) );
		$answer  = $this->submit( array( $radio_a, $radio_b ), array( 'rad2' => array( 'huge', 'radio' ) ) );
		$this->assertFalse( $answer['success'] );

		$answer = $this->submit( array( $radio_a, $radio_b ), array( 'rad1' => array( '', 'radio' ) ) );
		$this->assertFalse( $answer['success'], 'A required group with nothing chosen.' );

		$answer = $this->submit( array( $radio_a, $radio_b ), array( 'rad2' => array( 'large', 'radio' ) ) );
		$this->assertTrue( $answer['success'] );
	}

	public function test_a_list_posted_for_a_single_value_field_is_refused() {
		$answer = $this->submit( array( $this->field( 'mail1', 'e-form-input', array( 'type' => 'email' ) ) ), array( 'mail1' => array( array( 'not-an-address', 'ada@example.com' ), 'email' ) ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );

		$answer = $this->submit( array( $this->field( 'num1', 'e-form-input', array( 'type' => 'number' ) ) ), array( 'num1' => array( array( 'x' ), 'number' ) ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );
	}

	public function test_every_member_of_a_choice_group_is_checked() {
		$a = $this->field( 'chk1', 'e-form-checkbox', array( 'name' => 'tags', 'value' => 'one' ) );
		$b = $this->field( 'chk2', 'e-form-checkbox', array( 'name' => 'tags', 'value' => 'two' ) );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( 'bogus', 'checkbox' ), 'chk2' => array( 'two', 'checkbox' ) ) );
		$this->assertFalse( $answer['success'], 'An invalid first value must not hide behind a valid later one.' );
		$this->assertSame( 0, $this->mails );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( 'one', 'checkbox' ), 'chk2' => array( 'two', 'checkbox' ) ) );
		$this->assertTrue( $answer['success'] );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( 'one, two', 'checkbox' ) ) );
		$this->assertTrue( $answer['success'] );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( array( 'one', 'nope' ), 'checkbox' ) ) );
		$this->assertFalse( $answer['success'], 'Every element of a posted list is checked.' );
	}

	public function test_a_radio_group_takes_at_most_one_value() {
		$a = $this->field( 'rad1', 'e-form-radio-button', array( 'name' => 'size', 'value' => 'small' ) );
		$b = $this->field( 'rad2', 'e-form-radio-button', array( 'name' => 'size', 'value' => 'large' ) );

		$answer = $this->submit( array( $a, $b ), array( 'rad1' => array( 'small', 'radio' ), 'rad2' => array( 'large', 'radio' ) ) );
		$this->assertFalse( $answer['success'] );

		$answer = $this->submit( array( $a, $b ), array( 'rad1' => array( 'small, large', 'radio' ) ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );
	}

	public function test_choices_that_contain_commas_do_not_make_every_value_valid() {
		$a = $this->field( 'chk1', 'e-form-checkbox', array( 'name' => 'tags', 'value' => 'red, green' ) );
		$b = $this->field( 'chk2', 'e-form-checkbox', array( 'name' => 'tags', 'value' => 'blue' ) );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( 'anything at all', 'checkbox' ) ) );
		$this->assertFalse( $answer['success'] );
		$this->assertSame( 0, $this->mails );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( 'red, green, blue', 'checkbox' ) ) );
		$this->assertTrue( $answer['success'] );

		$answer = $this->submit( array( $a, $b ), array( 'chk1' => array( 'red, green, nope', 'checkbox' ) ) );
		$this->assertFalse( $answer['success'] );
	}
}
