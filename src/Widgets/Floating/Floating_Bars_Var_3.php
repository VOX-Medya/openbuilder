<?php
/**
 * Floating bar: coupon.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Announcement with a copy-to-clipboard coupon code (floating-bars-var-3).
 */
class Floating_Bars_Var_3 extends Floating_Bars_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'floating-bars-var-3';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Coupon', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.announcement_section.icon_default'            => array(
				'value'   => 'fas fa-star',
				'library' => 'fa-solid',
			),
			'content.announcement_section.text_label'              => __( 'Offer text', 'openbuilder' ),
			'content.announcement_section.text_default'            => Config::text( '10% off on your first order!' ),
			'content.floating_bar_section.accessible_name_default' => Config::text( 'Coupon Banner' ),
			'style.floating_bar_section.align_elements_selector'   => array(
				'{{WRAPPER}} .e-floating-bars'                      => 'justify-content: {{VALUE}};',
				'{{WRAPPER}} .e-floating-bars__coupon-button'       => 'justify-self: {{VALUE}};',
				'{{WRAPPER}} .e-floating-bars__announcement-text'   => 'text-align: {{VALUE}};',
			),
		);
	}

	/**
	 * Coupon code and icons.
	 */
	public function add_coupon_content_section(): void {
		$this->apply_spec( $this->load_spec( 'fb3-coupon-content' ), __FUNCTION__ );
	}

	/**
	 * Coupon button style.
	 */
	public function add_coupon_style_section(): void {
		$this->apply_spec( $this->load_spec( 'fb3-coupon-style' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_announcement_content_section();
		$this->add_coupon_content_section();
		$this->add_floating_bar_content_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_announcement_style_section();
		$this->add_coupon_style_section();
		$this->add_floating_bar_style_section();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$this->add_inline_editing_attributes( 'announcement_text', 'none' );
		parent::render();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Bars_Var_3::class;
	}
}
