<?php
/**
 * Keeps /page/N/ URLs of singular pages working when a listing paginates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress answers paged singular URLs with a 404 when the post itself has
 * no such page. Posts widgets in the content paginate on their own.
 */
class Posts_Pagination {

	/**
	 * Hooks.
	 */
	public function register() {
		// After the single template check, which loads the templates first (their body classes keep their order).
		add_filter( 'pre_handle_404', array( $this, 'allow_content_pagination' ), 11, 2 );
	}

	/**
	 * Widget names whose pagination counts.
	 *
	 * @return string[]
	 */
	public static function paginating_widget_names() {
		$names = array( 'posts', 'archive-posts', 'loop-grid', 'global' );
		/**
		 * Filters the listing widgets that paginate through the page URL.
		 *
		 * @param string[] $names Widget names.
		 */
		return (array) apply_filters( 'openbuilder/site/paginating_widgets', $names );
	}

	/**
	 * Whether a tree of elements paginates up to a page.
	 *
	 * @param array $elements Elements.
	 * @param int   $page     Page.
	 * @return bool
	 */
	public static function elements_allow_page( array $elements, $page ) {
		$names   = self::paginating_widget_names();
		$allowed = false;
		\Elementor\Plugin::$instance->db->iterate_data(
			$elements,
			function ( $element ) use ( $names, $page, &$allowed ) {
				if ( ! isset( $element['widgetType'] ) || ! in_array( $element['widgetType'], $names, true ) ) {
					return;
				}
				$settings = isset( $element['settings'] ) ? (array) $element['settings'] : array();
				if ( empty( $settings['pagination_type'] ) ) {
					$allowed = false;
					return;
				}
				// The last listing of the page decides.
				$allowed = empty( $settings['pagination_page_limit'] ) || Posts_Base::is_ajax_type( $settings['pagination_type'] ) || (int) $page <= (int) $settings['pagination_page_limit'];
			}
		);
		return $allowed;
	}

	/**
	 * `pre_handle_404`.
	 *
	 * @param bool      $handled  Whether it is handled.
	 * @param \WP_Query $wp_query Main query.
	 * @return bool
	 */
	public function allow_content_pagination( $handled, $wp_query ) {
		if ( $handled || empty( $wp_query->query_vars['page'] ) || ! is_singular() || empty( $wp_query->post ) ) {
			return $handled;
		}
		$document = \Elementor\Plugin::$instance->documents->get( $wp_query->post->ID );
		if ( ! $document ) {
			return $handled;
		}
		return self::elements_allow_page( $document->get_elements_data(), $wp_query->query_vars['page'] );
	}
}
