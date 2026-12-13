<?php
/**
 * Toolset Types field tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Toolset;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Toolset field tags. Loaded only when Toolset Types is active.
 */
class Integration {

	const GROUP = 'Toolset';

	/**
	 * Group title.
	 *
	 * @return string
	 */
	public function get_group_title() {
		return __( 'Toolset', 'openbuilder' );
	}

	/**
	 * Tag classes.
	 *
	 * @return string[]
	 */
	public function get_tag_classes() {
		return array( Text::class, Date::class, Image::class, Url::class, Gallery::class );
	}

	/**
	 * No extra hooks.
	 */
	public function register_hooks() {}

	/**
	 * Whether an image field is single (or repeating, for galleries).
	 *
	 * @param array $field  Field.
	 * @param bool  $single Single image.
	 * @return bool
	 */
	private static function is_image( array $field, $single = true ) {
		return 'image' === $field['type'] && ! empty( $field['data'] ) && ( $single ? '0' : '1' ) === $field['data']['repetitive'];
	}

	/**
	 * Adds the "key" select ("group:field").
	 *
	 * @param \Elementor\Core\DynamicTags\Base_Tag $tag   Tag.
	 * @param string[]                             $types Field types, including toolset_image and toolset_gallery.
	 */
	public static function add_key_control( $tag, array $types ) {
		$groups = array();
		foreach ( (array) wpcf_admin_fields_get_groups() as $group ) {
			$fields = wpcf_admin_fields_get_fields_by_group( $group['id'] );
			if ( ! is_array( $fields ) ) {
				continue;
			}
			$options = array();
			foreach ( $fields as $field_key => $field ) {
				if ( ! is_array( $field ) || empty( $field['type'] ) ) {
					continue;
				}
				$fits = ( in_array( 'toolset_image', $types, true ) && self::is_image( $field ) )
					|| ( in_array( 'toolset_gallery', $types, true ) && self::is_image( $field, false ) )
					|| in_array( $field['type'], $types, true );
				if ( $fits ) {
					$options[ $group['slug'] . ':' . $field_key ] = $field['name'];
				}
			}
			if ( ! $options ) {
				continue;
			}
			if ( 1 === count( $options ) ) {
				$options = array( -1 => ' -- ' ) + $options;
			}
			$groups[] = array(
				'label'   => $group['name'],
				'options' => $options,
			);
		}

		$tag->add_control(
			'key',
			array(
				'label'  => __( 'Key', 'openbuilder' ),
				'type'   => Controls_Manager::SELECT,
				'groups' => $groups,
			)
		);
	}

	/**
	 * Field key and definition for a saved key.
	 *
	 * @param string $key Saved "group:field" key.
	 * @return array|null array( field_key, field ) or null.
	 */
	public static function field( $key ) {
		if ( empty( $key ) || ! function_exists( 'types_render_field' ) ) {
			return null;
		}
		$parts     = explode( ':', $key );
		$field_key = isset( $parts[1] ) ? $parts[1] : '';
		return array( $field_key, wpcf_admin_fields_get_field( $field_key ) );
	}
}
