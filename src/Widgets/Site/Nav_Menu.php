<?php
/**
 * WordPress menu widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints a WordPress navigation menu twice: once as the desktop menu and once
 * as the mobile dropdown opened by the toggle button. SmartMenus drives the
 * submenus on the front end.
 */
class Nav_Menu extends Widget_Base {

	use Widget_Helpers;

	/**
	 * Counter for the ids of the two menu copies.
	 *
	 * @var int
	 */
	private $menu_counter = 1;

	/**
	 * Settings used while the menu filters are attached.
	 *
	 * @var array
	 */
	private $rendering = array();

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'nav-menu';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		// Elementor Pro's own title for this widget, so its language packs translate it; Elementor's menu widget is "Navigation Menu".
		return __( 'WordPress Menu', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-nav-menu';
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
		return array( 'menu', 'nav', 'navigation', 'button' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'smartmenus', 'ob-site-nav-menu' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-nav-menu' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! $this->is_optimized_markup();
	}

	/**
	 * Menus of the site, slug => name.
	 *
	 * @return array
	 */
	private function menu_choices() {
		$choices = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$choices[ $menu->slug ] = $menu->name;
		}
		return $choices;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->controls_layout();
		$this->controls_main_menu_style();
		$this->controls_dropdown_style();
		$this->controls_toggle_style();
	}

	/**
	 * Content tab.
	 */
	private function controls_layout() {
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'openbuilder' ) ) );

		$this->add_control(
			'menu_name',
			array(
				'label'   => __( 'Menu Name', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Menu', 'openbuilder' ),
			)
		);

		$menus = $this->menu_choices();
		if ( $menus ) {
			$this->add_control(
				'menu',
				array(
					'label'        => __( 'Menu', 'openbuilder' ),
					'type'         => Controls_Manager::SELECT,
					'options'      => $menus,
					'default'      => key( $menus ),
					'save_default' => true,
					'separator'    => 'after',
					'description'  => sprintf(
						/* translators: 1: opening link tag, 2: closing link tag. */
						__( 'Menus are managed on the %1$sMenus screen%2$s.', 'openbuilder' ),
						'<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank">',
						'</a>'
					),
				)
			);
		} else {
			$this->add_control(
				'menu',
				array(
					'type'       => Controls_Manager::ALERT,
					'alert_type' => 'info',
					'heading'    => __( 'This site has no menus yet.', 'openbuilder' ),
					'content'    => sprintf(
						/* translators: 1: opening link tag, 2: closing link tag. */
						__( 'Create one on the %1$sMenus screen%2$s.', 'openbuilder' ),
						'<a href="' . esc_url( admin_url( 'nav-menus.php?action=edit&menu=0' ) ) . '" target="_blank">',
						'</a>'
					),
					'separator'  => 'after',
				)
			);
		}

		$this->add_control(
			'layout',
			array(
				'label'              => __( 'Layout', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'horizontal',
				'options'            => array(
					'horizontal' => __( 'Horizontal', 'openbuilder' ),
					'vertical'   => __( 'Vertical', 'openbuilder' ),
					'dropdown'   => __( 'Dropdown', 'openbuilder' ),
				),
				'frontend_available' => true,
			)
		);

		$not_dropdown = array( 'layout!' => 'dropdown' );
		$start        = is_rtl() ? 'end' : 'start';
		$end          = is_rtl() ? 'start' : 'end';

		$this->add_control(
			'align_items',
			array(
				'label'              => __( 'Alignment', 'openbuilder' ),
				'type'               => Controls_Manager::CHOOSE,
				'options'            => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => "eicon-align-$start-h",
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => "eicon-align-$end-h",
					),
					'justify' => array(
						'title' => __( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-align-stretch-h',
					),
				),
				// Older pages saved left/right.
				'classes_dictionary' => array(
					'left'  => $start,
					'right' => $end,
				),
				'prefix_class'       => 'elementor-nav-menu__align-',
				'condition'          => $not_dropdown,
			)
		);

		$this->add_control(
			'pointer',
			array(
				'label'          => __( 'Pointer', 'openbuilder' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => 'underline',
				'options'        => array(
					'none'        => __( 'None', 'openbuilder' ),
					'underline'   => __( 'Underline', 'openbuilder' ),
					'overline'    => __( 'Overline', 'openbuilder' ),
					'double-line' => __( 'Double Line', 'openbuilder' ),
					'framed'      => __( 'Framed', 'openbuilder' ),
					'background'  => __( 'Background', 'openbuilder' ),
					'text'        => __( 'Text', 'openbuilder' ),
				),
				'style_transfer' => true,
				'condition'      => $not_dropdown,
			)
		);

		$animations = array(
			'animation_line'       => array(
				'pointers' => array( 'underline', 'overline', 'double-line' ),
				'default'  => 'fade',
				'options'  => array( 'fade', 'slide', 'grow', 'drop-in', 'drop-out', 'none' ),
			),
			'animation_framed'     => array(
				'pointers' => 'framed',
				'default'  => 'fade',
				'options'  => array( 'fade', 'grow', 'shrink', 'draw', 'corners', 'none' ),
			),
			'animation_background' => array(
				'pointers' => 'background',
				'default'  => 'fade',
				'options'  => array( 'fade', 'grow', 'shrink', 'sweep-left', 'sweep-right', 'sweep-up', 'sweep-down', 'shutter-in-vertical', 'shutter-out-vertical', 'shutter-in-horizontal', 'shutter-out-horizontal', 'none' ),
			),
			'animation_text'       => array(
				'pointers' => 'text',
				'default'  => 'grow',
				'options'  => array( 'grow', 'shrink', 'sink', 'float', 'skew', 'rotate', 'none' ),
			),
		);

		foreach ( $animations as $id => $animation ) {
			$options = array();
			foreach ( $animation['options'] as $value ) {
				$options[ $value ] = ucwords( str_replace( '-', ' ', $value ) );
			}
			$this->add_control(
				$id,
				array(
					'label'     => __( 'Animation', 'openbuilder' ),
					'type'      => Controls_Manager::SELECT,
					'default'   => $animation['default'],
					'options'   => $options,
					'condition' => array(
						'layout!' => 'dropdown',
						'pointer' => $animation['pointers'],
					),
				)
			);
		}

		$this->add_control(
			'submenu_icon',
			array(
				'label'                  => __( 'Submenu Indicator', 'openbuilder' ),
				'type'                   => Controls_Manager::ICONS,
				'separator'              => 'before',
				'default'                => array(
					'value'   => ( Icons_Manager::is_migration_allowed() ? 'fas ' : 'fa ' ) . 'fa-caret-down',
					'library' => 'fa-solid',
				),
				'recommended'            => array( 'fa-solid' => array( 'chevron-down', 'angle-down', 'caret-down', 'plus' ) ),
				'label_block'            => false,
				'skin'                   => 'inline',
				'exclude_inline_options' => array( 'svg' ),
				'frontend_available'     => true,
			)
		);

		$this->add_control(
			'heading_mobile_dropdown',
			array(
				'label'     => __( 'Mobile Dropdown', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $not_dropdown,
			)
		);

		$this->add_control(
			'dropdown',
			array(
				'label'        => __( 'Breakpoint', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'tablet',
				'options'      => $this->dropdown_breakpoint_choices(),
				'prefix_class' => 'elementor-nav-menu--dropdown-',
				'condition'    => $not_dropdown,
			)
		);

		$has_dropdown = array( 'dropdown!' => 'none' );

		$this->add_control(
			'full_width',
			array(
				'label'              => __( 'Full Width', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'description'        => __( 'Makes the dropdown as wide as the page.', 'openbuilder' ),
				'prefix_class'       => 'elementor-nav-menu--',
				'return_value'       => 'stretch',
				'frontend_available' => true,
				'condition'          => $has_dropdown,
			)
		);

		$this->add_control(
			'text_align',
			array(
				'label'        => __( 'Text Align', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'aside',
				'options'      => array(
					'aside'  => __( 'Aside', 'openbuilder' ),
					'center' => __( 'Center', 'openbuilder' ),
				),
				'prefix_class' => 'elementor-nav-menu__text-align-',
				'condition'    => $has_dropdown,
			)
		);

		$this->add_control(
			'toggle',
			array(
				'label'              => __( 'Toggle Button', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'burger',
				'options'            => array(
					''       => __( 'None', 'openbuilder' ),
					'burger' => __( 'Hamburger', 'openbuilder' ),
				),
				'prefix_class'       => 'elementor-nav-menu--toggle elementor-nav-menu--',
				'render_type'        => 'template',
				'frontend_available' => true,
				'condition'          => $has_dropdown,
			)
		);

		$burger = array( 'toggle' => 'burger' );

		$this->start_controls_tabs( 'nav_icon_options' );

		$this->start_controls_tab(
			'nav_icon_normal_options',
			array(
				'label'     => __( 'Normal', 'openbuilder' ),
				'condition' => $burger,
			)
		);
		$this->add_control( 'toggle_icon_normal', $this->toggle_icon_args( 'eicon-menu-bar', array( 'fa-solid' => array( 'plus-square', 'plus', 'plus-circle', 'bars' ), 'fa-regular' => array( 'plus-square' ) ) ) );
		$this->end_controls_tab();

		$this->start_controls_tab(
			'nav_icon_hover_options',
			array(
				'label'     => __( 'Hover', 'openbuilder' ),
				'condition' => $burger,
			)
		);
		$this->add_control(
			'toggle_icon_hover_animation',
			array(
				'label'              => __( 'Hover Animation', 'openbuilder' ),
				'type'               => Controls_Manager::HOVER_ANIMATION,
				'frontend_available' => true,
				'render_type'        => 'template',
				'condition'          => $burger,
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab(
			'nav_icon_active_options',
			array(
				'label'     => __( 'Active', 'openbuilder' ),
				'condition' => $burger,
			)
		);
		$this->add_control( 'toggle_icon_active', $this->toggle_icon_args( 'eicon-close', array( 'fa-solid' => array( 'window-close', 'times-circle', 'times', 'minus-square', 'minus-circle', 'minus' ), 'fa-regular' => array( 'window-close', 'times-circle', 'minus-square' ) ) ) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'toggle_align',
			array(
				'label'                => __( 'Toggle Align', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-right: auto',
					'center' => 'margin: 0 auto',
					'right'  => 'margin-left: auto',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-menu-toggle' => '{{VALUE}}' ),
				'condition'            => array(
					'toggle!'   => '',
					'dropdown!' => 'none',
				),
				'separator'            => 'before',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Breakpoints the mobile dropdown can start at.
	 *
	 * @return array
	 */
	private function dropdown_breakpoint_choices() {
		$choices = array();
		foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $key => $breakpoint ) {
			if ( in_array( $key, array( 'laptop', 'widescreen' ), true ) ) {
				continue;
			}
			$choices[ $key ] = sprintf(
				/* translators: 1: breakpoint name, 2: comparison sign, 3: width in pixels. */
				__( '%1$s (%2$s %3$dpx)', 'openbuilder' ),
				$breakpoint->get_label(),
				'>',
				$breakpoint->get_value()
			);
		}
		$choices['none'] = __( 'None', 'openbuilder' );
		return $choices;
	}

	/**
	 * Arguments of a toggle icon control.
	 *
	 * @param string $default_icon Editor icon shown for the default.
	 * @param array  $recommended  Recommended icons.
	 * @return array
	 */
	private function toggle_icon_args( $default_icon, $recommended ) {
		return array(
			'label'            => __( 'Icon', 'openbuilder' ),
			'type'             => Controls_Manager::ICONS,
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
			'skin_settings'    => array(
				'inline' => array(
					'none' => array(
						'label' => __( 'Default', 'openbuilder' ),
						'icon'  => $default_icon,
					),
					'icon' => array( 'icon' => 'eicon-star' ),
				),
			),
			'recommended'      => $recommended,
			'condition'        => array( 'toggle' => 'burger' ),
		);
	}

	/**
	 * Slider control arguments with the usual size units.
	 *
	 * @param string $label     Label.
	 * @param array  $units     Size units.
	 * @param array  $range     Ranges.
	 * @param array  $selectors Selectors.
	 * @param array  $extra     Other arguments.
	 * @return array
	 */
	private function slider( $label, $units, $range, $selectors, $extra = array() ) {
		return array(
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => $units,
			'range'      => $range,
			'selectors'  => $selectors,
		) + $extra;
	}

	/**
	 * Main menu style section.
	 */
	private function controls_main_menu_style() {
		$this->start_controls_section(
			'section_style_main-menu',
			array(
				'label'     => __( 'Main Menu', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout!' => 'dropdown' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'menu_typography',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector' => '{{WRAPPER}} .elementor-nav-menu .elementor-item',
			)
		);

		$item   = '{{WRAPPER}} .elementor-nav-menu--main .elementor-item';
		$states = "$item:hover, $item.elementor-item-active, $item.highlighted, $item:focus";
		$lines  = '{{WRAPPER}} .elementor-nav-menu--main:not(.e--pointer-framed) .elementor-item';
		$frames = '{{WRAPPER}} .e--pointer-framed .elementor-item';

		$this->start_controls_tabs( 'tabs_menu_item_style' );

		$this->start_controls_tab( 'tab_menu_item_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'color_menu_item',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'default'   => '',
				'selectors' => array( $item => 'color: {{VALUE}}; fill: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_menu_item_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'color_menu_item_hover',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'selectors' => array( $states => 'color: {{VALUE}}; fill: {{VALUE}};' ),
				'condition' => array( 'pointer!' => 'background' ),
			)
		);
		$this->add_control(
			'color_menu_item_hover_pointer_bg',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fff',
				'selectors' => array( $states => 'color: {{VALUE}}' ),
				'condition' => array( 'pointer' => 'background' ),
			)
		);
		$this->add_control(
			'pointer_color_menu_item_hover',
			array(
				'label'     => __( 'Pointer Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'default'   => '',
				'selectors' => array(
					"$lines:before, $lines:after"   => 'background-color: {{VALUE}}',
					"$frames:before, $frames:after" => 'border-color: {{VALUE}}',
				),
				'condition' => array( 'pointer!' => array( 'none', 'text' ) ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_menu_item_active', array( 'label' => __( 'Active', 'openbuilder' ) ) );
		$this->add_control(
			'color_menu_item_active',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( "$item.elementor-item-active" => 'color: {{VALUE}}' ),
			)
		);
		$this->add_control(
			'pointer_color_menu_item_active',
			array(
				'label'     => __( 'Pointer Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					"$lines.elementor-item-active:before, $lines.elementor-item-active:after"   => 'background-color: {{VALUE}}',
					"$frames.elementor-item-active:before, $frames.elementor-item-active:after" => 'border-color: {{VALUE}}',
				),
				'condition' => array( 'pointer!' => array( 'none', 'text' ) ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$divider = array(
			'nav_menu_divider' => 'yes',
			'layout'           => 'horizontal',
		);

		$this->add_control(
			'nav_menu_divider',
			array(
				'label'     => __( 'Divider', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_off' => __( 'Off', 'openbuilder' ),
				'label_on'  => __( 'On', 'openbuilder' ),
				'condition' => array( 'layout' => 'horizontal' ),
				'selectors' => array( '{{WRAPPER}}' => '--e-nav-menu-divider-content: "";' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'nav_menu_divider_style',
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
				'condition' => $divider,
				'selectors' => array( '{{WRAPPER}}' => '--e-nav-menu-divider-style: {{VALUE}}' ),
			)
		);
		$this->add_control(
			'nav_menu_divider_weight',
			$this->slider(
				__( 'Width', 'openbuilder' ),
				array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				array(
					'px'  => array(
						'min' => 1,
						'max' => 20,
					),
					'em'  => array( 'max' => 2 ),
					'rem' => array( 'max' => 2 ),
				),
				array( '{{WRAPPER}}' => '--e-nav-menu-divider-width: {{SIZE}}{{UNIT}}' ),
				array( 'condition' => $divider )
			)
		);
		$this->add_control(
			'nav_menu_divider_height',
			$this->slider(
				__( 'Height', 'openbuilder' ),
				array( 'px', '%', 'em', 'rem', 'vh', 'custom' ),
				array(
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
				),
				array( '{{WRAPPER}}' => '--e-nav-menu-divider-height: {{SIZE}}{{UNIT}}' ),
				array( 'condition' => $divider )
			)
		);
		$this->add_control(
			'nav_menu_divider_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'condition' => $divider,
				'selectors' => array( '{{WRAPPER}}' => '--e-nav-menu-divider-color: {{VALUE}}' ),
			)
		);

		// Separates the divider group from the controls below in the panel.
		$this->add_control( 'hr', array( 'type' => Controls_Manager::DIVIDER ) );

		$small  = array(
			'em'  => array( 'max' => 3 ),
			'rem' => array( 'max' => 3 ),
		);
		$framed = '{{WRAPPER}} .e--pointer-framed';
		$this->add_responsive_control(
			'pointer_width',
			$this->slider(
				__( 'Pointer Width', 'openbuilder' ),
				array( 'px', 'em', 'rem', 'custom' ),
				array( 'px' => array( 'max' => 30 ) ) + $small,
				array(
					"$framed .elementor-item:before" => 'border-width: {{SIZE}}{{UNIT}}',
					"$framed.e--animation-draw .elementor-item:before" => 'border-width: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}}',
					"$framed.e--animation-draw .elementor-item:after" => 'border-width: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 0',
					"$framed.e--animation-corners .elementor-item:before" => 'border-width: {{SIZE}}{{UNIT}} 0 0 {{SIZE}}{{UNIT}}',
					"$framed.e--animation-corners .elementor-item:after" => 'border-width: 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0',
					'{{WRAPPER}} .e--pointer-underline .elementor-item:after, {{WRAPPER}} .e--pointer-overline .elementor-item:before, {{WRAPPER}} .e--pointer-double-line .elementor-item:before, {{WRAPPER}} .e--pointer-double-line .elementor-item:after' => 'height: {{SIZE}}{{UNIT}}',
				),
				array( 'condition' => array( 'pointer' => array( 'underline', 'overline', 'double-line', 'framed' ) ) )
			)
		);

		$five = array(
			'px'  => array( 'max' => 50 ),
			'em'  => array( 'max' => 5 ),
			'rem' => array( 'max' => 5 ),
		);
		$this->add_responsive_control(
			'padding_horizontal_menu_item',
			$this->slider( __( 'Horizontal Padding', 'openbuilder' ), array( 'px', 'em', 'rem', 'custom' ), $five, array( $item => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}}' ) )
		);
		$this->add_responsive_control(
			'padding_vertical_menu_item',
			$this->slider( __( 'Vertical Padding', 'openbuilder' ), array( 'px', 'em', 'rem', 'custom' ), $five, array( $item => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}}' ) )
		);
		$this->add_responsive_control(
			'menu_space_between',
			$this->slider(
				__( 'Space Between', 'openbuilder' ),
				array( 'px', 'em', 'rem', 'custom' ),
				array(
					'px'  => array( 'max' => 100 ),
					'em'  => array( 'max' => 10 ),
					'rem' => array( 'max' => 10 ),
				),
				array(
					'{{WRAPPER}}' => '--e-nav-menu-horizontal-menu-item-margin: calc( {{SIZE}}{{UNIT}} / 2 );',
					'{{WRAPPER}} .elementor-nav-menu--main:not(.elementor-nav-menu--layout-horizontal) .elementor-nav-menu > li:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}}',
				)
			)
		);
		$this->add_responsive_control(
			'border_radius_menu_item',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-item:before' => 'border-radius: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .e--animation-shutter-in-horizontal .elementor-item:before' => 'border-radius: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 0',
					'{{WRAPPER}} .e--animation-shutter-in-horizontal .elementor-item:after' => 'border-radius: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .e--animation-shutter-in-vertical .elementor-item:before' => 'border-radius: 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0',
					'{{WRAPPER}} .e--animation-shutter-in-vertical .elementor-item:after' => 'border-radius: {{SIZE}}{{UNIT}} 0 0 {{SIZE}}{{UNIT}}',
				),
				'condition'  => array( 'pointer' => 'background' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Dropdown style section.
	 */
	private function controls_dropdown_style() {
		$this->start_controls_section(
			'section_style_dropdown',
			array(
				'label' => __( 'Dropdown', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'dropdown_description',
			array(
				'raw'             => __( 'On desktop these settings style the submenus. On mobile they style the whole menu.', 'openbuilder' ),
				'type'            => Controls_Manager::RAW_HTML,
				'content_classes' => 'elementor-descriptor',
			)
		);

		$dd     = '{{WRAPPER}} .elementor-nav-menu--dropdown';
		$toggle = '{{WRAPPER}} .elementor-menu-toggle';
		$active = "$dd a:hover, $dd a:focus, $dd a.elementor-item-active, $dd a.highlighted";

		$colors = array(
			'normal' => array(
				'label' => __( 'Normal', 'openbuilder' ),
				'text'  => array( "$dd a, $toggle" => 'color: {{VALUE}}; fill: {{VALUE}};' ),
				'bg'    => array( $dd => 'background-color: {{VALUE}}' ),
			),
			'hover'  => array(
				'label' => __( 'Hover', 'openbuilder' ),
				'text'  => array( "$active, $toggle:hover, $toggle:focus" => 'color: {{VALUE}}' ),
				'bg'    => array( $active => 'background-color: {{VALUE}}' ),
			),
			'active' => array(
				'label' => __( 'Active', 'openbuilder' ),
				'text'  => array( "$dd a.elementor-item-active" => 'color: {{VALUE}}' ),
				'bg'    => array( "$dd a.elementor-item-active" => 'background-color: {{VALUE}}' ),
			),
		);

		$this->start_controls_tabs( 'tabs_dropdown_item_style' );
		foreach ( $colors as $state => $args ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;
			$this->start_controls_tab( 'tab_dropdown_item_' . $state, array( 'label' => $args['label'] ) );
			$this->add_control(
				'color_dropdown_item' . $suffix,
				array(
					'label'     => __( 'Text Color', 'openbuilder' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => '',
					'selectors' => $args['text'],
				)
			);
			$this->add_control(
				'background_color_dropdown_item' . $suffix,
				array(
					'label'     => __( 'Background Color', 'openbuilder' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => '',
					'selectors' => $args['bg'],
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'dropdown_typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'exclude'   => array( 'line_height' ),
				'selector'  => "$dd .elementor-item, $dd  .elementor-sub-item",
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'dropdown_border',
				'selector'  => $dd,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'dropdown_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					$dd                    => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					"$dd li:first-child a" => 'border-top-left-radius: {{TOP}}{{UNIT}}; border-top-right-radius: {{RIGHT}}{{UNIT}};',
					"$dd li:last-child a"  => 'border-bottom-right-radius: {{BOTTOM}}{{UNIT}}; border-bottom-left-radius: {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'dropdown_box_shadow',
				'exclude'  => array( 'box_shadow_position' ),
				'selector' => '{{WRAPPER}} .elementor-nav-menu--main .elementor-nav-menu--dropdown, {{WRAPPER}} .elementor-nav-menu__container.elementor-nav-menu--dropdown',
			)
		);

		$this->add_responsive_control(
			'padding_horizontal_dropdown_item',
			$this->slider(
				__( 'Horizontal Padding', 'openbuilder' ),
				array( 'px', 'em', 'rem', 'vw', 'custom' ),
				array(
					'vw' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				array( "$dd a" => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}}' ),
				array( 'separator' => 'before' )
			)
		);
		$this->add_responsive_control(
			'padding_vertical_dropdown_item',
			$this->slider(
				__( 'Vertical Padding', 'openbuilder' ),
				array( 'px', 'em', 'rem', 'vh', 'custom' ),
				array(
					'px'  => array( 'max' => 50 ),
					'em'  => array( 'max' => 5 ),
					'rem' => array( 'max' => 5 ),
					'vh'  => array(
						'min' => 0,
						'max' => 10,
					),
				),
				array( "$dd a" => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}}' )
			)
		);

		$this->add_control(
			'heading_dropdown_divider',
			array(
				'label'     => __( 'Divider', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'dropdown_divider',
				'selector' => "$dd li:not(:last-child)",
				'exclude'  => array( 'width' ),
			)
		);
		$this->add_control(
			'dropdown_divider_width',
			$this->slider(
				__( 'Border Width', 'openbuilder' ),
				array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				array(
					'px'  => array( 'max' => 50 ),
					'em'  => array( 'max' => 5 ),
					'rem' => array( 'max' => 5 ),
				),
				array( "$dd li:not(:last-child)" => 'border-bottom-width: {{SIZE}}{{UNIT}}' ),
				array( 'condition' => array( 'dropdown_divider_border!' => '' ) )
			)
		);

		$this->add_responsive_control(
			'dropdown_top_distance',
			$this->slider(
				__( 'Distance', 'openbuilder' ),
				array( 'px', 'em', 'rem', 'custom' ),
				array(
					'px'  => array(
						'min' => -100,
						'max' => 100,
					),
					'em'  => array(
						'min' => -10,
						'max' => 10,
					),
					'rem' => array(
						'min' => -10,
						'max' => 10,
					),
				),
				array( '{{WRAPPER}} .elementor-nav-menu--main > .elementor-nav-menu > li > .elementor-nav-menu--dropdown, {{WRAPPER}} .elementor-nav-menu__container.elementor-nav-menu--dropdown' => 'margin-top: {{SIZE}}{{UNIT}} !important' ),
				array( 'separator' => 'before' )
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Toggle button style section.
	 */
	private function controls_toggle_style() {
		$this->start_controls_section(
			'style_toggle',
			array(
				'label'     => __( 'Toggle Button', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'toggle!'   => '',
					'dropdown!' => 'none',
				),
			)
		);

		$div    = '{{WRAPPER}} div.elementor-menu-toggle';
		$toggle = '{{WRAPPER}} .elementor-menu-toggle';

		$this->start_controls_tabs( 'tabs_toggle_style' );

		$this->start_controls_tab( 'tab_toggle_style_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				// The `div` raises specificity above the dropdown text color.
				'selectors' => array(
					$div       => 'color: {{VALUE}}',
					"$div svg" => 'fill: {{VALUE}}',
				),
			)
		);
		$this->add_control(
			'toggle_background_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $toggle => 'background-color: {{VALUE}}' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_toggle_style_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'toggle_color_hover',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					"$div:hover, $div:focus"         => 'color: {{VALUE}}',
					"$div:hover svg, $div:focus svg" => 'fill: {{VALUE}}',
				),
			)
		);
		$this->add_control(
			'toggle_background_color_hover',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( "$toggle:hover, $toggle:focus" => 'background-color: {{VALUE}}' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'toggle_size',
			$this->slider(
				__( 'Size', 'openbuilder' ),
				array( 'px', 'em', 'rem', 'custom' ),
				array(
					'px'  => array( 'min' => 15 ),
					'em'  => array( 'max' => 1.5 ),
					'rem' => array( 'max' => 1.5 ),
				),
				array( '{{WRAPPER}}' => '--nav-menu-icon-size: {{SIZE}}{{UNIT}}' ),
				array( 'separator' => 'before' )
			)
		);
		$this->add_responsive_control(
			'toggle_border_width',
			$this->slider(
				__( 'Border Width', 'openbuilder' ),
				array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				array(
					'px'  => array( 'max' => 20 ),
					'em'  => array( 'max' => 2 ),
					'rem' => array( 'max' => 2 ),
				),
				array( $toggle => 'border-width: {{SIZE}}{{UNIT}}' )
			)
		);
		$this->add_responsive_control(
			'toggle_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( $toggle => 'border-radius: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Sends the submenu indicator markup to the front end script.
	 *
	 * @return array
	 */
	public function get_frontend_settings() {
		$settings = parent::get_frontend_settings();
		$icon     = isset( $settings['submenu_icon'] ) && is_array( $settings['submenu_icon'] ) ? $settings['submenu_icon'] : array();

		$markup                            = $this->indicator_markup( $icon );
		$settings['submenu_icon']          = $icon;
		$settings['submenu_icon']['value'] = $markup;

		return $settings;
	}

	/**
	 * Markup of the submenu indicator icon, or an empty string.
	 *
	 * @param array $icon Icon setting.
	 * @return string
	 */
	private function indicator_markup( array $icon ) {
		$value = isset( $icon['value'] ) ? $icon['value'] : '';
		if ( '' === $value ) {
			return '';
		}

		if ( 0 === strpos( $value, 'fa ' ) && Icons_Manager::is_migration_allowed() ) {
			$value         = 'fas ' . substr( $value, 3 );
			$icon['value'] = $value;
		}

		if ( $this->is_feature_active( 'e_font_icon_svg' ) ) {
			$attributes = array( 'aria-hidden' => 'true' );
			if ( false !== strpos( $value, 'chevron-down' ) ) {
				$attributes['class'] = 'fa-svg-chevron-down';
			}
			return Icons_Manager::render_font_icon( $icon, $attributes );
		}

		return '<i class="' . esc_attr( $value ) . '" aria-hidden="true"></i>';
	}

	/**
	 * Enqueues the icon font of the indicator when icons are fonts.
	 *
	 * @param array $icon Icon setting.
	 */
	private function enqueue_indicator_font( array $icon ) {
		if ( $this->is_feature_active( 'e_font_icon_svg' ) || empty( $icon['library'] ) ) {
			return;
		}
		$tabs = Icons_Manager::get_icon_manager_tabs();
		if ( empty( $tabs[ $icon['library'] ]['name'] ) ) {
			return;
		}
		$handle = 'elementor-icons-' . $tabs[ $icon['library'] ]['name'];
		if ( wp_style_is( $handle, 'registered' ) ) {
			wp_enqueue_style( $handle );
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		if ( ! $this->menu_choices() ) {
			return;
		}

		$settings        = $this->get_active_settings();
		$this->rendering = $settings;

		$icon = isset( $settings['submenu_icon'] ) && is_array( $settings['submenu_icon'] ) ? $settings['submenu_icon'] : array();
		$this->enqueue_indicator_font( $icon );
		$indicator = $this->indicator_markup( $icon );

		$add_indicator = null;
		if ( '' !== $indicator ) {
			$add_indicator = static function ( $title, $item ) use ( $indicator ) {
				return in_array( 'menu-item-has-children', (array) $item->classes, true ) ? $title . '<span class="sub-arrow">' . $indicator . '</span>' : $title;
			};
			add_filter( 'nav_menu_item_title', $add_indicator, 10, 2 );
		}

		add_filter( 'nav_menu_link_attributes', array( $this, 'filter_link_attributes' ), 10, 4 );
		add_filter( 'nav_menu_submenu_css_class', array( $this, 'filter_submenu_classes' ) );
		add_filter( 'nav_menu_item_id', '__return_empty_string' );

		$main     = $this->menu_html( $settings, false );
		$dropdown = $this->menu_html( $settings, true );

		remove_filter( 'nav_menu_link_attributes', array( $this, 'filter_link_attributes' ), 10 );
		remove_filter( 'nav_menu_submenu_css_class', array( $this, 'filter_submenu_classes' ) );
		remove_filter( 'nav_menu_item_id', '__return_empty_string' );
		if ( $add_indicator ) {
			remove_filter( 'nav_menu_item_title', $add_indicator, 10 );
		}

		if ( empty( $main ) ) {
			return;
		}

		if ( $settings['menu_name'] ) {
			$this->add_render_attribute( 'main-menu', 'aria-label', $settings['menu_name'] );
		}

		if ( 'dropdown' !== $settings['layout'] ) {
			$this->add_render_attribute( 'main-menu', 'class', array( 'elementor-nav-menu--main', 'elementor-nav-menu__container', 'elementor-nav-menu--layout-' . $settings['layout'] ) );

			if ( $settings['pointer'] ) {
				$this->add_render_attribute( 'main-menu', 'class', 'e--pointer-' . $settings['pointer'] );
				// The first active animation setting wins, in settings order.
				foreach ( $settings as $key => $value ) {
					if ( 0 === strpos( $key, 'animation' ) && $value ) {
						$this->add_render_attribute( 'main-menu', 'class', 'e--animation-' . $value );
						break;
					}
				}
			}
			?>
			<nav <?php $this->print_render_attribute_string( 'main-menu' ); ?>>
				<?php echo $main; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_nav_menu(). ?>
			</nav>
			<?php
		}

		$this->render_toggle( $settings );
		?>
			<nav class="elementor-nav-menu--dropdown elementor-nav-menu__container" aria-hidden="true">
				<?php echo $dropdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_nav_menu(). ?>
			</nav>
		<?php
	}

	/**
	 * Builds one copy of the menu.
	 *
	 * @param array $settings Settings.
	 * @param bool  $dropdown Whether this is the mobile dropdown copy.
	 * @return string|false
	 */
	private function menu_html( $settings, $dropdown ) {
		$args = array(
			'echo'        => false,
			'menu'        => $settings['menu'],
			'menu_class'  => 'elementor-nav-menu' . ( 'vertical' === $settings['layout'] ? ' sm-vertical' : '' ),
			'menu_id'     => 'menu-' . ( $this->menu_counter++ ) . '-' . $this->get_id(),
			'fallback_cb' => '__return_empty_string',
			'container'   => '',
		);
		if ( $dropdown ) {
			$args['menu_type'] = 'dropdown';
		}
		return wp_nav_menu( $args );
	}

	/**
	 * Adds item classes and keyboard order to menu links.
	 *
	 * @param array     $atts  Link attributes.
	 * @param \WP_Post  $item  Menu item.
	 * @param \stdClass $args  Menu arguments.
	 * @param int       $depth Item depth.
	 * @return array
	 */
	public function filter_link_attributes( $atts, $item, $args, $depth ) {
		$href      = isset( $atts['href'] ) ? (string) $atts['href'] : '';
		$is_anchor = false !== strpos( $href, '#' );
		$classes   = $depth ? 'elementor-sub-item' : 'elementor-item';

		if ( $is_anchor ) {
			$classes .= ' elementor-item-anchor';
		} elseif ( in_array( 'current-menu-item', (array) $item->classes, true ) ) {
			$classes .= ' elementor-item-active';
		}

		$atts['class'] = empty( $atts['class'] ) ? $classes : $atts['class'] . ' ' . $classes;

		// Links of a hidden dropdown stay out of the tab order until it opens.
		if ( 'dropdown' === $this->rendering['layout'] || ( isset( $args->menu_type ) && 'dropdown' === $args->menu_type ) ) {
			$atts['tabindex'] = '-1';
		}

		return $atts;
	}

	/**
	 * Marks submenus so they take the dropdown styles.
	 *
	 * @param array $classes Submenu classes.
	 * @return array
	 */
	public function filter_submenu_classes( $classes ) {
		$classes[] = 'elementor-nav-menu--dropdown';
		return $classes;
	}

	/**
	 * Prints the hamburger toggle.
	 *
	 * @param array $settings Settings.
	 */
	private function render_toggle( $settings ) {
		if ( empty( $settings['toggle'] ) || 'burger' !== $settings['toggle'] ) {
			return;
		}

		$this->add_render_attribute(
			'menu-toggle',
			array(
				'class'         => 'elementor-menu-toggle',
				'role'          => 'button',
				'tabindex'      => '0',
				'aria-label'    => esc_attr__( 'Menu Toggle', 'openbuilder' ),
				'aria-expanded' => 'false',
			)
		);
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$this->add_render_attribute( 'menu-toggle', 'class', 'elementor-clickable' );
		}

		$animation = empty( $settings['toggle_icon_hover_animation'] ) ? '' : ' elementor-animation-' . $settings['toggle_icon_hover_animation'];
		$icons     = array(
			'open'  => array( 'toggle_icon_normal', 'eicon-menu-bar' ),
			'close' => array( 'toggle_icon_active', 'eicon-close' ),
		);
		?>
		<div <?php $this->print_render_attribute_string( 'menu-toggle' ); ?>>
			<?php
			foreach ( $icons as $state => $icon_args ) {
				list( $key, $fallback ) = $icon_args;
				$icon                   = empty( $settings[ $key ]['value'] ) ? array(
					'library' => 'eicons',
					'value'   => $fallback,
				) : $settings[ $key ];
				$class                  = 'elementor-menu-toggle__icon--' . $state . $animation;
				$svg                    = 'svg' === $icon['library'];
				if ( $svg ) {
					echo '<span class="' . esc_attr( $class ) . '">';
				}
				Icons_Manager::render_icon(
					$icon,
					array(
						'aria-hidden' => 'true',
						'role'        => 'presentation',
						'class'       => $class,
					)
				);
				if ( $svg ) {
					echo '</span>';
				}
			}
			?>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}
}
