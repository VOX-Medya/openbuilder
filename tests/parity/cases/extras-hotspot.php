<?php
// Hotspot widget cases.
$ids   = get_option( 'ob_parity_ids', array() );
$image = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
$spot  = function ( $id, $settings ) {
	return array_merge( array( '_id' => $id ), $settings );
};
return array(
	'hotspot-default' => array( 'elements' => array( ob_c( array( ob_w( 'hotspot' ) ) ) ) ),
	'hotspot-image'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'hotspot', array( 'image' => $image ) ),
					ob_w(
						'hotspot',
						array(
							'image'                       => $image,
							'image_size'                  => 'thumbnail',
							'hotspot'                     => array(
								$spot( 'a1b2c3d', array( 'hotspot_label' => 'Label one', 'hotspot_tooltip_content' => 'Tip <b>one</b>', 'hotspot_offset_x' => array( 'unit' => '%', 'size' => 20 ), 'hotspot_offset_y' => array( 'unit' => '%', 'size' => 30 ), 'hotspot_horizontal' => 'right', 'hotspot_vertical' => 'bottom' ) ),
								$spot( 'b2c3d4e', array( 'hotspot_icon' => array( 'value' => 'fas fa-star', 'library' => 'fa-solid' ), 'hotspot_link' => array( 'url' => 'https://example.com/h', 'is_external' => 'on' ), 'hotspot_tooltip_content' => 'Linked', 'hotspot_offset_x' => array( 'unit' => 'px', 'size' => 50 ), 'hotspot_tooltip_position' => 'yes', 'hotspot_position' => 'left' ) ),
								$spot( 'c3d4e5f', array( 'hotspot_label' => 'Both', 'hotspot_icon' => array( 'value' => 'fas fa-plus', 'library' => 'fa-solid' ), 'hotspot_icon_position' => 'end', 'hotspot_tooltip_content' => '', 'hotspot_custom_size' => 'yes', 'hotspot_width' => array( 'unit' => 'px', 'size' => 40 ) ) ),
							),
							'hotspot_animation'           => 'e-hotspot--soft-beat',
							'hotspot_sequenced_animation' => 'yes',
							'tooltip_trigger'             => 'mouseenter',
							'tooltip_trigger_mobile'      => 'click',
							'tooltip_animation'           => 'e-hotspot--slide-direction',
							'tooltip_position'            => 'bottom',
						)
					),
					ob_w(
						'hotspot',
						array(
							'image'             => $image,
							'hotspot'           => array( $spot( 'd4e5f6a', array( 'hotspot_link' => array( 'url' => 'https://example.com/x' ), 'hotspot_tooltip_content' => 'Not shown on click' ) ), $spot( 'e5f6a7b', array( 'hotspot_tooltip_content' => 'Always open' ) ) ),
							'tooltip_trigger'   => 'click',
							'tooltip_animation' => 'e-hotspot--fade-direction',
							'hotspot_animation' => '',
						)
					),
					ob_w( 'hotspot', array( 'image' => $image, 'hotspot' => array( $spot( 'f6a7b8c', array( 'hotspot_tooltip_content' => 'Open' ) ) ), 'tooltip_trigger' => 'none' ) ),
				)
			),
		),
	),
	'hotspot-style'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'hotspot', array( 'image' => $image, 'align' => 'right', 'width' => array( 'unit' => '%', 'size' => 60 ), 'width_mobile' => array( 'unit' => '%', 'size' => 100 ), 'opacity' => array( 'unit' => 'px', 'size' => 0.8 ), 'style_hotspot_color' => '#ff0000', 'style_hotspot_size' => array( 'unit' => 'px', 'size' => 20 ), 'style_hotspot_box_color' => '#00ff00', 'style_hotspot_padding' => array( 'unit' => 'px', 'size' => 6 ), 'style_hotspot_border_radius' => array( 'unit' => 'px', 'top' => '3', 'right' => '3', 'bottom' => '3', 'left' => '3', 'isLinked' => true ), 'style_tooltip_text_color' => '#111111', 'style_tooltip_color' => '#eeeeee', 'style_tooltip_width' => array( 'unit' => 'px', 'size' => 220 ), 'style_tooltip_align' => 'center', 'style_tooltip_padding' => array( 'unit' => 'px', 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'isLinked' => true ), 'style_tooltip_box_shadow_box_shadow_type' => 'yes', 'tooltip_animation_duration' => array( 'unit' => 'px', 'size' => 300 ) ) ),
				)
			),
		),
	),
);
