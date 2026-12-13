<?php
/**
 * Link in bio: Business Card.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Business Card variant (link-in-bio-var-7).
 */
class Link_In_Bio_Var_7 extends Link_In_Bio_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'link-in-bio-var-7';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Business Card', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_configuration() {
		$config = parent::get_configuration();
		$config['content']['icon_section']['platform']['group-1'][] = Networks::URL;
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		$icons = array(
			Networks::TELEPHONE => 'Call',
			Networks::EMAIL     => 'Email',
			Networks::WHATSAPP  => 'WhatsApp',
			Networks::INSTAGRAM => 'Instagram',
			Networks::LINKEDIN  => 'LinkedIn',
			Networks::BEHANCE   => 'Behance',
		);
		$rows  = array();
		foreach ( $icons as $platform => $text ) {
			$rows[] = array(
				'icon_platform' => $platform,
				'icon_text'     => $text,
			);
		}

		return array(
			'content.identity_section.identity_image_style'          => false,
			'content.identity_section.has_profile_image_controls'    => true,
			'content.identity_section.has_heading_text'              => __( 'Profile', 'openbuilder' ),
			'content.bio_section.description.default'                => Config::text( 'I combine my love of food and storytelling to create beautiful photos.' ),
			'content.icon_section.platform.limit'                    => 0,
			'content.icon_section.default'                           => $rows,
			'content.icon_section.has_text'                          => true,
			'content.bio_section.has_about_field'                    => true,
			'content.bio_section.description.position'               => 'bottom',
			'style.identity_section.has_profile_image_shape'         => false,
			'style.cta_section.has_link_type'                        => false,
			'style.cta_section.has_corners.default'                  => 'round',
			'style.cta_section.has_padding'                          => true,
			'style.cta_section.has_border_control.label'             => __( 'Image border', 'openbuilder' ),
			'style.cta_section.has_border_control.show_border_args'  => array(),
			'style.cta_section.has_border_control.border_width_args' => array(),
			'style.cta_section.has_border_control.border_color_args' => array(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description_position() {
		return 'bottom';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		( new Render\Single_Button_Cta( $this ) )->render();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls(): void {
		parent::register_controls();

		$this->start_injection(
			array(
				'type' => 'section',
				'at'   => 'start',
				'of'   => 'icons_section',
			)
		);
		$this->add_icons_per_row_control();
		$this->end_injection();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_cta_controls() {
		$this->apply_spec( $this->load_spec( 'lib7-cta' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_identity_controls(): void {
		$this->apply_spec( $this->load_spec( 'lib7-style-identity' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_bio_controls(): void {
		$this->apply_spec( $this->load_spec( 'lib7-style-bio' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	public function add_style_icons_controls(): void {
		$this->apply_spec( $this->load_spec( 'lib7-style-icons' ), __FUNCTION__ );
	}
}
