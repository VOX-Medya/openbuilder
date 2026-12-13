<?php
/**
 * Dynamic tag: Post Field Image (Plus).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Featured image of the chosen post: the current one, its parent, a specific
 * post, or the first post of an ACF relationship field.
 */
class Post_Field_Image extends \Elementor\Core\DynamicTags\Data_Tag {

	use Post_Source;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-post-field-image';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Field Image (Plus)', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::POST_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$post = $this->source_post();
		if ( ! $post instanceof \WP_Post ) {
			return array();
		}

		$image_id = (int) get_post_thumbnail_id( $post );
		if ( $image_id < 1 ) {
			return array();
		}

		$src = wp_get_attachment_image_src( $image_id, 'full' );
		if ( empty( $src[0] ) ) {
			return array();
		}

		return array(
			'id'  => $image_id,
			'url' => $src[0],
		);
	}
}
