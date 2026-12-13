<?php
/**
 * Classic skin of the older products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the queried products with the store's product loop.
 */
class Skin_Classic extends \Elementor\Skin_Base {

	/**
	 * Skin ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'classic';
	}

	/**
	 * Skin title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Classic', 'openbuilder' );
	}

	/**
	 * Adds the columns control at the start of the layout section.
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
		add_action( 'elementor/element/wc-products/section_layout/after_section_start', array( $this, 'register_controls' ) );
	}

	/**
	 * Columns control.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_controls( Widget_Base $widget ) {
		$this->parent = $widget;
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array_combine( array( '1', '2', '3', '4', '5', '6' ), array( '1', '2', '3', '4', '5', '6' ) ),
				'default' => '4',
			)
		);
	}

	/**
	 * Adds the `product` class to post classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public function add_product_class( $classes ) {
		$classes[] = 'product';
		return $classes;
	}

	/**
	 * Prints the loop.
	 */
	public function render() {
		$this->parent->query_posts();
		$query = $this->parent->get_query();
		if ( ! $query->have_posts() ) {
			return;
		}

		global $woocommerce_loop;
		$woocommerce_loop['columns'] = (int) $this->get_instance_value( 'columns' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.

		add_filter( 'post_class', array( $this, 'add_product_class' ) );

		echo '<div class="woocommerce columns-' . esc_attr( $woocommerce_loop['columns'] ) . '">';
		woocommerce_product_loop_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			wc_get_template_part( 'content', 'product' );
		}
		woocommerce_product_loop_end();
		woocommerce_reset_loop();
		wp_reset_postdata();
		echo '</div>';

		remove_filter( 'post_class', array( $this, 'add_product_class' ) );
	}
}
