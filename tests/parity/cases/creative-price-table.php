<?php
// Price table widget cases.
return array(
	'price-table-default' => array( 'elements' => array( ob_c( array( ob_w( 'price-table' ) ) ) ) ),
	'price-table-variants' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'price-table', array( 'currency_symbol' => 'euro', 'currency_format' => ',', 'price' => '49,95', 'sale' => 'yes', 'original_price' => '79', 'period' => 'per year', 'period_position' => 'beside', 'currency_position' => 'after', 'heading_tag' => 'h2', 'show_ribbon' => 'yes', 'ribbon_title' => 'Best', 'ribbon_horizontal_position' => 'left', 'button_hover_animation' => 'grow', 'link' => array( 'url' => 'https://example.com/buy', 'nofollow' => 'on' ) ) ),
					ob_w(
						'price-table',
						array(
							'currency_symbol' => 'custom',
							'currency_symbol_custom' => 'CHF',
							'price' => '100',
							'heading' => '',
							'sub_heading' => '',
							'period' => '',
							'button_text' => '',
							'footer_additional_info' => '',
							'show_ribbon' => '',
							'features_list' => array(
								array( '_id' => 'f1a2b3c', 'item_text' => 'First feature', 'selected_item_icon' => array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ), 'item_icon_color' => '#00aa00' ),
								array( '_id' => 'f2a2b3c', 'item_text' => '', 'selected_item_icon' => array( 'value' => '', 'library' => '' ) ),
								array( '_id' => 'f3a2b3c', 'item_text' => 'Old icon', 'item_icon' => 'fa fa-times' ),
							),
						)
					),
					ob_w( 'price-table', array( 'currency_symbol' => '', 'price' => '', 'features_list' => array() ) ),
				)
			),
		),
	),
	'price-table-style' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'price-table', array( 'header_bg_color' => '#101010', 'heading_color' => '#fafafa', 'pricing_element_bg_color' => '#eeeeee', 'price_color' => '#ff0000', 'currency_size' => array( 'unit' => 'px', 'size' => 20 ), 'currency_vertical_position' => 'middle', 'fractional_part_vertical_position' => 'bottom', 'features_list_alignment' => 'left', 'item_width' => array( 'unit' => '%', 'size' => 80 ), 'list_divider' => '', 'footer_bg_color' => '#cccccc', 'button_text_color' => '#ffffff', 'button_border_radius' => array( 'unit' => 'px', 'top' => '5', 'right' => '5', 'bottom' => '5', 'left' => '5', 'isLinked' => true ), 'ribbon_bg_color' => '#0000ff', 'ribbon_distance' => array( 'unit' => 'px', 'size' => 25 ), 'header_padding' => array( 'unit' => 'px', 'top' => '10', 'right' => '0', 'bottom' => '10', 'left' => '0', 'isLinked' => false ) ) ),
				)
			),
		),
	),
);
