<?php
/**
 * Floating contact buttons: Animated Classic.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Animated Classic variant (contact-buttons-var-9).
 */
class Contact_Buttons_Var_9 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-9';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Animated Classic', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_9::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.chat_button_section.has_notification_dot'     => false,
			'content.chat_button_section.has_display_text'         => true,
			'content.chat_button_section.display_text_label'       => Config::text( 'Get in touch' ),
			'content.chat_button_section.has_display_text_select'  => false,
			'content.chat_button_section.platform.group'           => static::platforms(),
			'style.chat_button_section.has_box_shadow'             => false,
			'style.chat_button_section.has_drop_shadow'            => true,
			'style.chat_button_section.has_padding'                => true,
			'style.chat_button_section.has_tabs'                   => false,
			'style.chat_button_section.has_platform_color_controls' => true,
			'style.chat_button_section.has_entrance_animation'     => false,
			'style.chat_button_section.hover_animation_type'       => 'custom',
			'style.chat_button_section.icon_color_label'           => __( 'Text and icon color', 'openbuilder' ),
			'style.chat_button_section.has_typography'             => true,
			'style.chat_button_section.button_size_default'        => 'medium',
			'style.send_button_section.has_typography'             => false,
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
