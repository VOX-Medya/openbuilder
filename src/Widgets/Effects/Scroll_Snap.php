<?php
/**
 * Scroll snap page settings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use Elementor\Controls_Manager;
use Elementor\Controls_Stack;
use Elementor\Core\DocumentTypes\PageBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the Scroll Snap section to page settings (after Custom CSS). The
 * controls only print CSS through their selectors, plus `scroll_snap` in the
 * page's front end settings.
 */
class Scroll_Snap {

	/**
	 * Top level blocks that snap.
	 */
	const CHILDREN = '.elementor-section:not(.elementor-inner-section), .elementor-location-header, .elementor-location-footer, .page-header, .site-header, .elementor-add-section, .e-con:not(.e-child)';

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		Elementor_Ready::run( array( $this, 'add_hooks' ) );
	}

	/**
	 * Adds the document hook.
	 */
	public function add_hooks() {
		add_action( 'elementor/element/after_section_end', array( $this, 'register_controls' ), 10, 2 );
	}

	/**
	 * Whether the stack is a page-like document.
	 *
	 * @param Controls_Stack $stack Stack.
	 * @return bool
	 */
	private function is_page( Controls_Stack $stack ) {
		if ( $stack instanceof PageBase ) {
			return true;
		}
		return class_exists( '\\OpenBuilder\\ThemeBuilder\\Documents\\Theme_Page_Document' ) && $stack instanceof \OpenBuilder\ThemeBuilder\Documents\Theme_Page_Document;
	}

	/**
	 * Adds the section after the Custom CSS section of pages.
	 *
	 * @param Controls_Stack $stack      Stack.
	 * @param string         $section_id Section that just ended.
	 */
	public function register_controls( Controls_Stack $stack, $section_id ) {
		if ( 'section_custom_css_pro' !== $section_id || ! $this->is_page( $stack ) ) {
			return;
		}

		$stack->start_controls_section(
			'section_scroll_snap',
			array(
				'label' => esc_html__( 'Scroll Snap', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);

		$stack->add_control(
			'scroll_snap',
			array(
				'label'              => esc_html__( 'Scroll snap', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'label_on'           => esc_html__( 'On', 'openbuilder' ),
				'label_off'          => esc_html__( 'Off', 'openbuilder' ),
				'description'        => esc_html__( 'Scrolling stops at the edge of each top level section. Avoid combining it with entrance animations or motion effects.', 'openbuilder' ),
				'selectors'          => array(
					'html' => 'height: 100vh; margin: 0; overflow: hidden;',
					'body' => 'height: 100vh; overflow: auto; scroll-snap-type: y mandatory;',
				),
				'frontend_available' => true,
			)
		);

		$active = array(
			'scroll_snap!' => '',
		);

		$stack->add_responsive_control(
			'scroll_snap_position',
			array(
				'label'                => esc_html__( 'Snap to', 'openbuilder' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					''       => esc_html__( 'Top', 'openbuilder' ),
					'center' => esc_html__( 'Center', 'openbuilder' ),
					'end'    => esc_html__( 'Bottom', 'openbuilder' ),
				),
				'selectors_dictionary' => array(
					'' => 'start',
				),
				'condition'            => $active,
				'selectors'            => array(
					self::CHILDREN => 'scroll-snap-align: {{VALUE}}',
				),
			)
		);

		$stack->add_responsive_control(
			'scroll_snap_padding',
			array(
				'label'      => esc_html__( 'Scroll padding', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array(
						'max' => 200,
					),
					'em'  => array(
						'max' => 20,
					),
					'rem' => array(
						'max' => 20,
					),
				),
				'condition'  => $active,
				'selectors'  => array(
					'body' => 'scroll-padding: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$stack->add_responsive_control(
			'force_stop',
			array(
				'label'                => esc_html__( 'Stop at every section', 'openbuilder' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					''       => esc_html__( 'Normal', 'openbuilder' ),
					'always' => esc_html__( 'Always', 'openbuilder' ),
				),
				'selectors_dictionary' => array(
					'' => 'normal',
				),
				'condition'            => $active,
				'selectors'            => array(
					self::CHILDREN => 'scroll-snap-stop: {{VALUE}}',
				),
			)
		);

		$stack->end_controls_section();
	}
}
