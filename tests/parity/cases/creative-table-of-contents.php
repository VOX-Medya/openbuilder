<?php
// Table of contents widget cases.
return array(
	'table-of-contents-default'  => array( 'elements' => array( ob_c( array( ob_w( 'table-of-contents' ), ob_w( 'heading', array( 'title' => 'Section one', 'header_size' => 'h2' ) ) ) ) ) ),
	'table-of-contents-variants' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'table-of-contents', array( 'title' => '', 'minimize_box' => '', 'marker_view' => 'bullets', 'icon' => array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ), 'headings_by_tags' => array( 'h2', 'h3' ), 'exclude_headings_by_selector' => '.skip', 'container' => '.elementor', 'hierarchical_view' => '', 'collapse_subitems' => 'yes', 'html_tag' => 'div' ) ),
					ob_w( 'table-of-contents', array( 'title' => 'Index', 'minimized_on' => 'desktop', 'expand_icon' => array( 'value' => 'fas fa-plus', 'library' => 'fa-solid' ), 'collapse_icon' => array( 'value' => 'fas fa-minus', 'library' => 'fa-solid' ), 'word_wrap' => 'ellipsis' ) ),
					ob_w( 'table-of-contents', array( 'title' => '', 'minimize_box' => '', 'no_headings_message' => 'Nothing here' ) ),
				)
			),
		),
	),
	'table-of-contents-style'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'table-of-contents', array( 'background_color' => '#f0f0f0', 'border_color' => '#cccccc', 'loader_color' => '#ff0000', 'border_width' => array( 'unit' => 'px', 'size' => 2 ), 'border_radius' => array( 'unit' => 'px', 'size' => 6 ), 'padding' => array( 'unit' => 'px', 'size' => 30 ), 'min_height' => array( 'unit' => 'px', 'size' => 200 ), 'min_height_mobile' => array( 'unit' => 'px', 'size' => 100 ), 'header_background_color' => '#333333', 'header_text_color' => '#ffffff', 'toggle_button_color' => '#00ff00', 'separator_width' => array( 'unit' => 'px', 'size' => 3 ), 'max_height' => array( 'unit' => 'px', 'size' => 300 ), 'item_text_color_normal' => '#111111', 'item_text_color_hover' => '#222222', 'item_text_underline_hover' => 'yes', 'item_text_color_active' => '#333333', 'marker_color' => '#ff00ff', 'marker_size' => array( 'unit' => 'px', 'size' => 12 ) ) ),
				)
			),
		),
	),
);
