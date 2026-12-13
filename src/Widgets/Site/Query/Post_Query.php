<?php
/**
 * Builds the WP_Query of a listing widget from its query group settings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns `{group}_*` settings into WP_Query arguments. The filters and actions
 * keep the names sites already hook into (`elementor/query/...`).
 */
class Post_Query {

	/**
	 * Widget.
	 *
	 * @var \Elementor\Widget_Base
	 */
	protected $widget;

	/**
	 * Setting key prefix, e.g. `posts_`.
	 *
	 * @var string
	 */
	protected $prefix;

	/**
	 * Query arguments being built.
	 *
	 * @var array
	 */
	protected $args;

	/**
	 * Widget settings with defaults.
	 *
	 * @var array
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param \Elementor\Widget_Base $widget Widget.
	 * @param string                 $group  Group control name.
	 * @param array                  $args   Arguments set by the widget (paging...).
	 */
	public function __construct( $widget, $group, $args = array() ) {
		$this->widget   = $widget;
		$this->prefix   = $group . '_';
		$this->args     = $args;
		$this->settings = wp_parse_args(
			$widget->get_settings_for_display(),
			array(
				$this->prefix . 'post_type'      => 'post',
				$this->prefix . 'posts_ids'      => array(),
				$this->prefix . 'orderby'        => 'date',
				$this->prefix . 'order'          => 'desc',
				$this->prefix . 'offset'         => 0,
				$this->prefix . 'posts_per_page' => 3,
			)
		);
	}

	/**
	 * Setting of the group.
	 *
	 * @param string $key Key without prefix.
	 * @return mixed
	 */
	protected function setting( $key ) {
		return isset( $this->settings[ $this->prefix . $key ] ) ? $this->settings[ $this->prefix . $key ] : null;
	}

	/**
	 * Sets an argument unless the widget already set it.
	 *
	 * @param string $key      Argument.
	 * @param mixed  $value    Value.
	 * @param bool   $override Whether to replace an existing value.
	 */
	protected function set( $key, $value, $override = false ) {
		if ( $override || ! isset( $this->args[ $key ] ) ) {
			$this->args[ $key ] = $value;
		}
	}

	/**
	 * Whether `$needle` is the value or one of the values.
	 *
	 * @param string       $needle Value.
	 * @param array|string $values Value or values.
	 * @return bool
	 */
	protected static function has( $needle, $values ) {
		return is_array( $values ) ? in_array( $needle, $values, true ) : $needle === $values;
	}

	/**
	 * Whether posts are picked by hand.
	 *
	 * @return bool
	 */
	protected function is_manual() {
		return 'by_id' === $this->setting( 'post_type' );
	}

	/**
	 * Runs the query.
	 *
	 * @return \WP_Query
	 */
	public function get_query() {
		$this->build_args();

		$query_id = $this->setting( 'query_id' );
		$offset   = (int) $this->setting( 'offset' );

		if ( ! empty( $query_id ) ) {
			add_action( 'pre_get_posts', array( $this, 'run_query_id_action' ) );
		}
		if ( ! $this->is_manual() && 0 < $offset ) {
			add_action( 'pre_get_posts', array( $this, 'apply_offset' ), 1 );
			add_filter( 'found_posts', array( $this, 'adjust_found_posts' ), 1, 2 );
		}

		$query = new \WP_Query( $this->args );

		remove_action( 'pre_get_posts', array( $this, 'run_query_id_action' ) );
		remove_action( 'pre_get_posts', array( $this, 'apply_offset' ), 1 );
		remove_filter( 'found_posts', array( $this, 'adjust_found_posts' ), 1 );

		$ids = isset( $this->args['fields'] ) && 'ids' === $this->args['fields'] ? $query->posts : wp_list_pluck( $query->posts, 'ID' );
		Query_Module::remember_shown( $ids );

		/** Fires after a listing query ran (hook name kept for existing sites). */
		do_action( 'elementor/query/query_results', $query, $this->widget );

		return $query;
	}

	/**
	 * Builds the arguments.
	 *
	 * @return array
	 */
	public function build_args() {
		if ( 'current_query' === $this->setting( 'post_type' ) ) {
			$vars = $GLOBALS['wp_query']->query_vars;
			if ( ! empty( $this->args['has_custom_pagination'] ) && true === $this->args['has_custom_pagination'] ) {
				$vars['paged'] = $this->args['paged'];
			}
			/** Filters the current query variables (hook name kept for existing sites). */
			$this->args = apply_filters( 'elementor/query/get_query_args/current_query', $vars );
			return $this->args;
		}

		$this->set_source();
		$this->set_order();
		$this->set_paging();
		$this->set_manual_selection();

		if ( ! $this->is_manual() ) {
			$this->set_exclusions();
			$this->set_avoid_duplicates();
			$this->set_terms();
			$this->set_authors();
			$this->set_dates();
		}

		/** Filters the listing query arguments (hook name kept for existing sites). */
		$this->args = apply_filters( 'elementor/query/query_args', $this->args, $this->widget );
		return $this->args;
	}

	/**
	 * Post type and status.
	 */
	protected function set_source() {
		$this->args['post_status'] = 'publish';
		$this->args['post_type']   = $this->is_manual() ? array_keys( Group_Control_Query::public_post_types() ) : $this->setting( 'post_type' );
	}

	/**
	 * Order.
	 */
	protected function set_order() {
		if ( ! empty( $this->setting( 'order' ) ) ) {
			$this->set( 'orderby', $this->setting( 'orderby' ) );
			$this->set( 'order', $this->setting( 'order' ) );
		}
	}

	/**
	 * Posts per page and sticky posts.
	 */
	protected function set_paging() {
		$this->set( 'posts_per_page', $this->setting( 'posts_per_page' ) );
		$this->set( 'ignore_sticky_posts', (bool) $this->setting( 'ignore_sticky_posts' ) );
	}

	/**
	 * Hand-picked posts.
	 */
	protected function set_manual_selection() {
		if ( ! $this->is_manual() ) {
			return;
		}
		$this->set( 'post__in', $this->setting( 'posts_ids' ) );
		if ( empty( $this->args['post__in'] ) ) {
			$this->args['post__in'] = array( 0 );
		}
		$this->set( 'ignore_sticky_posts', true, true );
	}

	/**
	 * Excluded posts.
	 */
	protected function set_exclusions() {
		$exclude = $this->setting( 'exclude' );
		if ( empty( $exclude ) ) {
			return;
		}
		$ids = array();
		if ( self::has( 'current_post', $exclude ) && is_singular() ) {
			$ids[] = get_queried_object_id();
		}
		$manual = $this->setting( 'exclude_ids' );
		if ( self::has( 'manual_selection', $exclude ) && ! empty( $manual ) ) {
			$ids = array_merge( $ids, (array) $manual );
		}
		$this->set( 'post__not_in', $ids );
	}

	/**
	 * Skips posts other listings showed.
	 */
	protected function set_avoid_duplicates() {
		if ( 'yes' !== $this->setting( 'avoid_duplicates' ) ) {
			return;
		}
		$ids = isset( $this->args['post__not_in'] ) ? $this->args['post__not_in'] : array();
		$this->set( 'post__not_in', array_merge( $ids, Query_Module::shown_ids() ), true );
	}

	/**
	 * Term rules.
	 */
	protected function set_terms() {
		$this->add_terms_rule( 'include', 'include_term_ids', false );
		$this->add_terms_rule( 'exclude', 'exclude_term_ids', true );
	}

	/**
	 * Adds a term rule from term taxonomy ids.
	 *
	 * @param string $mode_key Include/exclude setting.
	 * @param string $ids_key  Term ids setting.
	 * @param bool   $exclude  Whether to exclude.
	 */
	protected function add_terms_rule( $mode_key, $ids_key, $exclude ) {
		$mode = $this->setting( $mode_key );
		$ids  = $this->setting( $ids_key );
		if ( empty( $mode ) || empty( $ids ) || ! self::has( 'terms', $mode ) ) {
			return;
		}
		$by_taxonomy = array();
		foreach ( (array) $ids as $id ) {
			$term = get_term_by( 'term_taxonomy_id', $id );
			if ( $term ) {
				$by_taxonomy[ $term->taxonomy ][] = $id;
			}
		}
		$this->add_tax_query( $by_taxonomy, $exclude );
	}

	/**
	 * Adds taxonomy clauses.
	 *
	 * @param array $by_taxonomy Taxonomy => term taxonomy ids.
	 * @param bool  $exclude     Whether to exclude.
	 */
	protected function add_tax_query( $by_taxonomy, $exclude ) {
		$clauses = array();
		foreach ( $by_taxonomy as $taxonomy => $ids ) {
			$clause = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_taxonomy_id',
				'terms'    => $ids,
			);
			if ( $exclude ) {
				$clause['operator'] = 'NOT IN';
			}
			$clauses[] = $clause;
		}
		if ( ! $clauses ) {
			return;
		}
		if ( empty( $this->args['tax_query'] ) ) {
			$this->args['tax_query'] = $clauses; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		} else {
			$this->args['tax_query']['relation'] = 'AND';
			$this->args['tax_query'][]           = $clauses;
		}
	}

	/**
	 * Author rules.
	 */
	protected function set_authors() {
		$include = $this->setting( 'include_authors' );
		if ( ! empty( $include ) && self::has( 'authors', $this->setting( 'include' ) ) ) {
			$this->set( 'author__in', $include );
		}
		$exclude = $this->setting( 'exclude_authors' );
		if ( ! empty( $exclude ) && self::has( 'authors', $this->setting( 'exclude' ) ) && empty( $this->args['author__in'] ) ) {
			$this->set( 'author__not_in', $exclude );
		}
	}

	/**
	 * Date range.
	 */
	protected function set_dates() {
		$range = $this->setting( 'select_date' );
		if ( empty( $range ) ) {
			return;
		}
		$relative = array(
			'today'   => '-1 day',
			'week'    => '-1 week',
			'month'   => '-1 month',
			'quarter' => '-3 month',
			'year'    => '-1 year',
		);
		$date     = array();
		if ( isset( $relative[ $range ] ) ) {
			$date['after'] = $relative[ $range ];
		} elseif ( 'exact' === $range ) {
			if ( ! empty( $this->setting( 'date_after' ) ) ) {
				$date['after'] = $this->setting( 'date_after' );
			}
			if ( ! empty( $this->setting( 'date_before' ) ) ) {
				$date['before'] = $this->setting( 'date_before' );
			}
			$date['inclusive'] = true;
		}
		$this->set( 'date_query', $date );
	}

	/**
	 * `pre_get_posts`: fires the custom query id action.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function run_query_id_action( $query ) {
		$query_id = $this->setting( 'query_id' );
		/** Lets code change a listing query by its id (hook name kept for existing sites). */
		do_action( "elementor/query/{$query_id}", $query, $this->widget );
	}

	/**
	 * `pre_get_posts`: offset that keeps working with paging.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function apply_offset( $query ) {
		$offset = (int) $this->setting( 'offset' );
		if ( $offset && $query->is_paged ) {
			$query->query_vars['offset'] = $offset + ( ( $query->query_vars['paged'] - 1 ) * $query->query_vars['posts_per_page'] );
		} else {
			$query->query_vars['offset'] = $offset;
		}
	}

	/**
	 * `found_posts`: leaves the skipped posts out of the count.
	 *
	 * @param int       $found Found posts.
	 * @param \WP_Query $query Query.
	 * @return int
	 */
	public function adjust_found_posts( $found, $query ) {
		$offset = (int) $this->setting( 'offset' );
		return $offset ? $found - $offset : $found;
	}
}
