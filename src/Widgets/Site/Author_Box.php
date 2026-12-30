<?php
/**
 * Author box widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Utils;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picture, name, biography and archive link of the post author, or of a
 * person entered by hand.
 */
class Author_Box extends Widget_Base {

	use Widget_Helpers;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author-box';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Author Box', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-person';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements-single', 'theme-elements-archive' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'author', 'user', 'profile', 'biography', 'testimonial', 'avatar' );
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
		return array( 'widget-author-box' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * Visibility rule: shown for the current author when a switch is on, or
	 * for a custom author when a field is filled in.
	 *
	 * @param string $switch Switch used with the current author.
	 * @param string $field  Field used with a custom author.
	 * @param array  $extra  Terms both cases add.
	 * @return array
	 */
	private static function shown_when( $switch, $field, $extra = array() ) {
		return array(
			'relation' => 'or',
			'terms'    => array(
				array(
					'relation' => 'and',
					'terms'    => array_merge(
						array(
							array(
								'name'     => 'source',
								'operator' => '===',
								'value'    => 'current',
							),
							array(
								'name'     => $switch,
								'operator' => '===',
								'value'    => 'yes',
							),
						),
						$extra
					),
				),
				array(
					'relation' => 'and',
					'terms'    => array_merge(
						array(
							array(
								'name'     => 'source',
								'operator' => '===',
								'value'    => 'custom',
							),
							array(
								'name'     => $field,
								'operator' => '!==',
								'value'    => '',
							),
						),
						$extra
					),
				),
			),
		);
	}

	/**
	 * Show/hide switcher of a part of the box.
	 *
	 * @param string $label  Label.
	 * @param string $prefix Class prefix.
	 * @param string $default Default.
	 * @return array
	 */
	private static function part_switch( $label, $prefix, $default = 'yes' ) {
		return array(
			'label'        => $label,
			'type'         => Controls_Manager::SWITCHER,
			'prefix_class' => $prefix,
			'label_on'     => __( 'Show', 'openbuilder' ),
			'label_off'    => __( 'Hide', 'openbuilder' ),
			'default'      => $default,
			'separator'    => 'before',
			'condition'    => array( 'source' => 'current' ),
			'render_type'  => 'template',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_image_style();
		$this->register_text_style();
		$this->register_button_style();
	}

	/**
	 * Content section.
	 */
	private function register_content_controls() {
		$custom  = array( 'source' => 'custom' );
		$current = array( 'source' => 'current' );

		$this->start_controls_section( 'section_author_info', array( 'label' => __( 'Author Info', 'openbuilder' ) ) );

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => __( 'Current Author', 'openbuilder' ),
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
			)
		);

		$this->add_control( 'show_avatar', self::part_switch( __( 'Profile Picture', 'openbuilder' ), 'elementor-author-box--avatar-' ) );

		// Passed to get_avatar_url() as the image size.
		$this->add_control(
			'avatar_size',
			array(
				'label'     => __( 'Picture Size', 'openbuilder' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 300,
				'condition' => $current + array( 'show_avatar' => 'yes' ),
			)
		);

		$this->add_control(
			'author_avatar',
			array(
				'label'     => __( 'Profile Picture', 'openbuilder' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'condition' => $custom,
				'separator' => 'before',
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control( 'show_name', self::part_switch( __( 'Display Name', 'openbuilder' ), 'elementor-author-box--name-' ) );

		$this->add_control(
			'author_name',
			array(
				'label'     => __( 'Name', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'John Doe', 'openbuilder' ),
				'condition' => $custom,
				'separator' => 'before',
				'dynamic'   => array( 'active' => true ),
				'ai'        => array( 'active' => false ),
			)
		);

		$this->add_control(
			'author_name_tag',
			array(
				'label'   => __( 'HTML Tag', 'openbuilder' ),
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
				),
				'default' => 'h4',
			)
		);

		$this->add_control(
			'link_to',
			array(
				'label'       => __( 'Link', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					''              => __( 'None', 'openbuilder' ),
					'website'       => __( 'Website', 'openbuilder' ),
					'posts_archive' => __( 'Posts Archive', 'openbuilder' ),
				),
				'condition'   => $current,
				'description' => __( 'Where the name and picture link to.', 'openbuilder' ),
			)
		);

		$this->add_control( 'show_biography', self::part_switch( __( 'Biography', 'openbuilder' ), 'elementor-author-box--biography-' ) );
		$this->add_control( 'show_link', self::part_switch( __( 'Archive Button', 'openbuilder' ), 'elementor-author-box--link-', 'no' ) );

		$this->add_control(
			'author_website',
			array(
				'label'       => __( 'Link', 'openbuilder' ),
				'type'        => Controls_Manager::URL,
				'condition'   => $custom,
				'description' => __( 'Where the name and picture link to.', 'openbuilder' ),
			)
		);

		$this->add_control(
			'author_bio',
			array(
				'label'     => __( 'Biography', 'openbuilder' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor', 'openbuilder' ),
				'rows'      => 3,
				'condition' => $custom,
				'separator' => 'before',
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'posts_url',
			array(
				'label'     => __( 'Archive Button', 'openbuilder' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => $custom,
			)
		);

		$this->add_control(
			'link_text',
			array(
				'label'   => __( 'Archive Text', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'All Posts', 'openbuilder' ),
				'dynamic' => array( 'active' => true ),
				'ai'      => array( 'active' => false ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'        => __( 'Layout', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'  => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'above' => array(
						'title' => __( 'Above', 'openbuilder' ),
						'icon'  => 'eicon-v-align-top',
					),
					'right' => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'separator'    => 'before',
				'prefix_class' => 'elementor-author-box--layout-image-',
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
				'prefix_class' => 'elementor-author-box--align-',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Image style section.
	 */
	private function register_image_style() {
		$img       = '{{WRAPPER}} .elementor-author-box__avatar img';
		$image     = self::shown_when( 'show_avatar', 'author_avatar[url]' );
		$bordered  = self::shown_when(
			'show_avatar',
			'author_avatar[url]',
			array(
				array(
					'name'     => 'image_border',
					'operator' => '===',
					'value'    => 'yes',
				),
			)
		);
		$not_above = self::shown_when(
			'show_avatar',
			'author_avatar[url]',
			array(
				array(
					'name'     => 'layout',
					'operator' => '!==',
					'value'    => 'above',
				),
			)
		);
		$range     = function ( $max ) {
			return array(
				'px'  => array( 'max' => $max ),
				'em'  => array( 'max' => $max / 10 ),
				'rem' => array( 'max' => $max / 10 ),
			);
		};

		$this->start_controls_section(
			'section_image_style',
			array(
				'label'      => __( 'Image', 'openbuilder' ),
				'tab'        => Controls_Manager::TAB_STYLE,
				'conditions' => $image,
			)
		);

		$this->add_control(
			'image_vertical_align',
			array(
				'label'        => __( 'Vertical Align', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'top'    => array(
						'title' => __( 'Top', 'openbuilder' ),
						'icon'  => 'eicon-v-align-top',
					),
					'middle' => array(
						'title' => __( 'Middle', 'openbuilder' ),
						'icon'  => 'eicon-v-align-middle',
					),
				),
				'prefix_class' => 'elementor-author-box--image-valign-',
				'conditions'   => $not_above,
			)
		);

		$this->add_responsive_control(
			'image_size',
			array(
				'label'      => __( 'Image Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => $range( 200 ),
				'selectors'  => array( $img => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}' ),
				'conditions' => $image,
			)
		);

		$avatar = '.elementor-author-box__avatar';
		$this->add_responsive_control(
			'image_gap',
			array(
				'label'      => __( 'Gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => $range( 100 ),
				'selectors'  => array(
					"body.rtl {{WRAPPER}}.elementor-author-box--layout-image-left $avatar, body:not(.rtl) {{WRAPPER}}:not(.elementor-author-box--layout-image-above) $avatar" => 'margin-right: {{SIZE}}{{UNIT}}; margin-left: 0;',
					"body:not(.rtl) {{WRAPPER}}.elementor-author-box--layout-image-right $avatar, body.rtl {{WRAPPER}}:not(.elementor-author-box--layout-image-above) $avatar" => 'margin-left: {{SIZE}}{{UNIT}}; margin-right:0;',
					"{{WRAPPER}}.elementor-author-box--layout-image-above $avatar" => 'margin-bottom: {{SIZE}}{{UNIT}}',
				),
				'conditions' => $image,
			)
		);

		$this->add_control(
			'image_border',
			array(
				'label'      => __( 'Border', 'openbuilder' ),
				'type'       => Controls_Manager::SWITCHER,
				'selectors'  => array( $img => 'border-style: solid' ),
				'conditions' => $image,
			)
		);

		$this->add_control(
			'image_border_color',
			array(
				'label'      => __( 'Border Color', 'openbuilder' ),
				'type'       => Controls_Manager::COLOR,
				'default'    => '#000',
				'selectors'  => array( $img => 'border-color: {{VALUE}}' ),
				'conditions' => $bordered,
			)
		);

		$this->add_responsive_control(
			'image_border_width',
			array(
				'label'      => __( 'Border Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'      => $range( 20 ),
				'selectors'  => array( $img => 'border-width: {{SIZE}}{{UNIT}}' ),
				'conditions' => $bordered,
			)
		);

		$this->add_control(
			'image_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( $img => 'border-radius: {{SIZE}}{{UNIT}}' ),
				'conditions' => $image,
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'input_box_shadow',
				'selector'       => $img,
				'fields_options' => array( 'box_shadow_type' => array( 'separator' => 'default' ) ),
				'conditions'     => $image,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Name and biography style section.
	 */
	private function register_text_style() {
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Author', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$parts = array(
			'name' => array(
				'conditions' => self::shown_when( 'show_name', 'author_name' ),
				'heading'    => __( 'Name', 'openbuilder' ),
				'selector'   => '{{WRAPPER}} .elementor-author-box__name',
				'color'      => Global_Colors::COLOR_SECONDARY,
				'typography' => Global_Typography::TYPOGRAPHY_PRIMARY,
			),
			'bio'  => array(
				'conditions' => self::shown_when( 'show_biography', 'author_bio' ),
				'heading'    => __( 'Biography', 'openbuilder' ),
				'selector'   => '{{WRAPPER}} .elementor-author-box__bio',
				'color'      => Global_Colors::COLOR_TEXT,
				'typography' => Global_Typography::TYPOGRAPHY_TEXT,
			),
		);

		foreach ( $parts as $part => $args ) {
			$this->add_control(
				'heading_' . $part . '_style',
				array(
					'label'      => $args['heading'],
					'type'       => Controls_Manager::HEADING,
					'separator'  => 'before',
					'conditions' => $args['conditions'],
				)
			);
			$this->add_control(
				$part . '_color',
				array(
					'label'      => __( 'Color', 'openbuilder' ),
					'type'       => Controls_Manager::COLOR,
					'global'     => array( 'default' => $args['color'] ),
					'selectors'  => array( $args['selector'] => 'color: {{VALUE}}' ),
					'conditions' => $args['conditions'],
				)
			);
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'       => $part . '_typography',
					'selector'   => $args['selector'],
					'global'     => array( 'default' => $args['typography'] ),
					'conditions' => $args['conditions'],
				)
			);
			$this->add_responsive_control(
				$part . '_gap',
				array(
					'label'      => __( 'Gap', 'openbuilder' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', 'em', 'rem', 'custom' ),
					'range'      => array(
						'px'  => array( 'max' => 100 ),
						'em'  => array( 'max' => 10 ),
						'rem' => array( 'max' => 10 ),
					),
					'selectors'  => array( $args['selector'] => 'margin-bottom: {{SIZE}}{{UNIT}}' ),
					'conditions' => $args['conditions'],
				)
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Archive button style section.
	 */
	private function register_button_style() {
		$has_text = array( 'link_text!' => '' );
		$button   = '{{WRAPPER}} .elementor-author-box__button';

		$this->start_controls_section(
			'section_style_button',
			array(
				'label'     => __( 'Button', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $has_text,
			)
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			array(
				'label'     => __( 'Normal', 'openbuilder' ),
				'condition' => $has_text,
			)
		);
		$this->add_control(
			'button_text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_SECONDARY ),
				'default'   => '',
				'selectors' => array( $button => 'color: {{VALUE}}; border-color: {{VALUE}}' ),
				'condition' => $has_text,
			)
		);
		$this->add_control(
			'button_background_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $button => 'background-color: {{VALUE}}' ),
				'condition' => $has_text,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'button_typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector'  => $button,
				'condition' => $has_text,
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			array(
				'label'     => __( 'Hover', 'openbuilder' ),
				'condition' => $has_text,
			)
		);
		$this->add_control(
			'button_hover_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_SECONDARY ),
				'selectors' => array( "$button:hover" => 'border-color: {{VALUE}}; color: {{VALUE}};' ),
				'condition' => $has_text,
			)
		);
		$this->add_control(
			'button_background_hover_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( "$button:hover" => 'background-color: {{VALUE}};' ),
				'condition' => $has_text,
			)
		);
		$this->add_control(
			'button_hover_transition_duration',
			array(
				'label'      => __( 'Transition Duration', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 's', 'ms', 'custom' ),
				'default'    => array( 'unit' => 'ms' ),
				'selectors'  => array( $button => 'transition-duration: {{SIZE}}{{UNIT}}' ),
				'condition'  => $has_text,
			)
		);
		$this->add_control(
			'button_hover_animation',
			array(
				'label'     => __( 'Animation', 'openbuilder' ),
				'type'      => Controls_Manager::HOVER_ANIMATION,
				'condition' => $has_text,
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'button_border_width',
			array(
				'label'      => __( 'Border Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 20 ),
					'em'  => array( 'max' => 2 ),
					'rem' => array( 'max' => 2 ),
				),
				'selectors'  => array( $button => 'border-width: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
				'condition'  => $has_text,
			)
		);
		$this->add_control(
			'button_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 100 ),
					'em'  => array( 'max' => 10 ),
					'rem' => array( 'max' => 10 ),
				),
				'selectors'  => array( $button => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'after',
				'condition'  => $has_text,
			)
		);
		$this->add_control(
			'button_text_padding',
			array(
				'label'      => __( 'Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array( $button => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'separator'  => 'before',
				'condition'  => $has_text,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Author details for the chosen source.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	private function author( $settings ) {
		if ( 'current' === $settings['source'] ) {
			$user_id = get_the_author_meta( 'ID' );
			return array(
				'avatar'       => get_avatar_url( $user_id, array( 'size' => $settings['avatar_size'] ) ),
				'display_name' => get_the_author_meta( 'display_name' ),
				'website'      => get_the_author_meta( 'user_url' ),
				'bio'          => get_the_author_meta( 'description' ),
				'posts_url'    => get_author_posts_url( $user_id ),
			);
		}

		if ( 'custom' !== $settings['source'] ) {
			return array();
		}

		$author = array();
		if ( ! empty( $settings['author_avatar']['url'] ) ) {
			$src = $settings['author_avatar']['url'];
			if ( ! empty( $settings['author_avatar']['id'] ) ) {
				$image = wp_get_attachment_image_src( $settings['author_avatar']['id'], 'medium' );
				if ( ! empty( $image[0] ) ) {
					$src = $image[0];
				}
			}
			$author['avatar'] = $src;
		}
		$author['display_name'] = $settings['author_name'];
		$author['website']      = $settings['author_website']['url'];
		$author['bio']          = wpautop( $settings['author_bio'] );
		$author['posts_url']    = $settings['posts_url']['url'];
		return $author;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$custom   = 'custom' === $settings['source'];
		$author   = $this->author( $settings );
		$name_tag = Utils::validate_html_tag( $settings['author_name_tag'] );

		$print_avatar = $custom ? ! empty( $author['avatar'] ) : 'yes' === $settings['show_avatar'];
		$print_name   = $custom ? ! empty( $author['display_name'] ) : 'yes' === $settings['show_name'];
		$print_bio    = $custom ? ! empty( $author['bio'] ) : 'yes' === $settings['show_biography'];
		$print_link   = ! empty( $settings['link_text'] ) && ( $custom ? ! empty( $author['posts_url'] ) : 'yes' === $settings['show_link'] );

		$link_tag = 'div';
		if ( ! empty( $settings['link_to'] ) || $custom ) {
			$url    = '';
			$target = '';
			if ( ( $custom || 'website' === $settings['link_to'] ) && ! empty( $author['website'] ) ) {
				$url    = $author['website'];
				$target = $custom ? ( empty( $settings['author_website']['is_external'] ) ? '' : '_blank' ) : '_blank';
			} elseif ( 'posts_archive' === $settings['link_to'] && ! empty( $author['posts_url'] ) ) {
				$url = $author['posts_url'];
			}
			if ( $url ) {
				$link_tag = 'a';
				$this->add_render_attribute( 'author_link', 'href', esc_url( $url ) );
				if ( $target ) {
					$this->add_render_attribute( 'author_link', 'target', $target );
				}
			}
		}

		$this->add_render_attribute( 'button', 'class', array( 'elementor-author-box__button', 'elementor-button', 'elementor-size-xs' ) );
		if ( $print_link ) {
			$this->add_render_attribute( 'button', 'href', esc_url( $author['posts_url'] ) );
			if ( ! empty( $settings['button_hover_animation'] ) ) {
				$this->add_render_attribute( 'button', 'class', 'elementor-animation-' . $settings['button_hover_animation'] );
			}
		}

		if ( $print_avatar ) {
			$this->add_render_attribute(
				'avatar',
				array(
					'src'     => esc_url( $author['avatar'] ),
					/* translators: %s: person name. */
					'alt'     => empty( $author['display_name'] ) ? esc_html__( 'Author picture', 'openbuilder' ) : sprintf( esc_attr__( 'Picture of %s', 'openbuilder' ), $author['display_name'] ),
					'loading' => 'lazy',
				)
			);
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Link tags are fixed, and the name tag is validated above.
		?>
		<div class="elementor-author-box">
			<?php if ( $print_avatar ) : ?>
				<<?php echo $link_tag; ?> <?php $this->print_render_attribute_string( 'author_link' ); ?> class="elementor-author-box__avatar">
					<img <?php $this->print_render_attribute_string( 'avatar' ); ?>>
				</<?php echo $link_tag; ?>>
			<?php endif; ?>
			<div class="elementor-author-box__text">
				<?php if ( $print_name ) : ?>
					<<?php echo $link_tag; ?> <?php $this->print_render_attribute_string( 'author_link' ); ?>>
						<<?php echo $name_tag; ?> class="elementor-author-box__name">
							<?php echo wp_kses_post( $author['display_name'] ); ?>
						</<?php echo $name_tag; ?>>
					</<?php echo $link_tag; ?>>
				<?php endif; // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $print_bio ) : ?>
					<div class="elementor-author-box__bio">
						<?php echo wp_kses_post( $author['bio'] ); ?>
					</div>
				<?php endif; ?>
				<?php if ( $print_link ) : ?>
					<a <?php $this->print_render_attribute_string( 'button' ); ?>>
						<?php echo wp_kses_post( $settings['link_text'] ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
