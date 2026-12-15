<?php
/**
 * Status counts on a template library tab (Popups) count only that tab's templates.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Admin;
use PHPUnit\Framework\TestCase;

/**
 * Library tab counts.
 */
class LibraryTabCountsTest extends TestCase {

	/**
	 * Templates made for the test.
	 *
	 * @var int[]
	 */
	private $ids = array();

	private function make( $type, $status ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => $status,
				'post_title'  => 'OB count ' . $type . ' ' . $status,
				'meta_input'  => array( '_elementor_template_type' => $type ),
			)
		);
		wp_set_object_terms( $id, $type, 'elementor_library_type' );
		$this->ids[] = $id;
	}

	protected function tearDown(): void {
		foreach ( $this->ids as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( array( 'ob-count-test', 'ob-count-other' ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'elementor_library_type' );
			if ( $term ) {
				wp_delete_term( $term->term_id, 'elementor_library_type' );
			}
		}
	}

	public function test_counts_follow_the_tab_type() {
		$before = Admin::library_type_counts( 'ob-count-test' );
		$this->make( 'ob-count-test', 'publish' );
		$this->make( 'ob-count-test', 'draft' );
		$this->make( 'ob-count-other', 'publish' );
		$after = Admin::library_type_counts( 'ob-count-test' );
		$this->assertSame( $before['all'] + 2, $after['all'] );
		$this->assertSame( 1, $after['publish'] );
		$this->assertSame( 1, $after['draft'] );
	}

	public function test_no_type_means_no_tab() {
		$this->assertSame( '', Admin::library_tab_type( null ) );
	}
}
