<?php
/**
 * Base skin of the post listings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Text_Stroke;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Skin_Base as Elementor_Skin_Base;
use Elementor\Utils;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Site\Posts\Posts_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Controls shared by the listing skins (columns, image, title, excerpt, meta,
 * read more) and the grid markup. Every control is saved with the skin id as
 * prefix, e.g. `classic_columns`.
 */
abstract class Skin_Base extends Elementor_Skin_Base {

	/**
	 * Permalink of the post being printed.
	 *
	 * @var string
	 */
	protected $current_permalink;

	/**
	 * Registered skin id with dashes as underscores.
	 *
	 * @return string
	 */
	protected function widget_name() {
		return $this->parent->get_name();
	}

	/**
	 * Hook after which the style sections are added.
	 *
	 * @return string
	 */
	protected function style_sections_hook() {
		return 'archive-posts' === $this->widget_name()
			? 'elementor/element/archive-posts/section_layout/after_section_end'
			: 'elementor/element/posts/section_query/after_section_end';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
		add_action( 'elementor/element/' . $this->widget_name() . '/section_layout/before_section_end', array( $this, 'register_controls' ) );
		add_action( $this->style_sections_hook(), array( $this, 'register_style_sections' ) );
	}

	/**
	 * Adds the style sections.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_style_sections( Widget_Base $widget ) {
		$this->parent = $widget;
		$this->register_design_controls();
	}

	/**
	 * Adds the layout controls.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_controls( Widget_Base $widget ) {
		$this->parent = $widget;
		$this->register_columns_controls();
		$this->register_post_count_control();
		$this->register_thumbnail_controls();
		$this->register_title_controls();
		$this->register_excerpt_controls();
		$this->register_meta_data_controls();
		$this->register_read_more_controls();
		$this->register_link_controls();
	}

	/**
	 * Style sections.
	 */
	public function register_design_controls() {
		$this->register_design_layout_controls();
		$this->register_design_image_controls();
		$this->register_design_content_controls();
	}

	/**
	 * Slider ranges used by most spacing controls.
	 *
	 * @param int $px Max pixels.
	 * @return array
	 */
	protected static function range( $px = 100 ) {
		return array(
			'px'  => array( 'max' => $px ),
			'em'  => array( 'max' => $px / 10 ),
			'rem' => array( 'max' => $px / 10 ),
		);
	}

	/**
	 * Show/hide switcher.
	 *
	 * @param string $label   Label.
	 * @param array  $extra   Other arguments.
	 * @return array
	 */
	protected static function show_switch( $label, $extra = array() ) {
		return $extra + array(
			'label'     => $label,
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => __( 'Show', 'openbuilder' ),
			'label_off' => __( 'Hide', 'openbuilder' ),
			'default'   => 'yes',
		);
	}

	/**
	 * Image position, masonry, size, ratio and width.
	 */
	protected function register_thumbnail_controls() {
		$this->add_control(
			'thumbnail',
			array(
				'label'        => __( 'Image Position', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'top',
				'options'      => array(
					'top'   => __( 'Top', 'openbuilder' ),
					'left'  => __( 'Left', 'openbuilder' ),
					'right' => __( 'Right', 'openbuilder' ),
					'none'  => __( 'None', 'openbuilder' ),
				),
				'prefix_class' => 'elementor-posts--thumbnail-',
			)
		);

		$this->add_control(
			'masonry',
			array(
				'label'              => __( 'Masonry', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'label_off'          => __( 'Off', 'openbuilder' ),
				'label_on'           => __( 'On', 'openbuilder' ),
				'condition'          => array(
					$this->get_control_id( 'columns!' ) => '1',
					$this->get_control_id( 'thumbnail' ) => 'top',
				),
				'render_type'        => 'ui',
				'frontend_available' => true,
			)
		);

		$has_image = array( $this->get_control_id( 'thumbnail!' ) => 'none' );

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'         => 'thumbnail_size',
				'default'      => 'medium',
				'exclude'      => array( 'custom' ),
				'condition'    => $has_image,
				'prefix_class' => 'elementor-posts--thumbnail-size-',
			)
		);

		$this->add_responsive_control(
			'item_ratio',
			array(
				'label'          => __( 'Image Ratio', 'openbuilder' ),
				'type'           => Controls_Manager::SLIDER,
				'default'        => array( 'size' => 0.66 ),
				'tablet_default' => array( 'size' => '' ),
				'mobile_default' => array( 'size' => 0.5 ),
				'range'          => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 2,
						'step' => 0.01,
					),
				),
				'selectors'      => array(
					'{{WRAPPER}} .elementor-posts-container .elementor-post__thumbnail' => 'padding-bottom: calc( {{SIZE}} * 100% );',
					'{{WRAPPER}}:after' => 'content: "{{SIZE}}";',
				),
				'condition'      => $has_image + array( $this->get_control_id( 'masonry' ) => '' ),
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'          => __( 'Image Width', 'openbuilder' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'          => array(
					'%'   => array(
						'min' => 10,
						'max' => 100,
					),
					'px'  => array(
						'min' => 10,
						'max' => 600,
					),
					'em'  => array(
						'min' => 1,
						'max' => 60,
					),
					'rem' => array(
						'min' => 1,
						'max' => 60,
					),
				),
				'default'        => array(
					'size' => 100,
					'unit' => '%',
				),
				'tablet_default' => array(
					'size' => '',
					'unit' => '%',
				),
				'mobile_default' => array(
					'size' => 100,
					'unit' => '%',
				),
				'selectors'      => array( '{{WRAPPER}} .elementor-post__thumbnail__link' => 'width: {{SIZE}}{{UNIT}};' ),
				'condition'      => $has_image,
			)
		);
	}

	/**
	 * Columns.
	 */
	protected function register_columns_controls() {
		$options = array();
		foreach ( range( 1, 6 ) as $n ) {
			$options[ (string) $n ] = (string) $n;
		}
		$this->add_responsive_control(
			'columns',
			array(
				'label'              => __( 'Columns', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '3',
				'tablet_default'     => '2',
				'mobile_default'     => '1',
				'options'            => $options,
				'prefix_class'       => 'elementor-grid%s-',
				'frontend_available' => true,
			)
		);
	}

	/**
	 * Posts per page.
	 */
	protected function register_post_count_control() {
		$this->add_control(
			'posts_per_page',
			array(
				'label'   => __( 'Posts Per Page', 'openbuilder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 6,
			)
		);
	}

	/**
	 * Title switch and tag.
	 */
	protected function register_title_controls() {
		$this->add_control( 'show_title', self::show_switch( __( 'Title', 'openbuilder' ), array( 'separator' => 'before' ) ) );

		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML Tag', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
				'default'   => 'h3',
				'condition' => array( $this->get_control_id( 'show_title' ) => 'yes' ),
			)
		);
	}

	/**
	 * Excerpt switch and length.
	 */
	protected function register_excerpt_controls() {
		$this->add_control( 'show_excerpt', self::show_switch( __( 'Excerpt', 'openbuilder' ) ) );

		$shown = array( $this->get_control_id( 'show_excerpt' ) => 'yes' );

		$this->add_control(
			'excerpt_length',
			array(
				'label'     => __( 'Excerpt Length', 'openbuilder' ),
				'type'      => Controls_Manager::NUMBER,
				/** This filter is documented in wp-includes/formatting.php */
				'default'   => apply_filters( 'excerpt_length', 25 ),
				'condition' => $shown,
			)
		);

		$this->add_control(
			'apply_to_custom_excerpt',
			array(
				'label'     => __( 'Apply to custom Excerpt', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => __( 'Yes', 'openbuilder' ),
				'label_off' => __( 'No', 'openbuilder' ),
				'default'   => 'no',
				'condition' => $shown,
			)
		);
	}

	/**
	 * Read more link.
	 */
	protected function register_read_more_controls() {
		$this->add_control( 'show_read_more', self::show_switch( __( 'Read More', 'openbuilder' ), array( 'separator' => 'before' ) ) );

		$this->add_control(
			'read_more_text',
			array(
				'label'     => __( 'Read More Text', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'ai'        => array( 'active' => false ),
				'default'   => __( 'Read More »', 'openbuilder' ),
				'condition' => array( $this->get_control_id( 'show_read_more' ) => 'yes' ),
			)
		);

		$this->add_control(
			'read_more_alignment',
			array(
				'label'       => __( 'Automatically align buttons', 'openbuilder' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => __( 'Yes', 'openbuilder' ),
				'label_off'   => __( 'No', 'openbuilder' ),
				'default'     => '',
				'render_type' => 'template',
				// --item-display styles both the card and the text box.
				'selectors'   => array( '{{WRAPPER}}' => '--item-display: flex; --read-more-alignment: 1;' ),
				'condition'   => array(
					$this->get_control_id( 'masonry!' )      => 'yes',
					$this->get_control_id( 'show_read_more' ) => 'yes',
				),
			)
		);
	}

	/**
	 * New window switch.
	 */
	protected function register_link_controls() {
		$this->add_control(
			'open_new_tab',
			array(
				'label'       => __( 'Open in new window', 'openbuilder' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => __( 'Yes', 'openbuilder' ),
				'label_off'   => __( 'No', 'openbuilder' ),
				'default'     => 'no',
				'render_type' => 'none',
			)
		);
	}

	/**
	 * Meta data and separator.
	 */
	protected function register_meta_data_controls() {
		$this->add_control(
			'meta_data',
			array(
				'label'       => __( 'Meta Data', 'openbuilder' ),
				'label_block' => true,
				'type'        => Controls_Manager::SELECT2,
				'default'     => array( 'date', 'comments' ),
				'multiple'    => true,
				'options'     => array(
					'author'   => __( 'Author', 'openbuilder' ),
					'date'     => __( 'Date', 'openbuilder' ),
					'time'     => __( 'Time', 'openbuilder' ),
					'comments' => __( 'Comments', 'openbuilder' ),
					'modified' => __( 'Date Modified', 'openbuilder' ),
				),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'meta_separator',
			array(
				'label'     => __( 'Separator Between', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '///',
				'ai'        => array( 'active' => false ),
				'selectors' => array( '{{WRAPPER}} .elementor-post__meta-data span + span:before' => 'content: "{{VALUE}}"' ),
				'condition' => array( $this->get_control_id( 'meta_data!' ) => array() ),
				'dynamic'   => array( 'active' => true ),
			)
		);
	}

	/**
	 * Style: gaps and alignment.
	 */
	protected function register_design_layout_controls() {
		$this->start_controls_section(
			'section_design_layout',
			array(
				'label' => __( 'Layout', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => __( 'Columns Gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 30 ),
				'range'      => self::range(),
				'selectors'  => array( '{{WRAPPER}}' => '--grid-column-gap: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'              => __( 'Rows Gap', 'openbuilder' ),
				'type'               => Controls_Manager::SLIDER,
				'size_units'         => array( 'px', 'em', 'rem', 'custom' ),
				'default'            => array( 'size' => 35 ),
				'range'              => self::range(),
				'frontend_available' => true,
				'selectors'          => array( '{{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'alignment',
			array(
				'label'        => __( 'Alignment', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'   => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'prefix_class' => 'elementor-posts--align-',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: image.
	 */
	protected function register_design_image_controls() {
		$has_image = array( $this->get_control_id( 'thumbnail!' ) => 'none' );

		$this->start_controls_section(
			'section_design_image',
			array(
				'label'     => __( 'Image', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $has_image,
			)
		);

		$this->add_responsive_control(
			'img_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( '{{WRAPPER}} .elementor-post__thumbnail' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => $has_image,
			)
		);

		$this->add_responsive_control(
			'image_spacing',
			array(
				'label'      => __( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range(),
				'selectors'  => array(
					'{{WRAPPER}}.elementor-posts--thumbnail-left .elementor-post__thumbnail__link'  => 'margin-right: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}}.elementor-posts--thumbnail-right .elementor-post__thumbnail__link' => 'margin-left: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}}.elementor-posts--thumbnail-top .elementor-post__thumbnail__link'   => 'margin-bottom: {{SIZE}}{{UNIT}}',
				),
				'default'    => array( 'size' => 20 ),
				'condition'  => $has_image,
			)
		);

		$this->start_controls_tabs( 'thumbnail_effects_tabs' );

		$this->start_controls_tab( 'normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'thumbnail_filters',
				'selector' => '{{WRAPPER}} .elementor-post__thumbnail img',
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'thumbnail_hover_filters',
				'selector' => '{{WRAPPER}} .elementor-post:hover .elementor-post__thumbnail img',
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style: title, meta, excerpt and read more.
	 */
	protected function register_design_content_controls() {
		$this->start_controls_section(
			'section_design_content',
			array(
				'label' => __( 'Content', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$title   = array( $this->get_control_id( 'show_title' ) => 'yes' );
		$meta    = array( $this->get_control_id( 'meta_data!' ) => array() );
		$excerpt = array( $this->get_control_id( 'show_excerpt' ) => 'yes' );
		$more    = array( $this->get_control_id( 'show_read_more' ) => 'yes' );
		$heading = function ( $label, $condition, $separator = true ) {
			$args = array(
				'label'     => $label,
				'type'      => Controls_Manager::HEADING,
				'condition' => $condition,
			);
			if ( $separator ) {
				$args['separator'] = 'before';
			}
			return $args;
		};
		$spacing = function ( $selector, $condition ) {
			return array(
				'label'      => __( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range(),
				'selectors'  => array( $selector => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
				'condition'  => $condition,
			);
		};

		// Title.
		$this->add_control( 'heading_title_style', $heading( __( 'Title', 'openbuilder' ), $title, false ) );
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_SECONDARY ),
				'selectors' => array( '{{WRAPPER}} .elementor-post__title, {{WRAPPER}} .elementor-post__title a' => 'color: {{VALUE}};' ),
				'condition' => $title,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'title_typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector'  => '{{WRAPPER}} .elementor-post__title, {{WRAPPER}} .elementor-post__title a',
				'condition' => $title,
			)
		);
		$this->add_group_control(
			Group_Control_Text_Stroke::get_type(),
			array(
				'name'     => 'text_stroke',
				'selector' => '{{WRAPPER}} .elementor-post__title',
			)
		);
		$this->add_responsive_control( 'title_spacing', $spacing( '{{WRAPPER}} .elementor-post__title', $title ) );

		// Meta.
		$this->add_control( 'heading_meta_style', $heading( __( 'Meta', 'openbuilder' ), $meta ) );
		$this->add_control(
			'meta_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-post__meta-data' => 'color: {{VALUE}};' ),
				'condition' => $meta,
			)
		);
		$this->add_control(
			'meta_separator_color',
			array(
				'label'     => __( 'Separator Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-post__meta-data span:before' => 'color: {{VALUE}};' ),
				'condition' => $meta,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'meta_typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_SECONDARY ),
				'selector'  => '{{WRAPPER}} .elementor-post__meta-data',
				'condition' => $meta,
			)
		);
		$this->add_responsive_control( 'meta_spacing', $spacing( '{{WRAPPER}} .elementor-post__meta-data', $meta ) );

		// Excerpt.
		$this->add_control( 'heading_excerpt_style', $heading( __( 'Excerpt', 'openbuilder' ), $excerpt ) );
		$this->add_control(
			'excerpt_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-post__excerpt p' => 'color: {{VALUE}};' ),
				'condition' => $excerpt,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'excerpt_typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
				'selector'  => '{{WRAPPER}} .elementor-post__excerpt p',
				'condition' => $excerpt,
			)
		);
		$this->add_responsive_control( 'excerpt_spacing', $spacing( '{{WRAPPER}} .elementor-post__excerpt', $excerpt ) );

		// Read more.
		$this->add_control( 'heading_readmore_style', $heading( __( 'Read More', 'openbuilder' ), $more ) );
		$this->add_control(
			'read_more_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'selectors' => array( '{{WRAPPER}} .elementor-post__read-more' => 'color: {{VALUE}};' ),
				'condition' => $more,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'read_more_typography',
				// The `a` raises specificity above global typography rules.
				'selector'  => '{{WRAPPER}} a.elementor-post__read-more',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'condition' => $more,
			)
		);
		$this->add_responsive_control( 'read_more_spacing', $spacing( '{{WRAPPER}} .elementor-post__text', $more ) );

		$this->end_controls_section();
	}

	/**
	 * Prints the listing.
	 */
	public function render() {
		$this->parent->query_posts();
		$query = $this->parent->get_query();

		if ( ! $query->found_posts ) {
			$this->handle_no_posts_found();
			return;
		}

		$this->render_loop_header();

		if ( $query->in_the_loop ) {
			// The main query is already looping (theme template).
			$this->current_permalink = get_permalink();
			$this->render_post();
		} else {
			while ( $query->have_posts() ) {
				$query->the_post();
				$this->add_render_hooks();
				$this->current_permalink = get_permalink();
				$this->render_post();
				$this->remove_render_hooks();
			}
		}

		wp_reset_postdata();
		$this->render_loop_footer();
	}

	/**
	 * Hook for skins that filter output per post.
	 */
	protected function add_render_hooks() {}

	/**
	 * Hook for skins that filter output per post.
	 */
	protected function remove_render_hooks() {}

	/**
	 * Called when the query is empty.
	 */
	protected function handle_no_posts_found() {}

	/**
	 * `excerpt_length` filter.
	 *
	 * @return int
	 */
	public function filter_excerpt_length() {
		return $this->get_instance_value( 'excerpt_length' );
	}

	/**
	 * `excerpt_more` filter.
	 *
	 * @return string
	 */
	public function filter_excerpt_more() {
		return '';
	}

	/**
	 * Container class naming the skin.
	 *
	 * @return string
	 */
	public function get_container_class() {
		return 'elementor-posts--skin-' . $this->get_id();
	}

	/**
	 * `target` attribute when links open in a new window.
	 *
	 * @return string
	 */
	protected function get_optional_link_attributes_html() {
		$settings = $this->parent->get_settings();
		return 'yes' === $settings[ $this->get_control_id( 'open_new_tab' ) ] ? 'target="_blank"' : '';
	}

	/**
	 * Image of the current post in the chosen size.
	 *
	 * @return string
	 */
	protected function thumbnail_html() {
		$settings       = $this->parent->get_settings();
		$key            = $this->get_control_id( 'thumbnail_size' );
		$settings[ $key ] = array( 'id' => get_post_thumbnail_id() );
		return Group_Control_Image_Size::get_attachment_image_html( $settings, $key );
	}

	/**
	 * Prints the featured image.
	 */
	protected function render_thumbnail() {
		if ( 'none' === $this->get_instance_value( 'thumbnail' ) && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$html = $this->thumbnail_html();
		if ( empty( $html ) ) {
			return;
		}
		// The attribute string is escaped as a whole, as existing pages print it.
		?>
		<a class="elementor-post__thumbnail__link" href="<?php echo esc_attr( $this->current_permalink ); ?>" tabindex="-1" <?php echo esc_attr( $this->get_optional_link_attributes_html() ); ?>>
			<div class="elementor-post__thumbnail"><?php echo wp_kses_post( $html ); ?></div>
		</a>
		<?php
	}

	/**
	 * Prints the title.
	 */
	protected function render_title() {
		if ( ! $this->get_instance_value( 'show_title' ) ) {
			return;
		}
		$tag = Utils::validate_html_tag( $this->get_instance_value( 'title_tag' ) );
		?>
		<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated tag. ?> class="elementor-post__title">
			<a href="<?php echo esc_attr( $this->current_permalink ); ?>" <?php echo esc_attr( $this->get_optional_link_attributes_html() ); ?>>
				<?php the_title(); ?>
			</a>
		</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated tag. ?>>
		<?php
	}

	/**
	 * Prints the excerpt.
	 */
	protected function render_excerpt() {
		// Attached before the visibility check, as before: later excerpts on the page share them.
		add_filter( 'excerpt_more', array( $this, 'filter_excerpt_more' ), 20 );
		add_filter( 'excerpt_length', array( $this, 'filter_excerpt_length' ), 20 );

		if ( ! $this->get_instance_value( 'show_excerpt' ) ) {
			return;
		}
		?>
		<div class="elementor-post__excerpt">
			<?php
			$post = get_post();
			if ( 'yes' === $this->get_instance_value( 'apply_to_custom_excerpt' ) && ! empty( $post->post_excerpt ) ) {
				$excerpt = apply_filters( 'the_excerpt', get_the_excerpt() );
				echo wp_kses_post( self::trim_words( $excerpt, (int) $this->get_instance_value( 'excerpt_length' ) ) );
			} else {
				the_excerpt();
			}
			?>
		</div>
		<?php
		remove_filter( 'excerpt_length', array( $this, 'filter_excerpt_length' ), 20 );
		remove_filter( 'excerpt_more', array( $this, 'filter_excerpt_more' ), 20 );
	}

	/**
	 * Keeps the first words of a text.
	 *
	 * @param string $text   Text.
	 * @param int    $length Number of words, 0 for all.
	 * @return string
	 */
	protected static function trim_words( $text, $length ) {
		if ( ! $length ) {
			return $text;
		}
		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		return implode( ' ', array_slice( $words, 0, $length ) );
	}

	/**
	 * Prints the read more link.
	 */
	protected function render_read_more() {
		$settings = $this->parent->get_settings_for_display();
		$text     = $settings[ $this->get_control_id( 'read_more_text' ) ];

		if ( ! $this->get_instance_value( 'show_read_more' ) ) {
			return;
		}

		/* translators: %s: post title. */
		$label  = sprintf( esc_attr__( 'Read more about %s', 'openbuilder' ), get_the_title() );
		$bottom = $this->display_read_more_bottom();

		if ( $bottom ) {
			echo '<div class="elementor-post__read-more-wrapper">';
		}
		?>
		<a class="elementor-post__read-more" href="<?php echo esc_url( $this->current_permalink ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" tabindex="-1" <?php echo $this->get_optional_link_attributes_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed string. ?>>
			<?php echo wp_kses_post( $text ); ?>
		</a>
		<?php
		if ( $bottom ) {
			echo '</div>';
		}
	}

	/**
	 * Whether the read more link sits at the bottom of the card.
	 *
	 * @return bool
	 */
	protected function display_read_more_bottom() {
		$settings = $this->parent->get_settings();
		if ( 'full_content' === $settings['_skin'] ) {
			return false;
		}
		return 'yes' === $settings[ $this->get_control_id( 'read_more_alignment' ) ]
			&& 'yes' === $settings[ $this->get_control_id( 'show_read_more' ) ]
			&& 'yes' !== $settings[ $this->get_control_id( 'masonry' ) ];
	}

	/**
	 * Opens a post.
	 */
	protected function render_post_header() {
		?>
		<article <?php post_class( array( 'elementor-post elementor-grid-item' ) ); ?> role="listitem">
		<?php
	}

	/**
	 * Closes a post.
	 */
	protected function render_post_footer() {
		?>
		</article>
		<?php
	}

	/**
	 * Opens the text box.
	 */
	protected function render_text_header() {
		?>
		<div class="elementor-post__text">
		<?php
	}

	/**
	 * Closes the text box.
	 */
	protected function render_text_footer() {
		?>
		</div>
		<?php
	}

	/**
	 * Classes of the grid container.
	 *
	 * @return array
	 */
	protected function get_loop_header_widget_classes() {
		return array( 'elementor-posts-container', 'elementor-posts', $this->get_container_class() );
	}

	/**
	 * Opens the grid.
	 */
	protected function render_loop_header() {
		$classes = $this->get_loop_header_widget_classes();
		$query   = $this->parent->get_query();
		if ( isset( $query->found_posts ) ) {
			$classes[] = 'elementor-grid';
		}

		/** Filters the grid container attributes (hook name kept for existing sites). */
		$attributes = apply_filters(
			'elementor/skin/loop_header_attributes',
			array(
				'class' => $classes,
				'role'  => 'list',
			)
		);
		$this->parent->add_render_attribute( 'container', $attributes );
		?>
		<div <?php $this->parent->print_render_attribute_string( 'container' ); ?>>
		<?php
	}

	/**
	 * Prints the message shown when no more posts load.
	 */
	protected function render_message() {
		$settings = $this->parent->get_settings_for_display();
		?>
		<div class="e-load-more-message"><?php echo esc_html( $settings['load_more_no_posts_custom_message'] ); ?></div>
		<?php
	}

	/**
	 * Closes the grid and prints the pagination.
	 */
	protected function render_loop_footer() {
		?>
		</div>
		<?php
		$settings = $this->parent->get_settings_for_display();
		if ( ! isset( $settings['pagination_type'] ) ) {
			return;
		}

		$type = $settings['pagination_type'];
		$ajax = Posts_Base::is_ajax_type( $type );

		if ( $ajax && ! empty( $settings['load_more_spinner']['value'] ) ) {
			?>
			<span class="e-load-more-spinner">
				<?php Icons_Manager::render_icon( $settings['load_more_spinner'], array( 'aria-hidden' => 'true' ) ); ?>
			</span>
			<?php
		}

		if ( '' === $type ) {
			return;
		}

		$query      = $this->parent->get_query();
		$page_limit = $query->max_num_pages;
		if ( '' !== $settings['pagination_page_limit'] && ! $ajax ) {
			$page_limit = min( $settings['pagination_page_limit'], $page_limit );
		}
		if ( 2 > $page_limit ) {
			return;
		}

		$this->parent->add_render_attribute( 'pagination', 'class', 'elementor-pagination' );

		$page = $this->parent->get_current_page();
		$this->parent->add_render_attribute(
			'load_more_anchor',
			array(
				'data-page'      => $page,
				'data-max-page'  => $query->max_num_pages,
				'data-next-page' => $this->parent->get_wp_link_page( (int) $page + 1 ),
			)
		);
		?>
		<div class="e-load-more-anchor" <?php $this->parent->print_render_attribute_string( 'load_more_anchor' ); ?>></div>
		<?php

		if ( $ajax ) {
			if ( Posts_Base::LOAD_ON_CLICK === $type ) {
				$this->parent->print_load_more_button();
			}
			$this->render_message();
			return;
		}

		$links = array();
		if ( in_array( $type, array( 'numbers', 'numbers_and_prev_next' ), true ) ) {
			$links = paginate_links( $this->paginate_args( $page, $page_limit, $settings ) );
		}
		if ( in_array( $type, array( 'prev_next', 'numbers_and_prev_next' ), true ) ) {
			$nav = $this->parent->get_posts_nav_link( $page_limit );
			array_unshift( $links, $nav['prev'] );
			$links[] = $nav['next'];
		}
		?>
		<nav class="elementor-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'openbuilder' ); ?>">
			<?php echo implode( PHP_EOL, $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by paginate_links() and escaped links. ?>
		</nav>
		<?php
	}

	/**
	 * Arguments for paginate_links().
	 *
	 * @param int   $page       Current page.
	 * @param int   $page_limit Last page.
	 * @param array $settings   Widget settings.
	 * @return array
	 */
	protected function paginate_args( $page, $page_limit, $settings ) {
		global $wp_rewrite;

		$args = array(
			'type'               => 'array',
			'current'            => $page,
			'total'              => $page_limit,
			'prev_next'          => false,
			'show_all'           => 'yes' !== $settings['pagination_numbers_shorten'],
			'before_page_number' => '<span class="elementor-screen-only">' . esc_html__( 'Page', 'openbuilder' ) . '</span>',
		);

		$rest = $this->parent->is_rest_request();

		if ( is_singular() && ! is_front_page() && ! $rest ) {
			if ( $wp_rewrite->using_permalinks() ) {
				$args['base']   = trailingslashit( get_permalink() ) . '%_%';
				$args['format'] = user_trailingslashit( '%#%', 'single_paged' );
			} else {
				$args['format'] = '?page=%#%';
			}
		}

		if ( is_archive() && $this->parent->current_url_contains_taxonomy_filter() && ! $wp_rewrite->using_permalinks() ) {
			$args['format'] = '?page=%#%';
		}

		if ( $rest ) {
			$referer = wp_get_referer();
			$parts   = wp_parse_url( $referer );
			$extra   = array();
			if ( isset( $parts['query'] ) ) {
				wp_parse_str( $parts['query'], $extra );
			}
			$post_id = url_to_postid( $referer );
			$base    = 0 !== $post_id ? get_permalink( $post_id ) : get_query_var( 'pagination_base_url' );
			if ( $wp_rewrite->using_permalinks() ) {
				$args['base']     = trailingslashit( $base ) . '%_%';
				$args['format']   = user_trailingslashit( '%#%', 'single_paged' );
				$args['add_args'] = $extra;
				if ( 0 === $post_id ) {
					unset( $args['format'] );
				}
			} else {
				$args['base']     = $this->parent->is_allow_to_use_custom_page_option() ? $base . '&%_%' : trailingslashit( $base ) . '%_%';
				$args['format']   = '&page=%#%';
				$args['add_args'] = $extra;
			}
		}

		if ( $this->parent->is_allow_to_use_custom_page_option() ) {
			$joiner         = ! empty( $args['base'] ) && strpos( $args['base'], '?' ) ? '&' : '?';
			$args['format'] = $joiner . 'e-page-' . $this->parent->get_id() . '=%#%';
		}

		return $args;
	}

	/**
	 * Prints the meta data line.
	 */
	protected function render_meta_data() {
		$items = $this->get_instance_value( 'meta_data' );
		if ( empty( $items ) ) {
			return;
		}
		?>
		<div class="elementor-post__meta-data">
			<?php
			if ( in_array( 'author', $items, true ) ) {
				$this->render_author();
			}
			if ( in_array( 'date', $items, true ) ) {
				$this->render_date_by_type();
			}
			if ( in_array( 'time', $items, true ) ) {
				$this->render_time();
			}
			if ( in_array( 'comments', $items, true ) ) {
				$this->render_comments();
			}
			if ( in_array( 'modified', $items, true ) ) {
				$this->render_date_by_type( 'modified' );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Prints the author name.
	 */
	protected function render_author() {
		?>
		<span class="elementor-post-author">
			<?php the_author(); ?>
		</span>
		<?php
	}

	/**
	 * Prints the publish or modified date.
	 *
	 * @param string $type `publish` or `modified`.
	 */
	protected function render_date_by_type( $type = 'publish' ) {
		$date = 'modified' === $type ? get_the_modified_date() : get_the_date();
		?>
		<span class="elementor-post-date">
			<?php
			/** This filter is documented in wp-includes/general-template.php */
			echo apply_filters( 'the_date', $date, get_option( 'date_format' ), '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</span>
		<?php
	}

	/**
	 * Prints the time.
	 */
	protected function render_time() {
		?>
		<span class="elementor-post-time">
			<?php the_time(); ?>
		</span>
		<?php
	}

	/**
	 * Prints the comment count.
	 */
	protected function render_comments() {
		?>
		<span class="elementor-post-avatar">
			<?php comments_number(); ?>
		</span>
		<?php
	}

	/**
	 * Prints one post.
	 */
	protected function render_post() {
		$this->render_post_header();
		$this->render_thumbnail();
		$this->render_text_header();
		$this->render_title();
		$this->render_meta_data();
		$this->render_excerpt();
		$this->render_read_more();
		$this->render_text_footer();
		$this->render_post_footer();
	}
}
