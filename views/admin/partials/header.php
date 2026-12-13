<?php
/**
 * Legacy header — navigation now lives in partials/nav.php.
 *
 * @package OpenBuilder
 * @var \OpenBuilder\Admin\ViewContext $ob
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob->render( 'partials/nav' );
