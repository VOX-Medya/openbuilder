<?php
/**
 * Front end script of the menu widget, run in node against small browser stand-ins.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * In-page anchor items follow the viewport without the Elementor waypoint helper.
 */
class NavMenuScriptTest extends TestCase {

	/**
	 * Report of the harness.
	 *
	 * @var array
	 */
	private $report;

	protected function setUp(): void {
		$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
		if ( '' === $node ) {
			$this->markTestSkipped( 'node is not installed.' );
		}
		$command      = escapeshellarg( $node ) . ' ' . escapeshellarg( __DIR__ . '/../fixtures/js/nav-menu-harness.js' ) . ' ' . escapeshellarg( dirname( __DIR__, 2 ) . '/assets/js/frontend' ) . ' 2>&1';
		$output       = (string) shell_exec( $command );
		$this->report = json_decode( $output, true );
		$this->assertIsArray( $this->report, 'The harness failed: ' . $output );
	}

	public function test_only_items_with_an_existing_target_on_this_page_are_observed() {
		$this->assertSame( 1, $this->report['observers'] );
		$this->assertSame( 1, $this->report['observed'] );
		$this->assertSame( '0px 0px -400px 0px', $this->report['options']['rootMargin'] );
	}

	public function test_item_is_active_while_its_target_is_in_view() {
		$this->assertSame(
			array(
				'active'  => true,
				'current' => 'location',
			),
			$this->report['entered']
		);
		$this->assertSame(
			array(
				'active'  => false,
				'current' => '',
			),
			$this->report['left']
		);
	}

	public function test_resize_rebuilds_the_observers_and_a_tall_target_ignores_its_upper_half() {
		$this->assertTrue( $this->report['rewatched']['first_disconnected'] );
		$this->assertSame( '-400px 0px -400px 0px', $this->report['rewatched']['margin'] );
	}

	public function test_nothing_is_observed_in_the_editor() {
		$this->assertSame( 2, $this->report['editor_observers'], 'No observer is added in edit mode.' );
	}
}
