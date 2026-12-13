<?php
/**
 * Control entries of the loop-carousel widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		19 => array(
			'control',
			'direction',
			array(
				'label'   => __( 'Direction', 'openbuilder' ),
				'type'    => 'select',
				'default' => 'rtl',
				'options' => array(
					'ltr' => __( 'Ltr', 'openbuilder' ),
					'rtl' => __( 'Rtl', 'openbuilder' ),
				),
			),
		),
		84 => array(
			'responsive',
			'dots_horizontal_position',
			array(
				'label'                => __( 'Dots horizontal position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'default'              => 'center',
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'start'  => '--dots-horizontal-position:0px;--dots-horizontal-transform:0%;',
					'center' => '--dots-horizontal-position:50%;--dots-horizontal-transform:-50%;',
					'end'    => '--dots-horizontal-position:100%;--dots-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'dots_custom_position' => 'yes',
					'pagination'           => 'bullets',
				),
			),
		),
		96 => array(
			'responsive',
			'fraction_horizontal_position',
			array(
				'label'                => __( 'Fraction horizontal position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'default'              => 'center',
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'start'  => '--fraction-horizontal-position:0px;--fraction-horizontal-transform:0%;',
					'center' => '--fraction-horizontal-position:50%;--fraction-horizontal-transform:-50%;',
					'end'    => '--fraction-horizontal-position:100%;--fraction-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'fraction_custom_position' => 'yes',
					'pagination'               => 'fraction',
				),
			),
		),
	),
	'rtl-markup' => array(
		19 => array(
			'control',
			'direction',
			array(
				'label'   => __( 'Direction', 'openbuilder' ),
				'type'    => 'select',
				'default' => 'rtl',
				'options' => array(
					'ltr' => __( 'Ltr', 'openbuilder' ),
					'rtl' => __( 'Rtl', 'openbuilder' ),
				),
			),
		),
		84 => array(
			'responsive',
			'dots_horizontal_position',
			array(
				'label'                => __( 'Dots horizontal position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'default'              => 'center',
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'start'  => '--dots-horizontal-position:0px;--dots-horizontal-transform:0%;',
					'center' => '--dots-horizontal-position:50%;--dots-horizontal-transform:-50%;',
					'end'    => '--dots-horizontal-position:100%;--dots-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'dots_custom_position' => 'yes',
					'pagination'           => 'bullets',
				),
			),
		),
		96 => array(
			'responsive',
			'fraction_horizontal_position',
			array(
				'label'                => __( 'Fraction horizontal position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'default'              => 'center',
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'start'  => '--fraction-horizontal-position:0px;--fraction-horizontal-transform:0%;',
					'center' => '--fraction-horizontal-position:50%;--fraction-horizontal-transform:-50%;',
					'end'    => '--fraction-horizontal-position:100%;--fraction-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'fraction_custom_position' => 'yes',
					'pagination'               => 'fraction',
				),
			),
		),
	),
);
