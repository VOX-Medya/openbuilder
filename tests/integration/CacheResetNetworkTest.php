<?php
/**
 * Network deactivation clears the cache of every site, not only the current one.
 *
 * Needs no multisite install: the per-site loop is exercised through clear_sites().
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\CacheReset;
use PHPUnit\Framework\TestCase;

/**
 * CacheReset: sites to clear and clearing them.
 */
class CacheResetNetworkTest extends TestCase {

	/**
	 * Clears seen by Elementor.
	 *
	 * @var int
	 */
	private $clears = 0;

	protected function setUp(): void {
		$this->clears = 0;
		add_action( 'elementor/core/files/clear_cache', array( $this, 'note_clear' ) );
	}

	protected function tearDown(): void {
		remove_action( 'elementor/core/files/clear_cache', array( $this, 'note_clear' ) );
		delete_option( CacheReset::OPTION );
	}

	public function note_clear() {
		++$this->clears;
	}

	public function test_deactivation_callback_takes_the_network_flag() {
		$method = new ReflectionMethod( CacheReset::class, 'clear_now' );
		$this->assertSame( 1, $method->getNumberOfParameters(), 'clear_now() ignores the network-wide argument WordPress passes.' );
	}

	public function test_single_site_targets_only_the_current_site() {
		$this->assertSame( array( get_current_blog_id() ), CacheReset::sites_to_clear( false ) );
		// A network flag on a single site install still means this one site.
		if ( ! is_multisite() ) {
			$this->assertSame( array( get_current_blog_id() ), CacheReset::sites_to_clear( true ) );
		}
	}

	public function test_every_given_site_is_cleared() {
		$current = get_current_blog_id();
		CacheReset::clear_sites( array( $current, $current, $current ) );
		$this->assertSame( 3, $this->clears );
	}

	public function test_clear_now_clears_and_drops_the_pending_flag() {
		update_option( CacheReset::OPTION, 1 );
		CacheReset::clear_now( true );
		$this->assertSame( 1, $this->clears );
		$this->assertFalse( get_option( CacheReset::OPTION ) );
	}
}
