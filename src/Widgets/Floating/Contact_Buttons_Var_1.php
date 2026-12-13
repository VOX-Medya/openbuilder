<?php
/**
 * Floating contact buttons: Multi Chat.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multi Chat variant (contact-buttons-var-1).
 */
class Contact_Buttons_Var_1 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-1';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Multi Chat', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_1::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'style.has_platform_colors'                          => false,
			'content.chat_button_section.has_platform'           => false,
			'content.chat_button_section.has_icon'               => true,
			'content.message_bubble_section.has_typing_animation' => false,
			'style.message_bubble_section.has_chat_background'   => false,
			'style.send_button_section.has_typography'           => false,
			'content.contact_section.has_accessible_name'        => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_chat_button_section();
		$this->add_top_bar_section();
		$this->add_message_bubble_section();
		$this->add_contact_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_chat_button_section();
		$this->add_style_top_bar_section();
		$this->add_style_message_bubble_section();
		$this->add_style_contact_section();
		$this->add_style_chat_box_section();
	}
}
