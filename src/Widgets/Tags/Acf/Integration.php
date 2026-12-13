<?php
/**
 * Advanced Custom Fields tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Acf;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ACF field tags. Loaded only when ACF 5+ is active.
 */
class Integration {

	const GROUP = 'acf';

	/**
	 * Group title.
	 *
	 * @return string
	 */
	public function get_group_title() {
		return __( 'ACF', 'openbuilder' );
	}

	/**
	 * Tag classes.
	 *
	 * @return string[]
	 */
	public function get_tag_classes() {
		return array( Text::class, Image::class, Url::class, Gallery::class, File::class, Number::class, Color::class, Date_Time::class );
	}

	/**
	 * Hooks that do not depend on tag registration.
	 */
	public function register_hooks() {
		add_filter( 'acf/pre_load_post_id', array( $this, 'preview_post_id' ), 10, 2 );
		add_filter( 'elementor/atomic/dynamic_tags/select_control_options', array( $this, 'url_field_options' ), 10, 3 );
	}

	/**
	 * Previews read the fields of the real post, not of its revision.
	 *
	 * @param mixed $null    Short-circuit value.
	 * @param mixed $post_id Post id or object.
	 * @return mixed
	 */
	public function preview_post_id( $null, $post_id ) {
		if ( ! $post_id || ! is_preview() ) {
			return $null;
		}
		if ( $post_id instanceof \WP_Post ) {
			return $post_id->ID;
		}
		if ( $post_id instanceof \WP_Term ) {
			return $post_id->term_id;
		}
		return $post_id;
	}

	/**
	 * Retain v4 URL fields and add the newly supported URL sources.
	 *
	 * @param array $options Options.
	 * @param array $control Control.
	 * @param array $tag     Tag config.
	 * @return array
	 */
	public function url_field_options( $options, $control, $tag ) {
		if ( empty( $tag['name'] ) || 'acf-url' !== $tag['name'] || empty( $control['name'] ) || 'key' !== $control['name'] || ! function_exists( 'acf_get_field' ) ) {
			return $options;
		}

		$filtered = array();
		foreach ( $options as $value => $label ) {
			$parts    = explode( ':', (string) $value, 2 );
			$selector = ( 'options' === $parts[0] && isset( $parts[1] ) ) ? $parts[1] : $parts[0];
			$field    = acf_get_field( $selector );
			if ( false !== strpos( $selector, ':' ) || ( $field && 'group' === $field['type'] ) ) {
				$path  = explode( ':', (string) $value );
				$field = acf_get_field( end( $path ) );
			}
			if ( is_array( $field ) && isset( $field['type'] ) && in_array( $field['type'], array( 'url', 'link', 'user', 'oembed' ), true ) ) {
				$filtered[ $value ] = $label;
			}
		}

		return $filtered ? $filtered : $options;
	}

	/**
	 * Grouped field options ("field_key:field_name" => label) for a set of field types.
	 *
	 * @param string[] $types Field types.
	 * @return array
	 */
	public static function field_groups( array $types ) {
		$groups       = array();
		$option_pages = array();

		if ( function_exists( 'acf_options_page' ) ) {
			foreach ( array_keys( acf_options_page()->get_pages() ) as $slug ) {
				foreach ( acf_get_field_groups( array( 'options_page' => $slug ) ) as $group ) {
					$option_pages[] = $group['ID'];
				}
			}
		}

		foreach ( acf_get_field_groups() as $group ) {
			$fields = acf_get_fields( ! empty( $group['ID'] ) ? $group['ID'] : $group );
			if ( ! is_array( $fields ) ) {
				continue;
			}

			$on_options   = in_array( $group['ID'], $option_pages, true );
			$options_only = $on_options && 1 === count( $group['location'] );
			$options      = array();

			foreach ( $fields as $field ) {
				if ( 'group' === $field['type'] ) {
					self::group_options( $groups, $field, $types, $group['title'], array(), $on_options, $options_only );
				}
				if ( ! in_array( $field['type'], $types, true ) ) {
					continue;
				}
				if ( $on_options ) {
					$options[ 'options:' . $field['name'] ] = __( 'Options', 'openbuilder' ) . ':' . $field['label'];
					if ( $options_only ) {
						continue;
					}
				}
				$options[ $field['key'] . ':' . $field['name'] ] = $field['label'];
			}

			if ( ! $options ) {
				continue;
			}
			if ( 1 === count( $options ) ) {
				$options = array( -1 => ' -- ' ) + $options;
			}

			$groups[] = array(
				'label'   => $group['title'],
				'options' => $options,
			);
		}

		return $groups;
	}

	/**
	 * List group leaves without exposing repeaters or flexible layouts.
	 *
	 * @param mixed &$groups      Groups.
	 * @param array $parent       Parent.
	 * @param array $types        Types.
	 * @param mixed $label        Label.
	 * @param array $path         Path.
	 * @param mixed $on_options   On options.
	 * @param mixed $options_only Options only.
	 */
	private static function group_options( &$groups, array $parent, array $types, $label, array $path, $on_options, $options_only ) {
		$path[]  = $parent['key'];
		$label  .= ' / ' . $parent['label'];
		$options = array();
		foreach ( acf_get_fields( $parent ) ?: array() as $child ) {
			if ( 'group' === $child['type'] ) {
				self::group_options( $groups, $child, $types, $label, $path, $on_options, $options_only );
			} elseif ( in_array( $child['type'], $types, true ) ) {
				$key = implode( ':', array_merge( $path, array( $child['key'] ) ) );
				if ( $on_options ) {
					$options[ 'options:' . $key ] = __( 'Options', 'openbuilder' ) . ':' . $child['label'];
				}
				if ( ! $options_only ) {
					$options[ $key ] = $child['label'];
				}
			}
		}
		if ( $options ) {
			$groups[] = array(
				'label'   => $label,
				'options' => $options,
			);
		}
	}

	/**
	 * Adds the "key" select to a tag.
	 *
	 * @param \Elementor\Core\DynamicTags\Base_Tag $tag Tag with get_supported_fields().
	 */
	public static function add_key_control( $tag ) {
		$tag->add_control(
			'key',
			array(
				'label'  => __( 'Key', 'openbuilder' ),
				'type'   => Controls_Manager::SELECT,
				'groups' => self::field_groups( $tag->get_supported_fields() ),
			)
		);
	}

	/**
	 * Field object and meta name for a saved "field_key:field_name" key, read
	 * from the term, the loop post or the queried object.
	 *
	 * @param string $key          Saved key.
	 * @param bool   $format_value Format value.
	 * @return array Empty, or array( field|false, meta_key ).
	 */
	public static function field( $key, $format_value = true ) {
		if ( empty( $key ) ) {
			return array();
		}

		$parts     = explode( ':', $key );
		$is_option = 'options' === $parts[0];
		$path      = $is_option ? array_slice( $parts, 1 ) : $parts;
		$parent    = acf_get_field( $path[0] );
		if ( $parent && 'group' === $parent['type'] && isset( $path[1] ) ) {
			$value = get_field( $parent['key'], self::context( $is_option ), $format_value );
			$child = $parent;
			foreach ( array_slice( $path, 1 ) as $child_key ) {
				$found = false;
				foreach ( acf_get_fields( $child ) ?: array() as $candidate ) {
					if ( $candidate['key'] === $child_key ) {
						$found = $candidate;
						break;
					}
				}
				if ( ! $found ) {
					return array( false, '' );
				}
				$child = $found;
				$value = is_array( $value ) ? ( $value[ $format_value ? $child['name'] : $child['key'] ] ?? null ) : null;
			}
			$child['value'] = $value;
			return array( $child, $child['name'] );
		}
		$field_key = $parts[0];
		$meta_key  = isset( $parts[1] ) ? $parts[1] : null;

		$selector = $is_option ? $meta_key : $field_key;
		$field    = get_field_object( $selector, self::context( $is_option ), $format_value );

		return array( $field, $meta_key );
	}

	/**
	 * Use the same source for formatted and raw values, including options and users.
	 *
	 * @param mixed $is_option Is option.
	 * @return mixed
	 */
	private static function context( $is_option ) {
		if ( $is_option ) {
			return 'options';
		}
		if ( \OpenBuilder\Widgets\Tags\Module::is_loop_taxonomy() ) {
			return $GLOBALS['wp_query']->loop_term;
		}
		if ( self::in_post_loop() ) {
			return get_the_ID();
		}
		$object = get_queried_object();
		return $object instanceof \WP_User ? 'user_' . $object->ID : $object;
	}

	/**
	 * Unformatted ACF value in the tag's source context.
	 *
	 * @param mixed $key Key.
	 * @return mixed
	 */
	public static function raw_value( $key ) {
		$result = self::field( $key, false );
		return $result[0]['value'] ?? null;
	}

	/**
	 * Normalize the three user return formats without exposing profile fields.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public static function users( $value ) {
		if ( ! is_array( $value ) || isset( $value['ID'] ) || isset( $value['id'] ) ) {
			$value = array( $value );
		}
		$users = array();
		foreach ( $value as $item ) {
			$id   = is_array( $item ) ? ( $item['ID'] ?? $item['id'] ?? 0 ) : $item;
			$user = $id instanceof \WP_User ? $id : ( is_numeric( $id ) ? get_user_by( 'id', (int) $id ) : false );
			if ( $user ) {
				$users[] = $user;
			}
		}
		return $users;
	}

	/**
	 * Whether a loop item template or a v4 loop is rendering a post.
	 *
	 * @return bool
	 */
	private static function in_post_loop() {
		$document = \Elementor\Plugin::$instance->documents->get_current();
		if ( $document && 'loop-item' === $document::get_type() ) {
			return true;
		}
		return class_exists( '\OpenBuilder\Widgets\Atomic\Loop_Context' ) && \OpenBuilder\Widgets\Atomic\Loop_Context::is_active();
	}
}
