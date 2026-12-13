<?php
/**
 * Featured Image widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

use Elementor\Widget_Image;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image widget filled with the post's featured image.
 */
class Post_Featured_Image extends Widget_Image {

	use Widget_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-post-featured-image';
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
	public function get_icon() {
		return 'eicon-featured-image';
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
		return array( 'image', 'featured', 'thumbnail' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->update_control(
			'image',
			array(
				'dynamic' => array(
					'default' => \Elementor\Plugin::$instance->dynamic_tags->tag_data_to_tag_text( null, 'post-featured-image' ),
				),
			),
			array( 'recursive' => true )
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_html_wrapper_class() {
		return parent::get_html_wrapper_class() . ' elementor-widget-' . parent::get_name();
	}
}
