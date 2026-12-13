<?php
/**
 * Environment and module tests.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Environment;
use OpenBuilder\Modules;
use OpenBuilder\Support\Pagination;
use PHPUnit\Framework\TestCase;

/**
 * Mode detection, the compat switch, modules and pagination.
 */
class EnvironmentTest extends TestCase {

	protected function tearDown(): void {
		remove_all_filters( 'openbuilder/compat/enabled' );
		remove_all_filters( 'openbuilder/pagination/widgets' );
		Environment::reset();
	}

	public function test_mode_without_premium_add_on() {
		$this->assertFalse( Environment::is_premium_active() );
		Environment::reset();
		$expected = Environment::has_premium_data() ? Environment::MODE_MIGRATION : Environment::MODE_CLEAN;
		$this->assertSame( $expected, Environment::mode() );
	}

	public function test_migration_mode_when_templates_exist() {
		if ( ! get_option( 'ob_parity_ids' ) ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		Environment::reset();
		$this->assertGreaterThan( 0, Environment::count_premium_templates() );
		$this->assertSame( Environment::MODE_MIGRATION, Environment::mode() );
	}

	public function test_compat_filter_can_switch_off() {
		$this->assertTrue( Environment::compat_enabled() );
		add_filter( 'openbuilder/compat/enabled', '__return_false' );
		$this->assertFalse( Environment::compat_enabled() );
	}

	public function test_planned_modules_cannot_be_switched_on() {
		$modules = new Modules();
		$planned = function ( $statuses ) {
			$statuses['future-module'] = 'planned';
			return $statuses;
		};
		add_filter( 'openbuilder/modules/statuses', $planned );
		$this->assertFalse( $modules->is_active( 'future-module' ) );
		$this->assertFalse( $modules->set_active( 'future-module', true ) );
		remove_filter( 'openbuilder/modules/statuses', $planned );
		$this->assertFalse( $modules->set_active( 'nope', true ) );
		$this->assertTrue( $modules->is_active( 'theme-builder' ) );
	}

	public function test_module_toggle_round_trip() {
		$modules = new Modules();
		$before  = get_option( Modules::OPTION, array() );
		$this->assertTrue( $modules->set_active( 'dynamic-tags', false ) );
		$this->assertFalse( $modules->is_active( 'dynamic-tags' ) );
		$this->assertTrue( $modules->set_active( 'dynamic-tags', true ) );
		$this->assertTrue( $modules->is_active( 'dynamic-tags' ) );
		update_option( Modules::OPTION, $before );
	}

	public function test_pagination_rules() {
		add_filter(
			'openbuilder/pagination/widgets',
			function () {
				return array( 'heading' );
			}
		);
		$widget = function ( $settings ) {
			return array( array( 'id' => 'a', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => $settings, 'elements' => array() ) );
		};
		$this->assertFalse( Pagination::allows_page( $widget( array() ), 2 ) );
		$this->assertTrue( Pagination::allows_page( $widget( array( 'pagination_type' => 'numbers' ) ), 9 ) );
		$this->assertTrue( Pagination::allows_page( $widget( array( 'pagination_type' => 'numbers', 'pagination_page_limit' => '3' ) ), 3 ) );
		$this->assertFalse( Pagination::allows_page( $widget( array( 'pagination_type' => 'numbers', 'pagination_page_limit' => '3' ) ), 4 ) );
		$this->assertTrue( Pagination::allows_page( $widget( array( 'pagination_type' => 'load_more_on_click', 'pagination_page_limit' => '3' ) ), 7 ) );
	}
}
