<?php
/**
 * Floating elements: contact button and floating bar variants (used in
 * floating element documents) and link in bio variants. The stylesheets
 * come with Elementor; the bases are Elementor's own widget classes.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_floating = array();
foreach ( array( 1, 3, 4, 5, 6, 7, 8, 9, 10 ) as $ob_number ) {
	$ob_floating[ 'contact-buttons-var-' . $ob_number ] = 'OpenBuilder\Widgets\Floating\Contact_Buttons_Var_' . $ob_number;
}
foreach ( array( 2, 3 ) as $ob_number ) {
	$ob_floating[ 'floating-bars-var-' . $ob_number ] = 'OpenBuilder\Widgets\Floating\Floating_Bars_Var_' . $ob_number;
}
foreach ( array( 2, 3, 4, 5, 6, 7 ) as $ob_number ) {
	$ob_floating[ 'link-in-bio-var-' . $ob_number ] = 'OpenBuilder\Widgets\Floating\Link_In_Bio_Var_' . $ob_number;
}

return array(
	'widgets'  => $ob_floating,
	'scripts'  => array(
		'ob-floating-buttons' => array(
			'file' => 'js/frontend/floating-buttons.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
	),
	'boot'     => array( \OpenBuilder\Widgets\Floating\Boot::class ),
	// Elementor added these modules in 3.23 and 3.24; older versions skip the widgets.
	'requires' => array(
		'OpenBuilder\Widgets\Floating\Contact_Buttons_Var_' => array(
			'Elementor\Modules\FloatingButtons\Base\Widget_Contact_Button_Base',
			'control:hover_animation_contact_buttons',
		),
		'OpenBuilder\Widgets\Floating\Floating_Bars_Var_' => 'Elementor\Modules\FloatingButtons\Base\Widget_Floating_Bars_Base',
		'OpenBuilder\Widgets\Floating\Link_In_Bio_Var_'   => 'Elementor\Modules\LinkInBio\Base\Widget_Link_In_Bio_Base',
	),
);
