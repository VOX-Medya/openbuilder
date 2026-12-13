<?php
/**
 * Post Excerpt widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the post excerpt.
 *
 * Control names and CSS selectors match the saved data of existing sites, so
 * their styles keep applying.
 */
class Post_Excerpt extends Widget_Base {

	use Widget_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-post-excerpt';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Excerpt', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-post-excerpt';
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
		return array( 'post', 'excerpt', 'description' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$container = $this->has_widget_inner_wrapper() ? ' .elementor-widget-container' : '';

		$this->start_controls_section( 'section_content', array( 'label' => __( 'Content', 'openbuilder' ) ) );

		$this->add_control(
			'excerpt',
			array(
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array(
					'active'  => true,
					'default' => \Elementor\Plugin::$instance->dynamic_tags->tag_data_to_tag_text( null, 'post-excerpt' ),
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Justified', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => is_rtl() ? 'end' : 'start',
					'right' => is_rtl() ? 'start' : 'end',
				),
				'selectors'            => array( "{{WRAPPER}}{$container}" => 'text-align: {{VALUE}};' ),
				'separator'            => 'after',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
				'selector' => "{{WRAPPER}}{$container}",
			)
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'text_shadow',
				'selector' => '{{WRAPPER}}',
			)
		);

		$this->add_responsive_control(
			'paragraph_spacing',
			array(
				'label'      => __( 'Paragraph Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
				'range'      => array(
					'px' => array( 'max' => 100 ),
					'em' => array(
						'min' => 0.1,
						'max' => 20,
					),
				),
				'selectors'  => array( "{{WRAPPER}}{$container}" => 'margin-bottom: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control( 'separator', array( 'type' => Controls_Manager::DIVIDER ) );

		$this->start_controls_tabs( 'link_colors' );

		$this->start_controls_tab( 'colors_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'selectors' => array( "{{WRAPPER}}{$container}" => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} a' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'colors_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );

		$this->add_control(
			'link_hover_color',
			array(
				'label'     => __( 'Link Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} a:hover, {{WRAPPER}} a:focus' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_hover_color_transition_duration',
			array(
				'label'      => __( 'Transition Duration', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 's', 'ms', 'custom' ),
				'default'    => array( 'unit' => 's' ),
				'selectors'  => array( '{{WRAPPER}} a' => 'transition-duration: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$this->print_unescaped_setting( 'excerpt' );
	}
}
