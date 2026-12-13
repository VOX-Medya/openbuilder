<?php
// Loop family: loop carousel widget. Needs loop-0-content (run it first).
$ids = get_option( 'ob_loop_ids' );
$tpl = $ids['tpl'];
$tt  = function ( $term_id ) {
	return (string) get_term( $term_id )->term_taxonomy_id;
};
$one = function ( $settings = array() ) {
	return array( 'elements' => array( ob_c( array( ob_w( 'loop-carousel', $settings ) ) ) ) );
};
$main      = (string) $tpl['main'];
$only_loop = array( 'post_query_include' => array( 'terms' ), 'post_query_include_term_ids' => array( $tt( $ids['a'] ), $tt( $ids['b'] ) ) );

return array(
	'loop-carousel-empty'    => $one(),
	'loop-carousel-default'  => $one( array( 'template_id' => $main ) ),
	'loop-carousel-settings' => $one(
		array(
			'template_id'             => (string) $tpl['plain'],
			'posts_per_page'          => 5,
			'slides_to_show'          => '4',
			'slides_to_show_tablet'   => '2',
			'slides_to_show_mobile'   => '1',
			'slides_to_scroll'        => '2',
			'equal_height'            => 'yes',
			'autoplay'                => 'yes',
			'autoplay_speed'          => 3000,
			'pause_on_hover'          => '',
			'infinite'                => '',
			'speed'                   => 300,
			'direction'               => 'rtl',
			'offset_sides'            => 'both',
			'offset_width'            => array( 'unit' => 'px', 'size' => 40 ),
			'image_spacing_custom'    => array( 'unit' => 'px', 'size' => 24 ),
			'image_spacing_custom_mobile' => array( 'unit' => 'px', 'size' => 8 ),
		) + $only_loop
	),
	'loop-carousel-nav'      => $one(
		array(
			'template_id'              => (string) $tpl['plain'],
			'posts_per_page'           => 4,
			'navigation_previous_icon' => array( 'value' => 'fas fa-arrow-left', 'library' => 'fa-solid' ),
			'navigation_next_icon'     => array( 'value' => 'fas fa-arrow-right', 'library' => 'fa-solid' ),
			'arrows_size'              => array( 'unit' => 'px', 'size' => 30 ),
			'arrow_normal_color'       => '#ff0000',
			'arrow_hover_color'        => '#00ff00',
			'arrows_position'          => 'outside',
			'pagination'               => 'fraction',
			'fraction_color'           => '#333333',
			'navigation_previous_icon_horizontal_position' => array( 'unit' => 'px', 'size' => -10 ),
		) + $only_loop
	),
	'loop-carousel-no-nav'   => $one(
		array(
			'template_id'  => (string) $tpl['plain'],
			'arrows'       => '',
			'pagination'   => 'progressbar',
			'progressbar_height' => array( 'unit' => 'px', 'size' => 6 ),
			'progressbar_normal_color' => '#cccccc',
		) + $only_loop
	),
	'loop-carousel-dots'     => $one(
		array(
			'template_id'          => (string) $tpl['plain'],
			'pagination'           => 'bullets',
			'dots_size'            => array( 'unit' => 'px', 'size' => 12 ),
			'dots_gap'             => array( 'unit' => 'px', 'size' => 4 ),
			'dots_normal_color'    => '#999999',
			'dots_position'        => 'outside',
			'dots_custom_position' => 'yes',
			'dots_vertical_position' => 'top',
		) + $only_loop
	),
	'loop-carousel-single'   => $one( array( 'template_id' => (string) $tpl['plain'], 'posts_per_page' => 1 ) + $only_loop ),
	'loop-carousel-taxonomy' => $one(
		array(
			'template_id' => (string) $tpl['tax'],
			'_skin'       => 'post_taxonomy',
			'posts_per_page' => 3,
		)
	),
);
