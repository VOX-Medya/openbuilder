<?php
/**
 * Product query of the products widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the store's product loop from the widget query settings
 * (`query_*` keys) and prints it with the store's own templates.
 */
class Products_Renderer extends \WC_Shortcode_Products {

	const QUERY_CONTROL_NAME = 'query';

	const DEFAULT_COLUMNS_AND_ROWS = 4;

	/**
	 * Widget settings.
	 *
	 * @var array
	 */
	protected $settings = array();

	/**
	 * Settings key prefix.
	 *
	 * @var string
	 */
	protected $prefix;

	/**
	 * Constructor.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $type     Shortcode type.
	 */
	public function __construct( $settings = array(), $type = 'products' ) {
		$this->prefix     = static::QUERY_CONTROL_NAME . '_';
		$this->settings   = $settings;
		$this->type       = $type;
		$this->attributes = $this->parse_attributes(
			array(
				'columns'  => ! empty( $settings['columns'] ) ? $settings['columns'] : self::DEFAULT_COLUMNS_AND_ROWS,
				'rows'     => ! empty( $settings['rows'] ) ? $settings['rows'] : self::DEFAULT_COLUMNS_AND_ROWS,
				'paginate' => $settings['paginate'],
				'cache'    => false,
			)
		);
		$this->query_args = $this->parse_query_args();
	}

	/**
	 * Setting with the query prefix.
	 *
	 * @param string $key Key without prefix.
	 * @return mixed
	 */
	protected function query_setting( $key ) {
		return isset( $this->settings[ $this->prefix . $key ] ) ? $this->settings[ $this->prefix . $key ] : null;
	}

	/**
	 * Empty result: no wrapper at all.
	 *
	 * @return string
	 */
	public function get_content() {
		$result = $this->get_query_results();
		if ( empty( $result->total ) ) {
			return '';
		}
		return parent::get_content();
	}

	/**
	 * Runs the query; manual selections skip the store's catalog filters.
	 *
	 * @return object
	 */
	protected function get_query_results() {
		return parent::get_query_results();
	}

	/**
	 * Query arguments from the widget settings.
	 *
	 * @return array
	 */
	public function parse_query_args() {
		$settings = $this->settings;

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false === wc_string_to_bool( $this->attributes['paginate'] ),
			'orderby'             => $this->query_setting( 'orderby' ),
			'order'               => strtoupper( (string) $this->query_setting( 'order' ) ),
		);

		$args['meta_query'] = WC()->query->get_meta_query(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$args['tax_query']  = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		if ( 'yes' === $settings['paginate'] && 'yes' === $settings['allow_order'] && ! is_front_page() ) {
			$ordering = WC()->query->get_catalog_ordering_args();
		} else {
			$ordering = WC()->query->get_catalog_ordering_args( $args['orderby'], $args['order'] );
		}

		$source = $this->query_setting( 'post_type' );
		if ( in_array( $source, array( 'related_products', 'upsells', 'cross_sells' ), true ) ) {
			$args['post_type'] = array( 'product', 'product_variation' );
		}

		$args['orderby'] = $ordering['orderby'];
		$args['order']   = $ordering['order'];

		$meta_keys = array(
			'price'      => '_price',
			'rating'     => '_wc_average_rating',
			'popularity' => 'total_sales',
		);
		if ( isset( $meta_keys[ $args['orderby'] ] ) ) {
			$ordering['meta_key'] = $meta_keys[ $args['orderby'] ];
			$args['orderby']      = 'meta_value_num';
		}
		if ( $ordering['meta_key'] ) {
			$args['meta_key'] = $ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		$args['posts_per_page'] = isset( $settings['posts_per_page'] ) ? $settings['posts_per_page'] : intval( $this->attributes['columns'] * $this->attributes['rows'] );

		$this->set_visibility_query_args( $args );

		if ( 'featured' === $source ) {
			$visibility          = wc_get_product_visibility_term_ids();
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $visibility['featured'] ),
			);
		}

		if ( 'sale' === $source ) {
			parent::set_sale_products_query_args( $args );
		}

		$this->add_linked_products( $args, $source );

		if ( 'by_id' === $source && ! empty( $this->query_setting( 'posts_ids' ) ) ) {
			$this->limit_to( $args, $this->query_setting( 'posts_ids' ) );
		}

		if ( method_exists( $this, "set_{$this->type}_query_args" ) ) {
			$this->{"set_{$this->type}_query_args"}( $args );
		}

		$this->add_included_terms( $args );
		$this->add_included_authors( $args );
		$this->add_exclusions( $args, $source );
		$this->add_pagination( $args );

		$args = apply_filters( 'woocommerce_shortcode_products_query', $args, $this->attributes, $this->type );

		$args['fields'] = 'ids';

		return $args;
	}

	/**
	 * Restricts the query to given products; the store's own catalog
	 * filters are skipped for such lists.
	 *
	 * @param array $args Query args.
	 * @param array $ids  Product IDs.
	 */
	protected function limit_to( &$args, $ids ) {
		$args['post__in'] = isset( $args['post__in'] ) ? array_merge( $ids, $args['post__in'] ) : $ids;
		remove_action( 'pre_get_posts', array( WC()->query, 'product_query' ) );
	}

	/**
	 * Related products, upsells and cross-sells.
	 *
	 * @param array  $args   Query args.
	 * @param string $source Query source.
	 */
	protected function add_linked_products( &$args, $source ) {
		if ( ! in_array( $source, array( 'related_products', 'upsells', 'cross_sells' ), true ) ) {
			return;
		}

		global $product;

		$this->limit_to( $args, array( 0 ) );

		$products = array();
		if ( 'related_products' === $source && $product ) {
			$products = array_map( 'wc_get_product', wc_get_related_products( $product->get_id(), $args['posts_per_page'], $product->get_upsell_ids() ) );
		} elseif ( 'upsells' === $source && $product ) {
			$products = array_map( 'wc_get_product', $product->get_upsell_ids() );
		} elseif ( 'cross_sells' === $source && ! is_checkout() ) {
			$products = array_map( 'wc_get_product', WC()->cart->get_cross_sells() );
		}

		$products = array_filter( array_filter( $products ), 'wc_products_array_filter_visible' );
		if ( ! $products ) {
			return;
		}

		$ids = array();
		foreach ( $products as $item ) {
			$ids[] = $item->get_id();
		}
		$this->limit_to( $args, $ids );
	}

	/**
	 * Whether the "include" option holds a type.
	 *
	 * @param string $type Include type.
	 * @return bool
	 */
	protected function includes( $type ) {
		$include = $this->query_setting( 'include' );
		return ! empty( $include ) && in_array( $type, (array) $include, true );
	}

	/**
	 * Included terms, grouped per taxonomy.
	 *
	 * @param array $args Query args.
	 */
	protected function add_included_terms( &$args ) {
		$ids = $this->query_setting( 'include_term_ids' );
		if ( ! $this->includes( 'terms' ) || empty( $ids ) ) {
			return;
		}

		$by_taxonomy = array();
		foreach ( $ids as $id ) {
			$term                                = get_term_by( 'term_taxonomy_id', $id );
			$by_taxonomy[ $term->taxonomy ][] = $id;
		}

		$tax_query = array();
		foreach ( $by_taxonomy as $taxonomy => $terms ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_taxonomy_id',
				'terms'    => $terms,
			);
		}
		$args['tax_query'] = array_merge( $args['tax_query'], $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}

	/**
	 * Included authors.
	 *
	 * @param array $args Query args.
	 */
	protected function add_included_authors( &$args ) {
		if ( $this->includes( 'authors' ) && ! empty( $this->query_setting( 'include_authors' ) ) ) {
			$args['author__in'] = $this->query_setting( 'include_authors' );
		}
	}

	/**
	 * Excluded posts and terms.
	 *
	 * @param array  $args   Query args.
	 * @param string $source Query source.
	 */
	protected function add_exclusions( &$args, $source ) {
		$exclude = $this->query_setting( 'exclude' );
		if ( empty( $exclude ) ) {
			return;
		}

		$not_in = array();
		if ( in_array( 'current_post', $exclude, true ) && is_singular() ) {
			$not_in[] = get_queried_object_id();
		}
		if ( in_array( 'manual_selection', $exclude, true ) && ! empty( $this->query_setting( 'exclude_ids' ) ) ) {
			$not_in = array_merge( $not_in, $this->query_setting( 'exclude_ids' ) );
		}

		$args['post__not_in'] = empty( $args['post__not_in'] ) ? $not_in : array_merge( $args['post__not_in'], $not_in );

		// WP_Query ignores post__not_in next to post__in, so subtract by hand.
		if ( in_array( $source, array( 'sale', 'related_products', 'upsells', 'cross_sells' ), true ) ) {
			$args['post__in'] = array_diff( $args['post__in'], $args['post__not_in'] );
		}

		$term_ids = $this->query_setting( 'exclude_term_ids' );
		if ( in_array( 'terms', $exclude, true ) && ! empty( $term_ids ) ) {
			$by_taxonomy = array();
			foreach ( $term_ids as $id ) {
				$term = get_term_by( 'term_taxonomy_id', $id );
				if ( ! $term ) {
					continue;
				}
				$by_taxonomy[ $term->taxonomy ][] = $id;
			}
			$tax_query = array();
			foreach ( $by_taxonomy as $taxonomy => $ids ) {
				$tax_query[] = array(
					'taxonomy' => $taxonomy,
					// The picker saves term_taxonomy_id values, which differ from term_id on imported sites.
					'field'    => 'term_taxonomy_id',
					'terms'    => $ids,
					'operator' => 'NOT IN',
				);
			}
			if ( empty( $args['tax_query'] ) ) {
				$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			} else {
				$args['tax_query']['relation'] = 'AND';
				$args['tax_query'][]           = $tax_query;
			}
		}
	}

	/**
	 * Page number, ordering dropdown and result count.
	 *
	 * @param array $args Query args.
	 */
	protected function add_pagination( &$args ) {
		if ( 'yes' !== $this->settings['paginate'] ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = absint( empty( $_GET['product-page'] ) ? max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) ) : $_GET['product-page'] );
		if ( 1 !== $page ) {
			$args['paged'] = $page;
		}

		if ( 'yes' !== $this->settings['allow_order'] || is_front_page() ) {
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
		}
		if ( 'yes' !== $this->settings['show_result_count'] ) {
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		}
	}
}
