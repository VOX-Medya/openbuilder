<?php
/**
 * Loop template type: post taxonomy terms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Query_Array_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Terms of a taxonomy, all on one page.
 */
class Taxonomy_Type extends Template_Type {

	const ID        = 'taxonomy';
	const PREFIX    = 'taxonomy_';
	const MAX_ITEMS = 100;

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
		return __( 'Post taxonomy', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function supports_pagination() {
		return false;
	}

	/**
	 * Taxonomies of public post types.
	 *
	 * @return string[]
	 */
	public static function taxonomies() {
		$post_types = array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'product', 'elementor_library', 'e-landing-page', 'e-floating-buttons' ) );
		$choices    = array();
		foreach ( $post_types as $post_type ) {
			foreach ( get_object_taxonomies( $post_type, 'names' ) as $slug ) {
				if ( 'post_format' !== $slug ) {
					$choices[ $slug ] = true;
				}
			}
		}
		return $choices ? array_keys( $choices ) : array( 'category' );
	}

	/**
	 * Default taxonomy.
	 *
	 * @return string
	 */
	private function default_source() {
		$choices = self::taxonomies();
		return in_array( 'category', $choices, true ) ? 'category' : ( isset( $choices[0] ) ? $choices[0] : 'category' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_schema_fragment() {
		$p = self::PREFIX;
		return array(
			$p . 'source'           => String_Prop_Type::make()->enum( self::taxonomies() )->default( $this->default_source() ),
			$p . 'filter_by'        => String_Prop_Type::make()->enum( array( 'show_all', 'manual_selection' ) )->default( 'show_all' ),
			$p . 'include'          => Query_Array_Prop_Type::make()->default( array() ),
			$p . 'exclude'          => Query_Array_Prop_Type::make()->default( array() ),
			$p . 'orderby'          => String_Prop_Type::make()->enum( array( 'name', 'term_id' ) )->default( 'name' ),
			$p . 'order'            => String_Prop_Type::make()->enum( array( 'asc', 'desc' ) )->default( 'desc' ),
			$p . 'avoid_duplicates' => Boolean_Prop_Type::make()->default( false ),
			$p . 'hide_empty'       => Boolean_Prop_Type::make()->default( false ),
			$p . 'offset'           => Number_Prop_Type::make()->default( 0 ),
			$p . 'hierarchical'     => Boolean_Prop_Type::make()->default( false ),
			$p . 'depth'            => String_Prop_Type::make()->enum( array( '0', '1', '2', '3', '4', '5', '6' ) )->default( '0' ),
		);
	}

	/**
	 * Arguments for get_terms().
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public function build_args( array $settings ) {
		$p        = self::PREFIX;
		$source   = $this->setting( $settings, $p . 'source' );
		$orderby  = $this->setting( $settings, $p . 'orderby' );
		$order    = $this->setting( $settings, $p . 'order' );
		$per_page = $this->setting( $settings, 'posts_per_page' );

		$args = array(
			'taxonomy'   => (string) ( null === $source ? $this->default_source() : $source ),
			'hide_empty' => (bool) $this->setting( $settings, $p . 'hide_empty' ),
			'orderby'    => (string) ( null === $orderby ? 'name' : $orderby ),
			'order'      => strtoupper( (string) ( null === $order ? 'desc' : $order ) ),
			'number'     => null === $per_page ? Query::DEFAULT_PER_PAGE : min( self::MAX_ITEMS, max( 1, (int) $per_page ) ),
		);

		$offset = (int) $this->setting( $settings, $p . 'offset' );
		if ( $offset > 0 ) {
			$args['offset'] = $offset;
		}

		if ( 'manual_selection' === $this->setting( $settings, $p . 'filter_by' ) ) {
			$include         = $this->ids( $this->setting( $settings, $p . 'include' ) );
			$args['include'] = $include ? $include : array( 0 );
		}

		$exclude = $this->ids( $this->setting( $settings, $p . 'exclude' ) );
		if ( $this->setting( $settings, $p . 'avoid_duplicates' ) ) {
			$exclude = array_values( array_unique( array_merge( $exclude, Avoid_List::terms() ) ) );
		}
		if ( $exclude ) {
			$args['exclude'] = $exclude;
		}

		return $args;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array                        $settings Settings.
	 * @param \Elementor\Element_Base|null $element  Element.
	 */
	public function build_items( array $settings, $element = null ) {
		$args         = $this->build_args( $settings );
		$hierarchical = (bool) $this->setting( $settings, self::PREFIX . 'hierarchical' );
		$depth        = (int) $this->setting( $settings, self::PREFIX . 'depth' );
		$by_depth     = $hierarchical && $depth > 0;
		$offset       = 0;
		$number       = 0;
		if ( $by_depth ) {
			$offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
			$number = isset( $args['number'] ) ? (int) $args['number'] : 0;
			unset( $args['offset'], $args['number'] );
		}

		$query_id = Query::id_of( $settings );
		$listener = null;
		if ( '' !== $query_id ) {
			$listener = function ( $term_query ) use ( $query_id, $element ) {
				/** Custom query hook, same name the classic widgets use. */
				do_action( "elementor/query/{$query_id}", $term_query, $element );
			};
			add_action( 'pre_get_terms', $listener );
		}
		$terms = get_terms( $args );
		if ( $listener ) {
			remove_action( 'pre_get_terms', $listener );
		}
		$terms = is_array( $terms ) ? array_values(
			array_filter(
				$terms,
				function ( $term ) {
					return $term instanceof \WP_Term;
				}
			)
		) : array();

		if ( $by_depth ) {
			$terms = array_values(
				array_filter(
					$terms,
					function ( $term ) use ( $depth ) {
						return 0 === (int) $term->parent || count( get_ancestors( (int) $term->term_id, $term->taxonomy, 'taxonomy' ) ) <= $depth - 1;
					}
				)
			);
			$terms = array_slice( $terms, $offset, $number > 0 ? $number : null );
		}

		Avoid_List::add_terms(
			array_map(
				function ( $term ) {
					return (int) $term->term_id;
				},
				$terms
			)
		);

		return Items::terms( $terms );
	}
}
