<?php
/**
 * Atomic radio button.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-radio-button`: a round choice with a dot.
 */
class Radio_Button extends Checkbox {

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-radio-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Radio button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-radiobutton';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'radio', 'button', 'choice', 'option' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function group_placeholder() {
		return __( 'Radio group name', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/radio-button' => self::template( 'radio-button' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function box_props() {
		$props                  = parent::box_props();
		$props['border-radius'] = self::size( 50, '%' );
		unset( $props['transition'] );
		return $props;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function checked_background() {
		return 'transparent';
	}

	/**
	 * The dot drawn in ::before.
	 *
	 * @return Style_Definition
	 */
	protected function mark_style() {
		return Style_Definition::make()->add_variant(
			Style_Variant::make()->add_props(
				array(
					'border-radius' => self::size( 50, '%' ),
					'background'    => self::background( '#706F6F' ),
					'content'       => \Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type::generate( '""' ),
					'height'        => self::size( 65, '%' ),
					'width'         => self::size( 65, '%' ),
					'opacity'       => self::size( 0, '%' ),
					'transition'    => self::transition( 'Opacity', 'opacity', self::FADE_MS ),
				)
			)
		);
	}
}
