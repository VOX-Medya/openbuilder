<?php
/**
 * CLI bootstrap, independent of individual feature switches.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
return array(
	'module'  => '',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array( \OpenBuilder\Cli\Commands::class ),
);
