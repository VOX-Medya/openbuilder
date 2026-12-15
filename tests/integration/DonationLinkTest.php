<?php
/**
 * "Support the project" links on the Plugins screen and OpenBuilder's own screens.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Admin;
use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * Donation links.
 */
class DonationLinkTest extends TestCase {

	public static function setUpBeforeClass(): void {
		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
	}

	protected function tearDown(): void {
		remove_all_filters( 'openbuilder/donate_url' );
		$GLOBALS['current_screen'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	private function admin() {
		$admin = new Admin( new Modules() );
		$hooks = new ReflectionProperty( Admin::class, 'hooks' );
		$hooks->setAccessible( true );
		$hooks->setValue( $admin, array( 'toplevel_page_openbuilder' ) );
		return $admin;
	}

	public function test_the_readme_and_the_default_address_agree() {
		$this->assertSame( 'https://buymeacoffee.com/mehmetaksoy', Admin::donate_url() );
		$this->assertStringContainsString( "\nDonate link: https://buymeacoffee.com/mehmetaksoy\n", file_get_contents( OPENBUILDER_PATH . 'readme.txt' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	public function test_only_openbuilder_gets_the_plugin_row_link() {
		$admin = $this->admin();
		$meta  = $admin->row_meta( array( 'Version 1.0.0' ), plugin_basename( OPENBUILDER_FILE ) );
		$this->assertCount( 2, $meta );
		$this->assertStringContainsString( 'href="https://buymeacoffee.com/mehmetaksoy"', $meta[1] );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $meta[1] );
		$this->assertSame( array( 'Version 1' ), $admin->row_meta( array( 'Version 1' ), 'akismet/akismet.php' ) );
	}

	public function test_the_footer_links_only_on_openbuilder_screens() {
		$admin = $this->admin();
		set_current_screen( 'toplevel_page_openbuilder' );
		$footer = $admin->footer_text( 'WordPress' );
		$this->assertStringStartsWith( 'Thank you for building with OpenBuilder.', $footer );
		$this->assertStringContainsString( 'href="https://buymeacoffee.com/mehmetaksoy"', $footer );

		set_current_screen( 'dashboard' );
		$this->assertSame( 'WordPress', $admin->footer_text( 'WordPress' ) );
	}

	public function test_an_empty_or_plain_http_address_hides_every_link() {
		$admin = $this->admin();
		foreach ( array( '', 'http://example.com/', 'javascript:alert(1)' ) as $url ) {
			add_filter(
				'openbuilder/donate_url',
				static function () use ( $url ) {
					return $url;
				}
			);
			$this->assertSame( '', Admin::donate_url(), $url );
			$this->assertSame( array( 'x' ), $admin->row_meta( array( 'x' ), plugin_basename( OPENBUILDER_FILE ) ) );
			set_current_screen( 'toplevel_page_openbuilder' );
			$this->assertSame( 'Thank you for building with OpenBuilder.', $admin->footer_text( 'WordPress' ) );
			remove_all_filters( 'openbuilder/donate_url' );
		}
	}
}
