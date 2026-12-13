<?php
/**
 * Archive Title widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Archive Title, a heading filled by the "archive-title" dynamic tag.
 */
class Archive_Title extends Title_Widget_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-archive-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Archive Title', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-archive-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements-archive' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'title', 'heading', 'archive' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_dynamic_tag_name() {
		return 'archive-title';
	}
}
