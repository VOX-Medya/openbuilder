<?php
// Form widget cases.
update_option( 'elementor_pro_recaptcha_site_key', 'test-site-key-v2' );
update_option( 'elementor_pro_recaptcha_secret_key', 'test-secret-key-v2' );
update_option( 'elementor_pro_recaptcha_v3_site_key', 'test-site-key-v3' );
update_option( 'elementor_pro_recaptcha_v3_secret_key', 'test-secret-key-v3' );

$f = function ( $id, $type, $extra = array() ) {
	return array_merge( array( 'custom_id' => $id, 'field_type' => $type, 'field_label' => ucfirst( $id ), '_id' => substr( md5( $id . $type ), 0, 7 ) ), $extra );
};

return array(
	'form-default'      => array(
		'elements' => array( ob_c( array( ob_w( 'form', array() ) ) ) ),
	),
	'form-fields'       => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'form',
						array(
							'form_name'   => 'Contact us',
							'form_fields' => array(
								$f( 'name', 'text', array( 'placeholder' => 'Your name', 'required' => 'true', 'field_value' => 'Jo', 'width' => '50', 'width_tablet' => '75', 'width_mobile' => '100' ) ),
								$f( 'email', 'email', array( 'placeholder' => 'Email', 'required' => 'true', 'width' => '50' ) ),
								$f( 'message', 'textarea', array( 'placeholder' => 'Message', 'rows' => 6, 'field_value' => 'Hi' ) ),
								$f( 'site', 'url', array( 'placeholder' => 'https://' ) ),
								$f( 'phone', 'tel', array( 'placeholder' => '555', 'width' => '33' ) ),
								$f( 'qty', 'number', array( 'field_min' => 1, 'field_max' => 10, 'placeholder' => '0', 'width' => '33' ) ),
								$f( 'secret', 'password', array( 'width' => '33', 'required' => 'true' ) ),
								$f( 'ref', 'hidden', array( 'field_value' => 'campaign-a' ) ),
								$f( 'note', 'html', array( 'field_html' => '<p>Some <strong>HTML</strong> [field id="name"]</p>', 'field_label' => '' ) ),
								$f( 'day', 'date', array( 'min_date' => '2026-01-01', 'max_date' => '2026-12-31', 'placeholder' => 'Pick' ) ),
								$f( 'day2', 'date', array( 'use_native_date' => 'yes' ) ),
								$f( 'hour', 'time', array( 'placeholder' => 'HH:MM' ) ),
								$f( 'hour2', 'time', array( 'use_native_time' => 'yes', 'required' => 'true' ) ),
								$f( 'terms', 'acceptance', array( 'acceptance_text' => 'I agree to the <a href="#">terms</a>', 'checked_by_default' => 'yes', 'required' => 'true' ) ),
								$f( 'terms2', 'acceptance', array() ),
								$f( 'cv', 'upload', array( 'allow_multiple_upload' => 'yes', 'file_sizes' => 2, 'file_types' => 'pdf,doc', 'max_files' => 3 ) ),
								$f( 'cv2', 'upload', array( 'required' => 'true' ) ),
								$f( 'color', 'select', array( 'field_options' => "Red|r\nGreen|g\nBlue", 'field_value' => 'g', 'required' => 'true' ) ),
								$f( 'colors', 'select', array( 'field_options' => "Red\nGreen\nBlue", 'allow_multiple' => 'true', 'select_size' => 3, 'field_value' => 'Red,Blue' ) ),
								$f( 'size', 'radio', array( 'field_options' => "Small|s\nLarge|l", 'field_value' => 'l', 'inline_list' => 'elementor-subgroup-inline', 'required' => 'true' ) ),
								$f( 'extras', 'checkbox', array( 'field_options' => "One\nTwo|2\nThree", 'field_value' => 'One' ) ),
								$f( 'single', 'checkbox', array( 'field_options' => 'Only', 'field_label' => '' ) ),
								$f( 'empty', 'select', array( 'field_options' => '' ) ),
								$f( 'nolabel', 'text', array( 'field_label' => '', 'placeholder' => '0' ) ),
							),
						)
					),
				)
			),
		),
	),
	'form-options'      => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'form',
						array(
							'form_name'              => '',
							'show_labels'            => '',
							'input_size'             => 'lg',
							'button_size'            => 'md',
							'button_width'           => '50',
							'button_width_tablet'    => '33',
							'button_width_mobile'    => '100',
							'button_text'            => 'Go <em>now</em>',
							'selected_button_icon'   => array( 'value' => 'fas fa-arrow-right', 'library' => 'fa-solid' ),
							'button_icon_align'      => 'row-reverse',
							'button_icon_indent'     => array( 'unit' => 'px', 'size' => 12 ),
							'button_css_id'          => 'send_btn',
							'form_id'                => 'my_form',
							'form_validation'        => 'custom',
							'button_hover_animation' => 'grow',
							'button_align'           => 'center',
							'button_align_tablet'    => 'end',
							'button_align_mobile'    => 'stretch',
							'button_content_align'   => 'space-between',
							'step_next_label'        => 'Onward',
							'custom_messages'        => 'yes',
							'success_message'        => 'Thanks!',
							'submit_actions'         => array( 'email', 'redirect', 'webhook' ),
							'redirect_to'            => 'https://example.com/thanks',
						)
					),
					ob_w(
						'form',
						array(
							'mark_required'        => 'yes',
							'button_text'          => '',
							'selected_button_icon' => array( 'value' => 'far fa-paper-plane', 'library' => 'fa-regular' ),
							'button_align'         => 'stretch',
							'button_content_align' => 'end',
							'label_position'       => 'inline',
						)
					),
					ob_w(
						'form',
						array(
							'button_width'         => '',
							'selected_button_icon' => array( 'value' => array( 'url' => 'http://localhost/x.svg', 'id' => 0 ), 'library' => 'svg' ),
							'button_icon'          => '',
							'button_size'          => '',
						)
					),
				)
			),
		),
	),
	'form-style'        => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'form',
						array(
							'column_gap'                       => array( 'unit' => 'px', 'size' => 20 ),
							'row_gap'                          => array( 'unit' => 'em', 'size' => 1.5 ),
							'label_spacing'                    => array( 'unit' => 'px', 'size' => 6 ),
							'label_color'                      => '#112233',
							'mark_required'                    => 'yes',
							'mark_required_color'              => '#ff0000',
							'label_typography_typography'      => 'custom',
							'label_typography_font_size'       => array( 'unit' => 'px', 'size' => 14 ),
							'label_typography_font_weight'     => '600',
							'html_spacing'                     => array( 'unit' => 'px', 'size' => 8 ),
							'html_color'                       => '#333333',
							'field_text_color'                 => '#444444',
							'field_typography_typography'      => 'custom',
							'field_typography_line_height'     => array( 'unit' => 'em', 'size' => 1.4 ),
							'field_background_color'           => '#fafafa',
							'field_border_color'               => '#cccccc',
							'field_border_width'               => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ),
							'field_border_radius'              => array( 'unit' => 'px', 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '4', 'isLinked' => true ),
							'button_typography_typography'     => 'custom',
							'button_typography_text_transform' => 'uppercase',
							'button_border_border'             => 'solid',
							'button_border_width'              => array( 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'isLinked' => true ),
							'button_background_color'          => '#6c5ce7',
							'button_text_color'                => '#fefefe',
							'button_border_color'              => '#5a4bd1',
							'previous_button_background_color' => '#999999',
							'previous_button_text_color'       => '#000000',
							'previous_button_border_color'     => '#888888',
							'button_background_hover_color'    => '#4834d4',
							'button_hover_color'               => '#ffffff',
							'button_hover_border_color'        => '#222222',
							'previous_button_background_color_hover' => '#777777',
							'previous_button_text_color_hover' => '#eeeeee',
							'previous_button_border_color_hover' => '#111111',
							'hover_transition_duration'        => array( 'unit' => 'ms', 'size' => 300 ),
							'button_border_radius'             => array( 'unit' => 'px', 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'isLinked' => true ),
							'button_text_padding'              => array( 'unit' => 'px', 'top' => '10', 'right' => '30', 'bottom' => '10', 'left' => '30', 'isLinked' => false ),
							'message_typography_typography'    => 'custom',
							'message_typography_font_style'    => 'italic',
							'success_message_color'            => '#00aa00',
							'error_message_color'              => '#aa0000',
							'inline_message_color'             => '#aa5500',
						)
					),
					ob_w(
						'form',
						array(
							'label_color'             => '',
							'field_text_color'        => '',
							'button_background_color' => '',
							'__globals__'             => array(
								'label_color'             => 'globals/colors?id=secondary',
								'button_background_color' => 'globals/colors?id=primary',
								'field_typography_typography' => 'globals/typography?id=secondary',
							),
						)
					),
				)
			),
		),
	),
	'form-steps'        => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'form',
						array(
							'form_fields' => array(
								$f( 'step1', 'step', array( 'field_label' => 'Who', 'previous_button' => 'Back', 'next_button' => 'Continue' ) ),
								$f( 'name', 'text', array( 'required' => 'true' ) ),
								$f( 'step2', 'step', array( 'field_label' => 'What', 'selected_icon' => array( 'value' => 'fas fa-heart', 'library' => 'fa-solid' ) ) ),
								$f( 'message', 'textarea', array() ),
								$f( 'step3', 'step', array( 'field_label' => 'Done', 'selected_icon' => array( 'value' => array( 'url' => 'http://localhost/s.svg', 'id' => 0 ), 'library' => 'svg' ) ) ),
								$f( 'email', 'email', array() ),
							),
						)
					),
					ob_w(
						'form',
						array(
							'step_type'                          => 'progress_bar',
							'step_progress_bar_color'            => '#00ff00',
							'step_progress_bar_background_color' => '#eeeeee',
							'step_progress_bar_height'           => array( 'unit' => 'px', 'size' => 10 ),
							'step_progress_bar_border_radius'    => array( 'unit' => 'px', 'size' => 5 ),
							'step_progress_bar_percentage__typography_typography' => 'custom',
							'step_progress_bar_percentage__typography_font_size' => array( 'unit' => 'px', 'size' => 11 ),
							'step_progress_bar_percentage_color' => '#123456',
							'form_fields'                        => array(
								$f( 's1', 'step', array( 'field_label' => 'One' ) ),
								$f( 'a', 'text', array() ),
								$f( 's2', 'step', array( 'field_label' => 'Two' ) ),
								$f( 'b', 'text', array() ),
							),
						)
					),
					ob_w(
						'form',
						array(
							'step_type'                     => 'icon_text',
							'step_icon_shape'               => 'square',
							'steps_gap'                     => array( 'unit' => 'px', 'size' => 30 ),
							'steps_gap_mobile'              => array( 'unit' => 'px', 'size' => 10 ),
							'steps_icon_size'               => array( 'unit' => 'px', 'size' => 20 ),
							'steps_padding'                 => array( 'unit' => 'px', 'size' => 40 ),
							'step_inactive_primary_color'   => '#aaaaaa',
							'step_inactive_secondary_color' => '#fefefe',
							'step_active_primary_color'     => '#0000ff',
							'step_active_secondary_color'   => '#f0f0ff',
							'step_completed_primary_color'  => '#00aa00',
							'step_completed_secondary_color' => '#f0fff0',
							'step_divider_width'            => array( 'unit' => 'px', 'size' => 2 ),
							'step_divider_gap'              => array( 'unit' => 'px', 'size' => 4 ),
							'steps_typography_typography'   => 'custom',
							'steps_typography_font_size'    => array( 'unit' => 'px', 'size' => 12 ),
							'form_fields'                   => array(
								$f( 's1', 'step', array( 'field_label' => 'One' ) ),
								$f( 'a', 'text', array() ),
								$f( 's2', 'step', array( 'field_label' => 'Two' ) ),
								$f( 'b', 'text', array() ),
							),
						)
					),
					ob_w(
						'form',
						array(
							'step_type'       => 'text',
							'step_icon_shape' => 'none',
							'form_fields'     => array(
								$f( 's1', 'step', array( 'field_label' => 'One' ) ),
								$f( 'a', 'text', array() ),
							),
						)
					),
				)
			),
		),
	),
	'form-antispam'     => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'form',
						array(
							'form_fields' => array(
								$f( 'name', 'text', array() ),
								$f( 'captcha', 'recaptcha', array( 'recaptcha_size' => 'compact', 'recaptcha_style' => 'dark' ) ),
								$f( 'trap', 'honeypot', array() ),
							),
						)
					),
					ob_w(
						'form',
						array(
							'form_fields' => array(
								$f( 'name', 'text', array() ),
								$f( 'captcha3', 'recaptcha_v3', array( 'recaptcha_badge' => 'inline' ) ),
							),
						)
					),
					ob_w(
						'form',
						array(
							'form_fields' => array(
								$f( 'captcha3', 'recaptcha_v3', array() ),
							),
						)
					),
				)
			),
		),
	),
	'form-dynamic'      => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'form',
						array(
							'form_fields' => array(
								$f( 'title', 'hidden', array( '__dynamic__' => array( 'field_value' => ob_tag( 'post-title' ) ) ) ),
								$f( 'name', 'text', array() ),
							),
							'__dynamic__' => array( 'button_text' => ob_tag( 'site-title' ) ),
						)
					),
				)
			),
		),
	),
);
