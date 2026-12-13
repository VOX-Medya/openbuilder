<?php
/**
 * Control entries of the woocommerce-product-upsell widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		108 => array(
			'responsive',
			'heading_text_align',
			array(
				'label'                => __( 'Heading text align', 'openbuilder' ),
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
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'end',
					'right' => 'start',
				),
				'selectors'            => array( '{{WRAPPER}}.elementor-wc-products .products > h2' => 'text-align: {{VALUE}}' ),
				'condition'            => array( 'show_heading!' => '' ),
			),
		),
	),
	'rtl-markup' => array(
		108 => array(
			'responsive',
			'heading_text_align',
			array(
				'label'                => __( 'Heading text align', 'openbuilder' ),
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
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => 'end',
					'right' => 'start',
				),
				'selectors'            => array( '{{WRAPPER}}.elementor-wc-products .products > h2' => 'text-align: {{VALUE}}' ),
				'condition'            => array( 'show_heading!' => '' ),
			),
		),
	),
);
