<?php
/**
 * Older products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use OpenBuilder\Widgets\Woo\Controls\Group_Control_Posts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kept so older pages render; hidden from the panel.
 */
class Products_Deprecated extends Products_Base {

	/**
	 * Keeps `.elementor-widget-container`.
	 *
	 * @var bool
	 */
	protected $keeps_inner_wrapper = true;

	/**
	 * Query of the current render.
	 *
	 * @var \WP_Query|null
	 */
	private $query = null;

	/**
	 * No JS template.
	 *
	 * @var bool
	 */
	protected $_has_template_content = false; // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wc-products';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Products (old)', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * Hidden from the panel.
	 *
	 * @return bool
	 */
	public function show_in_panel() {
		return false;
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-products' );
	}

	/**
	 * Site specific selections are left out of exports.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	public function on_export( $element ) {
		unset( $element['settings']['posts_posts_ids'], $element['settings']['posts_authors'] );
		foreach ( get_taxonomies( array( 'show_in_nav_menus' => true ), 'names' ) as $taxonomy ) {
			unset( $element['settings'][ 'posts_' . $taxonomy . '_ids' ] );
		}
		return $element;
	}

	/**
	 * The query of the current render.
	 *
	 * @return \WP_Query|null
	 */
	public function get_query() {
		return $this->query;
	}

	/**
	 * Classic skin.
	 */
	protected function register_skins() {
		$this->add_skin( new Skin_Classic( $this ) );
	}

	/**
	 * Runs the product query.
	 */
	public function query_posts() {
		$settings = $this->get_settings();
		$args     = Group_Control_Posts::get_query_args( 'posts', $settings );

		$ordering        = WC()->query->get_catalog_ordering_args( $settings['orderby'], $settings['order'] );
		$args['orderby'] = $ordering['orderby'];
		$args['order']   = $ordering['order'];
		if ( ! empty( $ordering['meta_key'] ) ) {
			$args['meta_key'] = $ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		if ( 'sale' === $settings['filter_by'] ) {
			$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
		}

		if ( 'featured' === $settings['filter_by'] ) {
			$visibility          = wc_get_product_visibility_term_ids();
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $visibility['featured'],
			);
		}

		$this->query = new \WP_Query( $args );
	}
}
