<?php
// Loop family: nested carousel widget (slides are containers).
$slide = function ( $text, $settings = array() ) {
	$c            = ob_c( array( ob_w( 'heading', array( 'title' => $text ) ) ), $settings );
	$c['isInner'] = true;
	return $c;
};
$nested = function ( $settings, $children ) {
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => 'nested-carousel', 'settings' => (object) $settings, 'elements' => $children );
};
$three = function () use ( $slide ) {
	return array( $slide( 'Slide one', array( '_title' => 'Slide #1' ) ), $slide( 'Slide two', array( '_title' => 'Slide #2' ) ), $slide( 'Slide three', array( '_title' => 'Slide #3' ) ) );
};
$items = array(
	array( '_id' => 'aa11bb2', 'slide_title' => 'Slide #1' ),
	array( '_id' => 'cc33dd4', 'slide_title' => 'Slide #2' ),
	array( '_id' => 'ee55ff6', 'slide_title' => 'Slide #3' ),
);

return array(
	'nested-carousel-default'  => array( 'elements' => array( ob_c( array( $nested( array(), $three() ) ) ) ) ),
	'nested-carousel-settings' => array(
		'elements' => array(
			ob_c(
				array(
					$nested(
						array(
							'carousel_name'         => 'Team slides',
							'carousel_items'        => $items,
							'slides_to_show'        => '2',
							'slides_to_show_mobile' => '1',
							'slides_to_scroll'      => '1',
							'equal_height'          => 'yes',
							'autoplay'              => '',
							'infinite'              => '',
							'direction'             => 'rtl',
							'offset_sides'          => 'right',
							'image_spacing_custom'  => array( 'unit' => 'px', 'size' => 16 ),
							'background_background' => 'classic',
							'background_color'      => '#eeeeee',
							'border_radius'         => array( 'unit' => 'px', 'top' => '6', 'right' => '6', 'bottom' => '6', 'left' => '6', 'isLinked' => true ),
							'content_padding'       => array( 'unit' => 'px', 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'isLinked' => true ),
							'pagination'            => 'fraction',
							'navigation_previous_icon' => array( 'value' => 'fas fa-chevron-left', 'library' => 'fa-solid' ),
							'arrows_size'           => array( 'unit' => 'px', 'size' => 24 ),
						),
						$three()
					),
				)
			),
		),
	),
	'nested-carousel-one'      => array(
		'elements' => array(
			ob_c(
				array(
					$nested(
						array(
							'carousel_items' => array( $items[0] ),
							'arrows'         => '',
							'pagination'     => 'progressbar',
						),
						array( $slide( 'Only slide' ) )
					),
				)
			),
		),
	),
	'nested-carousel-dots'     => array(
		'elements' => array(
			ob_c(
				array(
					$nested(
						array(
							'carousel_items'       => $items,
							'pagination'           => 'bullets',
							'dots_size'            => array( 'unit' => 'px', 'size' => 10 ),
							'dots_normal_color'    => '#123456',
							'dots_position'        => 'inside',
							'arrows_position'      => 'outside',
							'navigation_next_icon' => array( 'value' => '', 'library' => '' ),
						),
						$three()
					),
				)
			),
		),
	),
);
