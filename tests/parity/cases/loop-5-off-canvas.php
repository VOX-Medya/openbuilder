<?php
// Loop family: off-canvas widget and its link tag. Needs loop-0-content.
$ids = get_option( 'ob_loop_ids' );
$tt  = function ( $term_id ) {
	return (string) get_term( $term_id )->term_taxonomy_id;
};
$panel = function ( $id, $settings, $children ) {
	return array( 'id' => $id, 'elType' => 'widget', 'widgetType' => 'off-canvas', 'settings' => (object) $settings, 'elements' => $children );
};
$inner = function ( $elements, $settings = array( 'content_width' => 'full' ) ) {
	$c            = ob_c( $elements, $settings );
	$c['isInner'] = true;
	return $c;
};

return array(
	'off-canvas-default'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'button', array( 'text' => 'Open menu', '__dynamic__' => array( 'link' => ob_tag( 'off-canvas', array( 'off_canvas' => 'abc1234' ) ) ) ) ),
					$panel( 'abc1234', array(), array( $inner( array( ob_w( 'heading', array( 'title' => 'Inside the panel' ) ) ) ) ) ),
				)
			),
		),
	),
	'off-canvas-settings' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'button', array( 'text' => 'Close', '__dynamic__' => array( 'link' => ob_tag( 'off-canvas', array( 'off_canvas' => 'abc5678', 'action' => 'close' ) ) ) ) ),
					$panel(
						'abc5678',
						array(
							'off_canvas_name'              => 'Side cart',
							'editing_mode'                 => '',
							'horizontal_position'          => 'flex-end',
							'vertical_position'            => 'center',
							'vertical_position_mobile'     => 'flex-end',
							'width'                        => array( 'unit' => 'px', 'size' => 320 ),
							'width_mobile'                 => array( 'unit' => '%', 'size' => 100 ),
							'height'                       => 'fit-content',
							'entrance_animation'           => 'slideInRight',
							'exit_animation'               => 'slideInRight',
							'offcanvas_animation_duration' => array( 'unit' => 'ms', 'size' => 400 ),
							'is_not_close_on_overlay'      => 'yes',
							'prevent_scroll'               => 'yes',
							'wrapper_html_tag'             => 'aside',
							'background_background'        => 'classic',
							'background_color'             => '#ffffff',
							'border_border'                => 'solid',
							'border_width'                 => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '2', 'isLinked' => false ),
							'border_radius'                => array( 'unit' => 'px', 'top' => '8', 'right' => '0', 'bottom' => '0', 'left' => '8', 'isLinked' => false ),
							'has_overlay'                  => 'yes',
							'overlay_background_background' => 'classic',
							'overlay_background_color'     => 'rgba(0,0,0,0.5)',
						),
						array( $inner( array( ob_w( 'text-editor', array( 'editor' => '<p>Panel text</p>' ) ) ), array( 'content_width' => 'full', 'padding' => array( 'unit' => 'px', 'top' => '30', 'right' => '20', 'bottom' => '30', 'left' => '20', 'isLinked' => false ) ) ) )
					),
				)
			),
		),
	),
	'off-canvas-in-loop'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'loop-grid',
						array(
							'template_id'                 => (string) $ids['tpl']['offcanvas'],
							'posts_per_page'              => 2,
							'post_query_include'          => array( 'terms' ),
							'post_query_include_term_ids' => array( $tt( $ids['a'] ) ),
						)
					),
				)
			),
		),
	),
);
