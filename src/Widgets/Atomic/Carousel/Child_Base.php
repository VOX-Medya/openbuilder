<?php
/**
 * Base for the parts of a carousel.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Icon_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Size_Constants;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Locked structural element of a carousel.
 */
abstract class Child_Base extends Atomic_Element_Base {
	use Has_Element_Template;

	const BASE_STYLE_KEY = 'base';

	/**
	 * Whether the element holds children.
	 */
	const IS_CONTAINER = false;

	/**
	 * Template file name in templates/.
	 */
	const TEMPLATE = '';

	/**
	 * {@inheritdoc}
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'permanently_locked', true );
		if ( static::IS_CONTAINER ) {
			$this->meta( 'is_container', true );
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return static::ELEMENT_TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return static::ELEMENT_TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_show_in_panel() {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'carousel' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$attributes = Attributes_Prop_Type::make();
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$attributes->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		return array(
			'classes'    => Classes_Prop_Type::make()->default( array() ),
			'attributes' => $attributes,
		);
	}

	/**
	 * Parts never take display conditions.
	 *
	 * @return array
	 */
	public static function get_props_schema(): array {
		$schema = parent::get_props_schema();
		unset( $schema['display-conditions'] );
		return $schema;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Settings', 'openbuilder' ) )
				->set_id( 'settings' )
				->set_items( array() ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/atomic/' . static::TEMPLATE => __DIR__ . '/templates/' . static::TEMPLATE . '.html.twig' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_template_context(): array {
		return array_merge( $this->build_base_template_context(), array( 'carousel_i18n' => I18n::labels() ) );
	}

	/**
	 * Size in px.
	 *
	 * @param int|float $size Size.
	 * @return array
	 */
	protected static function px( $size ) {
		return Size_Prop_Type::generate(
			array(
				'size' => $size,
				'unit' => 'px',
			)
		);
	}

	/**
	 * Size in percent.
	 *
	 * @param int|float $size Size.
	 * @return array
	 */
	protected static function percent( $size ) {
		return Size_Prop_Type::generate(
			array(
				'size' => $size,
				'unit' => Size_Constants::UNIT_PERCENT,
			)
		);
	}

	/**
	 * `auto` size.
	 *
	 * @return array
	 */
	protected static function auto() {
		return Size_Prop_Type::generate(
			array(
				'size' => '',
				'unit' => Size_Constants::UNIT_AUTO,
			)
		);
	}

	/**
	 * Custom (raw CSS) size.
	 *
	 * @param string $value CSS value.
	 * @return array
	 */
	protected static function custom( $value ) {
		return Size_Prop_Type::generate(
			array(
				'size' => $value,
				'unit' => Size_Constants::UNIT_CUSTOM,
			)
		);
	}

	/**
	 * Focus ring.
	 *
	 * @param string $color Ring color.
	 * @return array
	 */
	protected static function focus_ring( $color = '#000' ) {
		return array(
			'outline-width'  => static::px( 2 ),
			'outline-style'  => String_Prop_Type::generate( 'solid' ),
			'outline-color'  => Color_Prop_Type::generate( $color ),
			'outline-offset' => static::px( 2 ),
		);
	}

	/**
	 * Default icon child (Font Awesome solid).
	 *
	 * @param string $name Icon name without the fa- prefix.
	 * @return array
	 */
	protected static function svg_icon( $name ) {
		return \Elementor\Modules\AtomicWidgets\Elements\Atomic_Svg\Atomic_Svg::generate()
			->settings(
				array(
					'svg' => Icon_Prop_Type::generate(
						array(
							'value'   => String_Prop_Type::generate( 'fa-solid fa-' . $name ),
							'library' => String_Prop_Type::generate( 'fa-solid' ),
						)
					),
				)
			)
			->build();
	}

	/**
	 * Background with one color.
	 *
	 * @param string $color Color.
	 * @return array
	 */
	protected static function fill( $color ) {
		return array(
			'background' => \Elementor\Modules\AtomicWidgets\PropTypes\Background_Prop_Type::generate(
				array( 'color' => Color_Prop_Type::generate( $color ) )
			),
		);
	}
}
