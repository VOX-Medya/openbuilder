<?php
/**
 * Link in bio: Classic.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic variant (link-in-bio-var-2).
 */
class Link_In_Bio_Var_2 extends Link_In_Bio_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'link-in-bio-var-2';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Classic', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.bio_section.description.default'                => '',
			'content.identity_section.has_heading_text'              => __( 'Profile', 'openbuilder' ),
			'content.identity_section.has_profile_image_controls'    => true,
			'content.identity_section.identity_image_style'          => false,
			'content.cta_section.cta_repeater_defaults'              => static::ctas( array( 'Get Healthy', 'Top 10 Recipes', 'Meal Prep' ) ),
			'style.cta_section.has_corners.default'                  => 'sharp',
			'style.identity_section.has_profile_image_shape'         => false,
			'style.identity_section.profile_image_max'               => 200,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_identity_controls(): void {
		$this->apply_spec( $this->load_spec( 'lib2-style-identity' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		( new Render\Icons_Below_Cta( $this ) )->render();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_identity_section();
		$this->add_bio_section();
		$this->add_cta_controls();
		$this->add_icons_controls();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_identity_controls();
		$this->add_style_bio_controls();
		$this->add_style_cta_section();
		$this->add_style_icons_controls();
		$this->add_style_background_controls();
	}
}
