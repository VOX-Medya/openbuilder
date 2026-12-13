<?php
/**
 * Query for posts related to the viewed one.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Same post type as the viewed post, sharing its terms or author, with a
 * fallback when nothing matches.
 */
class Related_Query extends Post_Query {

	/**
	 * Viewed post id, or null outside single views.
	 *
	 * @var int|null
	 */
	private $related_id = null;

	/**
	 * Fallback query arguments.
	 *
	 * @var array
	 */
	private $fallback;

	/**
	 * Constructor.
	 *
	 * @param \Elementor\Widget_Base $widget   Widget.
	 * @param string                 $group    Group control name.
	 * @param array                  $args     Arguments set by the widget.
	 * @param array                  $fallback Fallback arguments set by the widget.
	 */
	public function __construct( $widget, $group, $args = array(), $fallback = array() ) {
		parent::__construct( $widget, $group, $args );
		$this->fallback = $fallback;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_query() {
		$query = parent::get_query();
		if ( ! $query->post_count && $this->has_fallback() ) {
			$query = $this->fallback_query( $query );
		}
		return $query;
	}

	/**
	 * Whether a usable fallback is set.
	 *
	 * @return bool
	 */
	private function has_fallback() {
		switch ( $this->setting( 'related_fallback' ) ) {
			case 'fallback_recent':
				return true;
			case 'fallback_by_id':
				return ! empty( $this->setting( 'fallback_ids' ) );
		}
		return false;
	}

	/**
	 * Fallback argument unless the widget set one; a setting can replace the value.
	 *
	 * @param string $key     Argument.
	 * @param mixed  $value   Value.
	 * @param string $setting Setting key without prefix.
	 */
	private function fallback_arg( $key, $value, $setting = '' ) {
		if ( ! empty( $this->fallback[ $key ] ) ) {
			return;
		}
		$raw                    = $this->widget->get_settings();
		$this->fallback[ $key ] = ( '' !== $setting && ! empty( $raw[ $this->prefix . $setting ] ) ) ? $raw[ $this->prefix . $setting ] : $value;
	}

	/**
	 * Runs the fallback query.
	 *
	 * @param \WP_Query $original First query.
	 * @return \WP_Query
	 */
	private function fallback_query( $original ) {
		$type = get_post_type();

		$this->fallback_arg( 'ignore_sticky_posts', true );
		$this->fallback_arg( 'post_status', 'publish' );
		$this->fallback_arg( 'post_type', $type ? $type : array_keys( Group_Control_Query::public_post_types() ) );

		if ( 'fallback_by_id' === $this->setting( 'related_fallback' ) ) {
			$this->fallback_arg( 'post__in', array( 0 ), 'fallback_ids' );
			$this->fallback_arg( 'orderby', 'rand' );
		} else {
			$this->fallback_arg( 'orderby', 'date' );
			$this->fallback_arg( 'order', 'DESC' );
		}

		$this->fallback_arg( 'posts_per_page', $original->query_vars['posts_per_page'] );
		$this->fallback_arg( 'post__not_in', $original->query_vars['post__not_in'] );

		/** Filters the fallback query arguments (hook name kept for existing sites). */
		$this->fallback = apply_filters( 'elementor/query/fallback_query_args', $this->fallback, $this->widget );

		return new \WP_Query( $this->fallback );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function set_source() {
		parent::set_source();
		$id                      = get_queried_object_id();
		$this->related_id        = is_singular() && 0 !== $id ? $id : null;
		$this->args['post_type'] = get_post_type( $this->related_id );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function set_exclusions() {
		parent::set_exclusions();
		if ( $this->related_id ) {
			$ids                        = isset( $this->args['post__not_in'] ) ? $this->args['post__not_in'] : array();
			$ids[]                      = $this->related_id;
			$this->args['post__not_in'] = $ids;
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function set_terms() {
		$include    = $this->setting( 'include' );
		$taxonomies = $this->setting( 'related_taxonomies' );
		if ( null !== $include && null !== $taxonomies && self::has( 'terms', $include ) ) {
			$terms = array();
			foreach ( (array) $taxonomies as $taxonomy ) {
				$terms[ $taxonomy ] = wp_get_post_terms( $this->related_id, $taxonomy, array( 'fields' => 'tt_ids' ) );
			}
			$this->add_tax_query( $terms, false );
		}
		$this->add_terms_rule( 'exclude', 'exclude_term_ids', true );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function set_authors() {
		if ( self::has( 'authors', $this->setting( 'include' ) ) ) {
			$this->args['author__in'] = get_post_field( 'post_author', $this->related_id );
		}
	}
}
