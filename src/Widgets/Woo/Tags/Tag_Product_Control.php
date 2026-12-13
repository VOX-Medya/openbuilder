<?php
/**
 * Product picker of the WooCommerce dynamic tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the `product_id` control. Its default is false so the current
 * product is used when none is chosen.
 */
trait Tag_Product_Control {

	use \OpenBuilder\Widgets\Woo\Product_Id_Trait;

	/**
	 * Dynamic tag group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'woocommerce';
	}

	/**
	 * Adds the product picker.
	 */
	public function add_product_id_control() {
		$this->add_control(
			'product_id',
			array(
				'label'        => __( 'Product', 'openbuilder' ),
				'type'         => 'query',
				'options'      => array(),
				'label_block'  => true,
				'autocomplete' => array(
					'object' => 'post',
					'query'  => array(
						'post_type'   => array( 'product' ),
						'post_status' => array( 'publish' ),
					),
				),
				'default'      => false,
			)
		);
	}

	/**
	 * Shown as an atomic tag in the v4 editor.
	 *
	 * @return array
	 */
	public function get_editor_config() {
		$config                            = parent::get_editor_config();
		$config['force_convert_to_atomic'] = true;
		return $config;
	}
}
