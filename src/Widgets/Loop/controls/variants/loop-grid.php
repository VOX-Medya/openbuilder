<?php
/**
 * Control entries of the loop-grid widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		20 => array(
			'control',
			'pagination_align',
			array(
				'label'                => __( 'Pagination align', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'center',
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'end',
					'right' => 'start',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-pagination' => 'text-align: {{VALUE}};' ),
				'condition'            => array(
					'pagination_type!' => array( 'load_more_on_click', 'load_more_infinite_scroll', '' ),
				),
			),
		),
		31 => array(
			'control',
			'icon_align',
			array(
				'label'                => __( 'Icon Position', 'openbuilder' ),
				'type'                 => 'choose',
				'default'              => 'row-reverse',
				'options'              => array(
					'row'         => array(
						'title' => __( 'Row', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'row-reverse' => array(
						'title' => __( 'Row reverse', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'selectors_dictionary' => array(
					'left'  => 'row-reverse',
					'right' => 'row',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
				'condition'            => array(
					'pagination_type'       => 'load_more_on_click',
					'text!'                 => '',
					'selected_icon[value]!' => '',
				),
			),
		),
		62 => array(
			'responsive',
			'content_align',
			array(
				'label'     => __( 'Content align', 'openbuilder' ),
				'type'      => 'choose',
				'options'   => array(
					'start'         => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'center'        => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'           => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'space-between' => array(
						'title' => __( 'Space between', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'justify-content: {{VALUE}};',
				),
				'condition' => array(
					'pagination_type' => 'load_more_on_click',
					'align'           => 'justify',
				),
			),
		),
	),
	'rtl-markup' => array(
		20 => array(
			'control',
			'pagination_align',
			array(
				'label'                => __( 'Pagination align', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'center',
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'end',
					'right' => 'start',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-pagination' => 'text-align: {{VALUE}};' ),
				'condition'            => array(
					'pagination_type!' => array( 'load_more_on_click', 'load_more_infinite_scroll', '' ),
				),
			),
		),
		31 => array(
			'control',
			'icon_align',
			array(
				'label'                => __( 'Icon Position', 'openbuilder' ),
				'type'                 => 'choose',
				'default'              => 'row-reverse',
				'options'              => array(
					'row'         => array(
						'title' => __( 'Row', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'row-reverse' => array(
						'title' => __( 'Row reverse', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'selectors_dictionary' => array(
					'left'  => 'row-reverse',
					'right' => 'row',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
				'condition'            => array(
					'pagination_type'       => 'load_more_on_click',
					'text!'                 => '',
					'selected_icon[value]!' => '',
				),
			),
		),
		62 => array(
			'responsive',
			'content_align',
			array(
				'label'     => __( 'Content align', 'openbuilder' ),
				'type'      => 'choose',
				'options'   => array(
					'start'         => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'center'        => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'           => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'space-between' => array(
						'title' => __( 'Space between', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'justify-content: {{VALUE}};',
				),
				'condition' => array(
					'pagination_type' => 'load_more_on_click',
					'align'           => 'justify',
				),
			),
		),
	),
);
