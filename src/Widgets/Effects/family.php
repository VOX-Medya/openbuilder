<?php
/**
 * Effects: sticky elements, motion effects, display conditions, scroll snap,
 * page transitions. Features only, no widgets. Custom code has its own family.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => 'effects',
	'widgets' => array(),
	'styles'  => array(
		'e-sticky'    => array( 'file' => 'e-sticky.css' ),
		'e-motion-fx' => array(
			'file'       => 'e-motion-fx.css',
			'page_asset' => true,
		),
	),
	'scripts' => array(
		// Same handle saved pages enqueue through their asset list; our own code.
		'e-sticky'             => array(
			'file' => 'js/frontend/effects-sticky.js',
			'deps' => array( 'jquery', 'openbuilder-frontend' ),
		),
		'ob-effects-motion-fx' => array(
			'file' => 'js/frontend/effects-motion-fx.js',
			'deps' => array( 'jquery', 'openbuilder-frontend' ),
		),
		// `instant-page` and `page-transitions` are enqueued by Page_Transitions
		// (the element script loads in <head>, before the element is parsed).
	),
	'boot'    => array(
		\OpenBuilder\Widgets\Effects\Motion_Fx::class,
		\OpenBuilder\Widgets\Effects\Sticky::class,
		\OpenBuilder\Widgets\Effects\Display_Conditions::class,
		\OpenBuilder\Widgets\Effects\Scroll_Snap::class,
		\OpenBuilder\Widgets\Effects\Page_Transitions::class,
	),
);
