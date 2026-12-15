<?php
/**
 * Links under OpenBuilder on the Plugins screen.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Admin;
use PHPUnit\Framework\TestCase;

/**
 * Plugin row links.
 */
class PluginRowLinksTest extends TestCase {

	public function test_outside_links_open_in_a_new_tab() {
		$admin = new ReflectionClass( Admin::class );
		$admin = $admin->newInstanceWithoutConstructor();
		$file  = plugin_basename( OPENBUILDER_FILE );
		$meta  = $admin->row_meta(
			array(
				'Version 1.0.0',
				'By <a href="https://example.com/">Someone</a>',
				'<a href="plugin-install.php?tab=plugin-information" class="thickbox open-plugin-details-modal">View details</a>',
				'<a href="https://example.org/" target="_self">Kept</a>',
			),
			$file
		);

		$this->assertSame( 'Version 1.0.0', $meta[0] );
		$this->assertSame( 'By <a target="_blank" rel="noopener noreferrer" href="https://example.com/">Someone</a>', $meta[1] );
		$this->assertStringNotContainsString( 'target=', $meta[2] );
		$this->assertStringContainsString( 'target="_self"', $meta[3] );
		$this->assertSame( 1, substr_count( $meta[3], 'target=' ) );
		foreach ( array_slice( $meta, 4 ) as $added ) {
			$this->assertStringContainsString( 'target="_blank"', $added );
		}
	}

	public function test_the_author_name_follows_the_author_address() {
		$admin = ( new ReflectionClass( Admin::class ) )->newInstanceWithoutConstructor();
		$file  = plugin_basename( OPENBUILDER_FILE );
		$this->assertSame( 'https://mehmetaksoy.dev/open-source/#openbuilder', Admin::author_url() );

		$set = static function () {
			return 'https://mehmetaksoy.dev/openbuilder/';
		};
		add_filter( 'openbuilder/author_url', $set );
		try {
			$meta = $admin->row_meta( array( 'By <a href="https://mehmetaksoy.dev/">Mehmet Aksoy</a>' ), $file );
			$this->assertSame( 'By <a target="_blank" rel="noopener noreferrer" href="https://mehmetaksoy.dev/openbuilder/">Mehmet Aksoy</a>', $meta[0] );
		} finally {
			remove_filter( 'openbuilder/author_url', $set );
		}

		add_filter( 'openbuilder/author_url', '__return_empty_string' );
		try {
			$this->assertSame( '', Admin::author_url() );
		} finally {
			remove_filter( 'openbuilder/author_url', '__return_empty_string' );
		}
	}

	public function test_other_plugins_are_left_alone() {
		$admin = ( new ReflectionClass( Admin::class ) )->newInstanceWithoutConstructor();
		$meta  = array( 'By <a href="https://example.com/">Someone</a>' );
		$this->assertSame( $meta, $admin->row_meta( $meta, 'other/other.php' ) );
	}
}
