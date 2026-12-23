<?php
/**
 * Loop template type: posts.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropTypes\Date_Time_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Query_Array_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Query_Filter_Array_Prop_Type;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts of a post type, a manual selection or the current query.
 */
class Post_Type extends Template_Type {

	const ID             = 'post';
	const SOURCE_POST    = 'post';
	const SOURCE_MANUAL  = 'manual';
	const SOURCE_CURRENT = 'current_query';

	const DATE_OFFSETS = array(
		'today'   => '-1 day',
		'week'    => '-1 week',
		'month'   => '-1 month',
		'quarter' => '-3 month',
		'year'    => '-1 year',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return self::ID;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Posts', 'openbuilder' );
	}

	/**
	 * Public post types (slug => label), with the same filter the classic widgets use.
	 *
	 * @return array
	 */
	public static function post_types() {
		$types = array();
		foreach ( get_post_types( array( 'show_in_nav_menus' => true ), 'objects' ) as $slug => $object ) {
			$types[ $slug ] = $object->label;
		}
		/** Filters this list of post types while the pro-hooks module is active. */
		return ProHooks::filter( 'elementor_pro/utils/get_public_post_types', $types );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_schema_fragment() {
		return array(
			'source'              => String_Prop_Type::make()->enum( array_merge( array_keys( self::post_types() ), array( self::SOURCE_MANUAL, self::SOURCE_CURRENT ) ) )->default( self::SOURCE_POST ),
			'selection'           => Query_Array_Prop_Type::make()->default( array() ),
			'include_filters'     => Query_Filter_Array_Prop_Type::make()->default( array() ),
			'exclude_filters'     => Query_Filter_Array_Prop_Type::make()->default( array() ),
			'avoid_duplicates'    => Boolean_Prop_Type::make()->default( false ),
			'offset'              => Number_Prop_Type::make()->default( 0 ),
			'select_date'         => String_Prop_Type::make()->enum( array( 'anytime', 'today', 'week', 'month', 'quarter', 'year', 'exact' ) )->default( 'anytime' ),
			'date_before'         => Date_Time_Prop_Type::make(),
			'date_after'          => Date_Time_Prop_Type::make(),
			'orderby'             => String_Prop_Type::make()->enum( array( 'post_date', 'post_title', 'menu_order', 'modified', 'comment_count', 'rand' ) )->default( 'post_date' ),
			'order'               => String_Prop_Type::make()->enum( array( 'asc', 'desc' ) )->default( 'desc' ),
			'ignore_sticky_posts' => Boolean_Prop_Type::make()->default( true ),
		);
	}

	/**
	 * Query args.
	 *
	 * @param array $settings Query settings.
	 * @return array
	 */
	public function build_args( array $settings ) {
		$source = $this->setting( $settings, 'source' );
		$source = null === $source ? self::SOURCE_POST : $source;

		if ( self::SOURCE_CURRENT === $source ) {
			global $wp_query;
			$vars = $wp_query instanceof \WP_Query ? (array) $wp_query->query_vars : array();
			if ( null !== $this->setting( $settings, 'posts_per_page' ) ) {
				$vars['posts_per_page'] = Query::per_page( $this->setting( $settings, 'posts_per_page' ) );
			}
			/** Same filter the classic widgets apply to the current query. */
			return apply_filters( 'elementor/query/get_query_args/current_query', $vars );
		}

		$per_page = Query::per_page( $this->setting( $settings, 'posts_per_page' ) );
		$orderby  = $this->setting( $settings, 'orderby' );
		$order    = $this->setting( $settings, 'order' );
		$args     = array(
			'post_type'      => self::SOURCE_MANUAL === $source ? 'any' : $source,
			'posts_per_page' => $per_page,
			'post_status'    => 'publish',
			'orderby'        => null === $orderby ? 'post_date' : $orderby,
			'order'          => null === $order ? 'desc' : $order,
		);

		if ( self::SOURCE_MANUAL === $source ) {
			$ids                         = $this->ids( $this->setting( $settings, 'selection' ) );
			$args['post__in']            = array_slice( $ids ? $ids : array( 0 ), 0, $per_page );
			$args['ignore_sticky_posts'] = 1;
			return $args;
		}

		$date = $this->date_query( $settings );
		if ( $date ) {
			$args['date_query'] = $date;
		}

		if ( self::SOURCE_POST === $source ) {
			$sticky                      = $this->setting( $settings, 'ignore_sticky_posts' );
			$args['ignore_sticky_posts'] = ( null === $sticky || $sticky ) ? 1 : 0;
		} else {
			$args['ignore_sticky_posts'] = 1;
		}

		$args = Query_Filters::apply( $args, $this->filters( $this->setting( $settings, 'include_filters' ) ), false );
		$args = Query_Filters::apply( $args, $this->filters( $this->setting( $settings, 'exclude_filters' ) ), true );

		if ( $this->setting( $settings, 'avoid_duplicates' ) ) {
			$args = Query_Filters::not_in( $args, Avoid_List::posts() );
		}

		return $args;
	}

	/**
	 * Date rule.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	private function date_query( array $settings ) {
		$select = $this->setting( $settings, 'select_date' );
		if ( null === $select || 'anytime' === $select ) {
			return array();
		}
		if ( 'exact' === $select ) {
			$query = array();
			foreach ( array(
				'after'  => 'date_after',
				'before' => 'date_before',
			) as $arg => $key ) {
				$value = $this->setting( $settings, $key );
				if ( is_string( $value ) && '' !== $value ) {
					$query[ $arg ] = $value;
				}
			}
			if ( $query ) {
				$query['inclusive'] = true;
			}
			return $query;
		}
		return isset( self::DATE_OFFSETS[ $select ] ) ? array( 'after' => self::DATE_OFFSETS[ $select ] ) : array();
	}

	/**
	 * Posts skipped before the first page.
	 *
	 * @param array $settings Settings.
	 * @return int
	 */
	private function skipped( array $settings ) {
		$source = $this->setting( $settings, 'source' );
		if ( in_array( $source, array( self::SOURCE_MANUAL, self::SOURCE_CURRENT ), true ) ) {
			return 0;
		}
		return max( 0, (int) $this->setting( $settings, 'offset' ) );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array                        $settings Settings.
	 * @param \Elementor\Element_Base|null $element  Element.
	 */
	public function build_items( array $settings, $element = null ) {
		$args    = $this->build_args( $settings );
		$page    = Query::page_of( $settings );
		$offset  = Query::offset_of( $settings );
		$skipped = $this->skipped( $settings );

		if ( $skipped > 0 ) {
			$before         = $offset > 0 ? $offset : max( 0, $page - 1 ) * (int) ( isset( $args['posts_per_page'] ) ? $args['posts_per_page'] : 0 );
			$args['offset'] = $skipped + $before;
		} elseif ( $offset > 0 ) {
			$args['offset'] = $offset;
		} elseif ( $page > 1 ) {
			$args['paged'] = $page;
		}

		$query = $this->run_query( $args, Query::id_of( $settings ), $element );

		if ( $skipped > 0 ) {
			$per_page           = (int) $query->get( 'posts_per_page' );
			$query->found_posts = max( 0, (int) $query->found_posts - $skipped );
			if ( $per_page > 0 ) {
				$query->max_num_pages = (int) ceil( $query->found_posts / $per_page );
			}
		}

		Avoid_List::add_posts(
			array_map(
				function ( $post ) {
					return is_object( $post ) ? (int) $post->ID : (int) $post;
				},
				(array) $query->posts
			)
		);

		return Items::posts( $query );
	}
}
