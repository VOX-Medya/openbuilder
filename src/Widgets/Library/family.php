<?php
/**
 * Starter template library family.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'template-library',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array(
		\OpenBuilder\Widgets\Library\Module::class,
	),
);
