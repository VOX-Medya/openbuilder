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
		$this->assertNotContains( 'breadcrumbs', Registry::withheld_widget_names() );
		remove_filter( 'openbuilder/site/breadcrumbs/enabled', '__return_true' );
	}
}
