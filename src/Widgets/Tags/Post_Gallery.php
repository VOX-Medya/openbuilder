<?php
/**
 * Dynamic tag: Post Image Attachments.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Images used in the post content (image and gallery blocks) and attached to it.
 */
class Post_Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-gallery';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Image Attachments', 'openbuilder' );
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
		return array( TagsModule::GALLERY_CATEGORY );
	}

	/**
	 * Image posts referenced by blocks.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array
	 */
	private function block_images( array $blocks ) {
		$images = array();
		foreach ( $blocks as $block ) {
			if ( 'core/image' === $block['blockName'] ) {
				$images[] = get_post( isset( $block['attrs']['id'] ) ? $block['attrs']['id'] : null );
			} elseif ( 'core/gallery' === $block['blockName'] ) {
				foreach ( $block['innerBlocks'] as $inner ) {
					if ( 'core/image' === $inner['blockName'] ) {
						$images[] = get_post( isset( $inner['attrs']['id'] ) ? $inner['attrs']['id'] : null );
					}
				}
			}
		}
		return $images;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$images = array_merge(
			$this->block_images( parse_blocks( get_the_content() ) ),
			get_attached_media( 'image', get_the_ID() )
		);

		$value = array();
		$seen  = array();
		foreach ( $images as $image ) {
			$id = $image ? $image->ID : null;
			if ( ! in_array( $id, $seen, true ) ) {
				$seen[]  = $id;
				$value[] = array( 'id' => $id );
			}
		}

		return $value;
	}
}
