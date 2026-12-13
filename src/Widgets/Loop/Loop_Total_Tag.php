<?php
/**
 * Loop total dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Exposes the current loop total. */
class Loop_Total_Tag extends Loop_Tag {

	/**
	 * Context value.
	 *
	 * @var string
	 */
	protected $value = 'total';
}
