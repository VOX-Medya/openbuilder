<?php
/**
 * Floating contact buttons: Quick Access Bar.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quick Access Bar variant (contact-buttons-var-6).
 */
class Contact_Buttons_Var_6 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-6';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Quick Access Bar', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_6::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'style.has_platform_colors'                     => false,
			'content.contact_section.section_name'          => __( 'Contact Buttons', 'openbuilder' ),
			'content.contact_section.has_cta_text'          => false,
			'content.contact_section.platform.limit'        => 4,
			'content.contact_section.platform.min_items'    => 2,
			'content.contact_section.platform.group-1'      => static::platforms( false ),
			'content.contact_section.default'               => static::contacts( array( Networks::TELEPHONE, Networks::EMAIL, Networks::WHATSAPP, Networks::WAZE ) ),
			'style.contact_section.has_buttons_heading'     => true,
			'style.contact_section.buttons_heading_label'   => __( 'Icons', 'openbuilder' ),
			'style.contact_section.has_icon_bg_color'       => false,
			'style.contact_section.has_button_bar'          => true,
			'advanced.horizontal_position_default'          => 'center',
			'style.send_button_section.has_typography'      => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_contact_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_contact_section();
	}
}
