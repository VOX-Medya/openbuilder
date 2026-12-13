<?php
/**
 * Control entries of the woocommerce-my-account widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		3 => array(
			'control',
			'tabs_position',
			array(
				'label'                => __( 'Tabs position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
					'stretch' => array(
						'title' => __( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-align-stretch-h',
					),
				),
				'condition'            => array( 'tabs_layout' => 'horizontal' ),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'start'   => '--tabs-container-justify-content: flex-start; --tab-width: auto',
					'center'  => '--tabs-container-justify-content: center; --tab-width: auto',
					'end'     => '--tabs-container-justify-content: flex-end; --tab-width: auto',
					'stretch' => '--tabs-container-justify-content: space-between; --tab-width: 100%',
				),
			),
		),
	),
	'rtl-markup' => array(
		3 => array(
			'control',
			'tabs_position',
			array(
				'label'                => __( 'Tabs position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
					'stretch' => array(
						'title' => __( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-align-stretch-h',
					),
				),
				'condition'            => array( 'tabs_layout' => 'horizontal' ),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'start'   => '--tabs-container-justify-content: flex-start; --tab-width: auto',
					'center'  => '--tabs-container-justify-content: center; --tab-width: auto',
					'end'     => '--tabs-container-justify-content: flex-end; --tab-width: auto',
					'stretch' => '--tabs-container-justify-content: space-between; --tab-width: 100%',
				),
			),
		),
	),
);
