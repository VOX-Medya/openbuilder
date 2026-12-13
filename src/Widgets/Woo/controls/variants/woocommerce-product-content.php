<?php
/**
 * Control entries of the woocommerce-product-content widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		1 => array(
			'responsive',
			'align',
			array(
				'label'                => __( 'Align', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Justify', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'end',
					'right' => 'start',
				),
				'selectors'            => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
			),
		),
	),
	'rtl-markup' => array(
		1 => array(
			'responsive',
			'align',
			array(
				'label'                => __( 'Align', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Justify', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'end',
					'right' => 'start',
				),
				'selectors'            => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
			),
		),
	),
);
