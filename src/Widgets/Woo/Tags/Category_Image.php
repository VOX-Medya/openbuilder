<?php
/**
 * Product category image dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\Widgets\Loop\Taxonomy\Taxonomy_Loop_Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thumbnail of the product category in context.
 */
class Category_Image extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-category-image-tag';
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
	 * Dynamic tag group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'woocommerce';
	}

	/**
	 * Tag categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * Category of the taxonomy loop item, the category archive or the
	 * product's first category.
	 *
	 * @return int
	 */
	private function category_id() {
		global $wp_query;

		if ( class_exists( Taxonomy_Loop_Provider::class ) && Taxonomy_Loop_Provider::is_loop_taxonomy() && ! empty( $wp_query->loop_term ) ) {
			return isset( $wp_query->loop_term->term_id ) ? (int) $wp_query->loop_term->term_id : 0;
		}
		if ( is_product_category() ) {
			return get_queried_object_id();
		}
		if ( is_product() ) {
			$product = wc_get_product();
			$ids     = $product ? $product->get_category_ids() : array();
			return $ids ? (int) $ids[0] : 0;
		}
		return 0;
	}

	/**
	 * Image ID and URL.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	public function get_value( array $options = array() ) {
		$category = $this->category_id();
		$image_id = $category ? get_term_meta( $category, 'thumbnail_id', true ) : 0;
		if ( empty( $image_id ) ) {
			return array();
		}
		$src = wp_get_attachment_image_src( $image_id, 'full' );
		return array(
			'id'  => $image_id,
			'url' => $src[0],
		);
	}
}
