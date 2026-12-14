<?php
/**
 * Collect submissions chip and section of the atomic form.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Chips_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Email_Form_Action_Control;
use Elementor\Modules\AtomicWidgets\PropDependencies\Manager as Dependency_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Array_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\Components\PropTypes\Overridable_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes the "Collect submissions" action choosable in the editor: Elementor shows its
 * chip only with a Pro licence, so this adds it when the site collects submissions
 * (the same switch as the classic form), and keeps the "Include metadata" section
 * and its prop in place. The action itself runs in `Submit_Handler`.
 */
class Collection_Controls {

	const ACTIONS_PROP  = 'actions-after-submit';
	const METADATA_PROP = 'submissions_metadata';
	const ACTION_NAME   = 'collect-submissions';
	const REMOTE_IP     = 'remote_ip';
	const USER_AGENT    = 'user_agent';
	const PRIORITY      = 5;

	/**
	 * Metadata a submission may store.
	 *
	 * @return string[]
	 */
	public static function metadata_keys() {
		return array( self::REMOTE_IP, self::USER_AGENT );
	}

	/**
	 * Whether the submissions store is on.
	 *
	 * @return bool
	 */
	public static function submissions_enabled() {
		return \OpenBuilder\Widgets\Forms\Module::instance()->submissions_enabled();
	}

	/**
	 * Whether this site adds the controls: not when Elementor Pro does.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return ! defined( 'ELEMENTOR_PRO_VERSION' );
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
	 * Makes sure the metadata prop exists (older Elementor versions lack it).
	 *
	 * @param array $schema Props schema.
	 * @return array
	 */
	public function register_props( $schema ) {
		if ( ! is_array( $schema ) || ! isset( $schema[ self::ACTIONS_PROP ] ) || isset( $schema[ self::METADATA_PROP ] ) ) {
			return $schema;
		}
		$schema[ self::METADATA_PROP ] = String_Array_Prop_Type::make()
			->set_dependencies(
				Dependency_Manager::make()
					->where(
						array(
							'operator' => 'contains',
							'path'     => array( self::ACTIONS_PROP ),
							'value'    => self::ACTION_NAME,
							'effect'   => 'hide',
						)
					)
					->get()
			)
			->meta( Overridable_Prop_Type::ignore() )
			->default(
				array(
					String_Prop_Type::generate( self::REMOTE_IP ),
					String_Prop_Type::generate( self::USER_AGENT ),
				)
			);
		return $schema;
	}

	/**
	 * Adds the chip (when submissions are collected) and the metadata section (when missing).
	 *
	 * @param array $controls Controls.
	 * @param mixed $element  Element.
	 * @return array
	 */
	public function register_controls( $controls, $element ) {
		if ( ! is_array( $controls ) || ! is_object( $element ) || ! method_exists( $element, 'get_name' ) || 'e-form' !== $element->get_name() ) {
			return $controls;
		}

		$has_section = false;
		foreach ( $controls as $control ) {
			if ( ! ( $control instanceof Section ) ) {
				continue;
			}
			foreach ( $control->get_items() as $item ) {
				if ( $item instanceof Chips_Control && self::ACTIONS_PROP === $item->get_bind() && self::submissions_enabled() ) {
					$this->add_chip( $item );
				}
				if ( $item instanceof Chips_Control && self::METADATA_PROP === $item->get_bind() ) {
					$has_section = true;
				}
			}
		}

		if ( ! $has_section ) {
			array_splice( $controls, $this->section_position( $controls ), 0, array( $this->section() ) );
		}
		return $controls;
	}

	/**
	 * Adds the chip after the e-mail chips, before Webhook.
	 *
	 * @param Chips_Control $chips Actions control.
	 */
	private function add_chip( Chips_Control $chips ) {
		$options = isset( $chips->get_props()['options'] ) ? $chips->get_props()['options'] : array();
		foreach ( $options as $option ) {
			if ( isset( $option['value'] ) && self::ACTION_NAME === $option['value'] ) {
				return;
			}
		}
		$chip     = array(
			'label' => __( 'Collect submissions', 'openbuilder' ),
			'value' => self::ACTION_NAME,
		);
		$position = count( $options );
		foreach ( $options as $index => $option ) {
			if ( isset( $option['value'] ) && ! preg_match( '/^email(_\d+)?$/', $option['value'] ) ) {
				$position = $index;
				break;
			}
		}
		array_splice( $options, $position, 0, array( $chip ) );
		$chips->set_options( $options );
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
	 * The "Collect submissions" section.
	 *
	 * @return Section
	 */
	private function section() {
		return Section::make()
			->set_label( __( 'Collect submissions', 'openbuilder' ) )
			->set_items(
				array(
					Chips_Control::bind_to( self::METADATA_PROP )
						->set_options(
							array(
								array(
									'label' => __( 'User IP', 'openbuilder' ),
									'value' => self::REMOTE_IP,
								),
								array(
									'label' => __( 'User Agent', 'openbuilder' ),
									'value' => self::USER_AGENT,
								),
							)
						)
						->set_label( __( 'Include metadata', 'openbuilder' ) ),
				)
			);
	}
}
