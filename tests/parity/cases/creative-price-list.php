<?php
// Price list widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
return array(
	'price-list-default' => array( 'elements' => array( ob_c( array( ob_w( 'price-list' ) ) ) ) ),
	'price-list-items'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'price-list',
						array(
							'price_list'      => array(
								array( '_id' => 'a1b2c3d', 'title' => 'Coffee', 'price' => '$3', 'item_description' => 'Hot and <b>fresh</b>', 'image' => $img, 'link' => array( 'url' => 'https://example.com/coffee', 'is_external' => 'on' ) ),
								array( '_id' => 'b2c3d4e', 'title' => 'Tea', 'price' => '', 'item_description' => '', 'link' => array( 'url' => '' ) ),
								array( '_id' => 'c3d4e5f', 'title' => '', 'price' => '', 'item_description' => '', 'link' => array( 'url' => '' ) ),
								array( '_id' => 'd4e5f6a', 'title' => '', 'price' => '$9', 'item_description' => 'Price only', 'link' => array( 'url' => '' ) ),
							),
							'separator_style' => 'none',
							'title_tag'       => 'h4',
							'description_tag' => 'div',
							'image_size_size' => 'medium',
						)
					),
					ob_w( 'price-list', array( 'separator_style' => 'dashed', 'separator_weight' => array( 'unit' => 'px', 'size' => 3 ), 'separator_color' => '#ff0000', 'heading_color' => '#111111', 'price_color' => '#222222', 'text_color' => '#333333', 'item_spacing' => array( 'unit' => 'px', 'size' => 30 ), 'image_spacing' => array( 'unit' => 'px', 'size' => 10 ), 'vertical_align' => 'center', 'heading_typography_typography' => 'custom', 'heading_typography_font_size' => array( 'unit' => 'px', 'size' => 24 ) ) ),
				)
			),
		),
	),
);
