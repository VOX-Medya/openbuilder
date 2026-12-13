<?php
/**
 * Front end scripts of the atomic forms, run in node against small browser stand-ins.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * The reCAPTCHA token reaches the request and the popup action is consumed.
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

	public function test_popup_action_of_an_atomic_form_opens_and_closes_the_popup() {
		$popups = self::$report['popups'];
		$this->assertSame( array( 'show' ), $popups['opened'] );
		$this->assertSame( array( 'hide', 'disable' ), $popups['closed'] );
		$this->assertSame( array(), $popups['failed'], 'A failed popup action does nothing.' );
		$this->assertSame( array(), $popups['agent'], 'A submission made by an agent opens nothing.' );
		$this->assertSame( array(), $popups['none'] );
	}

	public function test_editor_shows_why_a_mailing_service_could_not_be_read() {
		$this->assertSame( array( 'HTTP 401 API Key Invalid' ), self::$report['editor']['toasts'] );
	}
}
