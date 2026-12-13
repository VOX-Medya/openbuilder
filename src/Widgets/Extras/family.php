<?php
/**
 * Extras widgets: Lottie, hotspot, code highlight, video playlist, progress
 * tracker, Facebook widgets and payment buttons.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_extras_css = static function ( $file, $responsive = false ) {
	return array(
		'file'       => $file,
		'responsive' => $responsive,
		'deps'       => array( 'elementor-frontend' ),
	);
};
$ob_extras_js  = static function ( $file, $deps = array() ) {
	return array(
		'file' => 'js/frontend/' . $file,
		'deps' => array_merge( array( 'openbuilder-frontend', 'jquery', 'elementor-frontend' ), $deps ),
	);
};

return array(
	'widgets' => array(
		'lottie'            => \OpenBuilder\Widgets\Extras\Lottie::class,
		'hotspot'           => \OpenBuilder\Widgets\Extras\Hotspot::class,
		'code-highlight'    => \OpenBuilder\Widgets\Extras\Code_Highlight::class,
		'video-playlist'    => \OpenBuilder\Widgets\Extras\Video_Playlist::class,
		'progress-tracker'  => \OpenBuilder\Widgets\Extras\Progress_Tracker::class,
		'facebook-button'   => \OpenBuilder\Widgets\Extras\Facebook_Button::class,
		'facebook-comments' => \OpenBuilder\Widgets\Extras\Facebook_Comments::class,
		'facebook-embed'    => \OpenBuilder\Widgets\Extras\Facebook_Embed::class,
		'facebook-page'     => \OpenBuilder\Widgets\Extras\Facebook_Page::class,
		'paypal-button'     => \OpenBuilder\Widgets\Extras\Paypal_Button::class,
		'stripe-button'     => \OpenBuilder\Widgets\Extras\Stripe_Button::class,
	),
	'styles'  => array(
		'widget-lottie'           => $ob_extras_css( 'widget-lottie.css' ),
		'widget-hotspot'          => $ob_extras_css( 'widget-hotspot.css' ),
		'widget-code-highlight'   => $ob_extras_css( 'widget-code-highlight.css' ),
		'widget-video-playlist'   => $ob_extras_css( 'widget-video-playlist.css', true ),
		'widget-progress-tracker' => $ob_extras_css( 'widget-progress-tracker.css' ),
		'widget-social'           => $ob_extras_css( 'widget-social.css' ),
	),
	'scripts' => array(
		'lottie'              => array(
			'file'    => 'lib/lottie/lottie.min.js',
			'deps'    => array( 'jquery' ),
			'version' => '5.6.6',
		),
		'ob-lottie'           => $ob_extras_js( 'extras-lottie.js', array( 'lottie' ) ),
		'ob-hotspot'          => $ob_extras_js( 'extras-hotspot.js' ),
		'ob-code-highlight'   => $ob_extras_js( 'extras-code-highlight.js', array( 'prismjs_core' ) ),
		'ob-video-playlist'   => $ob_extras_js( 'extras-video-playlist.js' ),
		'ob-progress-tracker' => $ob_extras_js( 'extras-progress-tracker.js' ),
		'ob-facebook'         => $ob_extras_js( 'extras-facebook.js' ),
		'ob-payments'         => $ob_extras_js( 'extras-payments.js' ),
	),
	'boot'    => array( \OpenBuilder\Widgets\Extras\Boot::class ),
);
