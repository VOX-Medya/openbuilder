<?php
// Floating bar variants (ticker, coupon).
return array(
	'floating-bars-2-default' => array( 'elements' => array( ob_c( array( ob_w( 'floating-bars-var-2' ) ) ) ) ),
	'floating-bars-3-default' => array( 'elements' => array( ob_c( array( ob_w( 'floating-bars-var-3' ) ) ) ) ),
	'floating-bars-options'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'floating-bars-var-2',
						array(
							'headlines_repeater'        => array(
								array( '_id' => 'h1a2b3c', 'headlines_text' => 'First news', 'headlines_url' => array( 'url' => 'https://example.com/n1', 'is_external' => 'on' ), 'headlines_icon' => array( 'value' => 'fas fa-bolt', 'library' => 'fa-solid' ) ),
								array( '_id' => 'h2b3c4d', 'headlines_text' => '', 'headlines_url' => array( 'url' => '' ) ),
								array( '_id' => 'h3c4d5e', 'headlines_text' => 'Third', 'headlines_url' => array( 'url' => '' ), 'headlines_icon' => array( 'value' => '', 'library' => '' ) ),
							),
							'floating_bar_close_switch' => 'yes',
							'floating_bar_pause_switch' => 'yes',
							'style_ticker_pause_hover'  => 'yes',
							'accessible_name'           => 'News',
							'style_ticker_scroll_speed' => array( 'unit' => 'px', 'size' => 30 ),
							'style_floating_bar_horizontal_position' => 'start',
							'style_floating_bar_padding' => array( 'unit' => 'px', 'size' => 10 ),
						)
					),
					ob_w( 'floating-bars-var-2', array( 'floating_bar_close_switch' => 'yes', 'floating_bar_pause_switch' => '' ) ),
					ob_w( 'floating-bars-var-3', array( 'coupon_code' => 'SAVE10', 'coupon_success_message' => 'Copied!', 'style_coupon_type' => 'price-tag', 'style_coupon_show_border' => 'yes', 'style_coupon_animation' => 'fadeIn', 'floating_bar_close_switch' => 'yes', 'announcement_text' => 'Big sale', 'accessible_name' => 'Sale' ) ),
					ob_w( 'floating-bars-var-3', array( 'coupon_code' => 'GIFT', 'style_coupon_type' => 'gift-tag', 'coupon_copy_icon' => array( 'value' => '', 'library' => '' ) ) ),
					ob_w( 'floating-bars-var-3', array( 'coupon_code' => 'R', 'style_coupon_type' => 'round-ticket' ) ),
					ob_w( 'floating-bars-var-3', array( 'coupon_code' => 'S', 'style_coupon_type' => 'square-ticket', 'style_coupon_text_color' => '#ff0000', 'style_coupon_bg_color' => '#000000' ) ),
					ob_w( 'floating-bars-var-3', array( 'coupon_code' => '' ) ),
				)
			),
		),
	),
);
