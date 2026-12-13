<?php
/**
 * Locked "Pro" placeholders for widgets that are off on purpose.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Pro does not offer the store widgets without WooCommerce, nor the breadcrumbs
 * without Yoast SEO. The free plugin's placeholders for them must not show.
 */
class PromotionPlaceholdersTest extends TestCase {

	protected function tearDown(): void {
		remove_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
		remove_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_true' );
		Registry::reset();
	}

	public function test_feed_drops_widgets_withheld_while_woocommerce_is_off() {
		if ( class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'WooCommerce is active here.' );
		}
		Registry::reset();
		$feed = array(
			'pro_widgets' => array(
				array( 'name' => 'woocommerce-menu-cart' ),
				array( 'name' => 'woocommerce-products' ),
				array( 'name' => 'not-an-openbuilder-widget' ),
			),
		);
		$data = ( new Registry() )->drop_promotion_widgets( $feed );
		$this->assertSame( array( 'not-an-openbuilder-widget' ), array_column( $data['pro_widgets'], 'name' ) );
	}

	public function test_breadcrumbs_placeholder_follows_the_integration_switch() {
		Registry::reset();
		add_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
		$this->assertContains( 'breadcrumbs', Registry::withheld_widget_names() );
		remove_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
		add_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_true' );
		$this->assertNotContains( 'breadcrumbs', Registry::withheld_widget_names() ); // Filters are removed in tearDown().
	}

	/**
	 * Elementor returns freshly fetched feed data directly after storing it, so
	 * the cache read filter never sees it on a cold cache.
	 */
	public function test_cold_feed_fetch_leaves_withheld_widgets_out_of_the_editor_list() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! class_exists( '\\Elementor\\Api' ) ) {
			$this->markTestSkipped( 'Needs Elementor without Pro.' );
		}
		add_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
		Registry::reset();
		$key  = Registry::INFO_TRANSIENT_PREFIX . ELEMENTOR_VERSION;
		$mock = static function ( $pre, $args, $url ) {
			// Only Elementor's info endpoint is answered; every other request goes on as usual.
			if ( 0 !== strpos( (string) $url, \Elementor\Api::$api_info_url ) ) {
				return $pre;
			}
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode(
					array(
						'pro_widgets' => array(
							array( 'name' => 'breadcrumbs', 'title' => 'Breadcrumbs' ),
							array( 'name' => 'not-an-openbuilder-widget', 'title' => 'Other' ),
						),
					)
				),
				'response' => array( 'code' => 200, 'message' => 'OK' ),
				'cookies'  => array(),
				'filename' => null,
			);
		};
		// Keep the installation's own feed cache: value and expiry are put back afterwards.
		// The raw option is read where there is one: get_transient() would run the plugin's own read filter on it.
		$ext      = wp_using_ext_object_cache();
		$previous = $ext ? get_transient( $key ) : get_option( '_transient_' . $key, false );
		$expires  = $ext ? 0 : (int) get_option( '_transient_timeout_' . $key, 0 );
		delete_transient( $key );
		add_filter( 'pre_http_request', $mock, 10, 3 );
		try {
			( new \OpenBuilder\Widgets\Promotions\Module() )->editor_settings( array() );
			$list = \Elementor\Api::get_promotion_widgets(); // What Elementor merges into the editor config.
		} finally {
			remove_filter( 'pre_http_request', $mock, 10 );
			remove_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
			delete_transient( $key );
			if ( false !== $previous ) {
				$left = $expires > time() ? $expires - time() : ( $expires ? 1 : 12 * HOUR_IN_SECONDS ); // Unknown expiry: Elementor's own 12 hours.
				set_transient( $key, $previous, $left );
			}
		}
		$this->assertSame( array( 'not-an-openbuilder-widget' ), array_column( $list, 'name' ) );
	}

	public function test_withheld_widget_gets_no_placeholder_even_with_nothing_registered_under_its_name() {
		if ( ! class_exists( '\\Elementor\\Modules\\Promotions\\Widgets\\Pro_Widget_Promotion' ) ) {
			$this->markTestSkipped( 'Needs Elementor.' );
		}
		add_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
		Registry::reset();
		$make = static function ( $name ) {
			return new \Elementor\Modules\Promotions\Widgets\Pro_Widget_Promotion( array(), array( 'widget_name' => $name, 'widget_title' => $name ) );
		};
		$this->assertFalse( ( new Registry() )->skip_promotion_placeholder( true, $make( 'breadcrumbs' ) ) );
		$this->assertTrue( ( new Registry() )->skip_promotion_placeholder( true, $make( 'not-an-openbuilder-widget' ) ) );
	}
}
