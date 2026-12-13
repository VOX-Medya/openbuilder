<?php
/**
 * Creative widgets: sliders, carousels, gallery, call to action, pricing,
 * animated headline, countdown, flip box, share buttons, table of contents
 * and blockquote.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_creative_css = static function ( $file, $responsive = false ) {
	return array(
		'file'       => $file,
		'responsive' => $responsive,
		'deps'       => array( 'elementor-frontend' ),
	);
};

return array(
	'widgets' => array(
		'slides'               => \OpenBuilder\Widgets\Creative\Slides::class,
		'media-carousel'       => \OpenBuilder\Widgets\Creative\Media_Carousel::class,
		'testimonial-carousel' => \OpenBuilder\Widgets\Creative\Testimonial_Carousel::class,
		'reviews'              => \OpenBuilder\Widgets\Creative\Reviews::class,
		'gallery'              => \OpenBuilder\Widgets\Creative\Gallery::class,
		'call-to-action'       => \OpenBuilder\Widgets\Creative\Call_To_Action::class,
		'price-table'          => \OpenBuilder\Widgets\Creative\Price_Table::class,
		'price-list'           => \OpenBuilder\Widgets\Creative\Price_List::class,
		'animated-headline'    => \OpenBuilder\Widgets\Creative\Animated_Headline::class,
		'countdown'            => \OpenBuilder\Widgets\Creative\Countdown::class,
		'flip-box'             => \OpenBuilder\Widgets\Creative\Flip_Box::class,
		'share-buttons'        => \OpenBuilder\Widgets\Creative\Share_Buttons::class,
		'table-of-contents'    => \OpenBuilder\Widgets\Creative\Table_Of_Contents::class,
		'blockquote'           => \OpenBuilder\Widgets\Creative\Blockquote::class,
	),
	'styles'  => array(
		'widget-slides'               => $ob_creative_css( 'widget-slides.css', true ),
		'widget-carousel-module-base' => $ob_creative_css( 'widget-carousel-module-base.css' ),
		'widget-media-carousel'       => $ob_creative_css( 'widget-media-carousel.css' ),
		'widget-testimonial-carousel' => $ob_creative_css( 'widget-testimonial-carousel.css', true ),
		'widget-reviews'              => $ob_creative_css( 'widget-reviews.css' ),
		'widget-gallery'              => $ob_creative_css( 'widget-gallery.css' ),
		'widget-call-to-action'       => $ob_creative_css( 'widget-call-to-action.css', true ),
		'widget-price-table'          => $ob_creative_css( 'widget-price-table.css' ),
		'widget-price-list'           => $ob_creative_css( 'widget-price-list.css' ),
		'widget-animated-headline'    => $ob_creative_css( 'widget-animated-headline.css', true ),
		'widget-countdown'            => $ob_creative_css( 'widget-countdown.css' ),
		'widget-flip-box'             => $ob_creative_css( 'widget-flip-box.css', true ),
		'widget-share-buttons'        => $ob_creative_css( 'widget-share-buttons.css' ),
		'widget-table-of-contents'    => $ob_creative_css( 'widget-table-of-contents.css' ),
		'widget-blockquote'           => $ob_creative_css( 'widget-blockquote.css' ),
		'e-ribbon'                    => array(
			'file'       => 'ribbon.css',
			'page_asset' => true,
		),
		'e-transitions'               => array( 'file' => 'transitions.css' ),
	),
	'scripts' => array(
		'ob-slides'            => array(
			'file' => 'js/frontend/creative-slides.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
		'ob-carousel'          => array(
			'file' => 'js/frontend/creative-carousel.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
		'ob-gallery'           => array(
			'file' => 'js/frontend/creative-gallery.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
		'ob-countdown'         => array(
			'file' => 'js/frontend/creative-countdown.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
		'ob-animated-headline' => array(
			'file' => 'js/frontend/creative-animated-headline.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
		'ob-share-buttons'     => array(
			'file' => 'js/frontend/creative-share-buttons.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
		'ob-table-of-contents' => array(
			'file' => 'js/frontend/creative-table-of-contents.js',
			'deps' => array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ),
		),
	),
	'boot'    => array( \OpenBuilder\Widgets\Creative\Boot::class ),
);
