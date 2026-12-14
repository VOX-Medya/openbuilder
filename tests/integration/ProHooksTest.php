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

	private function declare_action_class() {
		if ( ! class_exists( 'Obfix_H01_Action', false ) ) {
			eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
				'class Obfix_H01_Action extends \ElementorPro\Modules\Forms\Classes\Action_Base {
					public function get_name() { return "obfix_h01"; }
					public function get_label() { return "OBFIX H01"; }
					public function run( $record, $ajax_handler ) {}
					public function register_settings_section( $form ) {}
					public function on_export( $element ) { return $element; }
				}'
			);
		}
	}

	private function silence_deprecations() {
		$off = '__return_false';
		add_filter( 'deprecated_function_trigger_error', $off );
		add_filter( 'deprecated_hook_trigger_error', $off );
		add_filter( 'deprecated_argument_trigger_error', $off );
		return $off;
	}

	public function test_typed_registrar_callback_registers_action_with_explicit_ids() {
		$this->declare_action_class();
		$calls    = 0;
		$callback = static function ( \ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar $registrar ) use ( &$calls ) {
			++$calls;
			$registrar->register( new Obfix_H01_Action() );
			$registrar->register( new Obfix_H01_Action(), 'obfix_h01_alias' );
			$registrar->register( new Obfix_H01_Action(), 'obfix_h01_alias' );
		};
		add_action( 'elementor_pro/forms/actions/register', $callback );

		$registry = new \OpenBuilder\Widgets\Forms\Actions\Registry();

		remove_action( 'elementor_pro/forms/actions/register', $callback );
		$this->assertSame( 1, $calls );
		$this->assertInstanceOf( \ElementorPro\Core\Utils\Registrar::class, $registry );
		$this->assertInstanceOf( Obfix_H01_Action::class, $registry->get( 'obfix_h01' ) );
		$this->assertInstanceOf( Obfix_H01_Action::class, $registry->get( 'obfix_h01_alias' ) );
		$this->assertNotSame( $registry->get( 'obfix_h01' ), $registry->get( 'obfix_h01_alias' ) );
		$this->assertNull( $registry->get( 'obfix_h01_missing' ) );
		$this->assertTrue( $registry->register( new Obfix_H01_Action(), 'obfix_h01_second' ) );
		$this->assertFalse( $registry->register( new Obfix_H01_Action(), 'obfix_h01_second' ) );
		$this->assertFalse( $registry->register( new \OpenBuilder\Widgets\Forms\Actions\Email() ), 'The built-in id is already taken.' );
		$all = $registry->get();
		$this->assertArrayHasKey( 'email', $all );
		$this->assertArrayHasKey( 'obfix_h01', $all );
		$this->assertSame( $all, $registry->all() );
		$this->assertSame( 'obfix_h01', ( new Obfix_H01_Action() )->get_id() );
	}

	public function test_typed_registrar_callback_registers_field_once() {
		$fields_class = new ReflectionClass( ProHooks::class );
		$registrar    = $fields_class->getProperty( 'fields_registrar' );
		$registered   = $fields_class->getProperty( 'fields_registered' );
		$registrar->setAccessible( true );
		$registered->setAccessible( true );
		$before = array( $registrar->getValue(), $registered->getValue() );
		$registrar->setValue( null, null );
		$registered->setValue( null, false );

		$calls    = 0;
		$seen     = null;
		$callback = static function ( \ElementorPro\Modules\Forms\Registrars\Form_Fields_Registrar $fields ) use ( &$calls, &$seen ) {
			++$calls;
			$seen = $fields;
			$fields->register( new \stdClass(), 'obfix_h01_field' );
			$fields->register( new \stdClass(), 'obfix_h01_field' );
		};
		add_action( 'elementor_pro/forms/fields/register', $callback );

		try {
			$hooks = new ProHooks();
			$hooks->register_fields();
			$hooks->register_fields();
			$this->assertSame( 1, $calls );
			$this->assertSame( ProHooks::fields_registrar(), $seen );
			$this->assertInstanceOf( \ElementorPro\Core\Utils\Registrar::class, $seen );
			$this->assertInstanceOf( \stdClass::class, $seen->get( 'obfix_h01_field' ) );
			$this->assertCount( 1, $seen->get() );
			$this->assertFalse( $seen->register( new \stdClass(), 'obfix_h01_field' ) );
			$this->assertTrue( $seen->register( new \stdClass() ) );
			$this->assertInstanceOf( \stdClass::class, $seen->get( 'stdClass' ) );
		} finally {
			remove_action( 'elementor_pro/forms/fields/register', $callback );
			$registrar->setValue( null, $before[0] );
			$registered->setValue( null, $before[1] );
		}
	}

	public function test_default_submit_actions_filter_uses_the_premium_name() {
		$callback = static function ( $actions ) {
			$actions[] = 'obfix_h01';
			return $actions;
		};
		add_filter( 'elementor_pro/forms/default_submit_actions', $callback );
		$actions = \OpenBuilder\Widgets\Forms\Module::instance()->default_submit_actions();
		remove_filter( 'elementor_pro/forms/default_submit_actions', $callback );

		$this->assertContains( 'email', $actions );
		$this->assertContains( 'obfix_h01', $actions );
		$this->assertNotContains( 'obfix_h01', \OpenBuilder\Widgets\Forms\Module::instance()->default_submit_actions() );
	}

	public function test_deprecated_registration_paths_still_work() {
		$this->declare_action_class();
		$off      = $this->silence_deprecations();
		$calls    = 0;
		$callback = static function ( \ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar $registrar ) use ( &$calls ) {
			++$calls;
			$registrar->register( new Obfix_H01_Action(), 'obfix_h01_legacy' );
		};
		add_action( 'elementor_pro/forms/register_action', $callback );

		try {
			$registry = new \OpenBuilder\Widgets\Forms\Actions\Registry();
			$this->assertSame( 1, $calls );
			$this->assertInstanceOf( Obfix_H01_Action::class, $registry->get( 'obfix_h01_legacy' ) );
		} finally {
			remove_action( 'elementor_pro/forms/register_action', $callback );
		}

		$module = \OpenBuilder\Widgets\Forms\Module::instance();
		try {
			$module->add_form_action( 'obfix_h01_old_api', new Obfix_H01_Action() );
			$this->assertInstanceOf( Obfix_H01_Action::class, $module->get_form_actions( 'obfix_h01_old_api' ) );
			$this->assertSame( $module->actions(), $module->actions_registrar );
			$module->add_form_field_type( 'obfix_h01_old_field', new \stdClass() );
			$this->assertInstanceOf( \stdClass::class, $module->fields_registrar->get( 'obfix_h01_old_field' ) );
		} finally {
			remove_filter( 'deprecated_function_trigger_error', $off );
			remove_filter( 'deprecated_hook_trigger_error', $off );
			remove_filter( 'deprecated_argument_trigger_error', $off );
		}
	}

	public function test_form_submitted_fires_once_under_the_premium_name() {
		$seen     = array();
		$callback = static function ( \ElementorPro\Modules\Forms\Module $module ) use ( &$seen ) {
			$seen[] = $module;
		};
		add_action( 'elementor_pro/forms/form_submitted', $callback );
		add_filter( 'wp_doing_ajax', '__return_true' );
		$previous       = isset( $_POST['action'] ) ? $_POST['action'] : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST['action'] = \OpenBuilder\Widgets\Forms\Ajax_Handler::ACTION;

		try {
			$module = ( new ReflectionClass( \OpenBuilder\Widgets\Forms\Module::class ) )->newInstanceWithoutConstructor();
			$module->register();
			$module->register();
		} finally {
			remove_action( 'elementor_pro/forms/form_submitted', $callback );
			remove_filter( 'wp_doing_ajax', '__return_true' );
			if ( null === $previous ) {
				unset( $_POST['action'] );
			} else {
				$_POST['action'] = $previous;
			}
		}

		$this->assertCount( 1, $seen );
		$this->assertSame( $module, $seen[0] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_layer_stands_down_when_the_premium_add_on_is_active() {
		$active = new ReflectionProperty( ProHooks::class, 'active' );
		$active->setAccessible( true );
		$active->setValue( null, false );
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			define( 'ELEMENTOR_PRO_VERSION', '3.99.0' );
		}

		$hooks = new ProHooks();
		$hooks->register();

		$this->assertFalse( ProHooks::is_active() );
		$this->assertSame( 'x', ProHooks::filter( 'elementor_pro/forms/default_submit_actions', 'x' ) );
		$registry = new \OpenBuilder\Widgets\Forms\Actions\Registry();
		$this->assertNotNull( $registry->get( 'email' ) );
	}
}
