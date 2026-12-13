<?php
/**
 * Popups: the `popup` template type, its triggers and display rules, the
 * popup dynamic tag and the form "Popup" action.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'popups',
	'widgets' => array(),
	'styles'  => array(
		// Same handle saved popups list in their asset meta.
		'e-popup' => array(
			'file'       => 'popup.css',
			'deps'       => array( 'elementor-frontend' ),
			'page_asset' => true,
		),
	),
	'scripts' => array(
		'ob-popups' => array(
			'file' => 'js/frontend/popups.js',
			'deps' => array( 'jquery', 'elementor-frontend', 'openbuilder-frontend' ),
		),
	),
	'boot'    => array(
		\OpenBuilder\Widgets\Popups\Module::class,
	),
);
