<?php
// Custom CSS, custom attributes, template widget and template shortcode.
$section = ob_doc( 'section', 'Case saved section', array( ob_c( array( ob_w( 'heading', array( 'title' => 'From a saved section', 'custom_css' => 'selector .elementor-heading-title{letter-spacing:2px}' ) ) ) ) ) );
$page_tpl = ob_doc( 'page', 'Case saved page', array( ob_c( array( ob_w( 'text-editor', array( 'editor' => '<p>Saved page template</p>' ) ) ) ) ) );
$draft = ob_doc( 'section', 'Case draft section', array( ob_c( array( ob_w( 'heading', array( 'title' => 'Draft' ) ) ) ) ) );
wp_update_post( array( 'ID' => $draft, 'post_status' => 'draft' ) );

return array(
	'custom-css'        => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'heading', array( 'title' => 'Styled heading', 'custom_css' => "selector .elementor-heading-title { color: #6c5ce7; }\nselector:hover { opacity: .9 }" ) ),
					ob_w( 'button', array( 'text' => 'Go', 'custom_css' => '   ' ) ),
				),
				array( 'custom_css' => '@media (max-width: 767px) { selector { padding: 4px; } }' )
			),
		),
		'settings' => array( 'custom_css' => 'selector .elementor-heading-title { text-transform: uppercase; } body { margin: 0 }' ),
	),
	'custom-attributes' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'heading', array( 'title' => 'Attributes', '_attributes' => "data-track|hero\naria-label|Main title\nid|not-allowed\nclass|nope\nonclick|alert(1)\ntitle|Hello \"world\"" ) ),
					ob_w( 'image', array( '_attributes' => 'data-x' ) ),
				),
				array( '_attributes' => "data-section|one\nrole|region" )
			),
		),
	),
	'template-widget'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'template', array( 'template_id' => (string) $section ) ),
					ob_w( 'template', array( 'template_id' => (string) $page_tpl ) ),
					ob_w( 'template', array( 'template_id' => (string) $draft ) ),
					ob_w( 'template', array() ),
				)
			),
		),
	),
	'template-shortcode' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'text-editor', array( 'editor' => '<p>Before</p>[elementor-template id="' . $section . '"]<p>After</p>' ) ),
					ob_w( 'shortcode', array( 'shortcode' => '[elementor-template id="' . $page_tpl . '" css="true"]' ) ),
					ob_w( 'shortcode', array( 'shortcode' => '[elementor-template]' ) ),
				)
			),
		),
	),
);
