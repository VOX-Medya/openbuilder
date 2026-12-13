<?php
/**
 * Floating contact buttons: Info Button Box.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Info Button Box variant (contact-buttons-var-3).
 */
class Contact_Buttons_Var_3 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-3';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Info Button Box', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_3::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'style.has_platform_colors'                              => false,
			'content.chat_button_section.section_name'               => __( 'Info Button', 'openbuilder' ),
			'content.chat_button_section.has_platform'               => false,
			'content.chat_button_section.has_notification_dot'       => false,
			'content.chat_button_section.has_active_tab'             => true,
			'content.chat_button_section.has_icon'                   => true,
			'content.chat_button_section.icon_default'               => array(
				'value'   => 'fas fa-info',
				'library' => 'fa-solid',
			),
			'content.chat_button_section.icons_recommended'          => array( 'fa-solid' => array( 'info', 'info-circle', 'question', 'question-circle' ) ),
			'content.top_bar_section.section_name'                   => __( 'Heading', 'openbuilder' ),
			'content.top_bar_section.title.label'                    => __( 'Greeting', 'openbuilder' ),
			'content.top_bar_section.title.placeholder'              => __( 'Type your text here', 'openbuilder' ),
			'content.top_bar_section.title.dynamic'                  => true,
			'content.top_bar_section.title.ai'                       => true,
			'content.top_bar_section.title.label_block'              => true,
			'content.top_bar_section.title.default'                  => Config::text( 'Need help?' ),
			'content.top_bar_section.has_image'                      => false,
			'content.top_bar_section.has_active_dot'                 => false,
			'content.top_bar_section.has_subtitle'                   => false,
			'style.top_bar_section.has_title_heading'                => false,
			'style.top_bar_section.has_close_button_heading'         => false,
			'style.top_bar_section.has_background'                   => false,
			'content.contact_section.section_name'                   => __( 'Info Links', 'openbuilder' ),
			'content.contact_section.has_cta_text'                   => false,
			'content.contact_section.platform.limit'                 => null,
			'content.contact_section.repeater.has_tooltip'           => true,
			'content.contact_section.repeater.tooltip_default'       => Config::text( 'Sample Link Text' ),
			'content.contact_section.repeater.tooltip_placeholder'   => __( 'Type your text here', 'openbuilder' ),
			'content.contact_section.platform.group-1'               => static::platforms(),
			'content.contact_section.default'                        => static::contacts( array( Networks::TELEPHONE, Networks::MESSENGER, Networks::URL, Networks::WAZE ) ),
			'content.contact_section.has_accessible_name'            => false,
			'style.chat_box_section.section_name'                    => __( 'Box', 'openbuilder' ),
			'style.chat_box_section.has_width'                       => false,
			'style.chat_box_section.has_padding'                     => true,
			'content.send_button_section.section_name'               => __( 'Call to action button', 'openbuilder' ),
			'content.send_button_section.text.default'               => Config::text( 'Shop Now' ),
			'content.send_button_section.has_link'                   => true,
			'style.send_button_section.has_platform_colors'          => false,
			'style.send_button_section.has_icon_color'               => false,
			'style.send_button_section.has_background_color'         => true,
			'style.send_button_section.has_text_color'               => true,
			'style.send_button_section.typography_selector'          => '{{WRAPPER}} .e-contact-buttons__cta-button',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_chat_button_section();
		$this->add_top_bar_section();
		$this->add_contact_section();
		$this->add_send_button_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_style_chat_button_section();
		$this->add_style_top_bar_section();
		$this->add_style_info_links_section();
		$this->add_style_send_button_section();
		$this->add_style_chat_box_section();
	}
}
