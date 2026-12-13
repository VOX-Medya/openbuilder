<?php
// Atomic carousel (e-carousel). The add-on registers it only with a licence
// that has the feature, so the unlicensed reference renders nothing here.
$s = function ( $value, $type = 'string' ) {
	return array( '$$type' => $type, 'value' => $value );
};
$node = function ( $type, $children = array(), $settings = array(), $styles = null ) {
	$el = array( 'id' => ob_id(), 'elType' => $type, 'settings' => (object) $settings, 'elements' => $children, 'isInner' => false );
	if ( $styles ) {
		$class                     = 'e-' . $el['id'] . '-local';
		$el['settings']            = (object) ( (array) $settings + array( 'classes' => array( '$$type' => 'classes', 'value' => array( $class ) ) ) );
		$el['styles']              = array( $class => array( 'id' => $class, 'label' => 'local', 'type' => 'class', 'variants' => array( array( 'meta' => array( 'breakpoint' => 'desktop', 'state' => null ), 'props' => $styles, 'custom_css' => null ) ) ) );
	}
	return $el;
};
$text = function ( $t ) use ( $s ) {
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => 'e-heading', 'settings' => (object) array( 'title' => $s( $t, 'escaped-html' ) ), 'elements' => array() );
};
$icon = function ( $name ) use ( $s ) {
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => 'e-svg', 'settings' => (object) array( 'svg' => $s( array( 'value' => $s( 'fa-solid fa-' . $name ), 'library' => $s( 'fa-solid' ) ), 'icon' ) ), 'elements' => array() );
};
$carousel = function ( $settings = array(), $extra = array(), $slides = 4 ) use ( $node, $text, $icon ) {
	$items = array();
	for ( $i = 1; $i <= $slides; $i++ ) {
		$items[] = $node( 'e-carousel-slide', array( $text( 'Slide ' . $i ) ) );
	}
	$children = array(
		$node( 'e-carousel-viewport', array( $node( 'e-carousel-container', $items ) ) ),
		$node( 'e-carousel-arrow-prev', array( $icon( 'chevron-left' ) ) ),
		$node( 'e-carousel-arrow-next', array( $icon( 'chevron-right' ) ) ),
		$node( 'e-carousel-pagination', array( $node( 'e-carousel-dot' ) ) ),
	);
	return $node( 'e-carousel', array_merge( $children, $extra ), $settings );
};

// Elements the reference does not register are dropped on save, so the
// saved data is written as the editor stores it.
$raw = function ( $elements ) {
	return array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'placeholder' ) ) ) ) ),
		'after'    => function ( $id ) use ( $elements ) {
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
		},
	);
};

return array(
	'atomic-carousel-default'  => $raw( array( $carousel() ) ),
	'atomic-carousel-settings' => $raw(
		array(
			$carousel(
				array(
					'carousel_name'        => $s( 'Team "photos"' ),
					'transition_type'      => $s( 'fade' ),
					'loop'                 => $s( true, 'boolean' ),
					'equal_height'         => $s( false, 'boolean' ),
					'autoplay'             => $s( true, 'boolean' ),
					'autoplay_delay'       => $s( 3000, 'number' ),
					'show_autoplay_button' => $s( true, 'boolean' ),
					'autoplay_state'       => $s( 'paused' ),
				),
				array( $node( 'e-carousel-autoplay-controls', array( $node( 'e-carousel-autoplay-play', array( $icon( 'play' ) ) ) ) ) ),
				3
			),
			$carousel(
				array(
					'slides_per_view'  => $s( array( 'desktop' => $s( 4, 'number' ), 'tablet' => $s( 2, 'number' ), 'mobile' => $s( 1, 'number' ) ), 'responsive' ),
					'slides_to_scroll' => $s( 2, 'number' ),
					'transition_type'  => $s( 'none' ),
					'_cssid'           => $s( 'my-carousel' ),
				),
				array(),
				6
			),
		),
	),
);
