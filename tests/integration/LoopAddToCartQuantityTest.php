<?php
/**
 * The loop item add to cart widget loads the script that copies the quantity box into the AJAX button.
 *
 * The behaviour itself is checked in a browser (_work/browser/atc-loop-qty.js): without the script
 * the button keeps data-quantity="1" and adds one unit whatever the box says.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Woo\Product_Add_To_Cart;
use PHPUnit\Framework\TestCase;

/**
 * Script wiring of the add to cart widget.
 */
class LoopAddToCartQuantityTest extends TestCase {

	public function test_widget_loads_the_script_that_syncs_the_quantity() {
		$widget = ( new ReflectionClass( Product_Add_To_Cart::class ) )->newInstanceWithoutConstructor();
		$this->assertContains( 'ob-woo-pages', $widget->get_script_depends() );
	}

	public function test_script_attaches_a_handler_to_the_widget_and_updates_data_quantity() {
		$js = file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/frontend/woo-pages.js' );
		$this->assertStringContainsString( "add( 'woocommerce-product-add-to-cart'", $js );
		$this->assertStringContainsString( "'data-quantity'", $js );
		$this->assertStringContainsString( '.e-loop-add-to-cart-form input.qty', $js );
	}
}
