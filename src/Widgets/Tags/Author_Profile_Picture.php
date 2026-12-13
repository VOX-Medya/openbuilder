<?php
/**
 * Dynamic tag: Author Profile Picture.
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
 * Avatar of the post author.
 */
class Author_Profile_Picture extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author-profile-picture';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Author Profile Picture', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::AUTHOR_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY, TagsModule::MEDIA_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		global $authordata;
		if ( ! isset( $authordata->ID ) ) {
			$post = get_post();
			// Same global WordPress sets up inside the loop.
			$authordata = $post ? get_userdata( $post->post_author ) : false; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}

		return array(
			'id'  => '',
			'url' => get_avatar_url( (int) get_the_author_meta( 'ID' ) ),
		);
	}
}
