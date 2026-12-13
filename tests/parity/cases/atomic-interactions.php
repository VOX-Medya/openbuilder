<?php
// Interactions on atomic elements: base triggers (played by Elementor's own
// script in the unlicensed reference) and the add-on triggers and effects.
$s = function ( $value, $type = 'string' ) {
	return array( '$$type' => $type, 'value' => $value );
};
$time = function ( $n, $unit = 'ms' ) use ( $s ) {
	return $s( array( 'size' => $n, 'unit' => $unit ), 'size' );
};
$interaction = function ( $id, $trigger, $effect, $extra = array(), $config = array() ) use ( $s, $time ) {
	$animation = array(
		'effect'        => $s( $effect ),
		'type'          => $s( 'in' ),
		'direction'     => $s( 'bottom' ),
		'timing_config' => $s( array( 'duration' => $time( 800 ), 'delay' => $time( 0 ) ), 'timing-config' ),
		'config'        => $s( $config + array( 'easing' => $s( 'easeIn' ) ), 'config-v2' ),
	) + $extra;
	return $s(
		array(
			'interaction_id' => $s( $id ),
			'trigger'        => $s( $trigger ),
			'animation'      => $s( $animation, 'animation-preset-props' ),
			'breakpoints'    => $s( array( 'excluded' => $s( array(), 'excluded-breakpoints' ) ), 'interaction-breakpoints' ),
		),
		'interaction-item'
	);
};
$heading = function ( $text, $items ) use ( $s ) {
	return array(
		'id'           => ob_id(),
		'elType'       => 'widget',
		'widgetType'   => 'e-heading',
		'settings'     => (object) array( 'title' => $s( $text, 'escaped-html' ) ),
		'elements'     => array(),
		'interactions' => wp_json_encode( array( 'version' => 1, 'items' => $items ) ),
	);
};
$keyframes = $s(
	array(
		$s( array( 'stop' => $s( array( 'size' => 0, 'unit' => '%' ), 'size' ), 'settings' => $s( array( 'opacity' => $s( array( 'size' => 0, 'unit' => '%' ), 'size' ) ), 'keyframe-stop-settings' ) ), 'keyframe-stop' ),
		$s( array( 'stop' => $s( array( 'size' => 100, 'unit' => '%' ), 'size' ), 'settings' => $s( array( 'opacity' => $s( array( 'size' => 100, 'unit' => '%' ), 'size' ) ), 'keyframe-stop-settings' ) ), 'keyframe-stop' ),
	),
	'keyframes'
);
$elements = array(
	array(
		'id'       => ob_id(),
		'elType'   => 'e-div-block',
		'settings' => (object) array(),
		'isInner'  => false,
		'elements' => array(
			$heading( 'Fades in on load', array( $interaction( 'ob-i1', 'load', 'fade' ) ) ),
			$heading( 'Slides in on scroll', array( $interaction( 'ob-i2', 'scrollIn', 'slide', array(), array( 'easing' => $s( 'backOut' ), 'replay' => $s( true, 'boolean' ) ) ) ) ),
			$heading( 'Custom on hover', array( $interaction( 'ob-i3', 'hover', 'custom', array( 'custom_effect' => $s( array( 'keyframes' => $keyframes ), 'custom-effect' ) ), array( 'repeat' => $s( 'times' ), 'times' => $s( 2, 'number' ) ) ) ) ),
			$heading( 'Scales on click', array( $interaction( 'ob-i4', 'click', 'scale' ) ) ),
		),
	),
);

return array(
	'atomic-interactions' => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'placeholder' ) ) ) ) ),
		'after'    => function ( $id ) use ( $elements ) {
			delete_post_meta( $id, 'elementor-interactions-cache' );
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
		},
	),
);
