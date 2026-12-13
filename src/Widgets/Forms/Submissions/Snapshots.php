<?php
/**
 * Form snapshots.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Submissions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the field list of each form (post meta `__elementor_forms_snapshot`)
 * so submissions stay readable after the form changes or is deleted.
 */
class Snapshots {

	const META_KEY = '__elementor_forms_snapshot';

	/**
	 * Forms of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function get( $post_id ) {
		$value = get_post_meta( $post_id, self::META_KEY, true );
		$list  = $value ? json_decode( $value, true ) : array();
		return is_array( $list ) ? $list : array();
	}

	/**
	 * One form snapshot.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $form_id Element ID.
	 * @return array|null
	 */
	public static function find( $post_id, $form_id ) {
		foreach ( self::get( $post_id ) as $form ) {
			if ( isset( $form['id'] ) && $form_id === $form['id'] ) {
				return $form;
			}
		}
		return null;
	}

	/**
	 * Creates or replaces a form snapshot.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $form_id Element ID.
	 * @param array  $data    name and fields.
	 */
	public static function save( $post_id, $form_id, $data ) {
		$forms = array();
		foreach ( self::get( $post_id ) as $form ) {
			if ( isset( $form['id'] ) && $form_id !== $form['id'] ) {
				$forms[] = $form;
			}
		}
		$forms[] = array(
			'id'     => $form_id,
			'name'   => $data['name'],
			'fields' => $data['fields'],
		);
		update_post_meta( $post_id, self::META_KEY, wp_slash( wp_json_encode( $forms ) ) );
	}
}
