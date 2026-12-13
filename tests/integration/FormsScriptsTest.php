<?php
/**
 * Front end scripts of the atomic forms, run in node against small browser stand-ins.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * The reCAPTCHA token reaches the request.
 */
class FormsScriptsTest extends TestCase {

	/**
	 * Report of the harness.
	 *
	 * @var array|null
	 */
	private static $report = null;

	protected function setUp(): void {
		if ( null !== self::$report ) {
			return;
		}
		$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
		if ( '' === $node ) {
			$this->markTestSkipped( 'node is not installed.' );
		}
		$command      = escapeshellarg( $node ) . ' ' . escapeshellarg( __DIR__ . '/../fixtures/js/forms-scripts-harness.js' ) . ' ' . escapeshellarg( dirname( __DIR__, 2 ) . '/assets/js/frontend' ) . ' 2>&1';
		$output       = (string) shell_exec( $command );
		self::$report = json_decode( $output, true );
		$this->assertIsArray( self::$report, 'The harness failed: ' . $output );
	}

	public function test_recaptcha_token_is_handed_to_the_before_submit_event() {
		$recaptcha = self::$report['recaptcha'];
		$this->assertSame( array( 'elementor/atomic-form/before-submit' ), $recaptcha['listeners'] );
		$this->assertSame( array( array( 'recaptcha_score_token' => 'token-7-atomic_form_submit' ) ), $recaptcha['fields'] );
	}
}
