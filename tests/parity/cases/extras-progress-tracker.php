<?php
// Progress tracker widget cases.
return array(
	'progress-tracker-default' => array( 'elements' => array( ob_c( array( ob_w( 'progress-tracker' ) ) ) ) ),
	'progress-tracker-options' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'progress-tracker', array( 'type' => 'circular', 'relative_to' => 'selector', 'selector' => '#main', 'percentage' => 'yes', 'circular_size' => array( 'unit' => 'px', 'size' => 120 ), 'circular_color' => '#ff0000', 'circular_width' => array( 'unit' => 'px', 'size' => 6 ), 'circular_background_color' => '#eeeeee', 'percentage_color' => '#333333' ) ),
					ob_w( 'progress-tracker', array( 'relative_to' => 'post_content', 'direction' => 'rtl', 'percentage' => 'yes', 'percentage_position' => 'left', 'align' => 'center', 'horizontal_height' => array( 'unit' => 'px', 'size' => 12 ), 'horizontal_border_style' => 'solid', 'horizontal_border_color' => '#000000', 'horizontal_border_radius' => array( 'unit' => 'px', 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '4', 'isLinked' => true ), 'horizontal_padding' => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ), 'progress_background_background' => 'classic', 'progress_background_color' => '#00ff00' ) ),
					ob_w( 'progress-tracker', array( 'align' => 'right', 'align_mobile' => 'left' ) ),
				)
			),
		),
	),
);
