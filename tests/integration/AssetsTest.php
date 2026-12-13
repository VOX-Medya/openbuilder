<?php
/**
 * Assets::src() serves the minified copy unless SCRIPT_DEBUG is on.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\Assets;
use PHPUnit\Framework\TestCase;

/**
 * The $debug argument stands in for the SCRIPT_DEBUG constant, which cannot change inside one process.
 */
class AssetsTest extends TestCase {

	public function test_minified_copy_is_served_when_debugging_is_off() {
		$this->assertSame( OPENBUILDER_URL . 'assets/js/admin.min.js', Assets::src( 'assets/js/admin.js', false ) );
		$this->assertSame( OPENBUILDER_URL . 'assets/css/admin.min.css', Assets::src( 'assets/css/admin.css', false ) );
		$this->assertSame( OPENBUILDER_URL . 'assets/css/widgets/widget-slides-rtl.min.css', Assets::src( 'assets/css/widgets/widget-slides-rtl.css', false ) );
	}

	public function test_source_is_served_when_debugging_is_on() {
		$this->assertSame( OPENBUILDER_URL . 'assets/js/admin.js', Assets::src( 'assets/js/admin.js', true ) );
		$this->assertSame( OPENBUILDER_URL . 'assets/css/admin.css', Assets::src( 'assets/css/admin.css', true ) );
	}

	public function test_missing_minified_copy_falls_back_to_the_source() {
		// A JSON file and a missing file have no minified sibling.
		$this->assertFileDoesNotExist( OPENBUILDER_PATH . 'assets/js/frontend/extras-lottie-default.min.json' );
		$this->assertSame( OPENBUILDER_URL . 'assets/js/frontend/extras-lottie-default.json', Assets::src( 'assets/js/frontend/extras-lottie-default.json', false ) );
		$this->assertSame( OPENBUILDER_URL . 'assets/js/does-not-exist.js', Assets::src( 'assets/js/does-not-exist.js', false ) );
	}

	public function test_files_that_are_already_minified_stay_as_they_are() {
		$this->assertSame( OPENBUILDER_URL . 'assets/css/widgets/widget-nav-menu.min.css', Assets::src( 'assets/css/widgets/widget-nav-menu.min.css', false ) );
		$this->assertSame( OPENBUILDER_URL . 'assets/lib/smartmenus/jquery.smartmenus.min.js', Assets::src( 'assets/lib/smartmenus/jquery.smartmenus.min.js', false ) );
	}

	public function test_default_follows_script_debug() {
		$debug = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;
		$this->assertSame( Assets::src( 'assets/js/admin.js', $debug ), Assets::src( 'assets/js/admin.js' ) );
	}

	public function test_every_script_and_style_loaded_by_url_has_a_minified_copy() {
		foreach ( array( 'assets/js/admin.js', 'assets/js/frontend/openbuilder-frontend.js', 'assets/css/widgets/widget-form.css' ) as $path ) {
			$this->assertFileExists( OPENBUILDER_PATH . preg_replace( '/\.(js|css)$/', '.min.$1', $path ) );
		}
	}
}
