<?php
/**
 * Site Title widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

use Elementor\Controls_Manager;
use Elementor\Widget_Heading;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Heading with the site title, linked to the home page.
 */
class Site_Title extends Widget_Heading {

	use Widget_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-site-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Site Title', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-site-title';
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
		return array( 'site', 'title', 'name' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$tags = \Elementor\Plugin::$instance->dynamic_tags;

		$this->update_control(
			'title',
			array( 'dynamic' => array( 'default' => $tags->tag_data_to_tag_text( null, 'site-title' ) ) ),
			array( 'recursive' => true )
		);

		$this->update_control(
			'link',
			array( 'dynamic' => array( 'default' => $tags->tag_data_to_tag_text( null, 'site-url' ) ) ),
			array( 'recursive' => true )
		);

		$this->add_control(
			'site_identity_notice',
			array(
				'type'       => Controls_Manager::ALERT,
				'alert_type' => 'info',
				'content'    => esc_html__( 'The site title comes from Settings → General in WordPress.', 'openbuilder' ),
			),
			array(
				'position' => array(
					'of'   => 'title',
					'type' => 'control',
					'at'   => 'before',
				),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_html_wrapper_class() {
		return parent::get_html_wrapper_class() . ' elementor-widget-' . parent::get_name();
	}
}
