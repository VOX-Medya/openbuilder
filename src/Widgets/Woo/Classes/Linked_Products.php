<?php
/**
 * Related, upsell and cross-sell product lists of the products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the store's linked product sections with the widget's heading and
 * layout. Also used when the store refreshes cart fragments.
 */
class Linked_Products {

	/**
	 * Related products of the current product.
	 *
	 * @param array $settings Widget settings.
	 * @return string|false|null
	 */
	public static function related( $settings ) {
		global $product;
		$product = wc_get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		if ( ! $product ) {
			return null;
		}
		return self::content( $settings, 'related_products', 'woocommerce_product_related_products_heading', 'products_related_title_text' );
	}

	/**
	 * Upsells of the current product.
	 *
	 * @param array $settings Widget settings.
	 * @return string|false
	 */
	public static function upsells( $settings ) {
		return self::content( $settings, 'upsells', 'woocommerce_product_upsells_products_heading', 'products_upsells_title_text' );
	}

	/**
	 * Cross-sells of the cart.
	 *
	 * @param array $settings Widget settings.
	 * @return string|false
	 */
	public static function cross_sells( $settings ) {
		return self::content( $settings, 'cross_sells', 'woocommerce_product_cross_sells_products_heading', 'products_cross_sells_title_text' );
	}

	/**
	 * Section markup.
	 *
	 * @param array  $settings  Widget settings.
	 * @param string $type      List type.
	 * @param string $hook      Heading filter.
	 * @param string $title_key Heading setting.
	 * @return string|false
	 */
	private static function content( $settings, $type, $hook, $title_key ) {
		add_filter(
			$hook,
			function ( $heading ) use ( $settings, $title_key ) {
				return ! empty( $settings[ $title_key ] ) ? $settings[ $title_key ] : $heading;
			},
			10,
			1
		);

		$args = self::args( $settings, $type );

		ob_start();
		if ( 'related_products' === $type ) {
			woocommerce_related_products( $args );
		} elseif ( 'upsells' === $type ) {
			woocommerce_upsell_display( $args['limit'], $args['columns'], $args['orderby'], $args['order'] );
		} else {
			// Cross-sells sit on cart pages, outside the cart's own store wrapper.
			echo '<div class="woocommerce">';
			woocommerce_cross_sell_display( $args['limit'], $args['columns'], $args['orderby'], $args['order'] );
			echo '</div>';
		}
		$html = ob_get_clean();

		if ( ! $html ) {
			return false;
		}
		return wp_kses_post( str_replace( '<ul class="products', '<ul class="products elementor-grid', $html ) );
	}

	/**
	 * Arguments for the store's template functions.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $type     List type.
	 * @return array
	 */
	private static function args( $settings, $type ) {
		$limit_key = 'related_products' === $type ? 'posts_per_page' : 'limit';
		$args      = array(
			$limit_key => '-1',
			'columns'  => ! empty( $settings['columns'] ) ? $settings['columns'] : 4,
			'orderby'  => ! empty( $settings['query_orderby'] ) ? $settings['query_orderby'] : 'rand',
			'order'    => ! empty( $settings['query_order'] ) ? $settings['query_order'] : 'desc',
		);
		if ( ! empty( $settings['rows'] ) ) {
			$args[ $limit_key ] = $args['columns'] * $settings['rows'];
		}
		return $args;
	}
}
