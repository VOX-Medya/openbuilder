<?php
/**
 * Popup action props and controls of the atomic form.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Chips_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Email_Form_Action_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Query_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Query_Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\PropDependencies\Manager as Dependency_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Query_Prop_Type;
use Elementor\Modules\AtomicWidgets\Query\Query_Builder_Factory;
use Elementor\Modules\Components\PropTypes\Overridable_Prop_Type;
use Elementor\Modules\WpRest\Base\Query as Query_Base;
use Elementor\Modules\WpRest\Classes\Post_Query;
use Elementor\TemplateLibrary\Source_Local;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the "Popup" chip, the Popup section and the `popup-action`, `popup-id` and
 * `popup-do-not-show-again` props to the atomic form (names and shapes of Elementor
 * Pro's `Popup_Form_Action`). Running the action and printing the popup stay in
 * `Submit_Handler` and the popups module.
 */
class Popup_Controls {

	const ACTIONS_PROP  = 'actions-after-submit';
	const ACTION_NAME   = 'popup';
	const NONE          = 'none';
	const OPEN          = 'open';
	const CLOSE         = 'close';
	const SEARCH_LIMIT  = 20;
	const PRIORITY      = 5;
	const DOCUMENT_TYPE = 'popup';

	/**
	 * Whether this site shows the popup controls: not when Elementor Pro adds its own,
	 * and only with the popups module (it needs the theme builder).
	 *
	 * @return bool
	 */
	public static function is_available() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || class_exists( '\\ElementorPro\\Modules\\AtomicForm\\Classes\\Popup_Form_Action' ) ) {
			return false;
		}
		return ( new \OpenBuilder\Modules() )->is_active( 'theme-builder' );
	}

	/**
	 * The popup a form may open: its ID when it is a published popup, else 0.
	 *
	 * @param mixed $value `popup-id` setting: the ID or the query value `{ id, label }`.
	 * @return int
	 */
	public static function get_popup_id( $value ) {
		if ( is_array( $value ) && array_key_exists( '$$type', $value ) && array_key_exists( 'value', $value ) ) {
			$value = $value['value'];
		}
		$id = absint( is_array( $value ) ? ( isset( $value['id'] ) ? self::scalar( $value['id'] ) : 0 ) : $value );
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			return 0;
		}
		return self::DOCUMENT_TYPE === get_post_meta( $id, '_elementor_template_type', true ) ? $id : 0;
	}

	/**
	 * Plain value of a possibly wrapped prop.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private static function scalar( $value ) {
		if ( is_array( $value ) && array_key_exists( 'value', $value ) ) {
			return $value['value'];
		}
		return $value;
	}

	/**
	 * Hooks the props and controls.
	 */
	public function register() {
		if ( ! self::is_available() ) {
			return;
		}
		add_filter( 'elementor/atomic-widgets/props-schema', array( $this, 'register_props' ), self::PRIORITY );
		add_filter( 'elementor/atomic-widgets/controls', array( $this, 'register_controls' ), 10, 2 );
	}

	/**
	 * Adds the popup props to the schema of the form element (recognised by its actions prop).
	 *
	 * @param array $schema Props schema.
	 * @return array
	 */
	public function register_props( $schema ) {
		if ( ! is_array( $schema ) || ! isset( $schema[ self::ACTIONS_PROP ] ) || isset( $schema['popup-action'] ) ) {
			return $schema;
		}

		$description = isset( $schema[ self::ACTIONS_PROP ]->get_meta()['description'] ) ? $schema[ self::ACTIONS_PROP ]->get_meta()['description'] : '';
		$schema[ self::ACTIONS_PROP ]->description( trim( $description . ' Also valid: popup (opens or closes an Elementor popup after a successful submission), which requires popup-action.' ) );

		$schema['popup-action'] = String_Prop_Type::make()
			->enum( array( self::NONE, self::OPEN, self::CLOSE ) )
			->default( self::NONE )
			->set_dependencies( $this->dependencies() )
			->description( 'Used only when "popup" is in actions-after-submit. "open" opens the popup set in popup-id after a successful submission. "close" closes the popup that contains the form, one second after a successful submission. "none" does nothing.' );

		$schema['popup-id'] = Query_Prop_Type::make()
			->set_dependencies( $this->dependencies( self::OPEN ) )
			->meta( Overridable_Prop_Type::ignore() )
			->description( 'The popup to open when popup-action is "open". Value: { id: popup template post ID, label: popup title }.' );

		$schema['popup-do-not-show-again'] = Boolean_Prop_Type::make()
			->default( false )
			->set_dependencies( $this->dependencies( self::CLOSE ) )
			->meta( Overridable_Prop_Type::ignore() )
			->description( 'When popup-action is "close", stops this browser from showing the closed popup again.' );

		return $schema;
	}

	/**
	 * Adds the chip and the section to the form element's controls.
	 *
	 * @param array $controls Controls.
	 * @param mixed $element  Element.
	 * @return array
	 */
	public function register_controls( $controls, $element ) {
		if ( ! is_array( $controls ) || ! $this->is_form( $element ) ) {
			return $controls;
		}
		$this->add_chip( $controls );
		array_splice( $controls, $this->section_position( $controls ), 0, array( $this->section() ) );
		return $controls;
	}

	/**
	 * Whether the element is the atomic form.
	 *
	 * @param mixed $element Element.
	 * @return bool
	 */
	private function is_form( $element ) {
		return is_object( $element ) && method_exists( $element, 'get_name' ) && 'e-form' === $element->get_name();
	}

	/**
	 * Shows a prop only when the popup action is chosen, and optionally for one mode.
	 *
	 * @param string|null $mode Popup action the prop belongs to.
	 * @return array|null
	 */
	private function dependencies( $mode = null ) {
		$dependencies = Dependency_Manager::make( Dependency_Manager::RELATION_AND )
			->where(
				array(
					'operator' => 'contains',
					'path'     => array( self::ACTIONS_PROP ),
					'value'    => self::ACTION_NAME,
					'effect'   => 'hide',
				)
			);
		if ( $mode ) {
			$dependencies->where(
				array(
					'operator' => 'eq',
					'path'     => array( 'popup-action' ),
					'value'    => $mode,
					'effect'   => 'hide',
				)
			);
		}
		return $dependencies->get();
	}

	/**
	 * Adds the "Popup" chip to the actions control.
	 *
	 * @param array $controls Controls, changed in place.
	 */
	private function add_chip( array $controls ) {
		foreach ( $controls as $control ) {
			if ( ! ( $control instanceof Section ) ) {
				continue;
			}
			foreach ( $control->get_items() as $item ) {
				if ( ! ( $item instanceof Chips_Control ) || self::ACTIONS_PROP !== $item->get_bind() ) {
					continue;
				}
				$options = isset( $item->get_props()['options'] ) ? $item->get_props()['options'] : array();
				foreach ( $options as $option ) {
					if ( isset( $option['value'] ) && self::ACTION_NAME === $option['value'] ) {
						return;
					}
				}
				$options[] = array(
					'label' => __( 'Popup', 'openbuilder' ),
					'value' => self::ACTION_NAME,
				);
				$item->set_options( $options );
				return;
			}
		}
	}

	/**
	 * Position after the last section with an e-mail control, else the end.
	 *
	 * @param array $controls Controls.
	 * @return int
	 */
	private function section_position( array $controls ) {
		$position = count( $controls );
		foreach ( $controls as $index => $control ) {
			if ( ! ( $control instanceof Section ) ) {
				continue;
			}
			foreach ( $control->get_items() as $item ) {
				if ( $item instanceof Email_Form_Action_Control ) {
					$position = $index + 1;
					break;
				}
			}
		}
		return $position;
	}

	/**
	 * The Popup section.
	 *
	 * @return Section
	 */
	private function section() {
		return Section::make()
			->set_label( __( 'Popup', 'openbuilder' ) )
			->set_items(
				array(
					Select_Control::bind_to( 'popup-action' )
						->set_options(
							array(
								array(
									'value' => self::NONE,
									'label' => __( 'None', 'openbuilder' ),
								),
								array(
									'value' => self::OPEN,
									'label' => __( 'Open Popup', 'openbuilder' ),
								),
								array(
									'value' => self::CLOSE,
									'label' => __( 'Close Popup', 'openbuilder' ),
								),
							)
						)
						->set_label( __( 'Action', 'openbuilder' ) ),
					$this->popup_control(),
					Switch_Control::bind_to( 'popup-do-not-show-again' )
						->set_label( __( 'Don\'t Show Again', 'openbuilder' ) ),
				)
			);
	}

	/**
	 * The popup picker: a select with search where Elementor has one, else the query control.
	 *
	 * @return \Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base
	 */
	private function popup_control() {
		if ( ! class_exists( Query_Select_Control::class ) ) {
			return Query_Control::bind_to( 'popup-id' )
				->set_query_config( $this->query_config() )
				->set_allow_custom_values( false )
				->set_placeholder( __( 'Search popups', 'openbuilder' ) )
				->set_label( __( 'Popup', 'openbuilder' ) );
		}
		return Query_Select_Control::bind_to( 'popup-id' )
			->set_query_options( Query_Builder_Factory::create( $this->query_config() )->build() )
			->set_placeholder( __( 'Search popups', 'openbuilder' ) )
			->set_min_input_length( 0 )
			->set_label( __( 'Popup', 'openbuilder' ) );
	}

	/**
	 * Query for the popups to pick from.
	 *
	 * @return array
	 */
	private function query_config() {
		return array(
			Query_Builder_Factory::ENDPOINT_KEY => Post_Query::ENDPOINT,
			Query_Base::INCLUDED_TYPE_KEY       => array( Source_Local::CPT ),
			Query_Base::EXCLUDED_TYPE_KEY       => array(),
			Query_Base::ITEMS_COUNT_KEY         => self::SEARCH_LIMIT,
			Query_Base::META_QUERY_KEY          => array(
				array(
					'key'   => '_elementor_template_type',
					'value' => self::DOCUMENT_TYPE,
				),
			),
		);
	}
}
