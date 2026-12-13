<?php
/**
 * Custom Code: head and body snippets. Its own family so that it follows the
 * "Custom Code" switch and nothing else.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'custom-code',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array(
		\OpenBuilder\Widgets\Effects\Custom_Code::class,
	),
);
