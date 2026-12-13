<?php
/**
 * MX Icons library integration.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'widgets',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array( \OpenBuilder\Widgets\Icons\Mx_Icons::class ),
);
