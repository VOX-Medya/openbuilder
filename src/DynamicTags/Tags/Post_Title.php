<?php
/**
 * Dynamic tag: Post Title.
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
 * Post Title.
 */
class Post_Title extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Title', 'openbuilder' );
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
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		echo wp_kses_post( get_the_title() );
	}
}
