<?php
/**
 * Custom CSS on elements, pages and site settings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Features;

use Elementor\Controls_Manager;
use Elementor\Controls_Stack;
use Elementor\Core\DynamicTags\Dynamic_CSS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces the free plugin's Custom CSS teaser with a working `custom_css`
 * control and prints saved CSS into the generated stylesheets, using the same
 * setting name, the `selector` placeholder and the same output comments, so
 * existing CSS keeps working unchanged.
 */
class CustomCss {

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/element/after_section_end', array( $this, 'replace_teaser' ), 10, 2 );
		add_action( 'elementor/element/parse_css', array( $this, 'add_element_css' ), 10, 2 );
		add_action( 'elementor/css-file/post/parse', array( $this, 'add_document_css' ) );
	}

	/**
	 * Swaps the teaser section for the real control.
	 *
	 * @param Controls_Stack $stack      Element, document or kit.
	 * @param string         $section_id Section that just ended.
	 */
	public function replace_teaser( Controls_Stack $stack, $section_id ) {
		if ( 'section_custom_css_pro' !== $section_id ) {
			return;
		}

		$controls = \Elementor\Plugin::$instance->controls_manager;
		$teaser   = $controls->get_control_from_stack( $stack->get_unique_name(), 'section_custom_css_pro' );
		if ( is_wp_error( $teaser ) || empty( $teaser ) ) {
			return;
		}

		$controls->remove_control_from_stack( $stack->get_unique_name(), array( 'section_custom_css_pro', 'custom_css_pro' ) );

		$stack->start_controls_section(
			'section_custom_css',
			array(
				'label' => esc_html__( 'Custom CSS', 'openbuilder' ),
				'tab'   => $teaser['tab'],
			)
		);

		$stack->add_control(
			'custom_css',
			array(
				'label'       => esc_html__( 'Add your own custom CSS', 'openbuilder' ),
				'type'        => Controls_Manager::CODE,
				'description' => esc_html__( 'Use "selector" to target this element, for example: selector .title { color: red; }', 'openbuilder' ),
				'language'    => 'css',
				'render_type' => 'ui',
			)
		);

		$stack->end_controls_section();
	}

	/**
	 * Adds an element's CSS to the post stylesheet.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $post_css Stylesheet being built.
	 * @param \Elementor\Element_Base        $element  Element.
	 */
	public function add_element_css( $post_css, $element ) {
		if ( $post_css instanceof Dynamic_CSS ) {
			return;
		}

		$settings = $element->get_settings();
		$css      = isset( $settings['custom_css'] ) ? trim( (string) $settings['custom_css'] ) : '';
		if ( '' === $css ) {
			return;
		}

		$css = str_replace( 'selector', $post_css->get_element_unique_selector( $element ), $css );
		$css = sprintf( '/* Start custom CSS for %s, class: %s */', $element->get_name(), $element->get_unique_selector() ) . $css . '/* End custom CSS */';

		$post_css->get_stylesheet()->add_raw_css( $css );
	}

	/**
	 * Adds page, template or site settings CSS.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $post_css Stylesheet being built.
	 */
	public function add_document_css( $post_css ) {
		$document = \Elementor\Plugin::$instance->documents->get( $post_css->get_post_id() );
		if ( ! $document ) {
			return;
		}

		$css = trim( (string) $document->get_settings( 'custom_css' ) );
		if ( '' === $css ) {
			return;
		}

		$css = str_replace( 'selector', $document->get_css_wrapper_selector(), $css );
		$css = '/* Start custom CSS */' . $css . '/* End custom CSS */';

		$post_css->get_stylesheet()->add_raw_css( $css );
	}
}
