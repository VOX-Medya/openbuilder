<?php
/**
 * Posts and terms already shown on the page.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared with the classic post listings, so "avoid duplicates" works across both.
 */
class Avoid_List {

	/**
	 * Post ids.
	 *
	 * @var int[]
	 */
	private static $posts = array();

	/**
	 * Term ids.
	 *
	 * @var int[]
	 */
	private static $terms = array();

	/**
	 * Positive ids.
	 *
	 * @param array $ids Ids.
	 * @return int[]
	 */
	private static function ids( array $ids ) {
		return array_values(
			array_filter(
				array_map( 'intval', $ids ),
				function ( $id ) {
					return $id > 0;
				}
			)
		);
	}

	/**
	 * Adds shown posts.
	 *
	 * @param array $ids Post ids.
	 */
	public static function add_posts( array $ids ) {
		$ids = self::ids( $ids );
		if ( ! $ids ) {
			return;
		}
		self::$posts = array_merge( self::$posts, $ids );
		if ( class_exists( '\OpenBuilder\Widgets\Site\Query\Query_Module' ) ) {
			\OpenBuilder\Widgets\Site\Query\Query_Module::remember_shown( $ids );
		}
	}

	/**
	 * Shown posts.
	 *
	 * @return int[]
	 */
	public static function posts() {
		$legacy = class_exists( '\OpenBuilder\Widgets\Site\Query\Query_Module' ) ? \OpenBuilder\Widgets\Site\Query\Query_Module::shown_ids() : array();
		return array_values( array_unique( array_merge( self::$posts, array_map( 'intval', (array) $legacy ) ) ) );
	}

	/**
	 * Adds shown terms.
	 *
	 * @param array $ids Term ids.
	 */
	public static function add_terms( array $ids ) {
		self::$terms = array_merge( self::$terms, self::ids( $ids ) );
	}

	/**
	 * Shown terms.
	 *
	 * @return int[]
	 */
	public static function terms() {
		return array_values( array_unique( self::$terms ) );
	}
}
