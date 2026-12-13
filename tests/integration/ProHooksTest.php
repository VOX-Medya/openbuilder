<?php
/**
 * Premium add-on hook names, class names and registrars (review finding F02).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Compat\ProHooks;
use PHPUnit\Framework\TestCase;

/**
 * Code written for the premium add-on keeps running.
 */
class ProHooksTest extends TestCase {

	protected function setUp(): void {
		if ( ! ProHooks::is_active() ) {
			$this->markTestSkipped( 'The premium hooks layer is off (module switched off or premium add-on active).' );
		}
	}

	private function record() {
		return new \OpenBuilder\Widgets\Forms\Form_Record(
			array( 'email' => 'visitor@example.test' ),
			array(
				'widgetType' => 'form',
				'settings'   => array(
					'form_name'   => 'OBFIX form',
					'form_fields' => array(
						array(
							'custom_id'   => 'email',
							'field_type'  => 'email',
							'field_label' => 'Email',
						),
					),
				),
			)
		);
	}

	public function test_typed_premium_callback_receives_the_record() {
		$seen     = array();
		$callback = static function ( \ElementorPro\Modules\Forms\Classes\Form_Record $record, \ElementorPro\Modules\Forms\Classes\Ajax_Handler $handler ) use ( &$seen ) {
			$seen[] = $record->get_form_settings( 'form_name' );
			$fields = $record->get( 'fields' );
			$seen[] = $fields['email']['value'];
			$handler->add_response_data( 'obfix', 1 );
		};
		add_action( 'elementor_pro/forms/new_record', $callback, 10, 2 );

		$handler = ( new ReflectionClass( \OpenBuilder\Widgets\Forms\Ajax_Handler::class ) )->newInstanceWithoutConstructor();
		do_action( 'openbuilder/forms/new_record', $this->record(), $handler );

		remove_action( 'elementor_pro/forms/new_record', $callback, 10 );
		$this->assertSame( array( 'OBFIX form', 'visitor@example.test' ), $seen );
	}

	public function test_premium_filter_changes_the_value() {
		$callback = static function ( $message ) {
			return $message . ' [crm]';
		};
		add_filter( 'elementor_pro/forms/wp_mail_message', $callback );
		$this->assertSame( 'Hello [crm]', apply_filters( 'openbuilder/forms/wp_mail_message', 'Hello' ) );
		remove_filter( 'elementor_pro/forms/wp_mail_message', $callback );
		$this->assertSame( 'Hello', apply_filters( 'openbuilder/forms/wp_mail_message', 'Hello' ) );
	}

	public function test_field_type_hooks_fire() {
		$seen     = array();
		$callback = static function ( $field ) use ( &$seen ) {
			$seen[] = $field['id'];
		};
		add_action( 'elementor_pro/forms/validation/email', $callback, 10, 3 );

		$handler = ( new ReflectionClass( \OpenBuilder\Widgets\Forms\Ajax_Handler::class ) )->newInstanceWithoutConstructor();
		$this->record()->validate( $handler );

		remove_action( 'elementor_pro/forms/validation/email', $callback, 10 );
		$this->assertSame( array( 'email' ), $seen );
	}

	public function test_action_written_for_the_premium_add_on_registers() {
		if ( ! class_exists( 'Obfix_Premium_Action', false ) ) {
			eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
				'class Obfix_Premium_Action extends \ElementorPro\Modules\Forms\Classes\Action_Base {
					public function get_name() { return "obfix_action"; }
					public function get_label() { return "OBFIX action"; }
					public function run( $record, $ajax_handler ) {}
					public function register_settings_section( $form ) {}
					public function on_export( $element ) { return $element; }
				}'
			);
		}
		$callback = static function ( $registrar ) {
			$registrar->register( new Obfix_Premium_Action(), 'obfix_action' );
		};
		add_action( 'elementor_pro/forms/actions/register', $callback );

		$registry = new \OpenBuilder\Widgets\Forms\Actions\Registry();

		remove_action( 'elementor_pro/forms/actions/register', $callback );
		$this->assertInstanceOf( \OpenBuilder\Widgets\Forms\Actions\Action_Base::class, $registry->get( 'obfix_action' ) );
	}

	public function test_field_written_for_the_premium_add_on_joins_the_type_list() {
		if ( ! class_exists( 'Obfix_Premium_Field', false ) ) {
			eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
				'class Obfix_Premium_Field extends \ElementorPro\Modules\Forms\Fields\Field_Base {
					public function get_type() { return "obfix_field"; }
					public function get_name() { return "OBFIX field"; }
					public function render( $item, $item_index, $form ) { echo "<input class=\"obfix-field\">"; }
				}'
			);
		}
		$field = new Obfix_Premium_Field();

		$types = apply_filters( 'elementor_pro/forms/field_types', array( 'text' => 'Text' ) );
		$this->assertSame( 'OBFIX field', $types['obfix_field'] );

		ob_start();
		ProHooks::fire( 'elementor_pro/forms/render_field/obfix_field', array(), 0, null );
		$this->assertSame( '<input class="obfix-field">', ob_get_clean() );
		$this->assertSame( 'obfix_field', $field->get_id() );
	}

	public function test_theme_condition_written_for_the_premium_add_on_registers() {
		if ( ! class_exists( '\OpenBuilder\ThemeBuilder\Module' ) || ! \OpenBuilder\Plugin::instance()->modules()->is_active( 'theme-builder' ) ) {
			$this->markTestSkipped( 'Theme builder is off.' );
		}
		if ( ! class_exists( 'Obfix_Premium_Condition', false ) ) {
			eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
				'class Obfix_Premium_Condition extends \ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base {
					public function get_name() { return "obfix_condition"; }
					public function get_label() { return "OBFIX condition"; }
					public function check( $args ) { return true; }
				}'
			);
		}
		$manager = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();
		$manager->get_condition( 'general' )->register_sub_condition( new Obfix_Premium_Condition() );

		$this->assertInstanceOf( Obfix_Premium_Condition::class, $manager->get_condition( 'obfix_condition' ) );
		$this->assertContains( 'obfix_condition', $manager->get_condition( 'general' )->get_sub_conditions() );
	}
}
