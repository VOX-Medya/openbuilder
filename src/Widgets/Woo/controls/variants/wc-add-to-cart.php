<?php
/**
 * Control entries of the wc-add-to-cart widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		11 => array(
			'control',
			'icon_align',
			array(
				'label'                => __( 'Icon align', 'openbuilder' ),
				'type'                 => 'choose',
				'default'              => 'row-reverse',
				'options'              => array(
					'row'         => array(
						'title' => __( 'Row', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'row-reverse' => array(
						'title' => __( 'Row reverse', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'row-reverse',
					'right' => 'row',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
				'condition'            => array(
					'text!'                 => '',
					'selected_icon[value]!' => '',
				),
			),
		),
	),
	'rtl-markup' => array(
		11 => array(
			'control',
			'icon_align',
			array(
				'label'                => __( 'Icon align', 'openbuilder' ),
				'type'                 => 'choose',
				'default'              => 'row-reverse',
				'options'              => array(
					'row'         => array(
						'title' => __( 'Row', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'row-reverse' => array(
						'title' => __( 'Row reverse', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'row-reverse',
					'right' => 'row',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
				'condition'            => array(
					'text!'                 => '',
					'selected_icon[value]!' => '',
				),
			),
		),
	),
);
