<?php
/**
 * Registrar handed to `elementor_pro/forms/fields/register`.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field add-ons call `$registrar->register( new My_Field() )`. A field built
 * on Field_Base hooks itself into the form when it is constructed, so the
 * registrar only has to keep it.
 */
class Fields_Registrar {

	/**
	 * Registered fields by id.
	 *
	 * @var array<string, object>
	 */
	private $items = array();

	/**
	 * Keeps a field.
	 *
	 * @param object      $instance Field.
	 * @param string|null $id       Id, defaults to the field type.
	 * @return bool
	 */
	public function register( $instance, $id = null ) {
		if ( ! is_object( $instance ) ) {
			return false;
		}
		if ( null === $id ) {
			$id = method_exists( $instance, 'get_id' ) ? $instance->get_id() : get_class( $instance );
		}
		$this->items[ (string) $id ] = $instance;
		return true;
	}

	/**
	 * One field, or all of them.
	 *
	 * @param string|null $id Id.
	 * @return object|array<string, object>|null
	 */
	public function get( $id = null ) {
		if ( null === $id ) {
			return $this->items;
		}
		return isset( $this->items[ $id ] ) ? $this->items[ $id ] : null;
	}
}
