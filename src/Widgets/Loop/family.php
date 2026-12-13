<?php
/**
 * Loop widgets: loop item templates, loop grid and carousel, taxonomy filter,
 * nested carousel, off-canvas, mega menu and search.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_loop_css = static function ( $file, array $deps = array(), $responsive = false ) {
	return array(
		'file'       => $file,
		'responsive' => $responsive,
		'deps'       => array_merge( array( 'elementor-frontend' ), $deps ),
	);
};

return array(
	'widgets'  => array(
		'loop-grid'       => \OpenBuilder\Widgets\Loop\Loop_Grid::class,
		'loop-carousel'   => \OpenBuilder\Widgets\Loop\Loop_Carousel::class,
		'nested-carousel' => \OpenBuilder\Widgets\Loop\Nested_Carousel::class,
		'off-canvas'      => \OpenBuilder\Widgets\Loop\Off_Canvas::class,
		'taxonomy-filter' => \OpenBuilder\Widgets\Loop\Taxonomy_Filter::class,
		'mega-menu'       => \OpenBuilder\Widgets\Loop\Mega_Menu::class,
		'search'          => \OpenBuilder\Widgets\Loop\Search::class,
	),
	'styles'   => array(
		'widget-loop-common'     => $ob_loop_css( 'widget-loop-common.css' ),
		'widget-loop-grid'       => $ob_loop_css( 'widget-loop-grid.css', array( 'widget-loop-common' ), true ),
		'widget-loop-carousel'   => $ob_loop_css( 'widget-loop-carousel.css', array( 'e-swiper', 'widget-loop-common' ) ),
		'widget-loop-canvas'     => $ob_loop_css( 'widget-loop-canvas.css' ),
		'widget-nested-carousel' => $ob_loop_css( 'widget-nested-carousel.css' ),
		'widget-off-canvas'      => $ob_loop_css( 'widget-off-canvas.css' ),
		'widget-loop-filter'     => $ob_loop_css( 'widget-loop-filter.css' ),
		'widget-mega-menu'       => $ob_loop_css( 'widget-mega-menu.css', array(), true ),
		'widget-search'          => $ob_loop_css( 'widget-search.css' ),
	),
	'scripts'  => array(
		'ob-loop-search'          => array(
			'file' => 'js/frontend/loop-search.js',
			'deps' => array( 'openbuilder-frontend' ),
		),
		'ob-loop-mega-menu'       => array(
			'file' => 'js/frontend/loop-mega-menu.js',
			'deps' => array( 'openbuilder-frontend' ),
		),
		'ob-loop-taxonomy-filter' => array(
			'file' => 'js/frontend/loop-taxonomy-filter.js',
			'deps' => array( 'openbuilder-frontend' ),
		),
		'ob-loop-off-canvas'      => array(
			'file' => 'js/frontend/loop-off-canvas.js',
			'deps' => array( 'openbuilder-frontend' ),
		),
		'ob-loop-nested-carousel' => array(
			'file' => 'js/frontend/loop-nested-carousel.js',
			'deps' => array( 'openbuilder-frontend', 'swiper', 'ob-loop-carousel' ),
		),
		'ob-loop-carousel'        => array(
			'file' => 'js/frontend/loop-carousel.js',
			'deps' => array( 'openbuilder-frontend' ),
		),
		'ob-loop-grid'            => array(
			'file' => 'js/frontend/loop-grid.js',
			'deps' => array( 'openbuilder-frontend', 'imagesloaded' ),
		),
	),
	// Elementor registers this control only while its nested elements feature is on (default on from 3.25).
	'requires' => array(
		'OpenBuilder\Widgets\Loop\Mega_Menu'       => 'control:nested-elements-repeater',
		'OpenBuilder\Widgets\Loop\Nested_Carousel' => 'control:nested-elements-repeater',
	),
	'boot'     => array(
		\OpenBuilder\Widgets\Loop\Loop_Builder::class,
		\OpenBuilder\Widgets\Loop\Taxonomy\Loop_Filter::class,
		\OpenBuilder\Widgets\Loop\Search_Results::class,
	),
);
