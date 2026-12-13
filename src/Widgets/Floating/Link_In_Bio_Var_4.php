<?php
/**
 * Link in bio: Links.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Links variant (link-in-bio-var-4).
 */
class Link_In_Bio_Var_4 extends Link_In_Bio_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'link-in-bio-var-4';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Links', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.bio_section.title.default'                  => '',
			'content.identity_section.identity_image_style'      => false,
			'content.identity_section.has_heading_text'          => __( 'Profile', 'openbuilder' ),
			'style.cta_section.has_link_type'                    => false,
			'style.cta_section.has_corners'                      => false,
			'style.cta_section.has_padding'                      => false,
			'style.cta_section.has_dividers'                     => true,
			'style.cta_section.has_border_control'               => false,
			'style.cta_section.has_background_control'           => false,
			'style.cta_section.has_cta_control_text'             => __( 'Links', 'openbuilder' ),
			'style.border_section.field_options'                 => array(
				'image' => array( 'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ),
			),
			'content.cta_section.cta_repeater_defaults'          => static::ctas( array( 'Get Healthy', 'Top 10 Recipes', 'Meal Prep', 'Healthful Resources' ) ),
		);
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
