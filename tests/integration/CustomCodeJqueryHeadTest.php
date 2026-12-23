<?php
/**
 * "Load jQuery before this code" must also work for snippets printed in the head.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Effects\Custom_Code_Document;
use PHPUnit\Framework\TestCase;

/**
 * jQuery order for head snippets.
 */
class CustomCodeJqueryHeadTest extends TestCase {

	/**
	 * Scripts registry of the test process.
	 *
	 * @var mixed
	 */
	private $scripts;

	protected function setUp(): void {
		if ( ! class_exists( '\\OpenBuilder\\Widgets\\Effects\\Custom_Code' ) ) {
			$this->markTestSkipped( 'There is no Custom Code module here.' );
		}
		$this->scripts           = $GLOBALS['wp_scripts'] ?? null;
		$GLOBALS['wp_scripts'] = new WP_Scripts();
		wp_default_scripts( $GLOBALS['wp_scripts'] );
		$this->reset_applied();
	}

	protected function tearDown(): void {
		$GLOBALS['wp_scripts'] = $this->scripts;
		$this->reset_applied();
	}

	private function reset_applied() {
		$property = new ReflectionProperty( Custom_Code_Document::class, 'applied' );
		$property->setValue( null, array() );
	}

	/**
	 * Prints what a head page prints: WordPress's own head scripts first (priority 9),
	 * then the snippet (priority 10), all under the wp_head filter name.
	 *
	 * @return string
	 */
	private function head_output() {
		$GLOBALS['wp_current_filter'][] = 'wp_head';
		ob_start();
		wp_print_head_scripts();
		Custom_Code_Document::apply_options( array( 'ensure_jquery' ) );
		echo '<script>/*SNIPPET*/</script>';
		$html = ob_get_clean();
		array_pop( $GLOBALS['wp_current_filter'] );
		return $html;
	}

	public function test_jquery_is_printed_before_a_head_snippet() {
		$html = $this->head_output();
		$this->assertStringContainsString( 'SNIPPET', $html );
		$jquery = strpos( $html, "id=\"jquery-core-js\"" );
		$this->assertNotFalse( $jquery, 'jQuery was not printed in the head.' );
		$this->assertLessThan( strpos( $html, 'SNIPPET' ), $jquery, 'jQuery comes after the snippet.' );
	}

	public function test_jquery_is_not_printed_twice() {
		// jQuery already printed by WordPress itself: the snippet must not print it again.
		wp_enqueue_script( 'jquery' );
		ob_start();
		wp_print_head_scripts();
		ob_end_clean();
		$html = $this->head_output();
		$this->assertSame( 0, substr_count( $html, "id=\"jquery-core-js\"" ) );
	}
}
