<?php
/**
 * The minimum Elementor version: one value, shown in the notice and the readmes.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * OPENBUILDER_MIN_ELEMENTOR drives the runtime check, the admin notice and the docs.
 */
class ElementorMinimumTest extends TestCase {

	protected function tearDown(): void {
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	public function test_the_notice_names_the_minimum_and_says_openbuilder_is_off() {
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		wp_set_current_user( (int) $admins[0] );

		ob_start();
		\OpenBuilder\Plugin::instance()->notice_elementor_outdated();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'notice-warning', $html );
		$this->assertStringContainsString( 'Elementor ' . OPENBUILDER_MIN_ELEMENTOR . ' or newer', $html );
		$this->assertStringContainsString( 'stays switched off', $html );
	}

	public function test_the_notice_is_only_for_users_who_can_update_plugins() {
		wp_set_current_user( 0 );
		ob_start();
		\OpenBuilder\Plugin::instance()->notice_elementor_outdated();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_the_installed_elementor_meets_the_minimum() {
		$this->assertTrue( version_compare( ELEMENTOR_VERSION, OPENBUILDER_MIN_ELEMENTOR, '>=' ) );
	}

	public function test_the_readmes_and_header_state_the_same_minimum() {
		$min    = OPENBUILDER_MIN_ELEMENTOR;
		$short  = preg_replace( '/\.0$/', '', $min );
		$header = get_file_data( OPENBUILDER_FILE, array( 'min' => 'Elementor requires at least' ) );

		$this->assertSame( $min, $header['min'] );
		$this->assertStringContainsString( 'Elementor ' . $min, (string) file_get_contents( OPENBUILDER_PATH . 'readme.txt' ) );
		foreach ( array( 'README.md', 'docs/README.tr.md', 'docs/README.de.md', 'docs/README.es.md', 'docs/README.fr.md' ) as $file ) {
			$this->assertStringContainsString( $short, (string) file_get_contents( OPENBUILDER_PATH . $file ), $file );
			$this->assertStringNotContainsString( '3.20', (string) file_get_contents( OPENBUILDER_PATH . $file ), $file );
		}
	}
}
