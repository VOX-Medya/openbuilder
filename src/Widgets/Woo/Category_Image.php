<?php
/**
 * Product category image widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The featured image of the product category in context.
 */
class Category_Image extends \Elementor\Widget_Image {

	use Widget_Common;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-category-image';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Category Image', 'openbuilder' );
	}

	/**
	 * Image controls with the category image tag as default.
	 */
	protected function register_controls() {
		parent::register_controls();
		$this->update_control(
			'image',
			array(
				'dynamic' => array(
					'default' => \Elementor\Plugin::$instance->dynamic_tags->tag_data_to_tag_text( null, 'woocommerce-category-image-tag' ),
				),
			),
			array( 'recursive' => true )
		);
	}
}
