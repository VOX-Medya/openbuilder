<?php
/**
 * Page Title widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page Title, a heading filled by the "page-title" dynamic tag.
 */
class Page_Title extends Title_Widget_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-page-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Page Title', 'openbuilder' );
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
		return array( 'theme-elements' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'title', 'heading', 'page' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_dynamic_tag_name() {
		return 'page-title';
	}
}
