<?php
// Loop family: search widget. Needs loop-0-content.
$ids  = get_option( 'ob_loop_ids' );
$one  = function ( $settings = array(), $id = null ) {
	$w = ob_w( 'search', $settings );
	if ( $id ) {
		$w['id'] = $id;
	}
	return array( 'elements' => array( ob_c( array( $w ) ) ) );
};

return array(
	'search-default'  => $one( array(), 's3arch1' ),
	'search-live'     => $one(
		array(
			'live_results'               => 'yes',
			'template_id'                => (string) $ids['tpl']['plain'],
			'minimum_search_characters'  => 2,
			'number_of_columns'          => 2,
			'number_of_columns_mobile'   => 1,
			'number_of_items'            => 4,
			'number_of_items_tablet'     => 2,
			'equal_height'               => 'yes',
			'enable_loader'              => 'yes',
			'enable_nothing_found_message' => 'yes',
			'nothing_found_message_html_tag' => 'h5',
			'pagination_type_options'    => 'previous_next',
			'results_is_dropdown_width'  => 'widget_width',
			'search_query_post_type'     => 'post',
		),
		's3arch2'
	),
	'search-submit'   => $one(
		array(
			'search_input_placeholder_text' => 'Find something',
			'icon_search'                => array( 'value' => 'fas fa-search', 'library' => 'fa-solid' ),
			'icon_clear'                 => array( 'value' => '', 'library' => '' ),
			'submit_trigger'             => 'key_enter',
			'submit_button_text'         => 'Go',
			'icon_submit'                => array( 'value' => 'fas fa-arrow-right', 'library' => 'fa-solid' ),
			'autocomplete'               => 'yes',
			'submit_hover_animation'     => 'grow',
		)
	),
	'search-style'    => $one(
		array(
			'submit_button_text'                   => 'Search now',
			'search_field_input_text_color_normal' => '#222222',
			'search_field_border_radius'           => array( 'unit' => 'px', 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'isLinked' => true ),
			'search_field_padding'                 => array( 'unit' => 'px', 'top' => '8', 'right' => '16', 'bottom' => '8', 'left' => '16', 'isLinked' => false ),
			'icon_submit_position'                 => 'row-reverse',
			'submit_text_color_normal'             => '#ffffff',
			'submit_background_background'         => 'classic',
			'submit_background_color'              => '#0055ff',
			'results_border_radius'                => array( 'unit' => 'px', 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '4', 'isLinked' => true ),
			'results_max_height'                   => array( 'unit' => 'px', 'size' => 300 ),
			'search_result_column_gap'             => array( 'unit' => 'px', 'size' => 10 ),
			'nothing_found_message_color'          => '#aa0000',
		)
	),
);
