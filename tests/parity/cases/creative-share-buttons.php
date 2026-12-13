<?php
// Share buttons widget cases.
$all = array();
foreach ( array( 'facebook', 'twitter', 'linkedin', 'pinterest', 'reddit', 'vk', 'odnoklassniki', 'tumblr', 'digg', 'skype', 'stumbleupon', 'mix', 'telegram', 'pocket', 'xing', 'whatsapp', 'email', 'print', 'x-twitter', 'threads', 'gone-network' ) as $i => $n ) {
	$all[] = array( '_id' => 'sb' . $i, 'button' => $n );
}
return array(
	'share-buttons-default'  => array( 'elements' => array( ob_c( array( ob_w( 'share-buttons' ) ) ) ) ),
	'share-buttons-networks' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'share-buttons', array( 'share_buttons' => $all, 'skin' => 'framed', 'shape' => 'circle', 'columns' => '3', 'columns_mobile' => '1', 'alignment' => 'center' ) ),
					ob_w( 'share-buttons', array( 'share_buttons' => array( array( '_id' => 'one', 'button' => 'email', 'text' => 'Mail <b>it</b>' ) ), 'view' => 'text', 'share_url_type' => 'custom', 'share_url' => array( 'url' => 'https://example.com/shared' ) ) ),
					ob_w( 'share-buttons', array( 'view' => 'icon', 'show_label' => '', 'skin' => 'minimal', 'shape' => 'rounded' ) ),
					ob_w( 'share-buttons', array( 'share_buttons' => array() ) ),
				)
			),
		),
	),
	'share-buttons-style'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'share-buttons', array( 'column_gap' => array( 'unit' => 'px', 'size' => 20 ), 'row_gap' => array( 'unit' => 'px', 'size' => 15 ), 'button_size' => array( 'unit' => 'px', 'size' => 1.2 ), 'icon_size' => array( 'unit' => 'em', 'size' => 2 ), 'button_height' => array( 'unit' => 'em', 'size' => 4 ), 'border_size' => array( 'unit' => 'px', 'size' => 3 ), 'color_source' => 'custom', 'primary_color' => '#ff0000', 'secondary_color' => '#ffffff', 'primary_color_hover' => '#00ff00', 'typography_typography' => 'custom', 'typography_font_size' => array( 'unit' => 'px', 'size' => 18 ), 'text_padding' => array( 'unit' => 'px', 'size' => 10 ) ) ),
				)
			),
		),
	),
);
