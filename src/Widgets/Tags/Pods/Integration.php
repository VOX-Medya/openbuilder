<?php
/**
 * Pods field tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Pods;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pods field tags. Loaded only when Pods is active.
 */
class Integration {

	const GROUP = 'Pods';

	/**
	 * Group title.
	 *
	 * @return string
	 */
	public function get_group_title() {
		return __( 'Pods', 'openbuilder' );
	}

	/**
	 * Tag classes.
	 *
	 * @return string[]
	 */
	public function get_tag_classes() {
		return array( Text::class, Date::class, Date_Time::class, Image::class, Gallery::class, Url::class, Numeric::class );
	}

	/**
	 * No extra hooks.
	 */
	public function register_hooks() {}

	/**
	 * Whether a file field holds one ("single") or many files.
	 *
	 * @param array $field  Field.
	 * @param bool  $single Single file.
	 * @return bool
	 */
	private static function is_file( array $field, $single = true ) {
		return 'file' === $field['type'] && ( $single ? 'single' : 'multi' ) === $field['options']['file_format_type'];
	}

	/**
	 * Whether a field holds images.
	 *
	 * @param array $field  Field.
	 * @param bool  $single Single image.
	 * @return bool
	 */
	private static function is_image( array $field, $single = true ) {
		return isset( $field['options']['file_type'] ) && 'images' === $field['options']['file_type'] && self::is_file( $field, $single );
	}

	/**
	 * Whether a field fits one of the types.
	 *
	 * @param string[] $types Types, including the pseudo types pods_image, pods_url and pods_gallery.
	 * @param array    $field Field.
	 * @return bool
	 */
	private static function fits( array $types, array $field ) {
		if ( in_array( 'pods_image', $types, true ) && self::is_image( $field ) ) {
			return true;
		}
		if ( in_array( 'pods_url', $types, true ) && in_array( $field['type'], array( 'email', 'file', 'website', 'phone' ), true ) ) {
			return 'file' !== $field['type'] || self::is_file( $field );
		}
		if ( in_array( 'pods_gallery', $types, true ) && self::is_image( $field, false ) ) {
			return true;
		}
		return in_array( $field['type'], $types, true );
	}

	/**
	 * Adds the "key" select ("pod:pod_id:field").
	 *
	 * @param \Elementor\Core\DynamicTags\Base_Tag $tag   Tag.
	 * @param string[]                             $types Field types.
	 */
	public static function add_key_control( $tag, array $types ) {
		$groups = array();
		if ( function_exists( 'pods_api' ) ) {
			$pods = pods_api()->load_pods(
				array(
					'table_info' => true,
					'fields'     => true,
				)
			);
			foreach ( $pods as $pod ) {
				$options = array();
				foreach ( $pod['fields'] as $field ) {
					if ( self::fits( $types, $field ) ) {
						$options[ $pod['name'] . ':' . $field['pod_id'] . ':' . $field['name'] ] = $field['label'];
					}
				}
				if ( ! $options ) {
					continue;
				}
				if ( 1 === count( $options ) ) {
					$options = array( -1 => ' -- ' ) + $options;
				}
				$groups[] = array(
					'label'   => $pod['name'],
					'options' => $options,
				);
			}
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
	 * Field data for a saved key, read from the current post.
	 *
	 * @param string $key Saved key.
	 * @return array|false False for an empty key, empty array when the pod is missing.
	 */
	public static function field( $key ) {
		if ( empty( $key ) ) {
			return false;
		}

		$parts = explode( ':', $key );
		$pod   = pods( $parts[0], get_the_ID() );
		if ( false === $pod ) {
			return array();
		}

		$meta_key = isset( $parts[2] ) ? $parts[2] : '';
		return array(
			'field'   => isset( $pod->fields[ $meta_key ] ) ? $pod->fields[ $meta_key ] : null,
			'value'   => $pod->field( $meta_key ),
			'display' => $pod->display( $meta_key ),
			'pod'     => $pod,
			'key'     => $meta_key,
		);
	}
}
