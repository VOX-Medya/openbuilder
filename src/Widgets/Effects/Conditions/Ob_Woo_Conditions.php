<?php
/**
 * OpenBuilder WooCommerce display conditions (ob_ prefix).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects\Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce conditions: cart contents, cart total, the current product
 * (single product pages and Loop Grid items alike, read at evaluation time)
 * and the purchase history of the logged-in user. All of them answer only
 * while WooCommerce is active; with it off, the cart is treated as empty,
 * no product is current and nothing was bought, so `is_not` rules still pass.
 *
 * Saved shape (JSON in e_display_conditions, same wrapper as the core rules):
 * - ob_woo_cart_contains:    comparator (is/is_not), products: [{id, text}]
 * - ob_woo_cart_total:       comparator, woo_cart_total: number
 * - ob_woo_product_in_stock: comparator (is/is_not), status: in_stock|out_of_stock
 * - ob_woo_product_on_sale:  comparator (is/is_not), status: on_sale|not_on_sale
 * - ob_woo_purchased:        comparator (is/is_not), products: [{id, text}]
 */
class Ob_Woo_Conditions {

	/**
	 * Whether WooCommerce is running.
	 *
	 * @return bool
	 */
	public static function active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Rule name => method, empty while WooCommerce is off.
	 *
	 * @return array<string, string>
	 */
	public static function rules() {
		if ( ! self::active() ) {
			return array();
		}
		return array(
			'ob_woo_cart_contains'    => 'cart_contains',
			'ob_woo_cart_total'       => 'cart_total',
			'ob_woo_product_in_stock' => 'product_in_stock',
			'ob_woo_product_on_sale'  => 'product_on_sale',
			'ob_woo_purchased'        => 'purchased',
		);
	}

	/* Rules. */

	/**
	 * Cart holds any of the chosen products (product or variation id).
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	public static function cart_contains( array $rule ) {
		$ids = self::product_ids( $rule );
		if ( ! $ids ) {
			return true;
		}

		$found = false;
		$cart  = self::cart();
		if ( $cart ) {
			foreach ( $cart->get_cart() as $item ) {
				$product_id = isset( $item['product_id'] ) ? (int) $item['product_id'] : 0;
				$variation  = isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
				if ( in_array( $product_id, $ids, true ) || ( $variation && in_array( $variation, $ids, true ) ) ) {
					$found = true;
					break;
				}
			}
		}
		return 'is_not' === $rule['comparator'] ? ! $found : $found;
	}

	/**
	 * Cart total (what the customer pays, taxes included) compared with a number.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	public static function cart_total( array $rule ) {
		$cart  = self::cart();
		$total = $cart ? (float) $cart->get_total( 'edit' ) : 0.0;
		$set   = isset( $rule['woo_cart_total'] ) && is_scalar( $rule['woo_cart_total'] ) ? (float) $rule['woo_cart_total'] : 0.0;

		switch ( $rule['comparator'] ) {
			case 'is':
				return abs( $total - $set ) < 0.001;
			case 'is_not':
				return abs( $total - $set ) >= 0.001;
			case 'is_greater_than_inclusive':
				return $total >= $set;
			case 'is_less_than_inclusive':
				return $total <= $set;
		}
		return false;
	}

	/**
	 * Current product (single page or loop item) is in stock.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	public static function product_in_stock( array $rule ) {
		$expected = isset( $rule['status'] ) ? (string) $rule['status'] : '';
		$product  = self::current_product();
		$match    = $product && ( ( 'in_stock' === $expected ) === $product->is_in_stock() );
		return 'is_not' === $rule['comparator'] ? ! $match : $match;
	}

	/**
	 * Current product (single page or loop item) is on sale.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	public static function product_on_sale( array $rule ) {
		$expected = isset( $rule['status'] ) ? (string) $rule['status'] : '';
		$product  = self::current_product();
		$match    = $product && ( ( 'on_sale' === $expected ) === $product->is_on_sale() );
		return 'is_not' === $rule['comparator'] ? ! $match : $match;
	}

	/**
	 * Logged-in user has bought any of the chosen products.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	public static function purchased( array $rule ) {
		$ids = self::product_ids( $rule );
		if ( ! $ids ) {
			return true;
		}

		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			$found = false;
		} else {
			$found = false;
			foreach ( $ids as $id ) {
				if ( wc_customer_bought_product( $user->user_email, $user->ID, $id ) ) {
					$found = true;
					break;
				}
			}
		}
		return 'is_not' === $rule['comparator'] ? ! $found : $found;
	}

	/* Helpers. */

	/**
	 * Cart, or null outside a front-end request.
	 *
	 * @return \WC_Cart|null
	 */
	private static function cart() {
		$cart = WC()->cart;
		return $cart instanceof \WC_Cart ? $cart : null;
	}

	/**
	 * Product of the current post, read at evaluation time so Loop Grid
	 * items answer for the item being rendered.
	 *
	 * @return \WC_Product|null
	 */
	private static function current_product() {
		$post = get_post();
		if ( ! $post || 'product' !== $post->post_type ) {
			return null;
		}
		$product = wc_get_product( $post );
		return $product ? $product : null;
	}

	/**
	 * Product ids from the rule's `{ id }` list, as positive ints.
	 *
	 * @param array $rule Rule.
	 * @return int[]
	 */
	private static function product_ids( array $rule ) {
		if ( ! isset( $rule['products'] ) || ! is_array( $rule['products'] ) ) {
			return array();
		}
		$ids = array_map( 'absint', array_column( $rule['products'], 'id' ) );
		return array_values( array_filter( $ids ) );
	}

	/* Editor schema. */

	/**
	 * Modal definitions, empty while WooCommerce is off.
	 *
	 * @return array
	 */
	public static function schema() {
		if ( ! self::active() ) {
			return array();
		}

		$products = array(
			'key'          => 'products',
			'label'        => __( 'Products', 'openbuilder' ),
			'type'         => 'autocomplete',
			'options'      => array(),
			'autocomplete' => array(
				'object' => 'post',
				'query'  => array(
					'post_type'   => 'product',
					'post_status' => 'publish',
				),
			),
		);

		return array(
			array(
				'name'        => 'ob_woo_cart_contains',
				'label'       => __( 'Cart Contains', 'openbuilder' ),
				'group'       => 'woo',
				'comparators' => array(
					array(
						'value' => 'is',
						'label' => __( 'Is', 'openbuilder' ),
					),
					array(
						'value' => 'is_not',
						'label' => __( 'Is not', 'openbuilder' ),
					),
				),
				'fields'      => array( $products ),
			),
			array(
				'name'        => 'ob_woo_cart_total',
				'label'       => __( 'Cart Total', 'openbuilder' ),
				'group'       => 'woo',
				'comparators' => array(
					array(
						'value' => 'is',
						'label' => __( 'Is', 'openbuilder' ),
					),
					array(
						'value' => 'is_not',
						'label' => __( 'Is not', 'openbuilder' ),
					),
					array(
						'value' => 'is_greater_than_inclusive',
						'label' => __( 'Greater than or equal', 'openbuilder' ),
					),
					array(
						'value' => 'is_less_than_inclusive',
						'label' => __( 'Less than or equal', 'openbuilder' ),
					),
				),
				'fields'      => array(
					array(
						'key'     => 'woo_cart_total',
						'label'   => __( 'Total', 'openbuilder' ),
						'type'    => 'number',
						'options' => array(),
					),
				),
				'note'        => __( 'What the customer pays, taxes included, in the shop currency.', 'openbuilder' ),
			),
			array(
				'name'        => 'ob_woo_product_in_stock',
				'label'       => __( 'Product In Stock', 'openbuilder' ),
				'group'       => 'woo',
				'comparators' => array(
					array(
						'value' => 'is',
						'label' => __( 'Is', 'openbuilder' ),
					),
					array(
						'value' => 'is_not',
						'label' => __( 'Is not', 'openbuilder' ),
					),
				),
				'fields'      => array(
					array(
						'key'     => 'status',
						'label'   => __( 'Status', 'openbuilder' ),
						'type'    => 'select',
						'options' => array(
							array(
								'value' => 'in_stock',
								'label' => __( 'In stock', 'openbuilder' ),
							),
							array(
								'value' => 'out_of_stock',
								'label' => __( 'Out of stock', 'openbuilder' ),
							),
						),
					),
				),
				'note'        => __( 'The product of the current single product page or loop item.', 'openbuilder' ),
			),
			array(
				'name'        => 'ob_woo_product_on_sale',
				'label'       => __( 'Product On Sale', 'openbuilder' ),
				'group'       => 'woo',
				'comparators' => array(
					array(
						'value' => 'is',
						'label' => __( 'Is', 'openbuilder' ),
					),
					array(
						'value' => 'is_not',
						'label' => __( 'Is not', 'openbuilder' ),
					),
				),
				'fields'      => array(
					array(
						'key'     => 'status',
						'label'   => __( 'Status', 'openbuilder' ),
						'type'    => 'select',
						'options' => array(
							array(
								'value' => 'on_sale',
								'label' => __( 'On sale', 'openbuilder' ),
							),
							array(
								'value' => 'not_on_sale',
								'label' => __( 'Not on sale', 'openbuilder' ),
							),
						),
					),
				),
				'note'        => __( 'The product of the current single product page or loop item.', 'openbuilder' ),
			),
			array(
				'name'        => 'ob_woo_purchased',
				'label'       => __( 'Purchased', 'openbuilder' ),
				'group'       => 'woo',
				'comparators' => array(
					array(
						'value' => 'is',
						'label' => __( 'Is', 'openbuilder' ),
					),
					array(
						'value' => 'is_not',
						'label' => __( 'Is not', 'openbuilder' ),
					),
				),
				'fields'      => array( $products ),
				'note'        => __( 'Whether the logged-in user has bought any of the chosen products.', 'openbuilder' ),
			),
		);
	}
}
