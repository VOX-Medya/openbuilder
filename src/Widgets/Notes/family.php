<?php
/**
 * Notes: storage, permissions and (later) the editor interface. Its own family so
 * that it follows the "Notes" switch and nothing else.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'notes',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array(
		\OpenBuilder\Widgets\Notes\Module::class,
	),
);
