<?php
/**
 * Dynamic tag: Author Name.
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
 * Author Name.
 */
class Author_Name extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author-name';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Author Name', 'openbuilder' );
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
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		echo wp_kses_post( get_the_author() );
	}
}
