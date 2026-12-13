<?php
/**
 * Excluded product terms must be matched by term_taxonomy_id, which is what the picker saves.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Woo\Classes\Products_Renderer;
use PHPUnit\Framework\TestCase;

/**
 * Products widget: exclusion of categories on a site whose term ids differ from term_taxonomy ids.
 */
class ProductsExclusionTest extends TestCase {

	/**
	 * Ids to delete again.
	 *
	 * @var array
	 */
	private $posts = array();

	/**
	 * Term ids to delete again.
	 *
	 * @var int[]
	 */
	private $terms = array();

	/**
	 * Padding rows in the term_taxonomy table.
	 *
	 * @var int[]
	 */
	private $padding = array();

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $this->terms as $id ) {
			wp_delete_term( $id, 'product_cat' );
		}
		if ( $this->padding ) {
			$wpdb->query( "DELETE FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $this->padding ) ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$this->posts   = array();
		$this->terms   = array();
		$this->padding = array();
	}

	/**
	 * Product in a fresh category, with term_taxonomy_id pushed away from term_id.
	 *
	 * @param string $name Name.
	 * @return array{0:int,1:\WP_Term}
	 */
	private function product_in_new_category( $name ) {
		global $wpdb;
		// Burn term_taxonomy ids so they no longer match term ids (as on imported sites).
		for ( $i = 0; $i < 7; $i++ ) {
			$wpdb->insert(
				$wpdb->term_taxonomy,
				array(
					'term_id'  => 0,
					'taxonomy' => 'obtest_padding_' . $i . '_' . wp_rand(),
				)
			);
			$this->padding[] = (int) $wpdb->insert_id;
		}
		$created = wp_insert_term( $name, 'product_cat' );
		$this->assertFalse( is_wp_error( $created ) );
		$this->terms[] = $created['term_id'];
		$product       = new WC_Product_Simple();
		$product->set_name( $name . ' product' );
		$product->set_status( 'publish' );
		$product->set_category_ids( array( $created['term_id'] ) );
		$id            = $product->save();
		$this->posts[] = $id;
		return array( $id, get_term( $created['term_id'], 'product_cat' ) );
	}

	public function test_excluding_a_category_uses_its_term_taxonomy_id() {
		list( $hidden_id, $hidden_term )   = $this->product_in_new_category( 'OBBH hidden cat' );
		list( $visible_id, $visible_term ) = $this->product_in_new_category( 'OBBH visible cat' );

		// The premise of the bug: the two kinds of id differ.
		$this->assertNotSame( (int) $hidden_term->term_id, (int) $hidden_term->term_taxonomy_id );
		$this->assertNotSame( (int) $hidden_term->term_id, (int) $visible_term->term_taxonomy_id );

		$renderer = new Products_Renderer(
			array(
				'paginate'                => '',
				'query_post_type'         => 'product',
				'query_exclude'           => array( 'terms' ),
				'query_exclude_term_ids'  => array( (string) $hidden_term->term_taxonomy_id ),
				'posts_per_page'          => 500,
			)
		);
		$method = new ReflectionMethod( $renderer, 'get_query_results' );
		$result = $method->invoke( $renderer );
		$ids    = array_map( 'intval', (array) $result->ids );

		$this->assertNotContains( $hidden_id, $ids, 'The excluded category is still listed.' );
		$this->assertContains( $visible_id, $ids, 'Another category was excluded by mistake.' );
	}
}
