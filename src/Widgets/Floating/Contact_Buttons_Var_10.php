<?php
/**
 * Floating contact buttons: Interactive.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interactive variant (contact-buttons-var-10).
 */
class Contact_Buttons_Var_10 extends Contact_Buttons_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'contact-buttons-var-10';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Interactive', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Contact_Var_10::class;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.contact_section.has_cta_text'                   => false,
			'content.contact_section.repeater.has_title'             => true,
			'content.contact_section.platform.limit'                 => null,
			'content.contact_section.platform.group-1'               => static::platforms(),
			'style.contact_section.has_buttons_size'                 => true,
			'style.contact_section.has_hover_animation'              => false,
			'style.contact_section.has_buttons_spacing'              => true,
			'style.contact_section.has_box_shadow'                   => true,
			'style.contact_section.has_padding'                      => true,
			'style.contact_section.has_button_corners'               => true,
			'style.contact_section.has_typography'                   => true,
			'style.contact_section.has_text_color'                   => true,
			'style.contact_section.has_bg_color'                     => true,
			'style.contact_section.has_tabs'                         => false,
			'style.contact_section.has_hover_transition_duration'    => true,
			'style.contact_section.icon_color_label'                 => __( 'Text and icon color', 'openbuilder' ),
			'advanced.horizontal_position_default'                   => 'start',
			'style.send_button_section.has_typography'               => false,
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
