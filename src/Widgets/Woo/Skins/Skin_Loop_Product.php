<?php
/**
 * Products skin of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Skins;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Loop\Skins\Skin_Loop_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists products with a loop item template. The query settings are saved as
 * `product_query_*` and turned into a store product query by Loop_Products.
 */
class Skin_Loop_Product extends Skin_Loop_Base {

	/**
	 * Linked product sources that have no term / author filters.
	 */
	const LINKED_SOURCES = array( 'cross_sells', 'related_products', 'upsells' );

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'product';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Products', 'openbuilder' );
	}

	/**
	 * Product query controls.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_query_controls( Widget_Base $widget ) {
		$this->parent = $widget;

		$hidden = array();
		foreach ( array( 'avoid_duplicates', 'date_after', 'date_before', 'exclude', 'exclude_authors', 'exclude_ids', 'exclude_term_ids', 'include', 'include_authors', 'include_term_ids', 'offset', 'query_exclude', 'query_include', 'select_date' ) as $field ) {
			$hidden[ $field ] = array( 'condition' => array( 'post_type!' => self::LINKED_SOURCES ) );
		}

		$this->add_group_control(
			'query-group',
			array(
				'name'           => 'query',
				'post_type'      => 'product',
				'presets'        => array( 'include', 'exclude', 'order' ),
				'fields_options' => array_merge(
					array(
						'post_type' => array(
							'default' => 'product',
							'options' => array(
								'current_query'    => __( 'Current query', 'openbuilder' ),
								'product'          => __( 'Latest products', 'openbuilder' ),
								'sale'             => __( 'On sale', 'openbuilder' ),
								'featured'         => __( 'Featured', 'openbuilder' ),
								'by_id'            => __( 'Manual selection', 'openbuilder' ),
								'related_products' => __( 'Related products', 'openbuilder' ),
								'upsells'          => __( 'Upsells', 'openbuilder' ),
								'cross_sells'      => __( 'Cross-sells', 'openbuilder' ),
							),
						),
						'orderby'   => array(
							'default' => 'date',
							'options' => array(
								'date'       => __( 'Date', 'openbuilder' ),
								'title'      => __( 'Title', 'openbuilder' ),
								'price'      => __( 'Price', 'openbuilder' ),
								'popularity' => __( 'Popularity', 'openbuilder' ),
								'rating'     => __( 'Rating', 'openbuilder' ),
								'rand'       => __( 'Random', 'openbuilder' ),
								'menu_order' => __( 'Menu order', 'openbuilder' ),
							),
						),
						'exclude'   => array(
							'options' => array(
								'current_post'     => __( 'Current post', 'openbuilder' ),
								'manual_selection' => __( 'Manual selection', 'openbuilder' ),
								'terms'            => __( 'Term', 'openbuilder' ),
							),
						),
						'include'   => array(
							'options' => array(
								'terms' => __( 'Term', 'openbuilder' ),
							),
						),
					),
					$hidden
				),
				'exclude'        => array( 'posts_per_page', 'exclude_authors', 'authors', 'offset', 'related_fallback', 'related_ids', 'query_id', 'avoid_duplicates', 'ignore_sticky_posts' ),
			)
		);

		$notes = array(
			'related_products_note'     => array( 'related_products', __( 'Related products need a single product context, such as a single product template.', 'openbuilder' ) ),
			'upsells_products_note'     => array( 'upsells', __( 'Upsells need a single product context, such as a single product template.', 'openbuilder' ) ),
			'cross_sells_products_note' => array( 'cross_sells', __( 'Cross-sells show products linked to the items in the cart; use this on a cart page.', 'openbuilder' ) ),
		);
		foreach ( $notes as $id => $note ) {
			$this->add_control(
				$id,
				array(
					'type'       => Controls_Manager::ALERT,
					'alert_type' => 'info',
					'content'    => $note[1],
					'condition'  => array( 'product_query_post_type' => $note[0] ),
				)
			);
		}
	}

	/**
	 * Store markup expects the `woocommerce` class around products.
	 */
	public function render() {
		global $wp_query;
		$this->parent->add_render_attribute( '_wrapper', 'class', 'woocommerce' );
		$wp_query->is_loop_product = true;
		parent::render();
		$wp_query->is_loop_product = null;
	}

	/**
	 * Each item gets the global product set.
	 */
	protected function render_post() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			$product = wc_get_product( get_the_ID() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose; store templates read it.
		}
		parent::render_post();
	}
}
