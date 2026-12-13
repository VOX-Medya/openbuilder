<?php
/**
 * Registered loop template types.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts first (the default), then what plugins register.
 */
class Template_Types {

	/**
	 * Action third-party code uses to add template types.
	 */
	const REGISTER_ACTION = 'openbuilder/atomic/loop/register_template_types';

	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Types by id.
	 *
	 * @var Template_Type[]
	 */
	private $types = array();

	/**
	 * Default id.
	 *
	 * @var string
	 */
	private $default_id = '';

	/**
	 * Registry.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register( new Post_Type(), true );
		}
		return self::$instance;
	}

	/**
	 * Adds a type.
	 *
	 * @param Template_Type $type       Type.
	 * @param bool          $is_default Default type.
	 */
	public function register( $type, $is_default = false ) {
		$this->types[ $type->get_id() ] = $type;
		if ( $is_default || '' === $this->default_id ) {
			$this->default_id = $type->get_id();
		}
	}

	/**
	 * A type.
	 *
	 * @param string $id Id.
	 * @return Template_Type|null
	 */
	public function get( $id ) {
		return isset( $this->types[ $id ] ) ? $this->types[ $id ] : null;
	}

	/**
	 * All types.
	 *
	 * @return Template_Type[]
	 */
	public function all() {
		return $this->types;
	}

	/**
	 * Default id.
	 *
	 * @return string
	 */
	public function default_id() {
		return $this->default_id;
	}

	/**
	 * Ids of types without pages.
	 *
	 * @return string[]
	 */
	public function ids_without_pagination() {
		$ids = array();
		foreach ( $this->types as $id => $type ) {
			if ( ! $type->supports_pagination() ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
}
