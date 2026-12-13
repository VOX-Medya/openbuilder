<?php
/**
 * Starter template source tests.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Library\Source;
use PHPUnit\Framework\TestCase;

/**
 * Bundled starter exports are listed and path traversal is refused.
 */
class LibraryTest extends TestCase {

	protected function setUp(): void {
		wp_set_current_user( 1 );
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );
	}

	public function test_source_lists_and_returns_bundled_templates() {
		$source = new Source();
		$items  = $source->get_items();
		$ids    = wp_list_pluck( $items, 'template_id' );

		$this->assertContains( 'hero-basic', $ids );
		$this->assertContains( 'cta-basic', $ids );

		foreach ( array( 'hero-basic', 'cta-basic' ) as $slug ) {
			$item = $source->get_item( $slug );
			$data = $source->get_data( array( 'template_id' => $slug ) );

			$this->assertSame( Source::ID, $item['source'] );
			$this->assertNotEmpty( $item['thumbnail'] );
			$this->assertIsArray( $data['content'] );
			$this->assertNotEmpty( $data['content'] );
		}
	}

	public function test_source_rejects_path_traversal_slugs() {
		$source = new Source();

		$this->assertInstanceOf( WP_Error::class, $source->get_item( '../hero-basic' ) );
		$this->assertInstanceOf( WP_Error::class, $source->get_data( array( 'template_id' => '../hero-basic' ) ) );
	}
}
