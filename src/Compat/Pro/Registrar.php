<?php
/**
 * Base of the form registrars, mirroring the premium `Core\Utils\Registrar`.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps items by id. Add-ons type-hint the premium class names
 * (`Form_Actions_Registrar`, `Form_Fields_Registrar`, `Registrar`), which
 * ProHooks answers with the classes that extend this one.
 */
class Registrar {

	/**
	 * Registered items by id.
	 *
	 * @var array<string, object>
	 */
	private $items = array();

	/**
	 * Registers an item. An id that is already taken is kept (first one wins).
	 *
	 * @param object      $instance Item.
	 * @param string|null $id       Optional id; defaults to the item's `get_id()`, then its class name.
	 * @return bool Whether the item was registered.
	 */
	public function register( $instance, $id = null ) {
		if ( ! is_object( $instance ) ) {
			return false;
		}
		if ( ! $id ) {
			$id = method_exists( $instance, 'get_id' ) ? $instance->get_id() : get_class( $instance );
		}
		if ( $this->get( $id ) ) {
			return false;
		}
		$this->items[ (string) $id ] = $instance;
		return true;
	}

	/**
	 * One item, or all of them.
	 *
	 * @param string|null $id Id.
	 * @return object|array<string, object>|null
	 */
	public function get( $id = null ) {
		if ( ! $id ) {
			return $this->items;
		}
		return isset( $this->items[ $id ] ) ? $this->items[ $id ] : null;
	}
}
