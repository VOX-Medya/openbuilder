<?php
// Code highlight widget cases.
return array(
	'code-highlight-default' => array( 'elements' => array( ob_c( array( ob_w( 'code-highlight' ) ) ) ) ),
	'code-highlight-options' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'code-highlight', array( 'language' => 'php', 'code' => "<?php\necho '<b>x</b>' & \"y\";\n", 'line_numbers' => '', 'copy_to_clipboard' => '', 'highlight_lines' => '1-2', 'word_wrap' => 'word-wrap', 'theme' => 'okaidia' ) ),
					ob_w( 'code-highlight', array( 'language' => 'css', 'code' => '.a { color: red; }', 'theme' => 'twilight', 'height' => array( 'unit' => 'px', 'size' => 300 ), 'height_mobile' => array( 'unit' => 'vh', 'size' => 40 ), 'font_size' => array( 'unit' => 'px', 'size' => 14 ) ) ),
					ob_w( 'code-highlight', array( 'code' => '' ) ),
				)
			),
		),
	),
);
