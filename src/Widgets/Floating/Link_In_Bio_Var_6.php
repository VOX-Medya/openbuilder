<?php
/**
 * Link in bio: Portfolio Bio.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portfolio Bio variant (link-in-bio-var-6).
 */
class Link_In_Bio_Var_6 extends Link_In_Bio_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'link-in-bio-var-6';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Portfolio Bio', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.cta_section'         => array(),
			'content.image_links_section' => array(
				'images_max'               => 0,
				'images_repeater_defaults' => array( array(), array(), array(), array() ),
			),
			'style.cta_section'           => false,
			'style.image_links_section'   => array(
				'has_border_control' => array(
					'prefix'            => 'image_links',
					'show_border_args'  => array( 'label' => __( 'Image border', 'openbuilder' ) ),
					'border_width_args' => array(
						'selectors' => array( '{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-image-links-border-width: {{SIZE}}{{UNIT}}' ),
					),
					'border_color_args' => array(
						'selectors' => array( '{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-image-links-border-color: {{VALUE}}' ),
					),
				),
			),
		);
	}
}
