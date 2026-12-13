<?php
/**
 * Product Terms dynamic tag.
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
 * Product Terms.
 */
class Product_Terms extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-terms-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Terms', 'openbuilder' );
	}

	/**
	 * "Before" defaults to the categories label.
	 */
	protected function register_advanced_section() {
		parent::register_advanced_section();
		$this->update_control( 'before', array( 'default' => \OpenBuilder\Widgets\Creative\Controls::default_text( 'Categories' ) . ': ' ) );
	}

	/**
	 * Taxonomy, separator and product.
	 */
	protected function register_controls() {
		$options = array();
		foreach ( get_taxonomies(
			array(
				'show_in_nav_menus' => true,
				'object_type'       => array( 'product' ),
			),
			'objects'
		) as $taxonomy => $object ) {
			$options[ $taxonomy ] = $object->label;
		}
		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $options,
				'default' => 'product_cat',
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Separator', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ', ',
			)
		);
		$this->add_product_id_control();
	}

	/**
	 * Prints the linked terms.
	 */
	public function render() {
		$settings = $this->get_settings_for_display();
		$product  = $this->get_product( $settings['product_id'] );
		if ( $product ) {
			echo wp_kses_post( get_the_term_list( $product->get_id(), $settings['taxonomy'], '', $settings['separator'] ) );
		}
	}
}
