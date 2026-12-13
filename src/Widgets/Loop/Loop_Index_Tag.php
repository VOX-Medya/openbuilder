<?php
/**
 * Loop index dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Exposes the current loop index. */
class Loop_Index_Tag extends Loop_Tag {

	/**
	 * Context value.
	 *
	 * @var string
	 */
	protected $value = 'index';
}
