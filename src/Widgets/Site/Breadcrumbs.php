<?php
/**
 * Breadcrumbs widget, drawn by an SEO plugin.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Utils;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows the trail that Yoast SEO builds. Registered by Breadcrumbs_Integration
 * only while Yoast SEO is active, as saved pages expect.
 */
class Breadcrumbs extends Widget_Base {

	use Widget_Helpers;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'breadcrumbs';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Breadcrumbs', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-yoast';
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
		return array( 'yoast', 'seo', 'breadcrumbs', 'internal links' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! $this->is_optimized_markup();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-breadcrumbs' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_breadcrumbs_content',
			array( 'label' => __( 'Breadcrumbs', 'openbuilder' ) )
		);

		$align = array();
		foreach ( array(
			'left'   => __( 'Left', 'openbuilder' ),
			'center' => __( 'Center', 'openbuilder' ),
			'right'  => __( 'Right', 'openbuilder' ),
		) as $key => $label ) {
			$align[ $key ] = array(
				'title' => $label,
				'icon'  => 'eicon-text-align-' . $key,
			);
		}
		$this->add_responsive_control(
			'align',
			array(
				'label'        => __( 'Alignment', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => $align,
				'prefix_class' => 'elementor%s-align-',
			)
		);

		$this->add_control(
			'html_tag',
			array(
				'label'   => __( 'HTML Tag', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''     => __( 'Default', 'openbuilder' ),
					'p'    => 'p',
					'div'  => 'div',
					'nav'  => 'nav',
					'span' => 'span',
				),
				'default' => '',
			)
		);

		$this->add_control(
			'html_description',
			array(
				'raw'             => sprintf(
					/* translators: 1: link start, 2: link end. */
					esc_html__( 'More options are in the Yoast SEO %1$sbreadcrumbs settings%2$s.', 'openbuilder' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wpseo_titles#top#breadcrumbs' ) ) . '" target="_blank">',
					'</a>'
				),
				'type'            => Controls_Manager::RAW_HTML,
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Breadcrumbs', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}}',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_SECONDARY ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}}' => 'color: {{VALUE}};' ),
			)
		);

		$this->start_controls_tabs( 'tabs_breadcrumbs_style' );

		$this->start_controls_tab( 'tab_color_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} a' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_color_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'link_hover_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} a:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Wrapper tag; a paragraph unless one was picked.
	 *
	 * @return string
	 */
	private function wrapper_tag() {
		$tag = $this->get_settings( 'html_tag' );
		return Utils::validate_html_tag( empty( $tag ) ? 'p' : $tag );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$tag    = $this->wrapper_tag();
		$before = '<' . $tag . ' id="breadcrumbs">';
		$after  = '</' . $tag . '>';

		if ( class_exists( '\WPSEO_Breadcrumbs' ) ) {
			\WPSEO_Breadcrumbs::breadcrumb( $before, $after );
			return;
		}

		/**
		 * Lets another SEO plugin print the trail when Yoast SEO is not there.
		 *
		 * @param string      $before Opening wrapper markup.
		 * @param string      $after  Closing wrapper markup.
		 * @param Breadcrumbs $widget This widget.
		 */
		do_action( 'openbuilder/site/breadcrumbs/render', $before, $after, $this );
	}
}
