<?php
/**
 * Dynamic tag: Comments URL.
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
 * Link to the comments of the current post.
 */
class Comments_URL extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'comments-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Comments URL', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::COMMENTS_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		return get_comments_link();
	}
}
