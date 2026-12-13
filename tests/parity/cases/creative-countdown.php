<?php
// Countdown widget cases. The default case uses "one month from now" as due
// date, computed when the controls load; it can differ by a minute between runs.
return array(
	'countdown-default'   => array( 'elements' => array( ob_c( array( ob_w( 'countdown' ) ) ) ) ),
	'countdown-variants'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'countdown', array( 'due_date' => '2030-05-01 12:00', 'show_seconds' => '', 'label_display' => 'inline' ) ),
					ob_w( 'countdown', array( 'due_date' => '2020-05-01 12:00', 'show_labels' => '', 'expire_actions' => array( 'message', 'hide' ), 'message_after_expire' => 'All done <b>now</b>' ) ),
					ob_w( 'countdown', array( 'countdown_type' => 'evergreen', 'evergreen_counter_hours' => 2, 'evergreen_counter_minutes' => 30, 'custom_labels' => 'yes', 'label_days' => 'D', 'label_hours' => 'H', 'label_minutes' => 'M', 'label_seconds' => 'S', 'show_days' => '' ) ),
					ob_w( 'countdown', array( 'due_date' => '2031-01-01 00:00', 'expire_actions' => array( 'redirect' ), 'expire_redirect_url' => array( 'url' => 'https://example.com/after?x=1&y=2' ) ) ),
					ob_w( 'countdown', array( 'due_date' => '2031-01-01 00:00', 'expire_actions' => array( 'redirect', 'message' ), 'expire_redirect_url' => array( 'url' => '' ) ) ),
				)
			),
		),
	),
	'countdown-style'     => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'countdown', array( 'due_date' => '2030-05-01 12:00', 'container_width' => array( 'unit' => '%', 'size' => 80 ), 'boxes_alignment' => 'left', 'box_spacing' => array( 'unit' => 'px', 'size' => 20 ), 'box_spacing_mobile' => array( 'unit' => 'px', 'size' => 4 ), 'box_padding' => array( 'unit' => 'px', 'top' => '5', 'right' => '5', 'bottom' => '5', 'left' => '5', 'isLinked' => true ), 'box_background_color' => '#222222', 'box_border_border' => 'dashed', 'box_border_radius' => array( 'unit' => 'px', 'top' => '3', 'right' => '3', 'bottom' => '3', 'left' => '3', 'isLinked' => true ), 'digits_color' => '#ff0000', 'digits_typography_typography' => 'custom', 'digits_typography_font_size' => array( 'unit' => 'px', 'size' => 40 ), 'label_color' => '#00ff00', 'text_color' => '#0000ff', 'align' => 'right' ) ),
				)
			),
		),
	),
);
