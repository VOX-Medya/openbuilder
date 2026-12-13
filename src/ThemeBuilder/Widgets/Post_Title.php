<?php
/**
 * Post Title widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post Title, a heading filled by the "post-title" dynamic tag.
 */
class Post_Title extends Title_Widget_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-post-title';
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
	public function get_icon() {
		return 'eicon-post-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements-single' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'title', 'heading', 'post' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_dynamic_tag_name() {
		return 'post-title';
	}
}
