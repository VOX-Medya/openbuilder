<?php
/**
 * Previous page link.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-pagination-prev`.
 */
class Pagination_Prev extends Pagination_Button {

	const ELEMENT_TYPE = 'e-pagination-prev';
	const DIRECTION    = 'prev';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Previous', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-before';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function label() {
		return __( 'Previous', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param int $current Current page.
	 */
	protected function target_page( $current ) {
		return $current - 1;
	}
}
