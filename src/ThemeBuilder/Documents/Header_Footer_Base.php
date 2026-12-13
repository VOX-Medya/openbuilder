<?php
/**
 * Shared behaviour of header and footer templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

use Elementor\Controls_Manager;
use Elementor\Core\DocumentTypes\Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Header or footer template.
 */
abstract class Header_Footer_Base extends Theme_Section_Document {

	/**
	 * {@inheritdoc}
	 */
	public function get_css_wrapper_selector() {
		return '.elementor-' . $this->get_main_id();
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function get_editor_panel_categories() {
		$categories = array(
			'theme-elements' => array(
				'title'  => __( 'Site', 'openbuilder' ),
				'active' => true,
			),
		);
		return $categories + parent::get_editor_panel_categories();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		Post::register_style_controls( $this );

		$this->update_control( 'section_page_style', array( 'label' => __( 'Style', 'openbuilder' ) ) );

		$this->start_injection( array( 'of' => 'margin' ) );

		// Hidden control that adds two layout rules to the template CSS. The selectors
		// match the CSS existing sites already have for these templates.
		$this->add_control(
			'hidden_header_footer_style_control',
			array(
				'type'      => Controls_Manager::HIDDEN,
				'default'   => 'hidden_control',
				'selectors' => array(
					'.elementor-theme-builder-content-area' => 'height: 400px;',
					'.elementor-location-header:before, .elementor-location-footer:before' => 'content: ""; display: table; clear: both;',
				),
			)
		);

		$this->end_injection();
	}
}
