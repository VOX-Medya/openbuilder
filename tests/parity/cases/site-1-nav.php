<?php
// Site family: WordPress menu widget.
$m = array( 'menu' => 'main-menu' );
$nav = function ( $settings = array() ) use ( $m ) {
	return ob_c( array( ob_w( 'nav-menu', $settings + $m ) ) );
};

return array(
	'nav-menu-default'      => array( 'elements' => array( ob_c( array( ob_w( 'nav-menu' ) ) ) ) ),
	'nav-menu-main'         => array( 'elements' => array( $nav(), ob_c( array( ob_w( 'heading', array( 'title' => 'Section two', '_element_id' => 'section-two' ) ) ) ) ) ),
	'nav-menu-vertical'     => array( 'elements' => array( $nav( array( 'layout' => 'vertical', 'pointer' => 'framed', 'animation_framed' => 'draw', 'align_items' => 'center' ) ) ) ),
	'nav-menu-dropdown'     => array( 'elements' => array( $nav( array( 'layout' => 'dropdown', 'toggle_align' => 'right' ) ) ) ),
	'nav-menu-pointers'     => array(
		'elements' => array(
			$nav( array( 'pointer' => 'background', 'animation_background' => 'sweep-left', 'border_radius_menu_item' => array( 'unit' => 'px', 'size' => 6 ), 'color_menu_item_hover_pointer_bg' => '#222222' ) ),
			$nav( array( 'pointer' => 'text', 'animation_text' => 'skew', 'align_items' => 'justify' ) ),
			$nav( array( 'pointer' => 'double-line', 'animation_line' => 'drop-in', 'pointer_width' => array( 'unit' => 'px', 'size' => 4 ), 'pointer_width_mobile' => array( 'unit' => 'px', 'size' => 2 ) ) ),
			$nav( array( 'pointer' => 'none', 'align_items' => 'end' ) ),
			$nav( array( 'pointer' => 'overline', 'animation_line' => 'none' ) ),
			$nav( array( 'pointer' => 'framed', 'animation_framed' => 'corners', 'pointer_width' => array( 'unit' => 'px', 'size' => 3 ) ) ),
		),
	),
	'nav-menu-toggle'       => array(
		'elements' => array(
			$nav( array( 'dropdown' => 'mobile', 'full_width' => 'stretch', 'text_align' => 'center', 'toggle_align' => 'left', 'toggle_icon_hover_animation' => 'grow' ) ),
			$nav( array( 'dropdown' => 'none' ) ),
			$nav( array( 'toggle' => '' ) ),
			$nav(
				array(
					'toggle_icon_normal' => array( 'value' => 'fas fa-bars', 'library' => 'fa-solid' ),
					'toggle_icon_active' => array( 'value' => 'far fa-window-close', 'library' => 'fa-regular' ),
				)
			),
		),
	),
	'nav-menu-icons'        => array(
		'elements' => array(
			$nav( array( 'submenu_icon' => array( 'value' => 'fas fa-chevron-down', 'library' => 'fa-solid' ) ) ),
			$nav( array( 'submenu_icon' => array( 'value' => 'fas fa-plus', 'library' => 'fa-solid' ) ) ),
			$nav( array( 'submenu_icon' => array( 'value' => '', 'library' => '' ) ) ),
			$nav( array( 'submenu_icon' => array( 'value' => 'fa fa-angle-down', 'library' => 'fa-solid' ) ) ),
		),
	),
	'nav-menu-style'        => array(
		'elements' => array(
			$nav(
				array(
					'menu_name'                            => 'Primary navigation',
					'menu_typography_typography'           => 'custom',
					'menu_typography_font_size'            => array( 'unit' => 'px', 'size' => 17 ),
					'menu_typography_font_weight'          => '600',
					'color_menu_item'                      => '#333333',
					'color_menu_item_hover'                => '#ff0000',
					'pointer_color_menu_item_hover'        => '#00ff00',
					'color_menu_item_active'               => '#0000ff',
					'pointer_color_menu_item_active'       => '#00ffff',
					'nav_menu_divider'                     => 'yes',
					'nav_menu_divider_style'               => 'dashed',
					'nav_menu_divider_weight'              => array( 'unit' => 'px', 'size' => 2 ),
					'nav_menu_divider_height'              => array( 'unit' => 'px', 'size' => 20 ),
					'nav_menu_divider_color'               => '#999999',
					'padding_horizontal_menu_item'         => array( 'unit' => 'px', 'size' => 12 ),
					'padding_horizontal_menu_item_tablet'  => array( 'unit' => 'px', 'size' => 8 ),
					'padding_vertical_menu_item'           => array( 'unit' => 'em', 'size' => 1 ),
					'menu_space_between'                   => array( 'unit' => 'px', 'size' => 10 ),
					'menu_space_between_mobile'            => array( 'unit' => 'px', 'size' => 4 ),
					'color_dropdown_item'                  => '#111111',
					'background_color_dropdown_item'       => '#eeeeee',
					'color_dropdown_item_hover'            => '#ffffff',
					'background_color_dropdown_item_hover' => '#444444',
					'color_dropdown_item_active'           => '#123456',
					'background_color_dropdown_item_active' => '#abcdef',
					'dropdown_typography_typography'       => 'custom',
					'dropdown_typography_font_size'        => array( 'unit' => 'px', 'size' => 14 ),
					'dropdown_border_border'               => 'solid',
					'dropdown_border_width'                => array( 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'isLinked' => true ),
					'dropdown_border_color'                => '#cccccc',
					'dropdown_border_radius'               => array( 'unit' => 'px', 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '4', 'isLinked' => true ),
					'dropdown_box_shadow_box_shadow_type'  => 'yes',
					'dropdown_box_shadow_box_shadow'       => array( 'horizontal' => 0, 'vertical' => 4, 'blur' => 10, 'spread' => 0, 'color' => 'rgba(0,0,0,0.2)' ),
					'padding_horizontal_dropdown_item'     => array( 'unit' => 'px', 'size' => 20 ),
					'padding_vertical_dropdown_item'       => array( 'unit' => 'px', 'size' => 10 ),
					'dropdown_divider_border'              => 'solid',
					'dropdown_divider_color'               => '#dddddd',
					'dropdown_divider_width'               => array( 'unit' => 'px', 'size' => 1 ),
					'dropdown_top_distance'                => array( 'unit' => 'px', 'size' => 5 ),
					'toggle_color'                         => '#ff00ff',
					'toggle_background_color'              => '#000000',
					'toggle_color_hover'                   => '#00ff00',
					'toggle_background_color_hover'        => '#333333',
					'toggle_size'                          => array( 'unit' => 'px', 'size' => 30 ),
					'toggle_border_width'                  => array( 'unit' => 'px', 'size' => 2 ),
					'toggle_border_radius'                 => array( 'unit' => 'px', 'size' => 50 ),
				)
			),
		),
	),
	'nav-menu-two'          => array(
		'elements' => array(
			ob_c( array( ob_w( 'nav-menu', array( 'menu' => 'footer-menu', 'layout' => 'vertical' ) ), ob_w( 'nav-menu', array( 'menu' => 'main-menu', 'dropdown' => 'mobile_extra' ) ) ) ),
			ob_c( array( ob_w( 'nav-menu', array( 'menu' => 'no-such-menu' ) ) ) ),
		),
	),
);
