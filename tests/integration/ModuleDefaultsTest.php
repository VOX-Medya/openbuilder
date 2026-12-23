<?php
/**
 * The premium add-on hooks are off on a new site and stay on where OpenBuilder ran before.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * Every test works in a database transaction that is rolled back.
 */
class ModuleDefaultsTest extends TestCase {

	protected function setUp(): void {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'openbuilder\\_%'" );
		wp_cache_flush();
	}

	protected function tearDown(): void {
		global $wpdb;
		$wpdb->query( 'ROLLBACK' );
		wp_cache_flush();
	}

	public function test_a_new_site_starts_without_the_premium_hooks() {
		update_option( 'openbuilder_clear_cache', 1, true ); // Activation writes this one.
		$modules = new Modules();
		$modules->settle_defaults();

		$this->assertFalse( $modules->is_active( 'pro-hooks' ) );
		$this->assertTrue( $modules->is_active( 'theme-builder' ) );
		$this->assertSame( array(), $modules->enabled() );
	}

	public function test_a_new_site_stays_new_after_other_options_are_written() {
		$modules = new Modules();
		$modules->settle_defaults();
		update_option( 'openbuilder_experiment_policy', 'fresh' );
		$modules->settle_defaults();

		$this->assertFalse( $modules->is_active( 'pro-hooks' ) );
	}

	public function test_an_updated_site_keeps_them() {
		update_option( 'openbuilder_experiment_policy', 'fresh' ); // Versions before 1.2.0 write it on their first run.
		update_option( Modules::ENABLED_OPTION, array( 'icons-tabler' ) );
		$modules = new Modules();
		$modules->settle_defaults();

		$this->assertTrue( $modules->is_active( 'pro-hooks' ) );
		$this->assertTrue( $modules->is_active( 'icons-tabler' ) );

		$modules->set_active( 'pro-hooks', false );
		$modules->settle_defaults();
		$this->assertFalse( $modules->is_active( 'pro-hooks' ), 'The choice of the user is kept.' );
	}

	public function test_an_updated_site_that_had_switched_them_off_keeps_them_off() {
		update_option( Modules::OPTION, array( 'pro-hooks', 'notes' ) );
		$modules = new Modules();
		$modules->settle_defaults();

		$this->assertFalse( $modules->is_active( 'pro-hooks' ) );
		$this->assertFalse( $modules->is_active( 'notes' ) );
	}

	public function test_no_source_file_fires_a_premium_hook_around_the_module() {
		$found = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( OPENBUILDER_PATH . 'src', FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$path = str_replace( '\\', '/', $file->getPathname() );
			if ( 'php' !== $file->getExtension() || false !== strpos( $path, '/src/Compat/' ) ) {
				continue;
			}
			if ( preg_match( '/(?<![\w:])(?:apply_filters|do_action|add_filter|add_action)\w*\(\s*[\'"]elementor[_-]pro\//', (string) file_get_contents( $path ) ) ) {
				$found[] = $path;
			}
		}
		$this->assertSame( array(), $found, 'Use ProHooks::filter() or ProHooks::fire().' );
	}

	public function test_a_premium_callback_cannot_drop_the_loop_part_of_an_off_canvas_id() {
		if ( ! \OpenBuilder\Compat\ProHooks::is_active() ) {
			$this->markTestSkipped( 'The pro-hooks module is off.' );
		}
		$replace = static function () {
			return 'mine';
		};
		$prefix  = static function ( $id ) {
			return $id . '-7';
		};
		add_filter( 'elementor-pro/off-canvas/id', $replace, 5 );
		add_filter( 'openbuilder/off_canvas/id', $prefix );
		$this->assertSame( 'mine-7', \OpenBuilder\Widgets\Loop\Off_Canvas::filter_id( 'abc' ) );
		remove_filter( 'elementor-pro/off-canvas/id', $replace, 5 );
		remove_filter( 'openbuilder/off_canvas/id', $prefix );
	}

	public function test_code_points_are_read_without_mbstring() {
		$guard = \OpenBuilder\Widgets\Atomic\Icons\Svg_Guard::class;
		$this->assertSame( 0x41, $guard::codepoint( 'A' ) );
		$this->assertSame( 0xe900, $guard::codepoint( "\u{E900}" ) );
		$this->assertSame( 0x1f600, $guard::codepoint( "\u{1F600}" ) );
		$this->assertNull( $guard::codepoint( '' ) );
		$this->assertNull( $guard::codepoint( 'ab' ) );
		$this->assertNull( $guard::codepoint( "\xff" ) );
	}

	public function test_loop_items_change_the_off_canvas_id_without_the_module() {
		$prefix = static function ( $id ) {
			return $id . '-7';
		};
		add_filter( 'openbuilder/off_canvas/id', $prefix );
		$this->assertSame( 'abc-7', \OpenBuilder\Widgets\Loop\Off_Canvas::filter_id( 'abc' ) );
		remove_filter( 'openbuilder/off_canvas/id', $prefix );
	}

	public function test_a_reinstall_keeps_the_choice_the_site_had() {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'openbuilder/openbuilder.php' );
		}
		foreach ( array( false, true ) as $was_on ) {
			update_option( \OpenBuilder\Compat\Experiments::POLICY_OPTION, 'fresh' );
			update_option( Modules::DEFAULTS_OPTION, '1.2.0' );
			update_option( Modules::ENABLED_OPTION, $was_on ? array( 'pro-hooks' ) : array() );
			include OPENBUILDER_PATH . 'uninstall.php';
			$this->assertFalse( get_option( Modules::ENABLED_OPTION ) );

			$modules = new Modules();
			$modules->settle_defaults();
			$this->assertSame( $was_on, $modules->is_active( 'pro-hooks' ) );
		}
	}

	public function test_the_marker_does_not_make_a_new_site_look_used() {
		( new Modules() )->settle_defaults();
		$this->assertContains( Modules::DEFAULTS_OPTION, \OpenBuilder\Compat\Experiments::NEUTRAL_OPTIONS );
	}
}
