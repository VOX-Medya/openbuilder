<?php
/**
 * Post navigation widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Site\Query\Group_Control_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Links to the previous and next post, optionally within the same term.
 */
class Post_Navigation extends Widget_Base {

	use Widget_Helpers;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-navigation';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Navigation', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-post-navigation';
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
		return array( 'post', 'navigation', 'menu', 'links' );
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
		return array( 'widget-post-navigation' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * Icons suggested for an arrow direction.
	 *
	 * @param string $direction left or right.
	 * @return array
	 */
	private static function arrow_icons( $direction ) {
		$solid = array( 'angle-double', 'angle', 'arrow-alt-circle', 'arrow-circle', 'arrow', 'caret', 'caret-square', 'chevron-circle', 'chevron', 'long-arrow-alt' );
		return array(
			'fa-regular' => array( "arrow-alt-circle-$direction", "caret-square-$direction" ),
			'fa-solid'   => array_map(
				function ( $name ) use ( $direction ) {
					return "$name-$direction";
				},
				$solid
			),
		);
	}

	/**
	 * Post types that have taxonomies, with their taxonomies.
	 *
	 * @return array Post type => array( label, taxonomy name => label ).
	 */
	private static function post_types_with_terms() {
		global $wp_taxonomies;
		$types = array();
		foreach ( Group_Control_Query::public_post_types() as $type => $label ) {
			$taxonomies = array();
			foreach ( (array) $wp_taxonomies as $taxonomy ) {
				if ( in_array( $type, (array) $taxonomy->object_type, true ) ) {
					$taxonomies[ $taxonomy->name ] = $taxonomy->label;
				}
			}
			if ( $taxonomies ) {
				$types[ $type ] = array( $label, $taxonomies );
			}
		}
		return $types;
	}

	/**
	 * Switcher with show/hide labels.
	 *
	 * @param string $label Label.
	 * @param array  $extra Other arguments.
	 * @return array
	 */
	private static function show_switch( $label, $extra = array() ) {
		return $extra + array(
			'label'     => $label,
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => __( 'Show', 'openbuilder' ),
			'label_off' => __( 'Hide', 'openbuilder' ),
			'default'   => 'yes',
		);
	}

	/**
	 * Transition duration slider.
	 *
	 * @param array $selectors Selectors.
	 * @return array
	 */
	private static function transition( $selectors ) {
		return array(
			'label'      => __( 'Transition Duration', 'openbuilder' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => $selectors,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_post_navigation_content', array( 'label' => __( 'Post Navigation', 'openbuilder' ) ) );

		$this->add_control( 'show_label', self::show_switch( __( 'Label', 'openbuilder' ) ) );

		foreach ( array(
			'prev_label' => array( __( 'Previous Label', 'openbuilder' ), __( 'Previous', 'openbuilder' ) ),
			'next_label' => array( __( 'Next Label', 'openbuilder' ), __( 'Next', 'openbuilder' ) ),
		) as $key => $texts ) {
			$this->add_control(
				$key,
				array(
					'label'     => $texts[0],
					'type'      => Controls_Manager::TEXT,
					'dynamic'   => array( 'active' => true ),
					'ai'        => array( 'active' => false ),
					'default'   => $texts[1],
					'condition' => array( 'show_label' => 'yes' ),
				)
			);
		}

		$this->add_control( 'show_arrow', self::show_switch( __( 'Arrows', 'openbuilder' ), array( 'separator' => 'before' ) ) );

		$directions = is_rtl() ? array( 'right', 'left' ) : array( 'left', 'right' );
		foreach ( array(
			'arrow_previous_icon' => array( __( 'Previous Icon', 'openbuilder' ), $directions[0] ),
			'arrow_next_icon'     => array( __( 'Next Icon', 'openbuilder' ), $directions[1] ),
		) as $key => $args ) {
			$this->add_control(
				$key,
				array(
					'label'       => $args[0],
					'type'        => Controls_Manager::ICONS,
					'skin'        => 'inline',
					'label_block' => false,
					'default'     => array(
						'value'   => 'fas fa-angle-' . $args[1],
						'library' => 'fa-solid',
					),
					'recommended' => self::arrow_icons( $args[1] ),
					'condition'   => array( 'show_arrow' => 'yes' ),
				)
			);
		}

		$this->add_control( 'show_title', self::show_switch( __( 'Post Title', 'openbuilder' ), array( 'separator' => 'before' ) ) );

		$this->add_control(
			'show_borders',
			self::show_switch(
				__( 'Borders', 'openbuilder' ),
				array(
					'prefix_class' => 'elementor-post-navigation-borders-',
					'separator'    => 'before',
				)
			)
		);

		$types   = self::post_types_with_terms();
		$choices = array();
		foreach ( $types as $type => $data ) {
			$choices[ $type ] = $data[0];
		}

		$this->add_control(
			'in_same_term',
			array(
				'label'       => __( 'In same Term', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $choices,
				'default'     => '',
				'multiple'    => true,
				'label_block' => true,
				'description' => __( 'Limits the links to posts sharing a term with the current post. Pick a taxonomy per post type.', 'openbuilder' ),
				'separator'   => 'before',
			)
		);

		foreach ( $types as $type => $data ) {
			$this->add_control(
				$type . '_taxonomy',
				array(
					/* translators: %s: post type name. */
					'label'     => sprintf( __( '%s Taxonomy', 'openbuilder' ), $data[0] ),
					'type'      => Controls_Manager::SELECT,
					'options'   => $data[1],
					'default'   => '',
					'condition' => array( 'in_same_term' => $type ),
				)
			);
		}

		$this->end_controls_section();

		$this->register_text_style( 'label', __( 'Label', 'openbuilder' ), 'show_label', 'tabs_label_style', array( 'label_color_normal', 'label_color', 'label_color_hover', 'label_hover_color', 'label_hover_color_transition_duration' ), 'label_typography', Global_Colors::COLOR_TEXT );
		$this->register_text_style( 'title', __( 'Post Title', 'openbuilder' ), 'show_title', 'tabs_post_navigation_style', array( 'tab_color_normal', 'text_color', 'tab_color_hover', 'hover_color', 'hover_color_transition_duration' ), 'title_typography', Global_Colors::COLOR_SECONDARY );
		$this->register_arrow_style();
		$this->register_borders_style();
	}

	/**
	 * Style section of the labels or the titles.
	 *
	 * @param string $part       `label` or `title`.
	 * @param string $heading    Section label.
	 * @param string $switch     Switch that shows the part.
	 * @param string $tabs       Tabs id.
	 * @param array  $ids        Ids: normal tab, color, hover tab, hover color, duration.
	 * @param string $typography Typography group name.
	 * @param string $color      Global color.
	 */
	private function register_text_style( $part, $heading, $switch, $tabs, $ids, $typography, $color ) {
		$prev = '{{WRAPPER}} span.post-navigation__prev--' . $part;
		$next = '{{WRAPPER}} span.post-navigation__next--' . $part;

		$this->start_controls_section(
			$part . '_style',
			array(
				'label'     => $heading,
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( $switch => 'yes' ),
			)
		);

		// Labels and titles name their color selectors a little differently.
		$normal = 'label' === $part ? array(
			$prev => 'color: {{VALUE}};',
			$next => 'color: {{VALUE}};',
		) : array( "$prev, $next" => 'color: {{VALUE}};' );
		$hover  = 'label' === $part ? array(
			"$prev:hover" => 'color: {{VALUE}};',
			"$next:hover" => 'color: {{VALUE}};',
		) : array( "$prev:hover, $next:hover" => 'color: {{VALUE}};' );

		$this->start_controls_tabs( $tabs );

		$this->start_controls_tab( $ids[0], array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			$ids[1],
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => $color ),
				'selectors' => $normal,
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( $ids[2], array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			$ids[3],
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => $hover,
			)
		);
		$this->add_control(
			$ids[4],
			self::transition(
				array(
					$prev => 'transition-duration: {{SIZE}}{{UNIT}};',
					$next => 'transition-duration: {{SIZE}}{{UNIT}};',
				)
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $typography,
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_SECONDARY ),
				'selector' => "$prev, $next",
				'exclude'  => array( 'line_height' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Arrow style section.
	 */
	private function register_arrow_style() {
		$arrow = '{{WRAPPER}} .post-navigation__arrow-wrapper';

		$this->start_controls_section(
			'arrow_style',
			array(
				'label'     => __( 'Arrow', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_arrow' => 'yes' ),
			)
		);

		$this->start_controls_tabs( 'tabs_post_navigation_arrow_style' );

		$this->start_controls_tab( 'arrow_color_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $arrow => 'color: {{VALUE}}; fill: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'arrow_color_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'arrow_hover_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( "$arrow:hover" => 'color: {{VALUE}}; fill: {{VALUE}};' ),
			)
		);
		$this->add_control( 'arrow_hover_color_transition_duration', self::transition( array( $arrow => 'transition-duration: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array(
						'min' => 1,
						'max' => 300,
					),
					'em'  => array( 'max' => 30 ),
					'rem' => array( 'max' => 30 ),
				),
				'selectors'  => array( $arrow => 'font-size: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'arrow_padding',
			array(
				'label'      => __( 'Gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 50 ),
					'em'  => array( 'max' => 5 ),
					'rem' => array( 'max' => 5 ),
				),
				// The trailing space is part of the selector existing pages use.
				'selectors'  => array( '{{WRAPPER}} .elementor-post-navigation__link a ' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Borders style section.
	 */
	private function register_borders_style() {
		$nav = '{{WRAPPER}} .elementor-post-navigation';

		$this->start_controls_section(
			'borders_section_style',
			array(
				'label'     => __( 'Borders', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_borders!' => '' ),
			)
		);

		$this->add_control(
			'sep_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$nav . '__separator' => 'background-color: {{VALUE}};',
					$nav                 => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'borders_width',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array(
						'min' => 1,
						'max' => 100,
					),
					'em'  => array( 'max' => 10 ),
					'rem' => array( 'max' => 10 ),
				),
				'selectors'  => array(
					$nav . '__separator'                                  => 'width: {{SIZE}}{{UNIT}}',
					$nav                                                  => 'border-block-width: {{SIZE}}{{UNIT}};',
					$nav . '__next.elementor-post-navigation__link'       => 'width: calc(50% - ({{SIZE}}{{UNIT}} / 2))',
					$nav . '__prev.elementor-post-navigation__link'       => 'width: calc(50% - ({{SIZE}}{{UNIT}} / 2))',
				),
			)
		);

		$this->add_control(
			'borders_spacing',
			array(
				'label'      => __( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 100 ),
					'em'  => array( 'max' => 10 ),
					'rem' => array( 'max' => 10 ),
				),
				'selectors'  => array( $nav => 'padding: {{SIZE}}{{UNIT}} 0;' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Markup of an arrow icon.
	 *
	 * @param array  $settings Settings.
	 * @param string $key      Icon setting.
	 * @return string
	 */
	private function arrow_icon( $settings, $key ) {
		if ( Icons_Manager::is_migration_allowed() || isset( $settings['__fa4_migrated'][ $key ] ) ) {
			ob_start();
			Icons_Manager::render_icon( $settings[ $key ], array( 'aria-hidden' => 'true' ) );
			return ob_get_clean();
		}
		return '<i { ' . $this->get_render_attribute_string( $key ) . " } aria-hidden='true'></i>";
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings   = $this->get_settings_for_display();
		$prev_label = '';
		$next_label = '';
		$prev_arrow = '';
		$next_arrow = '';
		$prev_title = '';
		$next_title = '';

		if ( 'yes' === $settings['show_label'] ) {
			$prev_label = '<span class="post-navigation__prev--label">' . $settings['prev_label'] . '</span>';
			$next_label = '<span class="post-navigation__next--label">' . $settings['next_label'] . '</span>';
		}

		if ( 'yes' === $settings['show_arrow'] ) {
			$prev_arrow = '<span class="post-navigation__arrow-wrapper post-navigation__arrow-prev">' . $this->arrow_icon( $settings, 'arrow_previous_icon' ) . '<span class="elementor-screen-only">' . esc_html__( 'Prev', 'openbuilder' ) . '</span></span>';
			$next_arrow = '<span class="post-navigation__arrow-wrapper post-navigation__arrow-next">' . $this->arrow_icon( $settings, 'arrow_next_icon' ) . '<span class="elementor-screen-only">' . esc_html__( 'Next', 'openbuilder' ) . '</span></span>';
		}

		if ( 'yes' === $settings['show_title'] ) {
			$prev_title = '<span class="post-navigation__prev--title">%title</span>';
			$next_title = '<span class="post-navigation__next--title">%title</span>';
		}

		$same_term = false;
		$taxonomy  = 'category';
		$post_type = get_post_type( get_queried_object_id() );
		if ( ! empty( $settings['in_same_term'] ) && is_array( $settings['in_same_term'] ) && in_array( $post_type, $settings['in_same_term'], true ) && isset( $settings[ $post_type . '_taxonomy' ] ) ) {
			$same_term = true;
			$taxonomy  = $settings[ $post_type . '_taxonomy' ];
		}
		?>
		<div class="elementor-post-navigation" role="navigation" aria-label="<?php esc_attr_e( 'Post Navigation', 'openbuilder' ); ?>">
			<div class="elementor-post-navigation__prev elementor-post-navigation__link">
				<?php previous_post_link( '%link', $prev_arrow . '<span class="elementor-post-navigation__link__prev">' . $prev_label . $prev_title . '</span>', $same_term, '', $taxonomy ); ?>
			</div>
			<?php if ( 'yes' === $settings['show_borders'] ) : ?>
				<div class="elementor-post-navigation__separator-wrapper">
					<div class="elementor-post-navigation__separator"></div>
				</div>
			<?php endif; ?>
			<div class="elementor-post-navigation__next elementor-post-navigation__link">
				<?php next_post_link( '%link', '<span class="elementor-post-navigation__link__next">' . $next_label . $next_title . '</span>' . $next_arrow, $same_term, '', $taxonomy ); ?>
			</div>
		</div>
		<?php
	}
}
