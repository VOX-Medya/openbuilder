<?php
/**
 * Link in bio: Showcase.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Showcase variant (link-in-bio-var-3).
 */
class Link_In_Bio_Var_3 extends Link_In_Bio_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'link-in-bio-var-3';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Showcase', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_configuration() {
		$config = parent::get_configuration();
		array_pop( $config['content']['cta_section']['cta_repeater_defaults'] );
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.cta_section.cta_has_image' => true,
			'style.cta_section.has_link_type'   => false,
			'style.cta_section.has_corners'     => false,
			'style.cta_section.has_padding'     => false,
		) + static::unconditional_border();
	}
}
