<?php
/**
 * Editor preview handles on the header, footer and other documents of the page.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Document_Handles;
use PHPUnit\Framework\TestCase;

/**
 * The premium add-on loads a preview script that puts an "Edit" handle on every other document; OpenBuilder
 * loads its own while the add-on is off.
 */
class DocumentHandlesTest extends TestCase {

	protected function tearDown(): void {
		wp_dequeue_script( Document_Handles::HANDLE );
		wp_dequeue_style( Document_Handles::HANDLE );
	}

	public function test_hooks_the_preview_assets() {
		$this->assertNotFalse( has_action( 'elementor/preview/enqueue_scripts' ) );
		$found = false;
		foreach ( (array) $GLOBALS['wp_filter']['elementor/preview/enqueue_scripts']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof Document_Handles ) {
					$found = true;
				}
			}
		}
		$this->assertTrue( $found, 'Document_Handles is hooked into the preview.' );
	}

	public function test_enqueues_script_and_style_without_the_premium_add_on() {
		if ( ! Document_Handles::needed() ) {
			$this->markTestSkipped( 'The premium add-on is active on this site.' );
		}
		$handles = new Document_Handles();
		$handles->enqueue_script();
		$handles->enqueue_style();

		$this->assertTrue( wp_script_is( Document_Handles::HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( Document_Handles::HANDLE, 'enqueued' ) );
		$script = wp_scripts()->registered[ Document_Handles::HANDLE ];
		$this->assertContains( 'elementor-frontend', $script->deps );
		$this->assertContains( 'wp-i18n', $script->deps );
		$this->assertStringContainsString( 'document-handles', $script->src );
	}
}
