<?php
/**
 * Tags family: the remaining dynamic tags (author, comments, actions, site,
 * media, request data) and the ACF, Pods and Toolset field tags.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module' => 'dynamic-tags',
	'boot'   => array(
		\OpenBuilder\Widgets\Tags\Module::class,
	),
);
