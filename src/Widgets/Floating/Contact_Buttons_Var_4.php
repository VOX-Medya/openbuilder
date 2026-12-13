<?php
/**
 * Floating contact buttons: Vertical Links.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Vertical Links variant (contact-buttons-var-4).
 */
class Contact_Buttons_Var_4 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-4';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Vertical Links', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_4::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'style.has_platform_colors'                            => false,
			'content.chat_button_section.section_name'             => __( 'Menu Button', 'openbuilder' ),
			'content.chat_button_section.has_platform'             => false,
			'content.chat_button_section.has_icon'                 => true,
			'content.chat_button_section.icon_default'             => array(
				'value'   => 'fas fa-ellipsis-v',
				'library' => 'fa-solid',
			),
			'content.chat_button_section.has_notification_dot'     => false,
			'content.chat_button_section.has_active_tab'           => true,
			'content.chat_button_section.chat_aria_label'          => Config::text( 'Links' ),
			'content.contact_section.platform.group-1'             => static::platforms(),
			'content.contact_section.default'                      => static::contacts( array( Networks::WHATSAPP, Networks::MESSENGER, Networks::EMAIL, Networks::TELEPHONE ) ),
			'content.contact_section.has_cta_text'                 => false,
			'content.contact_section.repeater.has_tooltip'         => true,
			'content.contact_section.repeater.tooltip_label'       => __( 'Tooltip', 'openbuilder' ),
			'content.contact_section.platform.limit'               => null,
			'content.contact_section.has_accessible_name'          => false,
			'style.contact_section.has_buttons_heading'            => false,
			'style.contact_section.has_buttons_size'               => false,
			'style.contact_section.has_box_shadow'                 => true,
			'style.contact_section.has_buttons_spacing'            => true,
			'style.contact_section.has_hover_animation'            => false,
			'style.contact_section.has_chat_box_animation'         => true,
			'style.send_button_section.has_typography'             => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_chat_button_section();
		$this->add_contact_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_chat_button_section();
		$this->add_style_contact_section();
	}
}
