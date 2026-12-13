<?php
// Menu cart widget. The stand-in cart holds 2 x Alpha + 1 x Beta; ?obcart=empty empties it.
$page = function ( $elements, $extra = array() ) {
	return array( 'elements' => array( ob_c( $elements ) ) ) + $extra;
};
$icon = array( 'value' => 'fas fa-times', 'library' => 'fa-solid' );

return array(
	'woo-menu-cart'          => $page( array( ob_w( 'woocommerce-menu-cart' ) ) ),
	'woo-menu-cart-empty'    => $page( array( ob_w( 'woocommerce-menu-cart', array( 'hide_empty_indicator' => 'yes' ) ) ), array( 'path' => '/case-woo-menu-cart-empty/?obcart=empty' ) ),
	'woo-menu-cart-icons'    => $page(
		array(
			ob_w( 'woocommerce-menu-cart', array( 'icon' => 'bag-solid', 'items_indicator' => 'plain', 'show_subtotal' => '', 'alignment' => 'center', 'alignment_mobile' => 'right' ) ),
			ob_w( 'woocommerce-menu-cart', array( 'icon' => 'custom', 'menu_icon_svg' => array( 'value' => 'fas fa-shopping-bag', 'library' => 'fa-solid' ), 'items_indicator' => 'none' ) ),
			ob_w( 'woocommerce-menu-cart', array( 'icon' => 'custom' ) ),
		)
	),
	'woo-menu-cart-side'     => $page( array( ob_w( 'woocommerce-menu-cart', array( 'side_cart_alignment' => 'start', 'close_cart_button_show' => 'yes', 'close_cart_icon_svg' => $icon, 'close_cart_button_alignment' => 'start', 'show_remove_icon' => '', 'price_quantity_position' => 'top', 'show_divider' => '', 'automatically_open_cart' => 'yes', 'automatically_update_cart' => '' ) ) ) ),
	'woo-menu-cart-mini'     => $page( array( ob_w( 'woocommerce-menu-cart', array( 'cart_type' => 'mini-cart', 'open_cart' => 'mouseover', 'mini_cart_alignment' => 'right', 'mini_cart_spacing' => array( 'unit' => 'px', 'size' => 12 ), 'view_cart_button_show' => '', 'checkout_button_display' => 'stacked', 'buttons_position' => 'bottom' ) ) ) ),
	'woo-menu-cart-style'    => $page(
		array(
			ob_w(
				'woocommerce-menu-cart',
				array(
					'toggle_button_text_color'         => '#111111',
					'toggle_button_icon_color'         => '#222222',
					'toggle_button_background_color'   => '#eeeeee',
					'toggle_button_border_color'       => '#333333',
					'toggle_button_hover_text_color'   => '#444444',
					'toggle_button_border_width'       => array( 'unit' => 'px', 'size' => 2 ),
					'toggle_button_border_radius'      => array( 'unit' => 'px', 'size' => 6 ),
					'toggle_button_typography_typography' => 'custom',
					'toggle_button_typography_font_size' => array( 'unit' => 'px', 'size' => 18 ),
					'toggle_icon_size'                 => array( 'unit' => 'px', 'size' => 30 ),
					'toggle_icon_spacing'              => array( 'unit' => 'px', 'size' => 9 ),
					'toggle_icon_position'             => 'row',
					'toggle_button_padding'            => array( 'unit' => 'px', 'top' => '5', 'right' => '10', 'bottom' => '5', 'left' => '10', 'isLinked' => false ),
					'items_indicator_text_color'       => '#ffffff',
					'items_indicator_background_color' => '#ff0000',
					'background_color'                 => '#fafafa',
					'border_type'                      => 'solid',
					'border_width'                     => array( 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'isLinked' => true ),
					'border_color'                     => '#cccccc',
					'cart_padding'                     => array( 'unit' => 'px', 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'isLinked' => true ),
					'subtotal_color'                   => '#00aa00',
					'product_title_color'              => '#0000aa',
					'remove_item_button_color'         => '#aa0000',
					'close_cart_icon_color'            => '#999999',
				)
			),
		)
	),
);
