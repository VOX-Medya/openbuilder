<?php
/**
 * The purchase summary widget must not show a real order to visitors who add ?preview=true.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Woo\Purchase_Summary;
use PHPUnit\Framework\TestCase;

/**
 * Preview rules of the purchase summary widget.
 */
class PurchaseSummaryPreviewTest extends TestCase {

	protected function tearDown(): void {
		$GLOBALS['wp_query']->is_preview = false;
		wp_set_current_user( 0 );
	}

	private function is_order_preview() {
		$widget = ( new ReflectionClass( Purchase_Summary::class ) )->newInstanceWithoutConstructor();
		$method = new ReflectionMethod( $widget, 'is_order_preview' );
		return $method->invoke( $widget, \Elementor\Plugin::$instance );
	}

	private function user( $login, $role ) {
		$user = get_user_by( 'login', $login );
		return $user ? $user->ID : wp_insert_user(
			array(
				'user_login' => $login,
				'user_pass'  => wp_generate_password(),
				'user_email' => $login . '@example.test',
				'role'       => $role,
			)
		);
	}

	public function test_visitor_with_preview_flag_gets_no_order_preview() {
		$GLOBALS['wp_query']->is_preview = true;

		wp_set_current_user( 0 );
		$this->assertFalse( $this->is_order_preview(), 'A guest can switch the preview on.' );

		wp_set_current_user( $this->user( 'ob-bh-subscriber', 'subscriber' ) );
		$this->assertFalse( $this->is_order_preview(), 'A customer can switch the preview on.' );
	}

	public function test_shop_manager_gets_the_order_preview_on_a_post_preview() {
		$GLOBALS['wp_query']->is_preview = true;
		wp_set_current_user( $this->user( 'ob-bh-shop-manager', 'shop_manager' ) );
		$this->assertTrue( $this->is_order_preview() );
	}

	public function test_no_preview_without_the_flag() {
		$GLOBALS['wp_query']->is_preview = false;
		wp_set_current_user( $this->user( 'ob-bh-shop-manager', 'shop_manager' ) );
		$this->assertFalse( $this->is_order_preview() );
	}
}
