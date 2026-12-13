<?php
/**
 * Controls of the Code Highlight widget, in registration order.
 *
 * Control IDs, defaults, selectors and conditions follow the saved data
 * format, so existing pages keep their look.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	array( 'section', 'section_content', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
	array(
		'control',
		'language',
		array(
			'label'    => __( 'Language', 'openbuilder' ),
			'type'     => 'select2',
			'multiple' => false,
			'options'  => array(
				'markup'        => __( 'Markup', 'openbuilder' ),
				'html'          => __( 'HTML', 'openbuilder' ),
				'css'           => __( 'CSS', 'openbuilder' ),
				'sass'          => __( 'Sass', 'openbuilder' ),
				'scss'          => __( 'SCSS', 'openbuilder' ),
				'less'          => __( 'Less', 'openbuilder' ),
				'javascript'    => __( 'JavaScript', 'openbuilder' ),
				'typescript'    => __( 'TypeScript', 'openbuilder' ),
				'jsx'           => __( 'JSX', 'openbuilder' ),
				'tsx'           => __( 'TSX', 'openbuilder' ),
				'php'           => __( 'PHP', 'openbuilder' ),
				'ruby'          => __( 'Ruby', 'openbuilder' ),
				'json'          => __( 'JSON', 'openbuilder' ),
				'http'          => __( 'HTTP', 'openbuilder' ),
				'xml'           => __( 'XML', 'openbuilder' ),
				'svg'           => __( 'SVG', 'openbuilder' ),
				'rust'          => __( 'Rust', 'openbuilder' ),
				'csharp'        => __( 'C#', 'openbuilder' ),
				'dart'          => __( 'Dart', 'openbuilder' ),
				'git'           => __( 'Git', 'openbuilder' ),
				'java'          => __( 'Java', 'openbuilder' ),
				'sql'           => __( 'SQL', 'openbuilder' ),
				'go'            => __( 'Go', 'openbuilder' ),
				'kotlin'        => __( 'Kotlin', 'openbuilder' ),
				'julia'         => __( 'Julia', 'openbuilder' ),
				'python'        => __( 'Python', 'openbuilder' ),
				'swift'         => __( 'Swift', 'openbuilder' ),
				'bash'          => __( 'Bash', 'openbuilder' ),
				'scala'         => __( 'Scala', 'openbuilder' ),
				'haskell'       => __( 'Haskell', 'openbuilder' ),
				'perl'          => __( 'Perl', 'openbuilder' ),
				'objectivec'    => __( 'Objective-C', 'openbuilder' ),
				'visual-basic,' => __( 'Visual Basic', 'openbuilder' ),
				'r'             => __( 'R', 'openbuilder' ),
				'c'             => __( 'C', 'openbuilder' ),
				'cpp'           => __( 'C++', 'openbuilder' ),
				'aspnet'        => __( 'ASP.NET', 'openbuilder' ),
			),
			'default'  => 'javascript',
		),
	),
	array(
		'control',
		'code',
		array(
			'label'   => __( 'Code', 'openbuilder' ),
			'type'    => 'code',
			'default' => 'console.log( \'Code is Poetry\' );',
			'dynamic' => array(
				'active'     => true,
				'categories' => array( 'text' ),
			),
		),
	),
	array(
		'control',
		'line_numbers',
		array(
			'label'        => __( 'Line numbers', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'line-numbers',
			'default'      => 'line-numbers',
		),
	),
	array(
		'control',
		'copy_to_clipboard',
		array(
			'label'        => __( 'Copy to clipboard', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'copy-to-clipboard',
			'default'      => 'copy-to-clipboard',
		),
	),
	array(
		'control',
		'highlight_lines',
		array(
			'label'   => __( 'Highlight lines', 'openbuilder' ),
			'type'    => 'text',
			'default' => '',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'word_wrap',
		array(
			'label'        => __( 'Word wrap', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'word-wrap',
			'default'      => '',
		),
	),
	array(
		'control',
		'theme',
		array(
			'label'     => __( 'Theme', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'default',
			'options'   => array(
				'default'        => __( 'Default', 'openbuilder' ),
				'dark'           => __( 'Dark', 'openbuilder' ),
				'okaidia'        => __( 'Okaidia', 'openbuilder' ),
				'solarizedlight' => __( 'Solarized Light', 'openbuilder' ),
				'tomorrow'       => __( 'Tomorrow', 'openbuilder' ),
				'twilight'       => __( 'Twilight', 'openbuilder' ),
			),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'height',
		array(
			'label'      => __( 'Height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 115,
					'max' => 1000,
				),
				'em'  => array(
					'min' => 6,
					'max' => 50,
				),
				'rem' => array(
					'min' => 6,
					'max' => 50,
				),
			),
			'selectors'  => array( '{{WRAPPER}} .highlight-height' => 'height: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'font_size',
		array(
			'label'      => __( 'Font size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 200,
				),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
				'vw'  => array(
					'min'  => 0.1,
					'max'  => 10,
					'step' => 0.1,
				),
			),
			'selectors'  => array(
				'{{WRAPPER}} pre, {{WRAPPER}} code, {{WRAPPER}} .line-numbers .line-numbers-rows' => 'font-size: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
);
