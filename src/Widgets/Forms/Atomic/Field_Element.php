<?php
/**
 * Base for atomic form field elements.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Textarea_Control;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Widget_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Template;
use Elementor\Modules\AtomicWidgets\PropDependencies\Manager as Dependency_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared props, controls and style pieces of the atomic form fields.
 */
abstract class Field_Element extends Atomic_Widget_Base {

	use Has_Template;

	const CSSID          = '_cssid';
	const DEFAULT_TOGGLE = 'has-default-value';
	const WEBMCP         = 'webmcp-param-description';

	/**
	 * Whether the element gets a stable field ID from its element ID.
	 *
	 * @var bool
	 */
	protected static $stable_field_id = true;

	/**
	 * Gives fields a stable ID (and `name`) derived from the element ID when
	 * none was saved.
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		if ( static::$stable_field_id ) {
			$data = self::with_field_id( $data, static::get_element_type() );
		}
		parent::__construct( $data, $args );
	}

	/**
	 * Field ID for an element: type plus a short site-specific hash.
	 *
	 * @param string $type       Element type.
	 * @param string $element_id Element ID.
	 * @return string
	 */
	public static function field_id( $type, $element_id ) {
		return $type . '-' . substr( wp_hash( 'e-form-field-' . $element_id ), 0, 7 );
	}

	/**
	 * Adds the derived field ID to element data without a saved one.
	 *
	 * @param array  $data Element data.
	 * @param string $type Element type.
	 * @return array
	 */
	public static function with_field_id( $data, $type ) {
		$id = isset( $data['id'] ) ? (string) $data['id'] : '';
		if ( '' === $id ) {
			return $data;
		}
		if ( self::has_saved_field_id( $data ) ) {
			return $data;
		}
		if ( ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			$data['settings'] = isset( $data['settings'] ) ? (array) $data['settings'] : array();
		}
		$data['settings'][ self::CSSID ] = String_Prop_Type::generate( self::field_id( $type, $id ) );
		return $data;
	}

	/**
	 * Whether the element data carries an explicitly saved field ID.
	 *
	 * @param array $data Element data.
	 * @return bool
	 */
	private static function has_saved_field_id( $data ) {
		$saved = isset( $data['settings'][ self::CSSID ] ) ? $data['settings'][ self::CSSID ] : null;
		$value = is_array( $saved ) ? ( isset( $saved['value'] ) ? $saved['value'] : null ) : $saved;
		return null !== $value && '' !== $value;
	}

	/**
	 * Default `_cssid` prop (a request-unique ID, replaced by the stable one).
	 *
	 * @param string $description Description for AI tools (also marks the prop as configurable).
	 * @return String_Prop_Type
	 */
	protected static function cssid_prop( $description = '' ) {
		$prop = String_Prop_Type::make()->default( static::get_element_type() . substr( wp_unique_id( '-' ), 0, 5 ) );
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$prop->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		if ( '' !== $description ) {
			$prop->meta( 'llm_configurable', true )->description( $description );
		}
		return $prop;
	}

	/**
	 * Attributes prop, kept out of component overrides.
	 *
	 * @return \Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type
	 */
	protected static function attributes_prop() {
		$prop = \Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type::make();
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$prop->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		return $prop;
	}

	/**
	 * "Default value" toggle.
	 *
	 * @return Boolean_Prop_Type
	 */
	protected static function default_toggle_prop() {
		return Boolean_Prop_Type::make()->default( false );
	}

	/**
	 * Hides a prop until the default value toggle is on.
	 *
	 * @return array|null
	 */
	protected static function default_dependencies() {
		return Dependency_Manager::make()
			->where(
				array(
					'operator' => 'eq',
					'path'     => array( self::DEFAULT_TOGGLE ),
					'value'    => true,
					'effect'   => 'hide',
				)
			)
			->get();
	}

	/**
	 * AI agent description prop (Elementor 4.4+).
	 *
	 * @return array
	 */
	protected static function webmcp_props() {
		if ( version_compare( ELEMENTOR_VERSION, '4.4', '<' ) ) {
			return array();
		}
		$form_class = '\\Elementor\\Modules\\AtomicWidgets\\Elements\\Atomic_Form\\Atomic_Form';
		$prop       = String_Prop_Type::make();
		if ( class_exists( $form_class ) && defined( $form_class . '::WEBMCP_EXPOSE' ) ) {
			$prop->meta(
				'ancestor_dependency',
				array(
					'element_type' => $form_class::get_element_type(),
					'dependency'   => Dependency_Manager::make()
						->where(
							array(
								'operator' => 'eq',
								'path'     => array( $form_class::WEBMCP_EXPOSE ),
								'value'    => true,
								'effect'   => 'hide',
							)
						)
						->get(),
				)
			);
		}
		$prop->description( 'Required when creating a form field. Tells AI agents what to enter in this field, with its format and constraints, e.g. "Reservation date, today or later."' );
		return array( self::WEBMCP => $prop );
	}

	/**
	 * AI agent description control section.
	 *
	 * @return array
	 */
	protected static function webmcp_controls() {
		if ( version_compare( ELEMENTOR_VERSION, '4.4', '<' ) ) {
			return array();
		}
		return array(
			Section::make()
				->set_label( __( 'AI agents', 'openbuilder' ) )
				->set_id( 'agents' )
				->set_items( array( Textarea_Control::bind_to( self::WEBMCP )->set_label( __( 'Description', 'openbuilder' ) ) ) ),
		);
	}

	/**
	 * Settings section with the ID control.
	 *
	 * @return Section
	 */
	protected function settings_section() {
		return Section::make()
			->set_label( __( 'Settings', 'openbuilder' ) )
			->set_id( 'settings' )
			->set_items(
				array(
					Text_Control::bind_to( self::CSSID )
						->set_label( __( 'ID', 'openbuilder' ) )
						->set_meta(
							array(
								'layout'     => 'two-columns',
								'topDivider' => false,
							)
						),
				)
			);
	}

	/**
	 * Rich text prop (escaped HTML on newer cores, HTML v3 before).
	 *
	 * @param string $default Default text.
	 * @return \Elementor\Modules\AtomicWidgets\PropTypes\Base\Prop_Type
	 */
	protected static function text_prop( $default ) {
		$escaped = '\\Elementor\\Modules\\AtomicWidgets\\PropTypes\\Escaped_Html_Prop_Type';
		if ( class_exists( $escaped ) ) {
			return $escaped::make()->default( $default );
		}
		return \Elementor\Modules\AtomicWidgets\PropTypes\Html_V3_Prop_Type::make()->default(
			array(
				'content'  => String_Prop_Type::generate( $default ),
				'children' => array(),
			)
		);
	}

	/**
	 * Single-property transition value.
	 *
	 * @param string $label    Property label.
	 * @param string $property CSS property.
	 * @param int    $ms       Duration.
	 * @return array
	 */
	protected static function transition( $label, $property, $ms ) {
		return \Elementor\Modules\AtomicWidgets\PropTypes\Transition_Prop_Type::generate(
			array(
				\Elementor\Modules\AtomicWidgets\PropTypes\Selection_Size_Prop_Type::generate(
					array(
						'selection' => \Elementor\Modules\AtomicWidgets\PropTypes\Key_Value_Prop_Type::generate(
							array(
								'key'   => String_Prop_Type::generate( $label ),
								'value' => String_Prop_Type::generate( $property ),
							)
						),
						'size'      => self::size( $ms, 'ms' ),
					)
				),
			)
		);
	}

	/**
	 * Background colour value.
	 *
	 * @param string $color Colour.
	 * @return array
	 */
	protected static function background( $color ) {
		return \Elementor\Modules\AtomicWidgets\PropTypes\Background_Prop_Type::generate( array( 'color' => Color_Prop_Type::generate( $color ) ) );
	}

	/**
	 * Builds a px size value.
	 *
	 * @param float  $size Size.
	 * @param string $unit Unit.
	 * @return array
	 */
	protected static function size( $size, $unit = 'px' ) {
		return Size_Prop_Type::generate(
			array(
				'size' => $size,
				'unit' => $unit,
			)
		);
	}

	/**
	 * Focus variant shared by text-like fields.
	 *
	 * @return Style_Variant
	 */
	protected static function focus_variant() {
		return Style_Variant::make()
			->set_state( Style_States::FOCUS )
			->add_props(
				array(
					'border-color'  => Color_Prop_Type::generate( '#706F6F' ),
					'outline-style' => String_Prop_Type::generate( 'none' ),
				)
			);
	}

	/**
	 * Template file path.
	 *
	 * @param string $name File name without extension.
	 * @return string
	 */
	protected static function template( $name ) {
		return __DIR__ . '/templates/' . $name . '.html.twig';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories(): array {
		return array( 'atomic-form' );
	}
}
