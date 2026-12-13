<?php
// Global widget cases: `widget` library documents rendered from pages.
$ob_global = function ( $title, $element ) {
	$id = ob_doc( 'widget', $title, array( $element ) );
	update_post_meta( $id, '_elementor_template_widget_type', $element['widgetType'] );
	return $id;
};

$heading = $ob_global( 'Case global heading', ob_w( 'heading', array( 'title' => 'Global heading', 'title_color' => '#ff0000', 'header_size' => 'h3' ) ) );
$button  = $ob_global( 'Case global button', ob_w( 'button', array( 'text' => 'Global button', 'background_color' => '#00ff00' ) ) );
$form    = $ob_global( 'Case global form', ob_w( 'form', array( 'form_name' => 'Global form', 'button_background_color' => '#123456', 'form_fields' => array( array( 'custom_id' => 'email', 'field_type' => 'email', 'field_label' => 'Email', 'required' => 'true', '_id' => 'g1a2b3c' ) ) ) ) );
$login   = $ob_global( 'Case global login', ob_w( 'login', array( 'button_text' => 'Enter' ) ) );
$trashed = $ob_global( 'Case global trashed', ob_w( 'heading', array( 'title' => 'Trashed' ) ) );
wp_trash_post( $trashed );

$ref = function ( $template_id, $type, $settings = array() ) {
	$element               = ob_w( $type, $settings );
	$element['templateID'] = $template_id;
	return $element;
};

return array(
	'global-widgets' => array(
		'elements' => array(
			ob_c(
				array(
					$ref( $heading, 'heading' ),
					$ref( $heading, 'global' ),
					$ref( $button, 'button' ),
					$ref( $form, 'form' ),
					$ref( $login, 'login' ),
					$ref( $trashed, 'heading' ),
					$ref( 999999, 'heading', array( 'title' => 'Missing template' ) ),
				)
			),
		),
	),
);
