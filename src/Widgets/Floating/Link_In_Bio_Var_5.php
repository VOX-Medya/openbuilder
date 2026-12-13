<?php
/**
 * Link in bio: Services.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Services variant (link-in-bio-var-5).
 */
class Link_In_Bio_Var_5 extends Link_In_Bio_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'link-in-bio-var-5';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Services', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.cta_section.cta_has_image'                          => true,
			'content.bio_section.description.default'                    => '',
			'content.identity_section.identity_image_style.default'      => 'cover',
			'content.cta_section.cta_repeater_defaults'                  => static::ctas( array( 'Get Healthy', 'Top Recipes', 'Meal Prep', 'Resources' ) ),
			'style.cta_section.has_link_type'                            => false,
			'style.cta_section.has_corners'                              => false,
			'style.cta_section.has_padding'                              => false,
		) + static::unconditional_border();
	}
}
