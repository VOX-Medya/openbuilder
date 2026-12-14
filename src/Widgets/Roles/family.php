<?php
/**
 * Role manager integration.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
return array(
	'module'  => '', // Role restrictions stay on whatever is switched off on the Modules screen.
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array( \OpenBuilder\Widgets\Roles\Module::class, \OpenBuilder\Widgets\Roles\Element_Permissions::class ),
);
