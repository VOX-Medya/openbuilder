<?php
// Blockquote widget cases.
return array(
	'blockquote-default' => array( 'elements' => array( ob_c( array( ob_w( 'blockquote' ) ) ) ) ),
	'blockquote-skins'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'blockquote', array( 'blockquote_skin' => 'quotation', 'tweet_button_view' => 'icon', 'tweet_button_skin' => 'bubble', 'user_name' => '@someone', 'url_type' => 'custom', 'url' => 'https://example.com/a?b=1', 'alignment' => 'center', 'alignment_mobile' => 'right' ) ),
					ob_w( 'blockquote', array( 'blockquote_skin' => 'boxed', 'tweet_button_view' => 'text', 'tweet_button_skin' => 'link', 'tweet_button_label' => 'Share it', 'url_type' => 'none', 'box_background_color' => '#eeeeee', 'box_padding' => array( 'unit' => 'px', 'top' => '10', 'right' => '20', 'bottom' => '10', 'left' => '20', 'isLinked' => false ), 'box_border_border' => 'solid', 'box_border_width' => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ), 'box_background_color_hover' => '#dddddd' ) ),
					ob_w( 'blockquote', array( 'blockquote_skin' => 'clean', 'tweet_button' => '', 'author_name' => '', 'blockquote_content' => 'Only <strong>content</strong> here.' ) ),
					ob_w( 'blockquote', array( 'blockquote_content' => '', 'author_name' => '', 'tweet_button' => '' ) ),
				)
			),
		),
	),
	'blockquote-style'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'blockquote', array( 'content_text_color' => '#333333', 'content_typography_typography' => 'custom', 'content_typography_font_size' => array( 'unit' => 'px', 'size' => 22 ), 'content_typography_font_size_tablet' => array( 'unit' => 'px', 'size' => 18 ), 'content_gap' => array( 'unit' => 'px', 'size' => 12 ), 'author_text_color' => '#990000', 'button_size' => array( 'unit' => 'px', 'size' => 14 ), 'button_border_radius' => array( 'unit' => 'px', 'size' => 4 ), 'button_background_color' => '#111111', 'button_text_color_hover' => '#ffffff', 'border_color' => '#00ff00', 'border_width' => array( 'unit' => 'px', 'size' => 5 ), 'border_gap' => array( 'unit' => 'px', 'size' => 15 ), 'border_vertical_padding' => array( 'unit' => 'px', 'size' => 8 ), 'quote_text_color' => '#123456' ) ),
				)
			),
		),
	),
);
