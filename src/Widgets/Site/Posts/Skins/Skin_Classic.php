<?php
/**
 * Classic skin of the post listings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image on top or beside the text, with an optional styled box.
 */
class Skin_Classic extends Skin_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'classic';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Classic', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
		parent::_register_controls_actions();
		// Only the posts widget has the box section; archive listings do not.
		if ( 'posts' === $this->widget_name() ) {
			add_action( 'elementor/element/posts/classic_section_design_layout/after_section_end', array( $this, 'register_additional_design_controls' ) );
		}
	}

	/**
	 * Box style section.
	 */
	public function register_additional_design_controls() {
		$post  = '{{WRAPPER}} .elementor-post';
		$hover = '{{WRAPPER}} .elementor-post:hover';
		$units = array( 'px', '%', 'em', 'rem', 'vw', 'custom' );

		$this->start_controls_section(
			'section_design_box',
			array(
				'label' => __( 'Box', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'box_border_width',
			array(
				'label'      => __( 'Border Width', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => $units,
				'selectors'  => array( $post => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}' ),
			)
		);

		$this->add_responsive_control(
			'box_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'      => self::range( 200 ),
				'selectors'  => array( $post => 'border-radius: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => $units,
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( $post => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}' ),
			)
		);

		$this->add_responsive_control(
			'content_padding',
			array(
				'label'      => __( 'Content Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => $units,
				'range'      => self::range( 50 ),
				'selectors'  => array( '{{WRAPPER}} .elementor-post__text' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}' ),
				'separator'  => 'after',
			)
		);

		$this->start_controls_tabs( 'bg_effects_tabs' );

		foreach ( array(
			'normal' => array( __( 'Normal', 'openbuilder' ), $post, '' ),
			'hover'  => array( __( 'Hover', 'openbuilder' ), $hover, '_hover' ),
		) as $state => $args ) {
			list( $label, $selector, $suffix ) = $args;

			$this->start_controls_tab( 'classic_style_' . $state, array( 'label' => $label ) );
			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => 'box_shadow' . $suffix,
					'selector' => $selector,
				)
			);
			$this->add_control(
				'box_bg_color' . $suffix,
				array(
					'label'     => __( 'Background Color', 'openbuilder' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $selector => 'background-color: {{VALUE}}' ),
				)
			);
			$this->add_control(
				'box_border_color' . $suffix,
				array(
					'label'     => __( 'Border Color', 'openbuilder' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $selector => 'border-color: {{VALUE}}' ),
				)
			);
			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}
}
