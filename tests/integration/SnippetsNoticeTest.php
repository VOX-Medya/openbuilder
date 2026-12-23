<?php
/**
 * Notice for sites whose saved custom code no longer runs, and the package without the module.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Snippets_Notice;
use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * Every test works in a database transaction that is rolled back.
 */
class SnippetsNoticeTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wpdb']->query( 'START TRANSACTION' );
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );
		$GLOBALS['wpdb']->query( 'ROLLBACK' );
		wp_cache_flush();
	}

	private function snippet() {
		$GLOBALS['wpdb']->insert(
			$GLOBALS['wpdb']->posts,
			array(
				'post_type'   => Snippets_Notice::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Analytics',
			)
		);
		wp_cache_flush();
	}

	private function as_role( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'snippets-notice-' . $role,
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		wp_set_current_user( $id );
		return $id;
	}

	public function test_the_module_follows_the_package() {
		$has = class_exists( '\\OpenBuilder\\Widgets\\Effects\\Custom_Code' ); // In this package, or from the OpenBuilder Code add-on.
		$this->assertSame( $has, isset( ( new Modules() )->definitions()['custom-code'] ) );
		$this->assertSame( $has, isset( ( new Modules() )->statuses()['custom-code'] ) );
		if ( Modules::has_custom_code() ) {
			$this->assertTrue( $has );
		}
	}

	public function test_no_notice_where_the_module_runs_the_snippets() {
		if ( ! post_type_exists( Snippets_Notice::POST_TYPE ) ) {
			$this->markTestSkipped( 'This package has no Custom Code module.' );
		}
		$this->snippet();
		$this->as_role( 'administrator' );
		$this->assertFalse( ( new Snippets_Notice() )->is_needed() );
	}

	public function test_administrators_see_it_until_they_dismiss_it() {
		if ( post_type_exists( Snippets_Notice::POST_TYPE ) || defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'Something runs the snippets here.' );
		}
		$notice = new Snippets_Notice();
		$GLOBALS['wpdb']->delete( $GLOBALS['wpdb']->posts, array( 'post_type' => Snippets_Notice::POST_TYPE ) );
		$admin = $this->as_role( 'administrator' );
		$this->assertFalse( $notice->is_needed(), 'No snippets.' );

		$this->snippet();
		$this->assertTrue( $notice->is_needed() );
		update_user_option( $admin, Snippets_Notice::META, 1 );
		$this->assertFalse( $notice->is_needed(), 'Dismissed.' );

		$this->as_role( 'editor' );
		$this->assertFalse( $notice->is_needed(), 'Only administrators.' );
	}
}
