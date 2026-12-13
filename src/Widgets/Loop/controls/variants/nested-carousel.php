<?php
/**
 * Control entries of the nested-carousel widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		14 => array(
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
		45 => array(
			'responsive',
			'content_padding',
			array(
				'label'      => __( 'Content padding', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} .swiper-slide ) > .e-con' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}};',
					':where( [data-core-v316-plus="true"] .elementor-element.elementor-widget-n-carousel .swiper-slide ) > .e-con' => '--padding-block-start: {{TOP}}{{UNIT}}; --padding-inline-end: {{LEFT}}{{UNIT}}; --padding-block-end: {{BOTTOM}}{{UNIT}}; --padding-inline-start: {{RIGHT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		83 => array(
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
					'start'  => '--e-n-carousel-dots-horizontal-position:0px;--e-n-carousel-dots-horizontal-transform:0%;',
					'center' => '--e-n-carousel-dots-horizontal-position:50%;--e-n-carousel-dots-horizontal-transform:-50%;',
					'end'    => '--e-n-carousel-dots-horizontal-position:100%;--e-n-carousel-dots-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'dots_custom_position' => 'yes',
					'pagination'           => 'bullets',
				),
			),
		),
		95 => array(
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
					'start'  => '--e-n-carousel-fraction-horizontal-position:0px;--e-n-carousel-fraction-horizontal-transform:0%;',
					'center' => '--e-n-carousel-fraction-horizontal-position:50%;--e-n-carousel-fraction-horizontal-transform:-50%;',
					'end'    => '--e-n-carousel-fraction-horizontal-position:100%;--e-n-carousel-fraction-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'fraction_custom_position' => 'yes',
					'pagination'               => 'fraction',
				),
			),
		),
	),
	'rtl-markup' => array(
		14 => array(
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
		45 => array(
			'responsive',
			'content_padding',
			array(
				'label'      => __( 'Content padding', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} .swiper-slide ) > .e-con' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}};',
					':where( [data-core-v316-plus="true"] .elementor-element.elementor-widget-n-carousel .swiper-slide ) > .e-con' => '--padding-block-start: {{TOP}}{{UNIT}}; --padding-inline-end: {{LEFT}}{{UNIT}}; --padding-block-end: {{BOTTOM}}{{UNIT}}; --padding-inline-start: {{RIGHT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		83 => array(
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
					'start'  => '--e-n-carousel-dots-horizontal-position:0px;--e-n-carousel-dots-horizontal-transform:0%;',
					'center' => '--e-n-carousel-dots-horizontal-position:50%;--e-n-carousel-dots-horizontal-transform:-50%;',
					'end'    => '--e-n-carousel-dots-horizontal-position:100%;--e-n-carousel-dots-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'dots_custom_position' => 'yes',
					'pagination'           => 'bullets',
				),
			),
		),
		95 => array(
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
					'start'  => '--e-n-carousel-fraction-horizontal-position:0px;--e-n-carousel-fraction-horizontal-transform:0%;',
					'center' => '--e-n-carousel-fraction-horizontal-position:50%;--e-n-carousel-fraction-horizontal-transform:-50%;',
					'end'    => '--e-n-carousel-fraction-horizontal-position:100%;--e-n-carousel-fraction-horizontal-transform:-100%;',
				),
				'condition'            => array(
					'fraction_custom_position' => 'yes',
					'pagination'               => 'fraction',
				),
			),
		),
	),
);
