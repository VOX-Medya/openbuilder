<?php
/**
 * The atomic form handler gets Elementor's frontend config on pages with only atomic widgets.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Atomic\Module;
use PHPUnit\Framework\TestCase;

/**
 * Form handler script dependencies.
 */
class AtomicFormFrontendConfigTest extends TestCase {

	public function test_the_form_handler_depends_on_the_elementor_frontend_script() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Needs Elementor without Pro.' );
		}
		$scripts = wp_scripts();
		$handle  = Module::FORM_HANDLERS_HANDLE;
		$added   = false;
		if ( ! isset( $scripts->registered[ $handle ] ) ) {
			wp_register_script( $handle, 'https://example.test/form-handler.js', array(), '1', true );
			$added = true;
		}
		$before = $scripts->registered[ $handle ]->deps;

		( new Module() )->require_frontend_config();
		( new Module() )->require_frontend_config();

		$deps = $scripts->registered[ $handle ]->deps;
		$this->assertContains( 'elementor-frontend', $deps );
		$this->assertSame( 1, count( array_keys( $deps, 'elementor-frontend', true ) ), 'Added once.' );

		if ( $added ) {
			wp_deregister_script( $handle );
		} else {
			$scripts->registered[ $handle ]->deps = $before;
		}
	}

	public function test_the_module_hooks_it_to_the_form_handler_registration() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! did_action( 'elementor/init' ) || ! Module::is_active() ) {
			$this->markTestSkipped( 'Needs the atomic forms module without Pro.' );
		}
		$this->assertNotFalse( has_action( 'elementor/atomic-widgets/frontend/loader/scripts/register' ) );
	}
}
