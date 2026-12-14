<?php
/**
 * Element display condition registration API (package H05).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Effects\Display_Conditions;
use OpenBuilder\Widgets\Effects\Display_Conditions_Checker;
use PHPUnit\Framework\TestCase;

/**
 * A rule and a group written for the premium add-on register through typed
 * callbacks, reach the editor schema and run when an element renders.
 */
class DisplayConditionHooksTest extends TestCase {

	/**
	 * Callbacks added by a test: array( hook, callback ).
	 *
	 * @var array
	 */
	private $added = array();

	protected function setUp(): void {
		if ( ! ProHooks::is_active() || ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Compatibility layer not running.' );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$this->reset_registry();
		$this->set_editor_controls( false );
		$this->declare_classes();
	}

	protected function tearDown(): void {
		foreach ( $this->added as $item ) {
			remove_action( $item[0], $item[1], 10 );
		}
		wp_set_current_user( 0 );
		$this->reset_registry();
		$this->set_editor_controls( null );
	}

	/**
	 * Elementor drops control labels and options on the front end; the
	 * editor schema is built in the editor, so the test behaves like it.
	 *
	 * @param bool|null $frontend Value of the front end flag, null to reset.
	 */
	private function set_editor_controls( $frontend ) {
		$property = new ReflectionProperty( \Elementor\Core\Frontend\Performance::class, 'is_frontend' );
		$property->setAccessible( true );
		$property->setValue( null, $frontend );
	}

	/**
	 * Forgets the registry so the next use fires the hooks again.
	 */
	private function reset_registry() {
		$property = new ReflectionProperty( ProHooks::class, 'display_conditions' );
		$property->setAccessible( true );
		$property->setValue( null, null );
	}

	/**
	 * Adds a hook callback that tearDown removes.
	 *
	 * @param string   $hook     Hook.
	 * @param callable $callback Callback.
	 */
	private function hook( $hook, $callback ) {
		add_action( $hook, $callback, 10, 1 );
		$this->added[] = array( $hook, $callback );
	}

	/**
	 * Declares add-on classes the way an add-on file would.
	 */
	private function declare_classes() {
		if ( class_exists( 'Obfix_H05_Condition', false ) ) {
			return;
		}
		eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
			'class Obfix_H05_Condition extends \ElementorPro\Modules\DisplayConditions\Conditions\Base\Condition_Base {
				public static $calls = 0;
				public function get_name() { return "obfix_h05_plan"; }
				public function get_label() { return "OBFIX plan"; }
				public function get_group() { return "obfix_h05"; }
				public function get_options() {
					$this->add_control( "comparator", array( "type" => "select", "label" => "Comparator", "options" => array( "is" => "Is", "is_not" => "Is not" ), "default" => "is" ) );
					$this->add_control( "plan", array( "type" => "select", "label" => "Plan", "options" => array( "gold" => "Gold", "silver" => "Silver" ), "default" => "gold" ) );
					$this->add_control( "slide", array( "type" => "slider", "label" => "Unsupported" ) );
				}
				public function check( $args ) {
					++self::$calls;
					$has = is_user_logged_in() && "gold" === $args["plan"];
					return "is_not" === $args["comparator"] ? ! $has : $has;
				}
			}'
		);
		eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
			'class Obfix_H05_Broken extends \ElementorPro\Modules\DisplayConditions\Conditions\Base\Condition_Base {
				public function get_name() { return "obfix_h05_broken"; }
				public function get_label() { return "Broken"; }
				public function get_group() { return "no_such_group"; }
				public function get_options() {}
				public function check( $args ) { throw new \RuntimeException( "boom" ); }
			}'
		);
		eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
			'class Obfix_H05_Typed {
				public static $groups = 0;
				public static $registered = 0;
				public static function groups( \ElementorPro\Modules\DisplayConditions\Classes\Conditions_Manager $manager ) {
					++self::$groups;
					$manager->add_group( "obfix_h05", array( "label" => "OBFIX group" ) );
					$manager->add_group( "page", array( "label" => "Hijacked" ) );
				}
				public static function register( \ElementorPro\Modules\DisplayConditions\Classes\Conditions_Manager $manager ) {
					++self::$registered;
					$manager->register_condition_instance( new Obfix_H05_Condition() );
					$manager->register_condition_instance( new Obfix_H05_Condition() );
					$manager->register_condition_instance( new Obfix_H05_Broken() );
				}
			}'
		);
	}

	/**
	 * Registers the typed callbacks.
	 */
	private function register_add_on() {
		Obfix_H05_Typed::$groups     = 0;
		Obfix_H05_Typed::$registered = 0;
		$this->hook( 'elementor/display_conditions/register_groups', array( 'Obfix_H05_Typed', 'groups' ) );
		$this->hook( 'elementor/display_conditions/register', array( 'Obfix_H05_Typed', 'register' ) );
	}

	/**
	 * Creates a subscriber.
	 *
	 * @return int
	 */
	private function make_user() {
		return wp_insert_user(
			array(
				'user_login' => 'obfix_h05_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'role'       => 'subscriber',
			)
		);
	}

	/**
	 * Editor schema as the editor receives it.
	 *
	 * @return array
	 */
	private function schema() {
		$method = new ReflectionMethod( Display_Conditions::class, 'editor_schema' );
		$method->setAccessible( true );
		return $method->invoke( new Display_Conditions() );
	}

	public function test_typed_callbacks_fire_once_and_registration_rules_hold() {
		$this->register_add_on();
		$manager = ProHooks::display_conditions();
		ProHooks::display_conditions();

		$this->assertSame( 1, Obfix_H05_Typed::$registered, 'The register hook fires once.' );
		$this->assertInstanceOf( \ElementorPro\Modules\DisplayConditions\Classes\Conditions_Manager::class, $manager );
		$this->assertInstanceOf( \ElementorPro\Modules\DisplayConditions\Conditions\Base\Condition_Base::class, $manager->get_condition( 'obfix_h05_plan' ) );
		$this->assertFalse( $manager->register_condition_instance( new Obfix_H05_Condition() ), 'A second registration is refused.' );

		$config = $manager->get_conditions_config();
		$manager->get_conditions_config();
		$this->assertSame( 1, Obfix_H05_Typed::$groups, 'The group hook fires once.' );
		$this->assertSame( 'OBFIX group', $config['groups']['obfix_h05']['label'] );
		$this->assertNotSame( 'Hijacked', $config['groups']['page']['label'], 'An existing group is kept.' );
		$this->assertSame( 'other', array_key_last( $config['groups'] ) );
		$this->assertSame( 'OBFIX plan', $config['conditions']['obfix_h05_plan']['label'] );
		$this->assertSame( 'obfix_h05', $config['conditions']['obfix_h05_plan']['group'] );
	}

	public function test_names_that_clash_or_are_malformed_are_refused() {
		$manager = ProHooks::display_conditions();
		foreach ( array( 'login_status', 'ob_device', 'bad name', '' ) as $name ) {
			$condition = new class( $name ) extends \ElementorPro\Modules\DisplayConditions\Conditions\Base\Condition_Base {
				private $id;
				public function __construct( $id ) {
					$this->id = $id;
					parent::__construct();
				}
				public function get_name() {
					return $this->id;
				}
				public function get_label() {
					return 'x';
				}
				public function get_options() {}
			};
			$this->assertFalse( $manager->register_condition_instance( $condition ), "'$name' must be refused." );
		}
	}

	public function test_editor_schema_carries_the_group_rule_and_its_select_control() {
		$this->register_add_on();
		$schema = $this->schema();

		$groups = wp_list_pluck( $schema['groups'], 'label', 'value' );
		$this->assertSame( 'OBFIX group', $groups['obfix_h05'] );
		$this->assertSame( 'other', array_key_last( $groups ), 'Other stays last.' );
		$this->assertArrayHasKey( 'login_status', array_column( $schema['conditions'], null, 'name' ), 'Built-in rules stay.' );

		$rules = array_column( $schema['conditions'], null, 'name' );
		$plan  = $rules['obfix_h05_plan'];
		$this->assertSame( 'obfix_h05', $plan['group'] );
		$this->assertSame( array( 'is', 'is_not' ), wp_list_pluck( $plan['comparators'], 'value' ) );
		$this->assertCount( 1, $plan['fields'], 'The slider control is left out.' );
		$this->assertSame( 'plan', $plan['fields'][0]['key'] );
		$this->assertSame( 'select', $plan['fields'][0]['type'] );
		$this->assertSame( array( 'gold', 'silver' ), wp_list_pluck( $plan['fields'][0]['options'], 'value' ) );
		$this->assertSame( 'gold', $plan['fields'][0]['default'] );

		$this->assertSame( 'other', $rules['obfix_h05_broken']['group'], 'An unknown group falls back to other.' );
		$this->assertSame( array(), $rules['obfix_h05_broken']['comparators'] );
		$this->assertSame( array(), $rules['obfix_h05_broken']['fields'] );
		$this->assertNotEmpty( wp_json_encode( $schema ) );
	}

	public function test_saved_rule_runs_for_anonymous_and_signed_in_visitors() {
		$this->register_add_on();
		$checker = new Display_Conditions_Checker();
		$rule    = array(
			'condition'  => 'obfix_h05_plan',
			'comparator' => 'is',
			'plan'       => 'gold',
		);

		wp_set_current_user( 0 );
		$this->assertFalse( $checker->check_rule( $rule ), 'Anonymous visitor.' );
		$this->assertFalse( $checker->check_groups( array( array( $rule ) ) ) );

		$user = $this->make_user();
		wp_set_current_user( $user );
		$this->assertTrue( $checker->check_rule( $rule ), 'Signed-in visitor.' );
		$this->assertTrue( $checker->check_rule( array( 'condition' => 'obfix_h05_plan' ) ), 'Control defaults fill a missing key.' );
		$this->assertFalse( $checker->check_rule( array_merge( $rule, array( 'plan' => 'silver' ) ) ) );
		wp_delete_user( $user );
	}

	public function test_group_combinations_and_failure_modes() {
		$this->register_add_on();
		$checker = new Display_Conditions_Checker();
		$gold    = array(
			'condition'  => 'obfix_h05_plan',
			'comparator' => 'is',
			'plan'       => 'gold',
		);
		$out     = array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' );
		$in      = array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' );
		$broken  = array( 'condition' => 'obfix_h05_broken' );

		$user = $this->make_user();
		wp_set_current_user( $user );
		$this->assertTrue( $checker->check_groups( array( array( $gold, $in ) ) ), 'AND of custom and built-in.' );
		$this->assertFalse( $checker->check_groups( array( array( $gold, $out ) ) ), 'AND fails on one rule.' );
		$this->assertTrue( $checker->check_groups( array( array( $gold, $out ), array( $in ) ) ), 'OR rescues the failed group.' );
		$this->assertFalse( $checker->check_groups( array( array( $broken ) ) ), 'A rule that throws fails closed.' );
		$this->assertTrue( $checker->check_groups( array( array( $broken ), array( $gold ) ) ), 'An OR group still rescues it.' );
		$this->assertTrue( $checker->check_rule( array( 'condition' => 'obfix_h05_unregistered' ) ), 'Unknown rules still pass.' );
		wp_delete_user( $user );

		$manager = ProHooks::display_conditions();
		$or      = new \ElementorPro\Modules\DisplayConditions\Classes\Or_Condition( $manager, array( array( $gold ), array( $gold ) ) );
		wp_set_current_user( 0 );
		$this->assertFalse( $or->check() );
		$this->assertTrue( ( new \ElementorPro\Modules\DisplayConditions\Classes\Or_Condition( $manager, array() ) )->check() );
		$this->assertTrue( ( new \ElementorPro\Modules\DisplayConditions\Classes\And_Condition( $manager, array( array( 'condition' => 'nope' ) ) ) )->check() );
	}

	public function test_elements_with_rules_stay_out_of_the_element_cache() {
		$this->register_add_on();
		$conditions = new Display_Conditions();
		$rule       = wp_json_encode( array( array( array( 'condition' => 'obfix_h05_plan', 'comparator' => 'is', 'plan' => 'gold' ) ) ) );
		$this->assertTrue( $conditions->is_dynamic_content( false, array( 'settings' => array( 'e_display_conditions' => array( $rule ) ) ) ) );
	}
}
