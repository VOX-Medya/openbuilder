<?php
/**
 * A product edited with Elementor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Document type of products built with Elementor.
 */
class Product_Post extends \Elementor\Core\DocumentTypes\Post {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties        = parent::get_properties();
		$properties['cpt'] = array( 'product' );
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'product-post';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Product Post', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Product Posts', 'openbuilder' );
	}
}
