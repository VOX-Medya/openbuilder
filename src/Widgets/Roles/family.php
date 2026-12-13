<?php
/** Role manager integration. @package OpenBuilder */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
return array(
	'module' => 'widgets',
	'widgets' => array(),
	'styles' => array(),
	'scripts' => array(),
	'boot' => array( \OpenBuilder\Widgets\Roles\Module::class ),
);
