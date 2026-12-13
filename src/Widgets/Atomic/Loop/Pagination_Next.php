<?php
/**
 * Next page link.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-pagination-next`.
 */
class Pagination_Next extends Pagination_Button {

	const ELEMENT_TYPE = 'e-pagination-next';
	const DIRECTION    = 'next';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Next', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-after';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function label() {
		return __( 'Next', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param int $current Current page.
	 */
	protected function target_page( $current ) {
		return $current + 1;
	}
}
