<?php
/**
 * Base for the loop's elements.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template;
use Elementor\Modules\AtomicWidgets\Elements\Base\Render_Context;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Container element with its own template.
 */
abstract class Part extends Atomic_Element_Base {
	use Has_Element_Template;

	const BASE_STYLE_KEY = 'base';
	const TAG            = 'div';
	const TEMPLATE       = '';
	const LOCKED         = true;

	/**
	 * {@inheritdoc}
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'is_container', true );
		if ( static::LOCKED ) {
			$this->meta( 'permanently_locked', true );
		}
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $settings Settings.
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return static::TAG;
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
		return ! static::LOCKED;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return Non_Overridable::schema(
			array(
				'classes'    => Classes_Prop_Type::make()->default( array() ),
				'attributes' => Attributes_Prop_Type::make(),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Settings', 'openbuilder' ) )
				->set_id( 'settings' )
				->set_items(
					array(
						Text_Control::bind_to( '_cssid' )
							->set_label( __( 'ID', 'openbuilder' ) )
							->set_meta( $this->get_css_id_control_meta() ),
					)
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/atomic/loop/' . static::TEMPLATE => __DIR__ . '/templates/' . static::TEMPLATE . '.html.twig' );
	}

	/**
	 * The running loop's context.
	 *
	 * @return array
	 */
	protected static function loop_context() {
		return Render_Context::get( Collection_Loop::CONTEXT_KEY );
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
}
