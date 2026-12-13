<?php
/**
 * Removes sales prompts for features supplied by OpenBuilder.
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
	'boot'    => array( \OpenBuilder\Widgets\Promotions\Module::class ),
);
