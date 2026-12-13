<?php
/**
 * Sitemap widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Site\Query\Group_Control_Query;
use OpenBuilder\Widgets\Site\Query\Query_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists of posts of a type or terms of a taxonomy, side by side.
 */
class Sitemap extends Widget_Base {

	use Widget_Helpers;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'sitemap';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Sitemap', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-sitemap';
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
		return array( 'taxonomy', 'custom post type', 'cpt', 'sitemap', 'site map', 'link', 'menu', 'tree' );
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
		return array( 'widget-sitemap' );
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
			'sitemap_section',
			array(
				'label' => __( 'Sitemap', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->register_items_control();
		$this->add_control( 'sitemap_layout_divider', array( 'type' => Controls_Manager::DIVIDER ) );
		$this->register_layout_controls();
		$this->end_controls_section();

		$this->register_options_section();
		$this->register_style_section();
	}

	/**
	 * Repeater of lists.
	 */
	private function register_items_control() {
		$types      = Group_Control_Query::public_post_types();
		$taxonomies = array();
		foreach ( array_keys( $types ) as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $taxonomy ) {
				if ( ! isset( $taxonomies[ $taxonomy->name ] ) ) {
					$taxonomies[ $taxonomy->name ] = $taxonomy->label . ' (' . $taxonomy->name . ')';
				}
			}
		}

		$is_type = array( 'sitemap_type_selector' => 'post_type' );
		$is_tax  = array( 'sitemap_type_selector' => 'taxonomy' );
		$item    = new Repeater();

		$item->add_control(
			'sitemap_type_selector',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post_type',
				'options' => array(
					'post_type' => __( 'Post Type', 'openbuilder' ),
					'taxonomy'  => __( 'Taxonomy', 'openbuilder' ),
				),
			)
		);

		$item->add_control(
			'sitemap_source_post_type',
			array(
				'label'     => __( 'Source', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'page',
				'options'   => $types,
				'condition' => $is_type,
			)
		);

		$item->add_control(
			'sitemap_source_taxonomy',
			array(
				'label'     => __( 'Source', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => $taxonomies,
				'condition' => $is_tax,
			)
		);

		$item->add_control(
			'sitemap_title',
			array(
				'label'   => __( 'Title', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);

		$item->add_control(
			'sitemap_orderby_post_type',
			array(
				'label'     => __( 'Order By', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'post_date',
				'options'   => array(
					'post_date'  => __( 'Date', 'openbuilder' ),
					'post_title' => __( 'Title', 'openbuilder' ),
					'menu_order' => __( 'Menu Order', 'openbuilder' ),
					'rand'       => __( 'Random', 'openbuilder' ),
				),
				'condition' => $is_type,
			)
		);

		$item->add_control(
			'sitemap_orderby_taxonomy',
			array(
				'label'     => __( 'Order By', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'name',
				'options'   => array(
					'id'   => __( 'ID', 'openbuilder' ),
					'name' => __( 'Name', 'openbuilder' ),
				),
				'condition' => $is_tax,
			)
		);

		$item->add_control(
			'sitemap_order',
			array(
				'label'   => __( 'Order', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'desc',
				'options' => array(
					'asc'  => __( 'ASC', 'openbuilder' ),
					'desc' => __( 'DESC', 'openbuilder' ),
				),
			)
		);

		$item->add_control(
			'sitemap_hide_empty',
			array(
				'label'     => __( 'Hide Empty', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => $is_tax,
			)
		);

		$item->add_control(
			'sitemap_hierarchical',
			array(
				'label'   => __( 'Hierarchical View', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'no',
			)
		);

		$depths = array( '0' => __( 'All', 'openbuilder' ) );
		foreach ( range( 1, 6 ) as $n ) {
			$depths[ (string) $n ] = (string) $n;
		}
		$item->add_control(
			'sitemap_depth',
			array(
				'label'     => __( 'Depth', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '0',
				'options'   => $depths,
				'condition' => array( 'sitemap_hierarchical' => 'yes' ),
			)
		);

		$this->add_control(
			'sitemap_items',
			array(
				'label'       => '',
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $item->get_controls(),
				'default'     => array(
					array(
						'sitemap_type_selector'    => 'post_type',
						'sitemap_title'            => __( 'Pages', 'openbuilder' ),
						'sitemap_source_post_type' => 'page',
					),
					array(
						'sitemap_type_selector'   => 'taxonomy',
						'sitemap_title'           => __( 'Categories', 'openbuilder' ),
						'sitemap_source_taxonomy' => 'category',
					),
				),
				'title_field' => '{{{ sitemap_title }}}',
			)
		);
	}

	/**
	 * Columns, title tag and nofollow.
	 */
	private function register_layout_controls() {
		$columns = array();
		foreach ( range( 1, 6 ) as $n ) {
			$columns[ (string) $n ] = (string) $n;
		}
		$this->add_responsive_control(
			'sitemap_columns',
			array(
				'label'          => __( 'Columns', 'openbuilder' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '4',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => $columns,
				'selectors'      => array( '{{WRAPPER}} .elementor-sitemap-section' => 'flex-basis: calc( 1 / {{VALUE}} * 100% );' ),
			)
		);

		$this->add_control(
			'sitemap_title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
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
				'default' => 'h2',
			)
		);

		$this->add_control(
			'sitemap_add_nofollow',
			array(
				'label' => __( 'Add nofollow', 'openbuilder' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
	}

	/**
	 * Exclusions and protected posts.
	 */
	private function register_options_section() {
		$this->start_controls_section(
			'sitemap_query_section',
			array(
				'label' => __( 'Additional Options', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'sitemap_exclude',
			array(
				'label'       => __( 'Exclude', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => array(
					'current_post'     => __( 'Current Post', 'openbuilder' ),
					'manual_selection' => __( 'Manual Selection', 'openbuilder' ),
				),
				'label_block' => true,
			)
		);

		$this->add_control(
			'sitemap_exclude_ids',
			array(
				'label'        => __( 'Search & Select', 'openbuilder' ),
				'type'         => Query_Control::TYPE,
				'options'      => array(),
				'label_block'  => true,
				'multiple'     => true,
				'autocomplete' => array( 'object' => 'post' ),
				'condition'    => array( 'sitemap_exclude' => 'manual_selection' ),
			)
		);

		$this->add_control(
			'sitemap_password_protected',
			array(
				'label'     => __( 'Protected Posts', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_off' => __( 'Hide', 'openbuilder' ),
				'label_on'  => __( 'Show', 'openbuilder' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style section.
	 */
	private function register_style_section() {
		$this->start_controls_section(
			'section_sitemap_style',
			array(
				'label' => __( 'List', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'sitemap_list_indent',
			array(
				'label'      => __( 'Indent', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 100 ),
					'em'  => array( 'max' => 10 ),
					'rem' => array( 'max' => 10 ),
				),
				'selectors'  => array(
					'body:not(.rtl) {{WRAPPER}} .elementor-sitemap-section ul' => 'margin-left: {{SIZE}}{{UNIT}};',
					'body.rtl {{WRAPPER}} .elementor-sitemap-section ul'       => 'margin-right: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'sitemap_section_padding',
			array(
				'label'      => __( 'Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array( '{{WRAPPER}} .elementor-sitemap-section' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$heading = function ( $label ) {
			return array(
				'label'     => $label,
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			);
		};
		$items   = '{{WRAPPER}} .elementor-sitemap-item, {{WRAPPER}} span.elementor-sitemap-list, {{WRAPPER}} .elementor-sitemap-item a';

		$this->add_control( 'sitemap_title_style', $heading( __( 'Title', 'openbuilder' ) ) );
		$this->add_control(
			'sitemap_title_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .elementor-sitemap-title' => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_PRIMARY ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sitemap_title_typography',
				'selector' => '{{WRAPPER}} .elementor-sitemap-title',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
			)
		);

		$this->add_control( 'sitemap_list_style', $heading( __( 'List Item', 'openbuilder' ) ) );
		$this->add_control(
			'sitemap_list_item_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( $items => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sitemap_list_item_typography',
				'selector' => $items,
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->add_control( 'sitemap_bullet_style', $heading( __( 'Bullet', 'openbuilder' ) ) );
		$this->add_control(
			'sitemap_bullet_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .elementor-sitemap-item' => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$this->add_control(
			'sitemap_list_item_bullet_style',
			array(
				'label'     => __( 'Style', 'openbuilder' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'disc',
				'options'   => array(
					'disc'   => array(
						'title' => __( 'Disc', 'openbuilder' ),
						'icon'  => 'eicon-circle',
					),
					'circle' => array(
						'title' => __( 'Circle', 'openbuilder' ),
						'icon'  => 'eicon-circle-o',
					),
					'square' => array(
						'title' => __( 'Square', 'openbuilder' ),
						'icon'  => 'eicon-square',
					),
					'none'   => array(
						'title' => __( 'None', 'openbuilder' ),
						'icon'  => 'eicon-ban',
					),
				),
				'selectors' => array( '{{WRAPPER}} .elementor-sitemap-list, {{WRAPPER}} .elementor-sitemap-list .children' => 'list-style-type: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		if ( empty( $settings['sitemap_items'] ) ) {
			return;
		}

		// Note: only the manually picked posts are excluded, as before.
		$query = array(
			'post__not_in' => $settings['sitemap_exclude_ids'],
			'has_password' => 'yes' === $settings['sitemap_password_protected'] ? null : false,
		);

		$this->add_render_attribute(
			array(
				'category_link' => array( 'class' => 'elementor-sitemap-category-title' ),
				'wrapper'       => array( 'class' => 'elementor-sitemap-wrap' ),
			)
		);
		if ( 'yes' === $settings['sitemap_add_nofollow'] ) {
			$this->add_render_attribute( 'a', 'rel', 'nofollow' );
		}

		$html = '';
		foreach ( $settings['sitemap_items'] as $item ) {
			$html .= $this->section_html( $item, $settings['sitemap_title_tag'], $query );
		}

		echo '<div ' . $this->get_render_attribute_string( 'wrapper' ) . '>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from WordPress list functions and escaped attributes.
	}

	/**
	 * Title of a list, from the setting or the type/taxonomy name.
	 *
	 * @param string $title       Title setting.
	 * @param string $source      Post type or taxonomy.
	 * @param bool   $is_taxonomy Whether the source is a taxonomy.
	 * @return string
	 */
	private function list_title( $title, $source, $is_taxonomy ) {
		if ( '' !== $title ) {
			return $title;
		}
		if ( $is_taxonomy ) {
			$taxonomy = get_taxonomy( $source );
			return $taxonomy ? $taxonomy->label : '';
		}
		$type = get_post_type_object( $source );
		if ( ! $type ) {
			return '';
		}
		return '' === $type->labels->name ? $type->labels->singular_name : $type->labels->name;
	}

	/**
	 * Markup of one list.
	 *
	 * @param array  $item      Repeater item.
	 * @param string $title_tag Title tag.
	 * @param array  $query     Shared query arguments.
	 * @return string
	 */
	private function section_html( $item, $title_tag, $query ) {
		$is_taxonomy = 'taxonomy' === $item['sitemap_type_selector'];
		$source      = $is_taxonomy ? $item['sitemap_source_taxonomy'] : $item['sitemap_source_post_type'];
		$hierarchy   = 'yes' === $item['sitemap_hierarchical'];
		$title       = $this->list_title( $item['sitemap_title'], $source, $is_taxonomy );

		$query['orderby'] = $item['sitemap_orderby_post_type'];
		$query['order']   = $item['sitemap_order'];

		$this->add_render_attribute(
			array(
				'section' . $source    => array( 'class' => array( 'elementor-sitemap-section' ) ),
				'list' . $source       => array( 'class' => array( 'elementor-sitemap-list', 'elementor-sitemap-' . $source . '-list' ) ),
				$title_tag . $source   => array( 'class' => array( 'elementor-sitemap-title', 'elementor-sitemap-' . $source . '-title' ) ),
				'item' . $source       => array( 'class' => array( 'elementor-sitemap-item', 'elementor-sitemap-item-' . $source ) ),
			)
		);

		$items = $is_taxonomy
			? $this->taxonomy_items( $source, $hierarchy, $item, $query )
			: $this->post_items( $source, $hierarchy, $item['sitemap_depth'], $query );

		$html = '<div ' . $this->get_render_attribute_string( 'section' . $source ) . '>';
		if ( ! empty( $title ) ) {
			$tag   = Utils::validate_html_tag( $title_tag );
			$html .= '<' . $tag . ' ' . $this->get_render_attribute_string( $title_tag . $source ) . '>' . $title . '</' . $tag . '>';
		}
		$html .= empty( $items )
			? '<span ' . $this->get_render_attribute_string( 'list' . $source ) . '>' . esc_html__( 'None', 'openbuilder' ) . '</span>'
			: '<ul ' . $this->get_render_attribute_string( 'list' . $source ) . '>' . $items . '</ul>';

		return $html . '</div>';
	}

	/**
	 * Term list items.
	 *
	 * @param string $taxonomy  Taxonomy.
	 * @param bool   $hierarchy Whether to nest.
	 * @param array  $item      Repeater item.
	 * @param array  $query     Shared arguments.
	 * @return string
	 */
	private function taxonomy_items( $taxonomy, $hierarchy, $item, $query ) {
		$query = array_merge(
			$query,
			array(
				'hide_empty'       => 'yes' === $item['sitemap_hide_empty'],
				'show_option_none' => '',
				'taxonomy'         => $taxonomy,
				'title_li'         => '',
				'echo'             => false,
				'depth'            => $item['sitemap_depth'],
				'hierarchical'     => $hierarchy,
				'orderby'          => $item['sitemap_orderby_taxonomy'],
			)
		);
		return $this->add_item_classes( 'item' . $taxonomy, (string) wp_list_categories( $query ) );
	}

	/**
	 * Post list items.
	 *
	 * @param string $post_type Post type.
	 * @param bool   $hierarchy Whether to nest.
	 * @param string $depth     Depth.
	 * @param array  $query     Shared arguments.
	 * @return string
	 */
	private function post_items( $post_type, $hierarchy, $depth, $query ) {
		$posts = new \WP_Query(
			array_merge(
				$query,
				array(
					'posts_per_page'         => -1,
					'update_post_meta_cache' => false,
					'post_type'              => $post_type,
					'filter'                 => 'ids',
					'post_status'            => 'publish',
				)
			)
		);
		if ( ! $posts->have_posts() ) {
			return '';
		}
		$walker            = new \Walker_Page();
		$walker->tree_type = $post_type;
		return $this->add_item_classes( 'item' . $post_type, $walker->walk( $posts->posts, $hierarchy ? $depth : -1 ) );
	}

	/**
	 * Puts the item classes (and nofollow) into list markup.
	 *
	 * @param string $key  Render attribute key.
	 * @param string $html List markup.
	 * @return string
	 */
	private function add_item_classes( $key, $html ) {
		// `class="elementor-sitemap-item ..."` without its closing quote, followed by a space.
		$classes = substr_replace( $this->get_render_attribute_string( $key ), ' ', -1, 1 );
		$search  = array( 'class="' );
		$replace = array( $classes );
		if ( 'yes' === $this->get_settings_for_display( 'sitemap_add_nofollow' ) ) {
			$search[]  = 'href=';
			$replace[] = 'rel="nofollow" href=';
		}
		return str_replace( $search, $replace, $html );
	}
}
