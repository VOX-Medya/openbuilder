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

	/**
	 * Empties the feed cache and returns what was there: the raw option rows, never through get_transient(),
	 * which runs the plugin's own read filter on the value.
	 *
	 * @param string $key Transient name.
	 * @return array Saved rows for restore_feed_cache().
	 */
	private function empty_feed_cache( $key ) {
		$saved = array(
			'value'   => get_option( '_transient_' . $key, false ),
			'expires' => (int) get_option( '_transient_timeout_' . $key, 0 ),
		);
		delete_option( '_transient_' . $key );
		delete_option( '_transient_timeout_' . $key );
		return $saved;
	}

	/**
	 * Puts the exact rows back (no filter, same expiry).
	 *
	 * @param string $key   Transient name.
	 * @param array  $saved Result of empty_feed_cache().
	 */
	private function restore_feed_cache( $key, array $saved ) {
		delete_option( '_transient_' . $key );
		delete_option( '_transient_timeout_' . $key );
		if ( false !== $saved['value'] ) {
			add_option( '_transient_' . $key, $saved['value'], '', 'no' );
			if ( $saved['expires'] ) {
				add_option( '_transient_timeout_' . $key, $saved['expires'], '', 'no' );
			}
		}
	}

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
		if ( wp_using_ext_object_cache() ) {
			// The stored value cannot be read raw or put back exactly through an external cache.
			$this->markTestSkipped( 'A persistent object cache holds the feed transient here.' );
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
		$saved = $this->empty_feed_cache( $key );
		$user  = get_current_user_id();
		wp_set_current_user( 1 ); // The feed is primed for administrators.
		add_filter( 'pre_http_request', $mock, 10, 3 );
		try {
			( new \OpenBuilder\Widgets\Promotions\Module() )->editor_settings( array() );
			$list = \Elementor\Api::get_promotion_widgets(); // What Elementor merges into the editor config.
		} finally {
			remove_filter( 'pre_http_request', $mock, 10 );
			remove_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_false' );
			wp_set_current_user( $user );
			$this->restore_feed_cache( $key, $saved );
		}
		$this->assertSame( array( 'not-an-openbuilder-widget' ), array_column( $list, 'name' ) );
	}

	public function test_the_feed_is_not_fetched_for_users_who_are_not_administrators() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! class_exists( '\\Elementor\\Api' ) ) {
			$this->markTestSkipped( 'Needs Elementor without Pro.' );
		}
		if ( wp_using_ext_object_cache() ) {
			$this->markTestSkipped( 'A persistent object cache holds the feed transient here.' );
		}
		$key      = Registry::INFO_TRANSIENT_PREFIX . ELEMENTOR_VERSION;
		$saved    = $this->empty_feed_cache( $key ); // A warm cache would make no request either way.
		$user     = get_current_user_id();
		$requests = 0;
		$count    = static function ( $pre, $args, $url ) use ( &$requests ) {
			++$requests;
			return new \WP_Error( 'ob_test', 'No network in this test.' );
		};
		// An editor that exists only in memory (no id in the users table), so nothing is left behind on Multisite.
		$previous             = $GLOBALS['current_user'] ?? null;
		$editor               = new \WP_User();
		$editor->ID           = PHP_INT_MAX;
		$editor->roles        = array( 'editor' );
		$editor->allcaps      = array_merge( get_role( 'editor' )->capabilities, array( 'editor' => true ) );
		$GLOBALS['current_user'] = $editor;
		$this->assertFalse( current_user_can( 'manage_options' ) );
		$this->assertTrue( current_user_can( 'edit_posts' ) );
		add_filter( 'pre_http_request', $count, 10, 3 );
		try {
			( new \OpenBuilder\Widgets\Promotions\Module() )->editor_settings( array() );
		} finally {
			remove_filter( 'pre_http_request', $count, 10 );
			$GLOBALS['current_user'] = $previous;
			wp_set_current_user( $user );
			$this->restore_feed_cache( $key, $saved );
		}
		$this->assertSame( 0, $requests );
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
