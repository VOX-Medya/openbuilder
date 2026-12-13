<?php
/**
 * Pagination helpers shared by templates and listing widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides whether a paged URL such as /page/3/ is served by a listing widget.
 *
 * WordPress marks paged single views as 404 when the main query has no such
 * page. Listing widgets inside templates paginate on their own, so those URLs
 * must stay valid.
 */
final class Pagination {

	/**
	 * Widget types that can paginate.
	 *
	 * @return string[]
	 */
	public static function paginating_widgets() {
		$names = array( 'posts', 'archive-posts', 'loop-grid', 'global' );

		/**
		 * Filters the widget types that can add pagination links.
		 *
		 * @param string[] $names Widget type names.
		 */
		$names = (array) apply_filters( 'openbuilder/pagination/widgets', $names );

		$registered = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();

		return array_values(
			array_filter(
				$names,
				function ( $name ) use ( $registered ) {
					return isset( $registered[ $name ] );
				}
			)
		);
	}

	/**
	 * Whether an element tree holds a listing widget whose pagination reaches the page.
	 *
	 * @param array $elements     Elements data.
	 * @param int   $current_page Requested page.
	 * @return bool
	 */
	public static function allows_page( array $elements, $current_page ) {
		$widgets = self::paginating_widgets();
		$allowed = false;

		if ( empty( $widgets ) ) {
			return false;
		}

		\Elementor\Plugin::$instance->db->iterate_data(
			$elements,
			function ( $element ) use ( $widgets, $current_page, &$allowed ) {
				if ( ! isset( $element['widgetType'] ) || ! in_array( $element['widgetType'], $widgets, true ) ) {
					return;
				}
				// The last listing widget in the tree decides, as before.
				$allowed = self::element_allows_page( $element, $current_page );
			}
		);

		return $allowed;
	}

	/**
	 * Whether one listing widget allows the page.
	 *
	 * @param array $element      Element data.
	 * @param int   $current_page Requested page.
	 * @return bool
	 */
	private static function element_allows_page( array $element, $current_page ) {
		$settings = isset( $element['settings'] ) ? (array) $element['settings'] : array();

		if ( empty( $settings['pagination_type'] ) ) {
			return false;
		}

		$loads_more = in_array( $settings['pagination_type'], array( 'load_more_on_click', 'load_more_infinite_scroll' ), true );

		if ( empty( $settings['pagination_page_limit'] ) || $loads_more ) {
			return true;
		}

		return (int) $current_page <= (int) $settings['pagination_page_limit'];
	}
}
