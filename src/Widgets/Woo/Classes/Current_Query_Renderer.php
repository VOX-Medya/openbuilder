<?php
/**
 * Product loop of the current (main) query.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the products of the page's main query, as on shop and product
 * taxonomy pages.
 */
class Current_Query_Renderer extends \WC_Shortcode_Products {

	/**
	 * Widget settings.
	 *
	 * @var array
	 */
	private $settings = array();

	/**
	 * Constructor.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $type     Shortcode type.
	 */
	public function __construct( $settings = array(), $type = 'products' ) {
		$this->settings   = $settings;
		$this->type       = $type;
		$this->attributes = $this->parse_attributes(
			array(
				'paginate' => $settings['paginate'],
				'cache'    => false,
			)
		);
		$this->query_args = $this->parse_query_args();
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
	 * Results of the main query, without running another one.
	 *
	 * @return object
	 */
	protected function get_query_results() {
		$query     = $GLOBALS['wp_query'];
		$paginated = ! $query->get( 'no_found_rows' );

		if ( ! empty( $query->posts ) && is_object( $query->posts[0] ) ) {
			$query->posts = wp_list_pluck( $query->posts, 'ID' );
		}

		return (object) array(
			'ids'          => wp_parse_id_list( $query->posts ),
			'total'        => $paginated ? (int) $query->found_posts : count( $query->posts ),
			'total_pages'  => $paginated ? (int) $query->max_num_pages : 1,
			'per_page'     => (int) $query->get( 'posts_per_page' ),
			'current_page' => $paginated ? (int) max( 1, $query->get( 'paged', 1 ) ) : 1,
		);
	}

	/**
	 * Main query arguments.
	 *
	 * @return array
	 */
	protected function parse_query_args() {
		$settings = $this->settings;
		$args     = array();

		if ( ! is_page( wc_get_page_id( 'shop' ) ) ) {
			$args = $GLOBALS['wp_query']->query_vars;
		}

		add_action(
			"woocommerce_shortcode_before_{$this->type}_loop",
			function () {
				wc_set_loop_prop( 'is_shortcode', false );
			}
		);

		if ( 'yes' === $settings['paginate'] ) {
			$page = get_query_var( 'paged', 1 );
			if ( 1 < $page ) {
				$args['paged'] = $page;
			}
			if ( 'yes' !== $settings['allow_order'] ) {
				remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
			}
			if ( 'yes' !== $settings['show_result_count'] ) {
				remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
			}
		}

		$args['fields'] = 'ids';

		return $args;
	}
}
