<?php
/**
 * Dynamic tag: Featured Image.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\DynamicTags\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Featured Image.
 */
class Post_Featured_Image extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-featured-image';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Featured Image', 'openbuilder' );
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
		return array( TagsModule::IMAGE_CATEGORY, TagsModule::MEDIA_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'fallback',
			array(
				'label' => __( 'Fallback', 'openbuilder' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		unset( $options );
		$thumbnail_id = get_post_thumbnail_id();

		if ( $thumbnail_id ) {
			$src = wp_get_attachment_image_src( $thumbnail_id, 'full' );
			return array(
				'id'  => $thumbnail_id,
				'url' => $src ? $src[0] : '',
			);
		}

		return $this->get_settings( 'fallback' );
	}
}
