<?php
/**
 * Floating contact buttons: Classic.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic variant (contact-buttons-var-5).
 */
class Contact_Buttons_Var_5 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-5';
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
	protected function renderer() {
		return Render\Contact_Var_5::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.chat_button_section.has_notification_dot'                 => true,
			'content.chat_button_section.has_notification_dot_default_enabled' => false,
			'content.chat_button_section.platform.group'                       => static::platforms( false ),
			'content.chat_button_section.chat_aria_label'                      => Config::text( 'Chat' ),
			'style.send_button_section.has_typography'                         => false,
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
