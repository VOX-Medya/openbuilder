<?php
/**
 * Test bootstrap: loads a real WordPress install that has Elementor and
 * OpenBuilder active. Point OB_WP_LOAD at its wp-load.php.
 *
 * @package OpenBuilder
 */

$ob_wp_load = getenv( 'OB_WP_LOAD' );
if ( ! $ob_wp_load || ! file_exists( $ob_wp_load ) ) {
	fwrite( STDERR, "Set OB_WP_LOAD to the wp-load.php of a test site with Elementor and OpenBuilder active.\n" );
	exit( 1 );
}

$_SERVER['HTTP_HOST']   = getenv( 'OB_WP_HOST' ) ? getenv( 'OB_WP_HOST' ) : 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require $ob_wp_load;
