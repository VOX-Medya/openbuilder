<?php
/**
 * Floating bar: ticker.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scrolling headlines bar (floating-bars-var-2).
 */
class Floating_Bars_Var_2 extends Floating_Bars_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'floating-bars-var-2';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return __( 'Ticker', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function config_changes() {
		return array(
			'content.floating_bar_section.close_switch_default'      => 'no',
			'content.floating_bar_section.has_pause_switch'          => true,
			'style.floating_bar_section.has_close_bg'                => true,
			'style.floating_bar_section.close_offset'                => '0',
			'style.floating_bar_section.close_position_selector'     => 'align-self: {{VALUE}}',
			'style.floating_bar_section.has_close_position_control'  => false,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_floating_bar_style_section(): void {
		$this->apply_spec( $this->load_spec( 'fb2-style' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_accessible_name_control(): void {
		$this->apply_spec( $this->load_spec( 'fb2-accessible-name' ), __FUNCTION__ );
	}

	/**
	 * Ticker animation settings.
	 */
	protected function add_ticker_content_section(): void {
		$this->apply_spec( $this->load_spec( 'fb2-ticker' ), __FUNCTION__ );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_content_tab(): void {
		$this->add_headlines_content_section();
		$this->add_ticker_content_section();
		$this->add_floating_bar_content_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_style_tab(): void {
		$this->add_headlines_style_section();
		$this->add_floating_bar_style_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function renderer() {
		return Render\Bars_Var_2::class;
	}
}
