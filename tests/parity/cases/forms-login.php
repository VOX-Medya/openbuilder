<?php
// Login widget cases. Registration is on so the "Register" link shows.
update_option( 'users_can_register', 1 );

return array(
	'login-default' => array(
		'elements' => array( ob_c( array( ob_w( 'login', array() ) ) ) ),
	),
	'login-options' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'login',
						array(
							'show_labels'            => '',
							'custom_labels'          => 'yes',
							'user_label'             => 'Your login',
							'user_placeholder'       => 'name@example.com',
							'password_label'         => 'Secret',
							'password_placeholder'   => '••••',
							'input_size'             => 'xs',
							'button_text'            => 'Sign <b>in</b>',
							'button_size'            => 'lg',
							'align'                  => 'center',
							'align_tablet'           => 'stretch',
							'align_mobile'           => 'end',
							'redirect_after_login'   => 'yes',
							'redirect_url'           => array( 'url' => 'http://localhost:8103/welcome/' ),
							'show_remember_me'       => '',
							'show_register'          => '',
							'button_hover_animation' => 'pulse',
						)
					),
					ob_w(
						'login',
						array(
							'show_lost_password' => '',
							'button_text'        => '',
						)
					),
					ob_w(
						'login',
						array(
							'show_labels'   => '',
							'show_register' => 'yes',
						)
					),
				)
			),
		),
	),
	'login-style'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'login',
						array(
							'row_gap'                            => array( 'unit' => 'px', 'size' => 24 ),
							'links_color'                        => '#0000ff',
							'links_hover_color'                  => '#ff00ff',
							'label_spacing'                      => array( 'unit' => 'px', 'size' => 5 ),
							'label_color'                        => '#333333',
							'label_typography_typography'        => 'custom',
							'label_typography_font_weight'       => '700',
							'field_text_color'                   => '#111111',
							'field_background_color'             => '#f5f5f5',
							'field_border_color'                 => '#dddddd',
							'field_border_width'                 => array( 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '2', 'left' => '1', 'isLinked' => false ),
							'field_border_radius'                => array( 'unit' => 'px', 'top' => '6', 'right' => '6', 'bottom' => '6', 'left' => '6', 'isLinked' => true ),
							'button_text_color'                  => '#ffffff',
							'button_typography_typography'       => 'custom',
							'button_typography_font_size'        => array( 'unit' => 'px', 'size' => 18 ),
							'button_background_background'       => 'gradient',
							'button_background_color'            => '#ff0000',
							'button_background_color_b'          => '#0000ff',
							'button_border_border'               => 'dashed',
							'button_border_width'                => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ),
							'button_border_color'                => '#00ff00',
							'button_border_radius'               => array( 'unit' => 'px', 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'isLinked' => true ),
							'button_text_padding'                => array( 'unit' => 'px', 'top' => '12', 'right' => '24', 'bottom' => '12', 'left' => '24', 'isLinked' => false ),
							'button_hover_color'                 => '#eeeeee',
							'button_background_hover_background' => 'classic',
							'button_background_hover_color'      => '#333333',
							'button_hover_border_color'          => '#999999',
							'button_hover_transition_duration'   => array( 'unit' => 's', 'size' => 0.5 ),
							'message_color'                      => '#123123',
							'message_typography_typography'      => 'custom',
							'message_typography_font_size'       => array( 'unit' => 'px', 'size' => 13 ),
						)
					),
				)
			),
		),
	),
);
