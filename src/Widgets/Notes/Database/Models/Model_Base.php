<?php
/**
 * Base of the Notes models.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Models;

use OpenBuilder\Widgets\Notes\Database\Query\Model_Query_Builder;
use OpenBuilder\Widgets\Notes\Database\Query\Query_Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A row of a table as an object. Public properties are the columns; `$casts`
 * turns the database strings into the types the rest of the code expects.
 */
abstract class Model_Base implements \JsonSerializable {

	const TYPE_BOOLEAN      = 'boolean';
	const TYPE_COLLECTION   = 'collection';
	const TYPE_INTEGER      = 'integer';
	const TYPE_STRING       = 'string';
	const TYPE_JSON         = 'json';
	const TYPE_DATETIME     = 'datetime';
	const TYPE_DATETIME_GMT = 'datetime_gmt';

	/**
	 * Casts by property name.
	 *
	 * @var array
	 */
	protected static $casts = array();

	/**
	 * Connection the model was loaded with, null for the global one. Never serialised.
	 *
	 * @var \wpdb|null
	 */
	protected $connection = null;

	/**
	 * Constructor.
	 *
	 * @param array $fields Column => value, as the database returns them.
	 */
	public function __construct( array $fields ) {
		foreach ( $fields as $key => $value ) {
			if ( ! property_exists( $this, $key ) ) {
				continue;
			}

			$this->{$key} = empty( static::$casts[ $key ] ) ? $value : static::cast( $value, static::$casts[ $key ] );
		}
	}

	/**
	 * Sets the connection later queries of this model use.
	 *
	 * @param \wpdb|null $connection Connection.
	 * @return $this
	 */
	public function set_connection( ?\wpdb $connection ) {
		$this->connection = $connection;
		return $this;
	}

	/**
	 * Table name without the prefix. Every model names its table.
	 *
	 * @return string
	 */
	abstract public static function get_table();

	/**
	 * Query builder of the model's table.
	 *
	 * @param \wpdb|null $connection Connection. Defaults to the global one.
	 * @return Query_Builder
	 */
	public static function query( ?\wpdb $connection = null ) {
		$builder = new Model_Query_Builder( static::class, $connection );
		return $builder->from( static::get_table() );
	}

	/**
	 * Casts a database value.
	 *
	 * @param mixed  $value Value.
	 * @param string $type  One of the TYPE_ constants.
	 * @return mixed
	 */
	protected static function cast( $value, $type ) {
		if ( null === $value ) {
			return null;
		}

		switch ( $type ) {
			case self::TYPE_BOOLEAN:
				return (bool) $value;

			case self::TYPE_COLLECTION:
				return is_array( $value ) ? array_values( $value ) : array();

			case self::TYPE_INTEGER:
				return (int) $value;

			case self::TYPE_STRING:
				return (string) $value;

			case self::TYPE_JSON:
				return is_array( $value ) ? $value : json_decode( $value, true );

			case self::TYPE_DATETIME:
				return $value instanceof \DateTime ? $value : new \DateTime( $value );

			case self::TYPE_DATETIME_GMT:
				return $value instanceof \DateTime ? $value : new \DateTime( $value, new \DateTimeZone( 'GMT' ) );
		}

		return $value;
	}

	/**
	 * Turns a property into something json_encode handles.
	 *
	 * @param mixed       $value         Value.
	 * @param string|null $type          Cast type of the property.
	 * @param string      $property_name Property name.
	 * @return mixed
	 */
	protected static function json_serialize_property( $value, $type, $property_name ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ( self::TYPE_DATETIME === $type || self::TYPE_DATETIME_GMT === $type ) && $value instanceof \DateTime ) {
			return $value->format( 'c' );
		}

		return $value;
	}

	/**
	 * Public properties, with lists of models and dates made ready for JSON.
	 *
	 * @return array
	 */
	#[\ReturnTypeWillChange]
	public function jsonSerialize() {
		$out = array();

		foreach ( get_object_vars( $this ) as $key => $value ) {
			if ( 'connection' === $key ) {
				continue;
			}

			if ( null === $value ) {
				$out[ $key ] = null;
				continue;
			}

			$type  = isset( static::$casts[ $key ] ) ? static::$casts[ $key ] : null;
			$value = static::json_serialize_property( $value, $type, $key );

			if ( is_array( $value ) ) {
				$value = array_map(
					static function ( $item ) {
						return $item instanceof \JsonSerializable ? $item->jsonSerialize() : $item;
					},
					$value
				);
			} elseif ( $value instanceof \JsonSerializable ) {
				$value = $value->jsonSerialize();
			}

			$out[ $key ] = $value;
		}

		return $out;
	}
}
