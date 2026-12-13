<?php
/**
 * Floating contact buttons: Resource Box.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resource Box variant (contact-buttons-var-8).
 */
class Contact_Buttons_Var_8 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-8';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Resource Box', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_8::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'style.has_platform_colors'                            => false,
			'content.chat_button_section.section_name'             => __( 'Floating Button', 'openbuilder' ),
			'content.chat_button_section.has_platform'             => false,
			'content.chat_button_section.has_icon'                 => true,
			'content.chat_button_section.icon_default'             => array(
				'value'   => 'fas fa-life-ring',
				'library' => 'fa-solid',
			),
			'content.chat_button_section.icons_recommended'        => array(
				'fa-solid'   => array( 'life-ring', 'info', 'question' ),
				'fa-regular' => array( 'info', 'question', 'comment-alt' ),
			),
			'content.chat_button_section.has_notification_dot'     => false,
			'content.chat_button_section.has_active_tab'           => true,
			'content.top_bar_section.title.label'                  => __( 'Greeting', 'openbuilder' ),
			'content.top_bar_section.title.default'                => Config::text( 'We\'re here for you' ),
			'content.top_bar_section.title.placeholder'            => __( 'Type your text here', 'openbuilder' ),
			'content.top_bar_section.title.dynamic'                => true,
			'content.top_bar_section.title.ai'                     => true,
			'content.top_bar_section.title.label_block'            => true,
			'content.top_bar_section.subtitle.label'               => __( 'Call to action', 'openbuilder' ),
			'content.top_bar_section.subtitle.default'             => Config::text( 'Explore our resources' ),
			'content.top_bar_section.subtitle.placeholder'         => __( 'Type your text here', 'openbuilder' ),
			'content.top_bar_section.subtitle.dynamic'             => true,
			'content.top_bar_section.subtitle.ai'                  => true,
			'content.top_bar_section.subtitle.label_block'         => true,
			'content.top_bar_section.has_image'                    => false,
			'content.top_bar_section.has_active_dot'               => false,
			'style.top_bar_section.title_heading_label'            => __( 'Greeting', 'openbuilder' ),
			'style.top_bar_section.subtitle_heading_label'         => __( 'Call to action', 'openbuilder' ),
			'style.top_bar_section.has_style_close_button'         => false,
			'content.contact_section.platform.limit'               => null,
			'content.contact_section.section_name'                 => __( 'Resource Links', 'openbuilder' ),
			'content.contact_section.platform.group-1'             => static::platforms(),
			'content.contact_section.default'                      => static::contacts( array( Networks::WHATSAPP, Networks::MESSENGER, Networks::EMAIL, Networks::TELEPHONE ) ),
			'content.contact_section.has_cta_text'                 => false,
			'content.contact_section.repeater.has_title'           => true,
			'content.contact_section.repeater.has_description'     => true,
			'style.chat_box_section.section_name'                  => __( 'Box', 'openbuilder' ),
			'style.send_button_section.has_typography'             => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_chat_button_section();
		$this->add_top_bar_section();
		$this->add_contact_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_chat_button_section();
		$this->add_style_top_bar_section();
		$this->add_style_resource_links_section();
		$this->add_style_chat_box_section();
	}
}
