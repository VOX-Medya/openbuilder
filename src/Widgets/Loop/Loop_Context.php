<?php
/**
 * Scoped loop item state.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Restores the enclosing item after nested template rendering. */
class Loop_Context {

	/**
	 * Item stack.
	 *
	 * @var array[]
	 */
	private static $items = array();

	/**
	 * Active templates.
	 *
	 * @var int[]
	 */
	private static $templates = array();

	/**
	 * Enter an item. Index and start are zero based.
	 *
	 * @param int $index Item index.
	 * @param int $total Found items.
	 * @param int $start Items before this page.
	 */
	public static function push( $index, $total, $start = 0 ) {
		self::$items[] = array(
			'index' => (int) $index,
			'total' => (int) $total,
			'start' => (int) $start,
		);
	}

	/** Leave an item. */
	public static function pop() {
		array_pop( self::$items );
	}

	/**
	 * Current item, or null outside a loop.
	 *
	 * @return array|null
	 */
	public static function current() {
		return self::$items ? self::$items[ count( self::$items ) - 1 ] : null;
	}

	/**
	 * Whether another template can render (maximum depth three).
	 *
	 * @return bool
	 */
	public static function can_render() {
		return count( self::$templates ) < 3;
	}

	/**
	 * Enter a template.
	 *
	 * @param int $id Template ID.
	 * @return bool Whether entered.
	 */
	public static function enter_template( $id ) {
		if ( ! self::can_render() ) {
			return false;
		}
		self::$templates[] = (int) $id;
		return true;
	}

	/** Leave a template. */
	public static function leave_template() {
		array_pop( self::$templates );
	}

	/**
	 * Snapshot of WordPress post-data globals, including absent values.
	 *
	 * @return array
	 */
	public static function capture_postdata() {
		$state = array();
		foreach ( array( 'post', 'id', 'authordata', 'currentday', 'currentmonth', 'page', 'pages', 'multipage', 'more', 'numpages', 'wp_query' ) as $key ) {
			$state[ $key ] = array( array_key_exists( $key, $GLOBALS ), isset( $GLOBALS[ $key ] ) ? $GLOBALS[ $key ] : null );
		}
		return $state;
	}

	/**
	 * Reset WordPress and then restore the exact enclosing post data.
	 *
	 * @param array $state Snapshot.
	 */
	public static function restore_postdata( array $state ) {
		wp_reset_postdata();
		foreach ( $state as $key => $value ) {
			if ( $value[0] ) {
				$GLOBALS[ $key ] = $value[1]; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restores the WordPress post globals saved earlier by name.
			} else {
				unset( $GLOBALS[ $key ] );
			}
		}
	}
}
