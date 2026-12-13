<?php
/**
 * Product Rating dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product Rating.
 */
class Product_Rating extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-rating-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Rating', 'openbuilder' );
	}

	/**
	 * Field and product.
	 */
	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => __( 'Format', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'average_rating' => __( 'Average Rating', 'openbuilder' ),
					'rating_count'   => __( 'Rating Count', 'openbuilder' ),
					'review_count'   => __( 'Review Count', 'openbuilder' ),
				),
				'default' => 'average_rating',
			)
		);
		$this->add_product_id_control();
	}

	/**
	 * Prints the rating value.
	 */
	public function render() {
		$settings = $this->get_settings_for_display();
		$product  = $this->get_product( $settings['product_id'] );
		if ( ! $product ) {
			return;
		}
		$values = array(
			'average_rating' => 'get_average_rating',
			'rating_count'   => 'get_rating_count',
			'review_count'   => 'get_review_count',
		);
		if ( isset( $values[ $settings['field'] ] ) ) {
			echo esc_html( $product->{ $values[ $settings['field'] ] }() );
		}
	}
}
