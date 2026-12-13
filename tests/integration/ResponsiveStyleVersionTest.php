<?php
/**
 * Widget stylesheets print one ?ver= query.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Elementor's breakpoint copies carry their own version; plain assets get the plugin version.
 */
class ResponsiveStyleVersionTest extends TestCase {

	public function test_url_with_a_version_is_registered_without_another() {
		$this->assertNull( Registry::style_version( 'https://example.test/uploads/elementor/css/custom-ob-widget-nav-menu.min.css?ver=1797193720' ) );
		$this->assertNull( Registry::style_version( 'https://example.test/a.css?foo=1&ver=2' ) );
	}

	public function test_plain_asset_url_keeps_the_plugin_version() {
		$this->assertSame( OPENBUILDER_VERSION, Registry::style_version( OPENBUILDER_URL . 'assets/css/widgets/widget-nav-menu.min.css' ) );
		$this->assertSame( OPENBUILDER_VERSION, Registry::style_version( 'https://example.test/a.css?foo=1' ) );
	}

	public function test_generated_breakpoint_copy_prints_a_single_version() {
		$templates = glob( OPENBUILDER_PATH . 'assets/css/widgets/templates/widget-*.css' );
		$this->assertNotEmpty( $templates );
		$url = Registry::style_url( basename( $templates[0] ), true );
		wp_register_style( 'ob-test-responsive', $url, array(), Registry::style_version( $url ) );
		ob_start();
		wp_styles()->do_item( 'ob-test-responsive' );
		$tag = ob_get_clean();
		wp_deregister_style( 'ob-test-responsive' );
		$this->assertSame( 1, substr_count( $tag, 'ver=' ), $tag );
	}
}
