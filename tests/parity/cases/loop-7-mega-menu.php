<?php
// Loop family: mega menu widget (nested containers as dropdown content).
$base  = get_option( 'ob_parity_ids' );
$inner = function ( $elements, $title ) {
	$c            = ob_c( $elements, array( '_title' => $title ) );
	$c['isInner'] = true;
	return $c;
};
$menu = function ( $settings, $children ) {
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => 'mega-menu', 'settings' => (object) $settings, 'elements' => $children );
};
$three = function () use ( $inner ) {
	return array(
		$inner( array(), 'Item #1' ),
		$inner( array( ob_w( 'heading', array( 'title' => 'Dropdown two' ) ) ), 'Item #2' ),
		$inner( array( ob_w( 'text-editor', array( 'editor' => '<p>Dropdown three</p>' ) ) ), 'Item #3' ),
	);
};
$page_url = get_permalink( $base['page1'] );
$items    = array(
	array( '_id' => 'm1a2b3c', 'item_title' => 'Home', 'item_link' => array( 'url' => home_url( '/' ), 'is_external' => '', 'nofollow' => '' ), 'item_dropdown_content' => 'no' ),
	array( '_id' => 'm4d5e6f', 'item_title' => 'Shop', 'item_link' => array( 'url' => '', 'is_external' => '', 'nofollow' => '' ), 'item_dropdown_content' => 'yes', 'item_icon' => array( 'value' => 'fas fa-store', 'library' => 'fa-solid' ), 'item_icon_active' => array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ) ),
	array( '_id' => 'm7a8b9c', 'item_title' => 'About', 'item_link' => array( 'url' => $page_url, 'is_external' => 'on', 'nofollow' => 'on' ), 'item_dropdown_content' => 'yes', 'element_id' => 'about-menu' ),
);

return array(
	'mega-menu-default'  => array( 'elements' => array( ob_c( array( $menu( array(), $three() ) ) ) ) ),
	'mega-menu-items'    => array( 'elements' => array( ob_c( array( $menu( array( 'menu_items' => $items, 'menu_name' => 'Main', 'open_on' => 'click', 'hover_animation' => 'grow' ), $three() ) ) ) ) ),
	'mega-menu-current'  => array(
		'elements' => array( ob_c( array( $menu( array( 'menu_items' => array( array( '_id' => 'm0c1d2e', 'item_title' => 'Here', 'item_link' => array( 'url' => home_url( '/case-mega-menu-current/' ) ), 'item_dropdown_content' => 'no' ), array( '_id' => 'm3f4a5b', 'item_title' => 'Anchor', 'item_link' => array( 'url' => '#top' ), 'item_dropdown_content' => 'no' ) ) ), array( $inner( array(), 'Item #1' ), $inner( array(), 'Item #2' ) ) ) ) ) ),
	),
	'mega-menu-dropdown' => array(
		'elements' => array(
			ob_c(
				array(
					$menu(
						array(
							'menu_items'               => $items,
							'item_layout'              => 'dropdown',
							'content_width'            => 'fit_to_content',
							'item_position_dropdown'   => 'center',
							'menu_item_icon'           => array( 'value' => 'fas fa-plus', 'library' => 'fa-solid' ),
							'menu_item_icon_active'    => array( 'value' => 'fas fa-minus', 'library' => 'fa-solid' ),
							'menu_toggle_icon_normal'  => array( 'value' => 'fas fa-bars', 'library' => 'fa-solid' ),
							'menu_toggle_icon_hover_animation' => 'pop',
							'toggle_align'             => 'center',
							'breakpoint_selector'      => 'mobile',
							'open_animation'           => 'fadeIn',
						),
						$three()
					),
				)
			),
		),
	),
	'mega-menu-style'    => array(
		'elements' => array(
			ob_c(
				array(
					$menu(
						array(
							'menu_items'                         => $items,
							'item_position_horizontal'           => 'stretch',
							'item_position_horizontal_mobile'    => 'center',
							'menu_item_title_space_between'      => array( 'unit' => 'px', 'size' => 20 ),
							'menu_item_title_distance_from_content' => array( 'unit' => 'px', 'size' => 5 ),
							'menu_item_title_typography_typography' => 'custom',
							'menu_item_title_typography_font_size'  => array( 'unit' => 'px', 'size' => 15 ),
							'menu_item_title_text_color_normal'  => '#111111',
							'menu_item_title_text_color_hover'   => '#222222',
							'menu_item_title_text_color_active'  => '#333333',
							'menu_divider'                       => 'yes',
							'menu_divider_color'                 => '#cccccc',
							'menu_item_title_padding'            => array( 'unit' => 'px', 'top' => '5', 'right' => '10', 'bottom' => '5', 'left' => '10', 'isLinked' => false ),
							'icon_position'                      => 'row-reverse',
							'icon_size'                          => array( 'unit' => 'px', 'size' => 14 ),
							'icon_color'                         => '#ff0000',
							'style_dropdown_indicator_size'      => array( 'unit' => 'px', 'size' => 10 ),
							'menu_dropdown_indicator_color_normal' => '#00aa00',
							'content_padding'                    => array( 'unit' => 'px', 'top' => '10', 'right' => '20', 'bottom' => '10', 'left' => '30', 'isLinked' => false ),
							'content_border_radius'              => array( 'unit' => 'px', 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '4', 'isLinked' => true ),
							'dropdown_menu_item_text_color_normal' => '#444444',
							'menu_dropdown_box_border_radius'    => array( 'unit' => 'px', 'top' => '3', 'right' => '3', 'bottom' => '3', 'left' => '3', 'isLinked' => true ),
							'style_menu_toggle_icon_size'        => array( 'unit' => 'px', 'size' => 22 ),
							'menu_toggle_icon_color_normal'      => '#000000',
						),
						$three()
					),
				)
			),
		),
	),
);
