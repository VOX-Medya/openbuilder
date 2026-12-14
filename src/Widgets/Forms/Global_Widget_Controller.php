<?php
/**
 * Editor data endpoint of the global widget templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Data\Base\Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `GET /wp-json/elementor/v1/global-widget/templates?ids=12,34`: the data
 * command `global-widget/templates` the editor uses to load the template
 * element (first element of the `widget` library document) of each global
 * widget. Same route, parameter and response shape as Elementor Pro's
 * controller: an object keyed by template ID, each value the element data.
 *
 * Unlike Pro's controller it only ever answers for real, readable `widget`
 * templates (see Global_Widgets::can_read_in_editor()): other library
 * templates, pages, trashed, missing and forbidden IDs are all left out of
 * the answer in the same way, so the response does not tell them apart.
 */
class Global_Widget_Controller extends Controller {

	/**
	 * Most template IDs one request reads.
	 */
	const MAX_IDS = 200;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'global-widget/templates';
	}

	/**
	 * No sub-endpoints: only the collection route.
	 */
	public function register_endpoints() {}

	/**
	 * Template elements by ID.
	 *
	 * @param \WP_REST_Request $request Request with `ids` (comma separated).
	 * @return array Template ID => element data.
	 */
	public function get_items( $request ) {
		$result = array();

		foreach ( self::parse_ids( $request->get_param( 'ids' ) ) as $template_id ) {
			$element = Global_Widgets::get_template_element( $template_id );
			if ( $element ) {
				$result[ $template_id ] = $element;
			}
		}

		return $result;
	}

	/**
	 * Any user who can edit posts may ask; each template is checked on its own.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function get_permission_callback( $request ) {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Positive, unique template IDs from the `ids` parameter.
	 *
	 * @param mixed $ids Comma separated string (or an array).
	 * @return int[]
	 */
	public static function parse_ids( $ids ) {
		if ( is_array( $ids ) ) {
			$ids = implode( ',', array_filter( $ids, 'is_scalar' ) );
		}
		if ( is_int( $ids ) ) {
			$ids = (string) $ids;
		}
		if ( ! is_string( $ids ) || '' === $ids ) {
			return array();
		}

		$list = array();
		foreach ( explode( ',', $ids ) as $part ) {
			$part = trim( $part );
			if ( '' !== $part && ctype_digit( $part ) && (int) $part > 0 ) {
				$list[ (int) $part ] = (int) $part;
			}
		}

		return array_slice( array_values( $list ), 0, self::MAX_IDS );
	}
}
