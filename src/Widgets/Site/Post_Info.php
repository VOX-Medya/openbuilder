<?php
/**
 * Post info widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A list of the current post's author, date, time, comments, terms or custom
 * items, styled like the icon list widget.
 */
class Post_Info extends Widget_Base {

	use Widget_Helpers;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-info';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Info', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-post-info';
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
		return array( 'post', 'info', 'date', 'time', 'author', 'taxonomy', 'comments', 'terms', 'avatar' );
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
		$styles = array( 'widget-post-info', 'widget-icon-list' );
		if ( Icons_Manager::is_migration_allowed() ) {
			$styles[] = 'elementor-icons-fa-regular';
			$styles[] = 'elementor-icons-fa-solid';
		}
		return $styles;
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_icon', array( 'label' => __( 'Meta Data', 'openbuilder' ) ) );

		$this->add_control(
			'view',
			array(
				'label'       => __( 'Layout', 'openbuilder' ),
				'type'        => Controls_Manager::CHOOSE,
				'default'     => 'inline',
				'options'     => array(
					'traditional' => array(
						'title' => __( 'Default', 'openbuilder' ),
						'icon'  => 'eicon-editor-list-ul',
					),
					'inline'      => array(
						'title' => __( 'Inline', 'openbuilder' ),
						'icon'  => 'eicon-ellipsis-h',
					),
				),
				'render_type' => 'template',
				'classes'     => 'elementor-control-start-end',
			)
		);

		$this->add_control(
			'icon_list',
			array(
				'label'       => '',
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $this->item_fields(),
				'default'     => array(
					array(
						'type'          => 'author',
						'selected_icon' => array(
							'value'   => 'far fa-user-circle',
							'library' => 'fa-regular',
						),
					),
					array(
						'type'          => 'date',
						'selected_icon' => array(
							'value'   => 'fas fa-calendar',
							'library' => 'fa-solid',
						),
					),
					array(
						'type'          => 'time',
						'selected_icon' => array(
							'value'   => 'far fa-clock',
							'library' => 'fa-regular',
						),
					),
					array(
						'type'          => 'comments',
						'selected_icon' => array(
							'value'   => 'far fa-comment-dots',
							'library' => 'fa-regular',
						),
					),
				),
				'title_field' => '{{{ elementor.helpers.renderIcon( this, selected_icon, {}, "i", "panel" ) || \'<i class="{{ icon }}" aria-hidden="true"></i>\' }}} <span style="text-transform: capitalize;">{{{ type }}}</span>',
			)
		);

		$this->end_controls_section();

		$this->register_list_style();
		$this->register_icon_style();
		$this->register_text_style();
	}

	/**
	 * Repeater fields of one item.
	 *
	 * @return array
	 */
	private function item_fields() {
		$item = new Repeater();

		$item->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'author'   => __( 'Author', 'openbuilder' ),
					'date'     => __( 'Date', 'openbuilder' ),
					'time'     => __( 'Time', 'openbuilder' ),
					'comments' => __( 'Comments', 'openbuilder' ),
					'terms'    => __( 'Terms', 'openbuilder' ),
					'custom'   => __( 'Custom', 'openbuilder' ),
				),
			)
		);

		$item->add_control(
			'date_format',
			array(
				'label'     => __( 'Date Format', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'default',
				'options'   => array(
					'default' => __( 'Default', 'openbuilder' ),
					'0'       => __( 'March 6, 2018 (F j, Y)', 'openbuilder' ),
					'1'       => '2018-03-06 (Y-m-d)',
					'2'       => '03/06/2018 (m/d/Y)',
					'3'       => '06/03/2018 (d/m/Y)',
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
				'condition' => array( 'type' => 'date' ),
			)
		);

		$item->add_control(
			'custom_date_format',
			array(
				'label'       => __( 'Custom Date Format', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'F j, Y',
				'condition'   => array(
					'type'        => 'date',
					'date_format' => 'custom',
				),
				/* translators: %s: date format letters. */
				'description' => sprintf( __( 'Letters you can use: %s', 'openbuilder' ), 'l D d j S F m M n Y y' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$item->add_control(
			'time_format',
			array(
				'label'     => __( 'Time Format', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'default',
				'options'   => array(
					'default' => __( 'Default', 'openbuilder' ),
					'0'       => '3:31 pm (g:i a)',
					'1'       => '3:31 PM (g:i A)',
					'2'       => '15:31 (H:i)',
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
				'condition' => array( 'type' => 'time' ),
			)
		);

		$item->add_control(
			'custom_time_format',
			array(
				'label'       => __( 'Custom Time Format', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'g:i a',
				'placeholder' => 'g:i a',
				'condition'   => array(
					'type'        => 'time',
					'time_format' => 'custom',
				),
				/* translators: %s: time format letters. */
				'description' => sprintf( __( 'Letters you can use: %s', 'openbuilder' ), 'g G H i a A' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$taxonomies = array( '' => __( 'Choose', 'openbuilder' ) );
		foreach ( get_taxonomies( array( 'show_in_nav_menus' => true ), 'objects' ) as $taxonomy ) {
			$taxonomies[ $taxonomy->name ] = $taxonomy->label;
		}
		$item->add_control(
			'taxonomy',
			array(
				'label'       => __( 'Taxonomy', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'default'     => array(),
				'options'     => $taxonomies,
				'condition'   => array( 'type' => 'terms' ),
			)
		);

		$item->add_control(
			'text_prefix',
			array(
				'label'     => __( 'Before', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'type!' => 'custom' ),
				'dynamic'   => array( 'active' => true ),
				'ai'        => array( 'active' => false ),
			)
		);

		$item->add_control(
			'show_avatar',
			array(
				'label'     => __( 'Avatar', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'type' => 'author' ),
			)
		);

		$item->add_responsive_control(
			'avatar_size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( '{{WRAPPER}} {{CURRENT_ITEM}} .elementor-icon-list-icon' => 'width: {{SIZE}}{{UNIT}}' ),
				'condition'  => array( 'show_avatar' => 'yes' ),
			)
		);

		$item->add_control(
			'comments_custom_strings',
			array(
				'label'     => __( 'Custom Format', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => false,
				'condition' => array( 'type' => 'comments' ),
			)
		);

		$strings = array(
			'string_no_comments' => array( __( 'No Comments', 'openbuilder' ), __( 'No Comments', 'openbuilder' ) ),
			'string_one_comment' => array( __( 'One Comment', 'openbuilder' ), __( 'One Comment', 'openbuilder' ) ),
			/* translators: %s: number of comments. */
			'string_comments'    => array( __( 'Comments', 'openbuilder' ), __( '%s Comments', 'openbuilder' ) ),
		);
		foreach ( $strings as $key => $texts ) {
			$item->add_control(
				$key,
				array(
					'label'       => $texts[0],
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $texts[1],
					'condition'   => array(
						'comments_custom_strings' => 'yes',
						'type'                    => 'comments',
					),
				)
			);
		}

		$item->add_control(
			'custom_text',
			array(
				'label'       => __( 'Custom', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'condition'   => array( 'type' => 'custom' ),
			)
		);

		$item->add_control(
			'link',
			array(
				'label'     => __( 'Link', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'type!' => 'time' ),
			)
		);

		$item->add_control(
			'custom_url',
			array(
				'label'     => __( 'Custom URL', 'openbuilder' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'type' => 'custom' ),
			)
		);

		$item->add_control(
			'show_icon',
			array(
				'label'     => __( 'Icon', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'none'    => __( 'None', 'openbuilder' ),
					'default' => __( 'Default', 'openbuilder' ),
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
				'default'   => 'default',
				'condition' => array( 'show_avatar!' => 'yes' ),
			)
		);

		$item->add_control(
			'selected_icon',
			array(
				'label'            => __( 'Choose Icon', 'openbuilder' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => 'icon',
				'condition'        => array(
					'show_icon'    => 'custom',
					'show_avatar!' => 'yes',
				),
			)
		);

		return $item->get_controls();
	}

	/**
	 * List style section.
	 */
	private function register_list_style() {
		$this->start_controls_section(
			'section_icon_list',
			array(
				'label' => __( 'List', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$block  = '{{WRAPPER}} .elementor-icon-list-items:not(.elementor-inline-items)';
		$inline = '{{WRAPPER}} .elementor-icon-list-items.elementor-inline-items';
		$item   = '{{WRAPPER}} .elementor-icon-list-item:not(:last-child):after';

		$this->add_responsive_control(
			'space_between',
			array(
				'label'      => __( 'Space Between', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 100 ),
					'em'  => array( 'max' => 10 ),
					'rem' => array( 'max' => 10 ),
				),
				'selectors'  => array(
					"$block .elementor-icon-list-item:not(:last-child)"  => 'padding-bottom: calc({{SIZE}}{{UNIT}}/2)',
					"$block .elementor-icon-list-item:not(:first-child)" => 'margin-top: calc({{SIZE}}{{UNIT}}/2)',
					"$inline .elementor-icon-list-item"                  => 'margin-right: calc({{SIZE}}{{UNIT}}/2); margin-left: calc({{SIZE}}{{UNIT}}/2)',
					$inline                                               => 'margin-right: calc(-{{SIZE}}{{UNIT}}/2); margin-left: calc(-{{SIZE}}{{UNIT}}/2)',
					"body.rtl $inline .elementor-icon-list-item:after"   => 'left: calc(-{{SIZE}}{{UNIT}}/2)',
					"body:not(.rtl) $inline .elementor-icon-list-item:after" => 'right: calc(-{{SIZE}}{{UNIT}}/2)',
				),
			)
		);

		$this->add_responsive_control(
			'icon_align',
			array(
				'label'        => __( 'Alignment', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'prefix_class' => 'elementor%s-align-',
			)
		);

		$this->add_control(
			'divider',
			array(
				'label'     => __( 'Divider', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_off' => __( 'Off', 'openbuilder' ),
				'label_on'  => __( 'On', 'openbuilder' ),
				'selectors' => array( $item => 'content: ""' ),
				'separator' => 'before',
			)
		);

		$on = array( 'divider' => 'yes' );

		$this->add_control(
			'divider_style',
			array(
				'label'     => __( 'Style', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'solid'  => __( 'Solid', 'openbuilder' ),
					'double' => __( 'Double', 'openbuilder' ),
					'dotted' => __( 'Dotted', 'openbuilder' ),
					'dashed' => __( 'Dashed', 'openbuilder' ),
				),
				'default'   => 'solid',
				'condition' => $on,
				'selectors' => array(
					"$block .elementor-icon-list-item:not(:last-child):after"  => 'border-top-style: {{VALUE}};',
					"$inline .elementor-icon-list-item:not(:last-child):after" => 'border-left-style: {{VALUE}}',
				),
			)
		);

		$this->add_control(
			'divider_weight',
			array(
				'label'     => __( 'Weight', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'default'   => array( 'size' => 1 ),
				'range'     => array(
					'px'  => array(
						'min' => 1,
						'max' => 20,
					),
					'em'  => array( 'max' => 2 ),
					'rem' => array( 'max' => 2 ),
				),
				'condition' => $on,
				'selectors' => array(
					"$block .elementor-icon-list-item:not(:last-child):after" => 'border-top-width: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .elementor-inline-items .elementor-icon-list-item:not(:last-child):after' => 'border-left-width: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$range = array(
			'px'  => array(
				'min' => 1,
				'max' => 100,
			),
			'em'  => array( 'max' => 10 ),
			'rem' => array( 'max' => 10 ),
			'%'   => array(
				'min' => 1,
				'max' => 100,
			),
		);

		$this->add_control(
			'divider_width',
			array(
				'label'      => __( 'Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'default'    => array( 'unit' => '%' ),
				'range'      => $range,
				'condition'  => $on + array( 'view!' => 'inline' ),
				'selectors'  => array( $item => 'width: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'divider_height',
			array(
				'label'      => __( 'Height', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
				'default'    => array( 'unit' => '%' ),
				'range'      => $range,
				'condition'  => $on + array( 'view' => 'inline' ),
				'selectors'  => array( $item => 'height: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ddd',
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'condition' => $on,
				'selectors' => array( $item => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Icon style section.
	 */
	private function register_icon_style() {
		$this->start_controls_section(
			'section_icon_style',
			array(
				'label' => __( 'Icon', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .elementor-icon-list-icon i'   => 'color: {{VALUE}};',
					'{{WRAPPER}} .elementor-icon-list-icon svg' => 'fill: {{VALUE}};',
				),
				'global'    => array( 'default' => Global_Colors::COLOR_PRIMARY ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 14 ),
				'range'      => array(
					'px'  => array( 'min' => 6 ),
					'em'  => array( 'max' => 0.6 ),
					'rem' => array( 'max' => 0.6 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-icon-list-icon'     => 'width: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-icon-list-icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-icon-list-icon svg' => '--e-icon-list-icon-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Text style section.
	 */
	private function register_text_style() {
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_indent',
			array(
				'label'      => __( 'Indent', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 50 ),
					'em'  => array( 'max' => 5 ),
					'rem' => array( 'max' => 5 ),
				),
				'selectors'  => array(
					'body:not(.rtl) {{WRAPPER}} .elementor-icon-list-text' => 'padding-left: {{SIZE}}{{UNIT}}',
					'body.rtl {{WRAPPER}} .elementor-icon-list-text'       => 'padding-right: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .elementor-icon-list-text, {{WRAPPER}} .elementor-icon-list-text a' => 'color: {{VALUE}}' ),
				'global'    => array( 'default' => Global_Colors::COLOR_SECONDARY ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'icon_typography',
				'selector' => '{{WRAPPER}} .elementor-icon-list-item',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Text, link and default icon of an item.
	 *
	 * @param array $item Repeater item.
	 * @return array
	 */
	protected function item_data( $item ) {
		$data   = array();
		$linked = 'yes' === $item['link'];

		switch ( $item['type'] ) {
			case 'author':
				$data = array(
					'text'          => get_the_author_meta( 'display_name' ),
					'icon'          => 'fa fa-user-circle-o',
					'selected_icon' => array(
						'value'   => 'far fa-user-circle',
						'library' => 'fa-regular',
					),
					'itemprop'      => 'author',
				);
				if ( $linked ) {
					$data['url'] = array( 'url' => get_author_posts_url( get_the_author_meta( 'ID' ) ) );
				}
				if ( 'yes' === $item['show_avatar'] ) {
					$data['image'] = get_avatar_url( get_the_author_meta( 'ID' ), 96 );
				}
				break;

			case 'date':
				$formats = array(
					'default' => 'F j, Y',
					'0'       => 'F j, Y',
					'1'       => 'Y-m-d',
					'2'       => 'm/d/Y',
					'3'       => 'd/m/Y',
					'custom'  => empty( $item['custom_date_format'] ) ? 'F j, Y' : $item['custom_date_format'],
				);
				$data    = array(
					'text'          => get_the_time( $formats[ $item['date_format'] ] ),
					'icon'          => 'fa fa-calendar',
					'selected_icon' => array(
						'value'   => 'fas fa-calendar',
						'library' => 'fa-solid',
					),
					'itemprop'      => 'datePublished',
				);
				if ( $linked ) {
					$data['url'] = array( 'url' => get_day_link( get_post_time( 'Y' ), get_post_time( 'm' ), get_post_time( 'j' ) ) );
				}
				break;

			case 'time':
				$formats = array(
					'default' => 'g:i a',
					'0'       => 'g:i a',
					'1'       => 'g:i A',
					'2'       => 'H:i',
					'custom'  => empty( $item['custom_time_format'] ) ? 'g:i a' : $item['custom_time_format'],
				);
				$data    = array(
					'text'          => get_the_time( $formats[ $item['time_format'] ] ),
					'icon'          => 'fa fa-clock-o',
					'selected_icon' => array(
						'value'   => 'far fa-clock',
						'library' => 'fa-regular',
					),
				);
				break;

			case 'comments':
				if ( ! comments_open() ) {
					break;
				}
				$strings = array(
					'string_no_comments' => esc_html__( 'No Comments', 'openbuilder' ),
					'string_one_comment' => esc_html__( 'One Comment', 'openbuilder' ),
					/* translators: %s: number of comments. */
					'string_comments'    => esc_html( __( '%s Comments', 'openbuilder' ) ),
				);
				if ( 'yes' === $item['comments_custom_strings'] ) {
					foreach ( array_keys( $strings ) as $key ) {
						if ( ! empty( $item[ $key ] ) ) {
							$strings[ $key ] = $item[ $key ];
						}
					}
				}
				$count = (int) get_comments_number();
				$data  = array(
					'text'          => 0 === $count ? $strings['string_no_comments'] : sprintf( 1 === $count ? $strings['string_one_comment'] : $strings['string_comments'], $count ),
					'icon'          => 'fa fa-commenting-o',
					'selected_icon' => array(
						'value'   => 'far fa-comment-dots',
						'library' => 'fa-regular',
					),
					'itemprop'      => 'commentCount',
				);
				if ( $linked ) {
					$data['url'] = array( 'url' => get_comments_link() );
				}
				break;

			case 'terms':
				$data = array(
					'icon'          => 'fa fa-tags',
					'selected_icon' => array(
						'value'   => 'fas fa-tags',
						'library' => 'fa-solid',
					),
					'itemprop'      => 'about',
				);
				$terms = wp_get_post_terms( get_the_ID(), $item['taxonomy'] );
				if ( ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$data['terms_list'][ $term->term_id ]['text'] = $term->name;
						if ( $linked ) {
							$data['terms_list'][ $term->term_id ]['url'] = get_term_link( $term );
						}
					}
				}
				break;

			case 'custom':
				$data = array(
					'text'          => $item['custom_text'],
					'icon'          => 'fa fa-info-circle',
					'selected_icon' => array(
						'value'   => 'far fa-tags',
						'library' => 'fa-regular',
					),
				);
				if ( $linked && ! empty( $item['custom_url'] ) ) {
					$data['url'] = $item['custom_url'];
				}
				break;
		}

		$data['type'] = $item['type'];
		if ( ! empty( $item['text_prefix'] ) ) {
			$data['text_prefix'] = esc_html( $item['text_prefix'] );
		}
		return $data;
	}

	/**
	 * Prints one item.
	 *
	 * @param array  $item Repeater item.
	 * @param string $view Layout.
	 */
	protected function render_item( $item, $view ) {
		$data = $this->item_data( $item );
		$id   = $item['_id'];

		if ( empty( $data['text'] ) && empty( $data['terms_list'] ) ) {
			return;
		}

		$item_key = 'item_' . $id;
		$link_key = 'link_' . $id;

		$this->add_render_attribute( $item_key, 'class', array( 'elementor-icon-list-item', 'elementor-repeater-item-' . $id ) );
		if ( 'inline' === $view ) {
			$this->add_render_attribute( $item_key, 'class', 'elementor-inline-item' );
		}

		$has_link = ! empty( $data['url']['url'] );
		if ( $has_link ) {
			$this->add_link_attributes( $link_key, $data['url'] );
		}
		if ( ! empty( $data['itemprop'] ) ) {
			$this->add_render_attribute( $item_key, 'itemprop', $data['itemprop'] );
		}
		?>
		<li <?php $this->print_render_attribute_string( $item_key ); ?>>
			<?php if ( $has_link ) : ?>
			<a <?php $this->print_render_attribute_string( $link_key ); ?>>
			<?php endif; ?>
				<?php $this->render_item_icon( $data, $item ); ?>
				<?php $this->render_item_text( $data, $id ); ?>
			<?php if ( $has_link ) : ?>
			</a>
			<?php endif; ?>
		</li>
		<?php
	}

	/**
	 * Prints the avatar or icon of an item.
	 *
	 * @param array $data Item data.
	 * @param array $item Repeater item.
	 */
	protected function render_item_icon( $data, $item ) {
		$migration = Icons_Manager::is_migration_allowed();

		if ( 'custom' === $item['show_icon'] ) {
			if ( $migration && ! empty( $item['selected_icon'] ) ) {
				$data['selected_icon'] = $item['selected_icon'];
			} elseif ( ! $migration && ! empty( $item['icon'] ) ) {
				$data['icon'] = $item['icon'];
			}
		} elseif ( 'none' === $item['show_icon'] ) {
			if ( $migration ) {
				$data['selected_icon'] = array();
			} else {
				$data['icon'] = '';
			}
		}

		if ( empty( $data['icon'] ) && empty( $data['selected_icon'] ) && empty( $data['image'] ) ) {
			return;
		}

		$show_icon = 'none' !== $item['show_icon'];
		if ( empty( $data['image'] ) && ! $show_icon ) {
			return;
		}

		$new_icon = isset( $item['__fa4_migrated']['selected_icon'] ) || ( empty( $item['icon'] ) && $migration );
		?>
		<span class="elementor-icon-list-icon">
		<?php
		if ( ! empty( $data['image'] ) ) {
			$image_key = 'image_' . $item['_id'];
			$this->add_render_attribute(
				$image_key,
				array(
					'class'   => 'elementor-avatar',
					'src'     => $data['image'],
					/* translators: %s: person name. */
					'alt'     => sprintf( esc_attr__( 'Picture of %s', 'openbuilder' ), $data['text'] ),
					'loading' => 'lazy',
				)
			);
			echo '<img ' . $this->get_render_attribute_string( $image_key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped attributes.
		} elseif ( $new_icon ) {
			Icons_Manager::render_icon( $data['selected_icon'], array( 'aria-hidden' => 'true' ) );
		} else {
			echo '<i class="' . esc_attr( $data['icon'] ) . '" aria-hidden="true"></i>';
		}
		?>
		</span>
		<?php
	}

	/**
	 * Prints the text of an item.
	 *
	 * @param array  $data Item data.
	 * @param string $id   Repeater item id.
	 */
	protected function render_item_text( $data, $id ) {
		$key = $this->get_repeater_setting_key( 'text', 'icon_list', $id );
		$this->add_render_attribute( $key, 'class', array( 'elementor-icon-list-text', 'elementor-post-info__item', 'elementor-post-info__item--type-' . $data['type'] ) );
		?>
		<span <?php $this->print_render_attribute_string( $key ); ?>>
			<?php if ( ! empty( $data['text_prefix'] ) ) : ?>
				<span class="elementor-post-info__item-prefix"><?php echo esc_html( $data['text_prefix'] ); ?></span>
			<?php endif; ?>
			<?php
			if ( ! empty( $data['terms_list'] ) ) {
				$links = array();
				foreach ( $data['terms_list'] as $term ) {
					$links[] = empty( $term['url'] )
						? '<span class="elementor-post-info__terms-list-item">' . esc_html( $term['text'] ) . '</span>'
						: '<a href="' . esc_url( $term['url'] ) . '" class="elementor-post-info__terms-list-item">' . esc_html( $term['text'] ) . '</a>';
				}
				// The whitespace around the list is kept as saved pages show it.
				echo "<span class=\"elementor-post-info__terms-list\">\n\t\t\t\t" . implode( ', ', $links ) . "\t\t\t\t</span>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			} else {
				$text = in_array( $data['type'], array( 'date', 'time' ), true ) ? '<time>' . $data['text'] . '</time>' : $data['text'];
				echo wp_kses(
					$text,
					array(
						'a'    => array(
							'href'  => array(),
							'title' => array(),
							'rel'   => array(),
						),
						'time' => array(),
					)
				);
			}
			?>
		</span>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		ob_start();
		foreach ( (array) $settings['icon_list'] as $item ) {
			$this->render_item( $item, $settings['view'] );
		}
		$items = ob_get_clean();

		if ( empty( $items ) ) {
			return;
		}

		if ( 'inline' === $settings['view'] ) {
			$this->add_render_attribute( 'icon_list', 'class', 'elementor-inline-items' );
		}
		$this->add_render_attribute( 'icon_list', 'class', array( 'elementor-icon-list-items', 'elementor-post-info' ) );
		?>
		<ul <?php $this->print_render_attribute_string( 'icon_list' ); ?>>
			<?php echo $items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while printing items. ?>
		</ul>
		<?php
	}
}
