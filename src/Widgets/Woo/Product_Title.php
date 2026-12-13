<?php
/**
 * Product title widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A heading that shows the product title.
 */
class Product_Title extends \Elementor\Widget_Heading {

	use Widget_Common;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-title';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Title', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-title';
	}

	/**
	 * Heading controls with the product title tag as default.
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( $this->get_name() ) );
		$this->update_control(
			'title',
			array(
				'dynamic' => array(
					'default' => \Elementor\Plugin::$instance->dynamic_tags->tag_data_to_tag_text( null, 'woocommerce-product-title-tag' ),
				),
			),
			array( 'recursive' => true )
		);
	}

	/**
	 * Wrapper classes of the page title heading.
	 *
	 * @return string
	 */
	protected function get_html_wrapper_class() {
		return parent::get_html_wrapper_class() . ' elementor-page-title elementor-widget-heading';
	}

	/**
	 * Heading markup with the store's title classes.
	 */
	protected function render() {
		$this->add_render_attribute( 'title', 'class', array( 'product_title', 'entry-title' ) );
		parent::render();
	}
}
