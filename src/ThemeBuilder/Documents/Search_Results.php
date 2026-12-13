<?php
/**
 * Search Results template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Search Results template.
 */
class Search_Results extends Archive {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'search-results';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Search Results', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Search Results', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'search-results';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_sub_type() {
		return 'search';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_default() {
		return 'search';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_options() {
		return array(
			'archive' => array(
				'label'   => __( 'Archive', 'openbuilder' ),
				'options' => array( 'search' => __( 'Search Results', 'openbuilder' ) ),
			),
		);
	}
}
