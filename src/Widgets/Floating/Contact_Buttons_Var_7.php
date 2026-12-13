<?php
/**
 * Floating contact buttons: Mobile Bar.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mobile Bar variant (contact-buttons-var-7).
 */
class Contact_Buttons_Var_7 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-7';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Mobile Bar', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_7::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.chat_button_section.has_notification_dot'   => false,
			'content.chat_button_section.platform.group'         => static::platforms(),
			'content.chat_button_section.platform.default'       => Networks::TELEPHONE,
			'content.chat_button_section.defaults.number'        => Config::text( '+1.212.555.7979' ),
			'content.chat_button_section.has_display_text'       => true,
			'style.chat_button_section.has_entrance_animation'   => false,
			'style.chat_button_section.has_box_shadow'           => false,
			'style.chat_button_section.has_padding'              => true,
			'style.chat_button_section.has_button_size'          => false,
			'style.chat_button_section.has_typography'           => true,
			'style.chat_button_section.has_icon_position'        => true,
			'style.chat_button_section.has_icon_spacing'         => true,
			'advanced.has_mobile_full_width'                     => true,
			'style.send_button_section.has_typography'           => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_chat_button_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_chat_button_section();
	}
}
