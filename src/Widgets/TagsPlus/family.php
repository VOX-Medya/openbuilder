<?php
/**
 * TagsPlus family: extra dynamic tags that Elementor Pro does not have.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'dynamic-tags',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array(
		\OpenBuilder\Widgets\TagsPlus\Module::class,
	),
);
