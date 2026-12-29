<?php
/**
 * Forms family: form, login and global widgets, submissions, atomic form fields.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'forms',
	'widgets' => array(
		'form'  => \OpenBuilder\Widgets\Forms\Form::class,
		'login' => \OpenBuilder\Widgets\Forms\Login::class,
	),
	'styles'  => array(
		'widget-form'  => array(
			'file' => 'widget-form.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-login' => array(
			'file' => 'widget-login.css',
			'deps' => array( 'elementor-frontend' ),
		),
	),
	'scripts' => array(
		'ob-forms' => array(
			'file' => 'js/frontend/forms-form.js',
			'deps' => array( 'jquery', 'openbuilder-frontend' ),
		),
	),
	'boot'    => array(
		\OpenBuilder\Widgets\Forms\Boot::class,
		\OpenBuilder\Widgets\Forms\Upload_Storage::class,
		\OpenBuilder\Widgets\Forms\Global_Widgets::class,
		\OpenBuilder\Widgets\Forms\Atomic\Module::class,
	),
);
