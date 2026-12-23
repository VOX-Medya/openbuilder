<?php
/**
 * Older "posts" query group control.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Controls;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Base;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Source, manual selection, authors and term filters, saved as
 * `<name>_post_type`, `<name>_posts_ids`, `<name>_authors` and
 * `<name>_<taxonomy>_ids`. Used by the older products widget.
 */
class Group_Control_Posts extends Group_Control_Base {

	/**
	 * Fields.
	 *
	 * @var array
	 */
	protected static $fields;

	/**
	 * Group type.
	 *
	 * @return string
	 */
	public static function get_type() {
		return 'posts';
	}

	/**
	 * Public post types (name => label).
	 *
	 * @param array $args Extra get_post_types() arguments.
	 * @return array
	 */
	public static function public_post_types( $args = array() ) {
		$query = array( 'show_in_nav_menus' => true );
		if ( ! empty( $args['post_type'] ) ) {
			$query['name'] = $args['post_type'];
			unset( $args['post_type'] );
		}
		$types = array();
		foreach ( get_post_types( wp_parse_args( $query, $args ), 'objects' ) as $name => $object ) {
			$types[ $name ] = $object->label;
		}
		/** Filters this list of post types while the pro-hooks module is active. */
		return ProHooks::filter( 'elementor_pro/utils/get_public_post_types', $types );
	}

	/**
	 * Base fields.
	 *
	 * @return array
	 */
	protected function init_fields() {
		return array(
			'post_type' => array(
				'label' => __( 'Source', 'openbuilder' ),
				'type'  => Controls_Manager::SELECT,
			),
			'posts_ids' => array(
				'label'       => __( 'Search & Select', 'openbuilder' ),
				'type'        => 'query',
				'post_type'   => '',
				'options'     => array(),
				'label_block' => true,
				'multiple'    => true,
				'filter_type' => 'by_id',
				'condition'   => array( 'post_type' => 'by_id' ),
				'export'      => false,
			),
			'authors'   => array(
				'label'       => __( 'Author', 'openbuilder' ),
				'label_block' => true,
				'type'        => 'query',
				'multiple'    => true,
				'default'     => array(),
				'options'     => array(),
				'filter_type' => 'author',
				'condition'   => array( 'post_type!' => array( 'by_id', 'current_query' ) ),
				'export'      => false,
			),
		);
	}

	/**
	 * Source options and one term field per taxonomy.
	 *
	 * @param array $fields Fields.
	 * @return array
	 */
	protected function prepare_fields( $fields ) {
		$args       = $this->get_args();
		$post_types = self::public_post_types( ! empty( $args['post_type'] ) ? array( 'post_type' => $args['post_type'] ) : array() );

		$options                  = $post_types;
		$options['by_id']         = __( 'Manual Selection', 'openbuilder' );
		$options['current_query'] = __( 'Current Query', 'openbuilder' );

		$fields['post_type']['options']     = $options;
		$fields['post_type']['default']     = key( $post_types );
		$fields['posts_ids']['object_type'] = array_keys( $post_types );

		$taxonomies = get_taxonomies( array( 'show_in_nav_menus' => true ), 'objects' );
		if ( ! empty( $args['post_type'] ) ) {
			$taxonomies = array_filter(
				$taxonomies,
				function ( $object ) use ( $args ) {
					return in_array( $args['post_type'], (array) $object->object_type ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
				}
			);
		}

		foreach ( $taxonomies as $taxonomy => $object ) {
			$field = array(
				'label'       => $object->label,
				'type'        => 'query',
				'label_block' => true,
				'multiple'    => true,
				'object_type' => $taxonomy,
				'options'     => array(),
				'condition'   => array( 'post_type' => $object->object_type ),
				'export'      => false,
			);

			if ( wp_count_terms( $taxonomy ) > 15 ) {
				$field['filter_type'] = 'taxonomy';
			} else {
				$field['type'] = Controls_Manager::SELECT2;
				foreach ( get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
					)
				) as $term ) {
					$field['options'][ $term->term_id ] = $term->name;
				}
			}

			$fields[ $taxonomy . '_ids' ] = $field;
		}

		return parent::prepare_fields( $fields );
	}

	/**
	 * No popover.
	 *
	 * @return array
	 */
	protected function get_default_options() {
		return array( 'popover' => false );
	}

	/**
	 * Query arguments from the group settings.
	 *
	 * @param string $prefix   Group name.
	 * @param array  $settings Widget settings.
	 * @return array
	 */
	public static function get_query_args( $prefix, $settings ) {
		$settings = wp_parse_args(
			$settings,
			array(
				$prefix . '_post_type' => 'post',
				$prefix . '_posts_ids' => array(),
				'orderby'              => 'date',
				'order'                => 'desc',
				'posts_per_page'       => 3,
				'offset'               => 0,
			)
		);

		$post_type = $settings[ $prefix . '_post_type' ];

		if ( 'current_query' === $post_type ) {
			return ProHooks::filter( 'elementor_pro/query_control/get_query_args/current_query', $GLOBALS['wp_query']->query_vars );
		}

		$args = array(
			'orderby'             => $settings['orderby'],
			'order'               => $settings['order'],
			'ignore_sticky_posts' => 1,
			'post_status'         => 'publish',
		);

		if ( 'by_id' === $post_type ) {
			$args['post_type']      = array_keys( self::public_post_types() );
			$args['posts_per_page'] = -1;
			$args['post__in']       = $settings[ $prefix . '_posts_ids' ];
			if ( empty( $args['post__in'] ) ) {
				$args['post__in'] = array( 0 );
			}
		} else {
			$args['post_type']      = $post_type;
			$args['posts_per_page'] = $settings['posts_per_page'];
			$args['tax_query']      = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			if ( 0 < $settings['offset'] ) {
				$args['offset_to_fix'] = $settings['offset'];
			}
			foreach ( get_object_taxonomies( $post_type, 'objects' ) as $object ) {
				$key = $prefix . '_' . $object->name . '_ids';
				if ( ! empty( $settings[ $key ] ) ) {
					$args['tax_query'][] = array(
						'taxonomy' => $object->name,
						'field'    => 'term_id',
						'terms'    => $settings[ $key ],
					);
				}
			}
		}

		if ( ! empty( $settings[ $prefix . '_authors' ] ) ) {
			$args['author__in'] = $settings[ $prefix . '_authors' ];
		}

		$not_in = array();
		if ( ! empty( $settings['exclude'] ) ) {
			if ( in_array( 'current_post', $settings['exclude'], true ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$post_id = isset( $_REQUEST['post_id'] ) ? absint( $_REQUEST['post_id'] ) : 0;
				if ( wp_doing_ajax() && $post_id ) {
					$not_in[] = $post_id;
				} elseif ( is_singular() ) {
					$not_in[] = get_queried_object_id();
				}
			}
			if ( in_array( 'manual_selection', $settings['exclude'], true ) && ! empty( $settings['exclude_ids'] ) ) {
				$not_in = array_merge( $not_in, $settings['exclude_ids'] );
			}
		}
		$args['post__not_in'] = $not_in;

		return $args;
	}
}
