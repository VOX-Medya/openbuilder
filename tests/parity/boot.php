<?php
// Usage: WPDB=wp php boot.php <script.php> [args...] ; loads WordPress then includes the script.
// OB_SITE_URL (e.g. http://openbuilder.local) or WPPORT (http://localhost:<port>) picks the site.
$ob_site = getenv( 'OB_SITE_URL' ) ?: 'http://localhost:' . ( getenv( 'WPPORT' ) ?: '8080' );
$_SERVER['HTTP_HOST']   = parse_url( $ob_site, PHP_URL_HOST ) . ( parse_url( $ob_site, PHP_URL_PORT ) ? ':' . parse_url( $ob_site, PHP_URL_PORT ) : '' );
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = parse_url( $ob_site, PHP_URL_HOST );
if ( 'https' === parse_url( $ob_site, PHP_URL_SCHEME ) ) {
	$_SERVER['HTTPS'] = 'on';
}
define( 'WP_ADMIN', false );
require rtrim( getenv( 'OB_WP_ROOT' ) ?: '/srv/wp', '/' ) . '/wp-load.php'; // OB_WP_ROOT: WordPress folder.
wp_set_current_user( 1 );
$script = $argv[1];
$GLOBALS['ob_args'] = array_slice( $argv, 2 );
require $script;
