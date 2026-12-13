<?php
/**
 * Portfolio widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Utils;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Site\Query\Group_Control_Related;
use OpenBuilder\Widgets\Site\Query\Query_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image tiles of posts with a title overlay and an optional term filter bar.
 */
class Portfolio extends Widget_Base {

	/**
	 * Query of the current render.
	 *
	 * @var \WP_Query|null
	 */
	private $query = null;

	/**
	 * Terms of each listed post, post id => terms by id.
	 *
	 * @var array
	 */
	private $post_terms = array();

	/**
	 * Printed entirely on the server.
	 *
	 * @var bool
	 */
	protected $_has_template_content = false; // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'portfolio';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Portfolio', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'posts', 'cpt', 'item', 'loop', 'query', 'portfolio', 'custom post type' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'imagesloaded', 'ob-site-posts' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-posts' );
	}

	/**
	 * Falls back to posts when an imported post type does not exist.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	public function on_import( $element ) {
		if ( isset( $element['settings']['posts_post_type'] ) && ! get_post_type_object( $element['settings']['posts_post_type'] ) ) {
			$element['settings']['posts_post_type'] = 'post';
		}
		return $element;
	}

	/**
	 * Query of the current render.
	 *
	 * @return \WP_Query|null
	 */
	public function get_query() {
		return $this->query;
	}

	/**
	 * Slider ranges.
	 *
	 * @return array
	 */
	private static function range() {
		return array(
			'px'  => array( 'max' => 100 ),
			'em'  => array( 'max' => 10 ),
			'rem' => array( 'max' => 10 ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$columns = array();
		foreach ( range( 1, 6 ) as $n ) {
			$columns[ (string) $n ] = (string) $n;
		}
		$this->add_responsive_control(
			'columns',
			array(
				'label'              => __( 'Columns', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '3',
				'tablet_default'     => '2',
				'mobile_default'     => '1',
				'options'            => $columns,
				'prefix_class'       => 'elementor-grid%s-',
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'posts_per_page',
			array(
				'label'   => __( 'Posts Per Page', 'openbuilder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 6,
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'         => 'thumbnail_size',
				'exclude'      => array( 'custom' ),
				'default'      => 'medium',
				'prefix_class' => 'elementor-portfolio--thumbnail-size-',
			)
		);

		$this->add_control(
			'masonry',
			array(
				'label'              => __( 'Masonry', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'label_off'          => __( 'Off', 'openbuilder' ),
				'label_on'           => __( 'On', 'openbuilder' ),
				'condition'          => array( 'columns!' => '1' ),
				'render_type'        => 'ui',
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'item_ratio',
			array(
				'label'              => __( 'Item Ratio', 'openbuilder' ),
				'type'               => Controls_Manager::SLIDER,
				'default'            => array( 'size' => 0.66 ),
				'range'              => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 2,
						'step' => 0.01,
					),
				),
				'selectors'          => array(
					'{{WRAPPER}} .elementor-post__thumbnail__link' => 'padding-bottom: calc( {{SIZE}} * 100% )',
					'{{WRAPPER}}:after'                            => 'content: "{{SIZE}}"; position: absolute; color: transparent;',
				),
				'condition'          => array( 'masonry' => '' ),
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'     => __( 'Show Title', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_off' => __( 'Off', 'openbuilder' ),
				'label_on'  => __( 'On', 'openbuilder' ),
			)
		);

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
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Query', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_group_control(
			Group_Control_Related::get_type(),
			array(
				'name'    => 'posts',
				'presets' => array( 'full' ),
				'exclude' => array( 'posts_per_page' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'filter_bar',
			array(
				'label' => __( 'Filter Bar', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_filter_bar',
			array(
				'label'     => __( 'Show', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_off' => __( 'Off', 'openbuilder' ),
				'label_on'  => __( 'On', 'openbuilder' ),
			)
		);

		$taxonomies = array( '' => '' );
		foreach ( get_taxonomies( array( 'show_in_nav_menus' => true ), 'objects' ) as $taxonomy ) {
			$taxonomies[ $taxonomy->name ] = $taxonomy->label;
		}
		$this->add_control(
			'taxonomy',
			array(
				'label'       => __( 'Taxonomy', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'default'     => array(),
				'options'     => $taxonomies,
				'condition'   => array(
					'show_filter_bar'  => 'yes',
					'posts_post_type!' => 'by_id',
				),
			)
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Style tab.
	 */
	private function register_style_controls() {
		$this->start_controls_section(
			'section_design_layout',
			array(
				'label' => __( 'Items', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		// Replaced by the column and row gaps; kept so older pages keep their spacing.
		$this->add_control(
			'item_gap',
			array(
				'label'              => __( 'Item Gap', 'openbuilder' ),
				'type'               => Controls_Manager::SLIDER,
				'size_units'         => array( 'px', 'em', 'rem', 'custom' ),
				'selectors'          => array( '{{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}; --grid-column-gap: {{SIZE}}{{UNIT}};' ),
				'frontend_available' => true,
				'classes'            => 'elementor-hidden',
			)
		);

		$this->add_control(
			'column_gap',
			array(
				'label'      => __( 'Columns Gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range(),
				'selectors'  => array( '{{WRAPPER}}' => ' --grid-column-gap: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'row_gap',
			array(
				'label'              => __( 'Rows Gap', 'openbuilder' ),
				'type'               => Controls_Manager::SLIDER,
				'size_units'         => array( 'px', 'em', 'rem', 'custom' ),
				'range'              => self::range(),
				'frontend_available' => true,
				'selectors'          => array( '{{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( '{{WRAPPER}} .elementor-portfolio-item__img, {{WRAPPER}} .elementor-portfolio-item__overlay' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_design_overlay',
			array(
				'label' => __( 'Item Overlay', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'color_background',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'selectors' => array( '{{WRAPPER}} a .elementor-portfolio-item__overlay' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'color_title',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'separator' => 'before',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} a .elementor-portfolio-item__title' => 'color: {{VALUE}};' ),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'typography_title',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector'  => '{{WRAPPER}} .elementor-portfolio-item__title',
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_design_filter',
			array(
				'label'     => __( 'Filter Bar', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_filter_bar' => 'yes' ),
			)
		);

		$this->add_control(
			'color_filter',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'selectors' => array( '{{WRAPPER}} .elementor-portfolio__filter' => 'color: {{VALUE}}' ),
			)
		);

		$this->add_control(
			'color_filter_active',
			array(
				'label'     => __( 'Active Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_PRIMARY ),
				'selectors' => array( '{{WRAPPER}} .elementor-portfolio__filter.elementor-active' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography_filter',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector' => '{{WRAPPER}} .elementor-portfolio__filter',
			)
		);

		$this->add_control(
			'filter_item_spacing',
			array(
				'label'      => __( 'Space Between', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 10 ),
				'range'      => self::range(),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-portfolio__filter:not(:last-child)'  => 'margin-right: calc({{SIZE}}{{UNIT}}/2)',
					'{{WRAPPER}} .elementor-portfolio__filter:not(:first-child)' => 'margin-left: calc({{SIZE}}{{UNIT}}/2)',
				),
			)
		);

		$this->add_control(
			'filter_spacing',
			array(
				'label'      => __( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 10 ),
				'range'      => self::range(),
				'selectors'  => array( '{{WRAPPER}} .elementor-portfolio__filters' => 'margin-bottom: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Runs the query.
	 */
	public function query_posts() {
		$this->query = Query_Module::query( $this, 'posts', array( 'posts_per_page' => $this->get_settings( 'posts_per_page' ) ) );
	}

	/**
	 * Collects the filter taxonomy terms of each post.
	 */
	private function collect_terms() {
		$taxonomy         = $this->get_settings( 'taxonomy' );
		$this->post_terms = array();
		foreach ( $this->query->posts as $post ) {
			$terms = array();
			if ( $taxonomy ) {
				foreach ( wp_get_post_terms( $post->ID, $taxonomy ) as $term ) {
					$terms[ $term->term_id ] = $term;
				}
			}
			$this->post_terms[ $post->ID ] = $terms;
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$this->query_posts();
		if ( ! $this->query->found_posts ) {
			return;
		}

		$this->collect_terms();

		if ( $this->get_settings( 'show_filter_bar' ) ) {
			$this->render_filter_bar();
		}
		?>
		<div class="elementor-portfolio elementor-grid elementor-posts-container" role="list">
		<?php
		while ( $this->query->have_posts() ) {
			$this->query->the_post();
			$this->render_item();
		}
		?>
		</div>
		<?php
		wp_reset_postdata();
	}

	/**
	 * Prints the filter bar.
	 */
	private function render_filter_bar() {
		if ( ! $this->get_settings( 'taxonomy' ) ) {
			return;
		}
		$terms = array();
		foreach ( $this->post_terms as $post_terms ) {
			$terms += $post_terms;
		}
		if ( ! $terms ) {
			return;
		}
		usort(
			$terms,
			function ( $a, $b ) {
				return strcmp( $a->name, $b->name );
			}
		);
		?>
		<ul class="elementor-portfolio__filters">
			<li class="elementor-portfolio__filter elementor-active" tabindex="0" data-filter="__all"><?php esc_html_e( 'All', 'openbuilder' ); ?></li>
			<?php foreach ( $terms as $term ) : ?>
				<li class="elementor-portfolio__filter" tabindex="0" data-filter="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Prints one tile.
	 */
	private function render_item() {
		$terms   = isset( $this->post_terms[ get_the_ID() ] ) ? $this->post_terms[ get_the_ID() ] : array();
		$filters = array();
		foreach ( $terms as $term ) {
			$filters[] = 'elementor-filter-' . $term->term_id;
		}

		$settings                   = $this->get_settings();
		$settings['thumbnail_size'] = array( 'id' => get_post_thumbnail_id() );
		?>
		<article <?php post_class( array( 'elementor-portfolio-item', 'elementor-post', implode( ' ', $filters ) ) ); ?> role="listitem">
			<a class="elementor-post__thumbnail__link" href="<?php echo esc_url( get_permalink() ); ?>">
		<div class="elementor-portfolio-item__img elementor-post__thumbnail">
			<?php Group_Control_Image_Size::print_attachment_image_html( $settings, 'thumbnail_size' ); ?>
		</div>
		<div class="elementor-portfolio-item__overlay">
		<?php
		if ( $this->get_settings( 'show_title' ) ) {
			$tag = Utils::validate_html_tag( $this->get_settings( 'title_tag' ) );
			?>
			<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated tag. ?> class="elementor-portfolio-item__title">
			<?php the_title(); ?>
			</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated tag. ?>>
			<?php
		}
		?>
		</div>
		</a>
		</article>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}
}
