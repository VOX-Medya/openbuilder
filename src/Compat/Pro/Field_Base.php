<?php
/**
 * Base class for form fields written for the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro;

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\Forms\Fields\Field_Base`. It has the same
 * public methods and hooks the field into the same hook names, which
 * OpenBuilder fires while the hooks layer is on.
 */
abstract class Field_Base {

	/**
	 * Script handles the field needs.
	 *
	 * @var string[]
	 */
	public $depended_scripts = array();

	/**
	 * Style handles the field needs.
	 *
	 * @var string[]
	 */
	public $depended_styles = array();

	/**
	 * Field type as saved in the form.
	 *
	 * @return string
	 */
	abstract public function get_type();

	/**
	 * Label in the field type list.
	 *
	 * @return string
	 */
	abstract public function get_name();

	/**
	 * Prints the field.
	 *
	 * @param array  $item       Field settings.
	 * @param int    $item_index Position.
	 * @param object $form       Form widget.
	 */
	abstract public function render( $item, $item_index, $form );

	/**
	 * Hooks the field into the form.
	 */
	public function __construct() {
		$field_type = $this->get_type();
		add_action( "elementor_pro/forms/render_field/{$field_type}", array( $this, 'field_render' ), 10, 3 );
		add_action( "elementor_pro/forms/validation/{$field_type}", array( $this, 'validation' ), 10, 3 );
		add_action( "elementor_pro/forms/process/{$field_type}", array( $this, 'process_field' ), 10, 3 );
		add_filter( 'elementor_pro/forms/field_types', array( $this, 'add_field_type' ) );
		add_filter( "elementor_pro/forms/sanitize/{$field_type}", array( $this, 'sanitize_field' ), 10, 2 );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'add_preview_depends' ) );
		if ( method_exists( $this, 'update_controls' ) ) {
			add_action( 'elementor/element/form/section_form_fields/before_section_end', array( $this, 'update_controls' ) );
		}
	}

	/**
	 * Field id.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->get_type();
	}

	/**
	 * Validates a submitted value.
	 *
	 * @param array        $field        Field.
	 * @param Form_Record  $record       Record.
	 * @param Ajax_Handler $ajax_handler Response.
	 */
	public function validation( $field, Form_Record $record, Ajax_Handler $ajax_handler ) {}

	/**
	 * Processes a submitted value.
	 *
	 * @param array        $field        Field.
	 * @param Form_Record  $record       Record.
	 * @param Ajax_Handler $ajax_handler Response.
	 */
	public function process_field( $field, Form_Record $record, Ajax_Handler $ajax_handler ) {}

	/**
	 * Enqueues the field's assets.
	 *
	 * @param object $form Form widget.
	 */
	public function add_assets_depends( $form ) {
		unset( $form );
		$this->add_preview_depends();
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return (array) $this->depended_scripts;
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return (array) $this->depended_styles;
	}

	/**
	 * Enqueues the field's assets in the preview.
	 */
	public function add_preview_depends() {
		foreach ( $this->get_script_depends() as $script ) {
			wp_enqueue_script( $script );
		}
		foreach ( $this->get_style_depends() as $style ) {
			wp_enqueue_style( $style );
		}
	}

	/**
	 * Adds the type to the field type list.
	 *
	 * @param array $field_types Types.
	 * @return array
	 */
	public function add_field_type( $field_types ) {
		if ( ! isset( $field_types[ $this->get_type() ] ) ) {
			$field_types[ $this->get_type() ] = $this->get_name();
		}
		return $field_types;
	}

	/**
	 * Prints the field with its assets.
	 *
	 * @param array  $item       Field settings.
	 * @param int    $item_index Position.
	 * @param object $form       Form widget.
	 */
	public function field_render( $item, $item_index, $form ) {
		$this->add_assets_depends( $form );
		$this->render( $item, $item_index, $form );
	}

	/**
	 * Cleans a submitted value.
	 *
	 * @param mixed $value Value.
	 * @param array $field Field.
	 * @return mixed
	 */
	public function sanitize_field( $value, $field ) {
		unset( $field );
		return sanitize_text_field( $value );
	}

	/**
	 * Puts controls after the "required" control of the fields repeater.
	 *
	 * @param array $controls           Controls.
	 * @param array $controls_to_inject Controls to add.
	 * @return array
	 */
	public function inject_field_controls( $controls, $controls_to_inject ) {
		$keys      = array_keys( $controls );
		$key_index = (int) array_search( 'required', $keys, true ) + 1;

		return array_merge(
			array_slice( $controls, 0, $key_index, true ),
			$controls_to_inject,
			array_slice( $controls, $key_index, null, true )
		);
	}
}
