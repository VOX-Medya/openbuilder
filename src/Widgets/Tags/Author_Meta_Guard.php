<?php
/**
 * Keeps author e-mail tags out of pages saved by non-admins.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Users who cannot manage options may not save an author tag that prints an
 * e-mail address, unless an administrator already placed it on the page.
 */
class Author_Meta_Guard {

	const PATTERN = '/\[elementor-tag.*?name=.*?"(author-meta|author-info).*?".*?settings=.*?".*?(user_email|email).*?".*?\]/';

	/**
	 * Filters the data before a document is saved.
	 *
	 * @param array                          $data     Document data.
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array
	 */
	public function filter( $data, $document ) {
		if ( current_user_can( 'manage_options' ) || empty( $data['elements'] ) ) {
			return $data;
		}

		if ( ! preg_match( self::PATTERN, (string) wp_json_encode( $data['elements'] ), $found ) ) {
			return $data;
		}

		if ( $this->placed_by_admin( $document, $found[0] ) ) {
			return $data;
		}

		return \Elementor\Plugin::$instance->db->iterate_data(
			$data,
			function ( $element ) {
				if ( isset( $element['elType'] ) && 'widget' === $element['elType']
					&& ! empty( $element['settings']['__dynamic__']['title'] )
					&& preg_match( self::PATTERN, (string) $element['settings']['__dynamic__']['title'] ) ) {
					$element['settings']['__dynamic__'] = array();
				}
				return $element;
			}
		);
	}

	/**
	 * Whether the same tag already exists on a page written by an admin.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @param string                        $tag      Tag shortcode.
	 * @return bool
	 */
	private function placed_by_admin( $document, $tag ) {
		$post   = get_post();
		$author = $post ? (int) $post->post_author : 0;
		if ( ! user_can( $author, 'manage_options' ) ) {
			return false;
		}
		return false !== strpos( (string) wp_json_encode( $document->get_elements_data() ), $tag );
	}
}
