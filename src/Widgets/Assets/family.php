<?php
/**
 * Shared, reversible asset storage for Elementor sites.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
return array(
	'module'  => 'custom-assets',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array( \OpenBuilder\Widgets\Assets\Manager::class ),
);
