<?php
/**
 * Control entries of the woocommerce-menu-cart widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		60 => array(
			'control',
			'toggle_icon_position',
			array(
				'label'     => __( 'Toggle icon position', 'openbuilder' ),
				'type'      => 'choose',
				'options'   => array(
					'row-reverse' => array(
						'title' => __( 'Row reverse', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'row'         => array(
						'title' => __( 'Row', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button' => 'flex-direction: {{VALUE}};',
				),
				'condition' => array( 'show_subtotal!' => '' ),
			),
		),
	),
	'rtl-markup' => array(
		60 => array(
			'control',
			'toggle_icon_position',
			array(
				'label'     => __( 'Toggle icon position', 'openbuilder' ),
				'type'      => 'choose',
				'options'   => array(
					'row-reverse' => array(
						'title' => __( 'Row reverse', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'row'         => array(
						'title' => __( 'Row', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button' => 'flex-direction: {{VALUE}};',
				),
				'condition' => array( 'show_subtotal!' => '' ),
			),
		),
	),
);
