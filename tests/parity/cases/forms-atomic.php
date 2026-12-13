<?php
// Atomic (v4) form: the e-form container with every atomic field type.
$s = function ( $value, $type = 'string' ) {
	return array( '$$type' => $type, 'value' => $value );
};
$a = function ( $type, $settings = array() ) {
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => (object) $settings, 'elements' => array() );
};
$kv   = function ( $key, $value ) use ( $s ) {
	return $s( array( 'key' => $s( $key ), 'value' => $s( $value ) ), 'key-value' );
};
$form = function ( $children, $settings = array() ) {
	return array( 'id' => ob_id(), 'elType' => 'e-form', 'settings' => (object) $settings, 'elements' => $children, 'isInner' => false );
};

return array(
	'atomic-form-default' => array(
		'elements' => array(
			$form(
				array(
					$a( 'e-form-label' ),
					$a( 'e-form-input' ),
					$a( 'e-form-textarea' ),
					$a( 'e-form-checkbox' ),
					$a( 'e-form-radio-button' ),
					$a( 'e-form-select' ),
					$a( 'e-form-date-picker' ),
					$a( 'e-form-time-picker' ),
					$a( 'e-form-file-upload' ),
					$a( 'e-form-hidden' ),
					$a( 'e-form-honeypot' ),
					$a( 'e-form-recaptcha-score' ),
					$a( 'e-form-submit-button' ),
				)
			),
		),
	),
	'atomic-form-props'   => array(
		'elements' => array(
			$form(
				array(
					$a( 'e-form-label', array( 'text' => $s( 'Your <b>email</b>', 'escaped-html' ), 'input-id' => $s( 'email' ) ) ),
					$a( 'e-form-input', array( 'type' => $s( 'email' ), 'placeholder' => $s( 'you@example.com' ), 'required' => $s( true, 'boolean' ), '_cssid' => $s( 'email' ), 'readonly' => $s( true, 'boolean' ), 'autocomplete' => $s( false, 'boolean' ) ) ),
					$a( 'e-form-input', array( 'type' => $s( 'number' ), 'value' => $s( '5' ), 'has-default-value' => $s( true, 'boolean' ) ) ),
					$a( 'e-form-textarea', array( 'placeholder' => $s( 'Message' ), 'rows' => $s( 6, 'number' ), 'resizable' => $s( false, 'boolean' ), 'required' => $s( true, 'boolean' ) ) ),
					$a( 'e-form-checkbox', array( 'name' => $s( 'agree' ), 'value' => $s( 'yes' ), 'checked' => $s( true, 'boolean' ), 'has-default-value' => $s( true, 'boolean' ), 'required' => $s( true, 'boolean' ) ) ),
					$a( 'e-form-radio-button', array( 'name' => $s( 'size' ), 'value' => $s( 'l' ) ) ),
					$a( 'e-form-hidden', array( 'label' => $s( 'Source' ), 'value' => $s( 'ad-campaign' ) ) ),
					$a( 'e-form-file-upload', array( 'multiple' => $s( true, 'boolean' ), 'max-files' => $s( 3, 'number' ), 'file-types' => $s( 'pdf,png' ), 'required' => $s( true, 'boolean' ) ) ),
					$a( 'e-form-recaptcha-score', array( 'position' => $s( 'inline' ) ) ),
					$a( 'e-form-submit-button', array( 'text' => $s( 'Send <em>it</em>', 'escaped-html' ) ) ),
				),
				array( 'form-name' => $s( 'Atomic contact' ) )
			),
		),
	),
	'atomic-form-more'    => array(
		'elements' => array(
			$form(
				array(
					$a(
						'e-form-select',
						array(
							'options'           => $s(
								array(
									$kv( 'Small', 's' ),
									$kv( 'Medium', 'm' ),
									$kv( 'Large', '' ),
								),
								'options'
							),
							'value'             => $s( 'm' ),
							'has-default-value' => $s( true, 'boolean' ),
							'multiple'          => $s( true, 'boolean' ),
							'name'              => $s( 'size' ),
							'required'          => $s( true, 'boolean' ),
						)
					),
					$a(
						'e-form-date-picker',
						array(
							'min_max'  => $s(
								array(
									'min' => $s( '2026-01-01', 'date-string' ),
									'max' => $s( '2026-12-31', 'date-string' ),
								),
								'date-range'
							),
							'required' => $s( true, 'boolean' ),
							'_cssid'   => $s( 'when' ),
						)
					),
					$a(
						'e-form-time-picker',
						array(
							'min_max' => $s(
								array(
									'min' => $s( '09:00', 'time-string' ),
									'max' => $s( '17:30', 'time-string' ),
								),
								'time-range'
							),
						)
					),
					$a(
						'e-form-textarea',
						array(
							'length'                   => $s(
								array(
									'min' => $s( 10, 'number' ),
									'max' => $s( 500, 'number' ),
								),
								'number-range'
							),
							'value'                    => $s( 'Hello <there> & "friends"' ),
							'has-default-value'        => $s( true, 'boolean' ),
							'webmcp-param-description' => $s( 'Your message, 10 to 500 characters.' ),
						)
					),
					$a(
						'e-form-input',
						array(
							'type'       => $s( 'tel' ),
							'classes'    => $s( array( 'my-class' ), 'classes' ),
							'attributes' => $s( array( $kv( 'data-foo', 'bar' ) ), 'attributes' ),
						)
					),
					$a( 'e-form-honeypot', array( '_cssid' => $s( 'e-form-input-custom' ) ) ),
					$a( 'e-form-file-upload', array( 'attachment-type' => $s( 'both' ), 'max-file-size' => $s( 2, 'number' ), 'file-types' => $s( '' ) ) ),
					$a( 'e-form-label', array( 'text' => $s( 'Plain <script>x</script> <a href="#">link</a>', 'escaped-html' ) ) ),
				),
				array(
					'form-name'            => $s( 'More' ),
					'actions-after-submit' => $s( array( $s( 'email' ), $s( 'collect-submissions' ) ), 'string-array' ),
				)
			),
		),
	),
);
