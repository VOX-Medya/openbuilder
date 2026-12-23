<?php
/**
 * Theme condition registration API (package H04).
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Conditions\ConditionsManager;
use OpenBuilder\ThemeBuilder\Module;
use PHPUnit\Framework\TestCase;

/**
 * A condition written for the premium add-on registers through a typed
 * manager callback and matches only the intended page.
 */
class ThemeConditionHooksTest extends TestCase {

	/**
	 * Registered callback.
	 *
	 * @var callable|null
	 */
	private $callback = null;

	/**
	 * Posts created by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Manager under test.
	 *
	 * @var ConditionsManager
	 */
	private $manager;

	protected function setUp(): void {
		if ( ! class_exists( Module::class ) || ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Theme builder not running.' );
		}
		if ( ! \OpenBuilder\Compat\ProHooks::is_active() ) {
			$this->markTestSkipped( 'The pro-hooks module is off.' );
		}
		$this->manager = Module::instance()->get_conditions_manager();
		$this->declare_classes();
	}

	protected function tearDown(): void {
		if ( $this->callback ) {
			remove_action( 'elementor/theme/register_conditions', $this->callback, 10 );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		if ( $this->manager ) {
			$this->manager->get_cache()->regenerate();
			$this->manager->clear_location_cache();
		}
	}

	/**
	 * Declares add-on classes the way an add-on file would.
	 */
	private function declare_classes() {
		if ( class_exists( 'Obfix_H04_Condition', false ) ) {
			return;
		}
		eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
			'class Obfix_H04_Condition extends \ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base {
				public static $fired = 0;
				public static function get_type() { return "general"; }
				public function get_name() { return "obfix_h04_page"; }
				public function get_label() { return "OBFIX H04 page"; }
				public function check( $args ) { return is_page( "obfix-h04-target" ); }
			}'
		);
		eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
			'class Obfix_H04_Typed {
				public static function register( \ElementorPro\Modules\ThemeBuilder\Classes\Conditions_Manager $manager ) {
					Obfix_H04_Condition::$fired++;
					$condition = new Obfix_H04_Condition();
					$manager->register_condition_instance( $condition );
					$manager->get_condition( "general" )->register_sub_condition( $condition );
				}
			}'
		);
	}

	public function test_typed_manager_callback_and_register_condition_instance() {
		Obfix_H04_Condition::$fired = 0;
		$this->callback             = array( 'Obfix_H04_Typed', 'register' );
		add_action( 'elementor/theme/register_conditions', $this->callback, 10, 1 );

		$this->manager->register_conditions();

		$this->assertSame( 1, Obfix_H04_Condition::$fired, 'The typed callback runs once.' );
		$this->assertInstanceOf( Obfix_H04_Condition::class, $this->manager->get_condition( 'obfix_h04_page' ) );
		$this->assertInstanceOf( \ElementorPro\Modules\ThemeBuilder\Classes\Conditions_Manager::class, $this->manager );
		$this->assertInstanceOf( \ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base::class, $this->manager->get_condition( 'general' ) );
		$this->assertInstanceOf( \ElementorPro\Modules\ThemeBuilder\Module::class, Module::instance() );
		$this->assertSame( 'condition_obfix_h04_page', $this->manager->get_condition( 'obfix_h04_page' )->get_unique_name() );
		$this->assertSame( 1, count( array_keys( $this->manager->get_condition( 'general' )->get_sub_conditions(), 'obfix_h04_page', true ) ), 'No duplicate sub condition.' );

		$config = $this->manager->get_conditions_config();
		$this->assertSame( 'OBFIX H04 page', $config['obfix_h04_page']['label'] );
		$this->assertContains( 'obfix_h04_page', $config['general']['sub_conditions'] );
	}

	public function test_register_condition_instance_replaces_an_earlier_one() {
		$first = new Obfix_H04_Condition();
		$this->manager->register_condition_instance( $first );
		$second = new Obfix_H04_Condition();
		$this->manager->register_condition_instance( $second );
		$this->assertSame( $second, $this->manager->get_condition( 'obfix_h04_page' ) );
	}

	public function test_header_rule_matches_only_the_intended_page() {
		$this->callback = array( 'Obfix_H04_Typed', 'register' );
		add_action( 'elementor/theme/register_conditions', $this->callback, 10, 1 );
		$this->manager->register_conditions();

		$target = $this->make_post( 'page', 'obfix-h04-target' );
		$other  = $this->make_post( 'page', 'obfix-h04-other' );
		$header = $this->make_post(
			'elementor_library',
			'obfix-h04-header',
			array(
				'_elementor_template_type' => 'header',
				'_elementor_edit_mode'     => 'builder',
				'_elementor_data'          => '[]',
			)
		);

		$this->assertTrue( $this->manager->save_conditions( $header, array( 'include/general/obfix_h04_page' ) ) );
		$this->assertSame( array( 'include/general/obfix_h04_page' ), get_post_meta( $header, '_elementor_conditions', true ) );

		$this->go_to( get_permalink( $target ) );
		$this->assertContains( $header, array_keys( $this->manager->get_location_templates( 'header' ) ) );

		$this->go_to( get_permalink( $other ) );
		$this->assertNotContains( $header, array_keys( $this->manager->get_location_templates( 'header' ) ) );

		// Reload from the saved meta and index: the rule is still known and still scoped.
		$this->manager->get_cache()->regenerate();
		$summary = $this->manager->get_document_instances( $header );
		$this->assertSame( 'OBFIX H04 page', $summary['obfix_h04_page'] );
		$this->assertSame( array(), $this->manager->get_conditions_conflicts( $header, 'include/general/obfix_h04_page' ), 'The only holder is the template itself.' );
		$this->assertCount( 0, $this->manager->get_conditions_conflicts_by_location( 'include/general/obfix_h04_page', 'header', $header ) );
	}

	public function test_condition_without_a_type_joins_general() {
		$condition = new class() extends \ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base {
			public function get_name() {
				return 'obfix_h04_typeless';
			}
			public function get_label() {
				return 'Typeless';
			}
		};
		$this->assertSame( 'general', $condition::get_type() );
		$this->assertSame( 'general', $condition->get_config()['type'] );
	}

	/**
	 * Creates a post.
	 *
	 * @param string $type Post type.
	 * @param string $slug Slug.
	 * @param array  $meta Meta.
	 * @return int
	 */
	private function make_post( $type, $slug, $meta = array() ) {
		$id = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'post_title'  => $slug,
				'post_name'   => $slug,
				'meta_input'  => $meta,
			)
		);
		$this->posts[] = $id;
		return $id;
	}

	/**
	 * Runs the main query for a URL.
	 *
	 * @param string $url URL.
	 */
	private function go_to( $url ) {
		global $wp, $wp_query, $wp_the_query;
		$_SERVER['REQUEST_URI'] = wp_parse_url( $url, PHP_URL_PATH );
		$wp                     = new WP();
		$wp_the_query           = new WP_Query();
		$wp_query               = $wp_the_query;
		$wp->main();
		$this->manager->clear_location_cache();
	}
}
