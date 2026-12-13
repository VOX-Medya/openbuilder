<?php
/**
 * Loop parity dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Exposes the current loop parity. */
class Loop_Parity_Tag extends Loop_Tag {

	/**
	 * Context value.
	 *
	 * @var string
	 */
	protected $value = 'parity';
}
