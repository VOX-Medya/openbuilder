<?php
/**
 * Moving Theme Builder templates to the trash, restoring and deleting them.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\ViewContext;
use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * Template trash.
 */
class TemplateTrashTest extends TestCase {

	/**
	 * Test administrator.
	 *
	 * @var int
	 */
	private $user_id = 0;

	/**
	 * Template made for the test.
	 *
	 * @var int
	 */
	private $post_id = 0;

	protected function setUp(): void {
		$this->user_id = wp_insert_user(
			array(
				'user_login' => 'ob_trash_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => 'administrator',
			)
		);
		wp_set_current_user( $this->user_id );
		$this->post_id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'OB trash test header',
				'meta_input'  => array( '_elementor_template_type' => 'header' ),
			)
		);
	}

	protected function tearDown(): void {
		wp_delete_post( $this->post_id, true );
		wp_set_current_user( 0 );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->user_id );
		unset( $_GET['trashed'], $_GET['ids'], $_GET['untrashed'], $_GET['deleted'] );
	}

	private function context() {
		return new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
	}

	private function trashed_ids() {
		return wp_list_pluck( $this->context()->trashed_templates(), 'ID' );
	}

	public function test_links_use_wordpress_nonce_checked_actions() {
		$ctx = $this->context();
		foreach ( array(
			'trash'   => $ctx->trash_url( $this->post_id ),
			'untrash' => $ctx->restore_url( $this->post_id ),
			'delete'  => $ctx->delete_url( $this->post_id ),
		) as $action => $url ) {
			$query = array();
			wp_parse_str( (string) wp_parse_url( html_entity_decode( $url ), PHP_URL_QUERY ), $query );
			$this->assertSame( $action, $query['action'], $action );
			$this->assertSame( (string) $this->post_id, $query['post'], $action );
			$this->assertNotEmpty( $query['_wpnonce'], $action );
		}
	}

	public function test_users_who_may_not_delete_get_no_links() {
		wp_set_current_user( 0 );
		$this->assertSame( '', $this->context()->trash_url( $this->post_id ) );
		$this->assertSame( '', $this->context()->delete_url( $this->post_id ) );
	}

	public function test_a_trashed_template_leaves_the_list_and_shows_in_the_trash() {
		wp_trash_post( $this->post_id );
		$listed = array();
		foreach ( $this->context()->templates_by_type() as $posts ) {
			$listed = array_merge( $listed, wp_list_pluck( $posts, 'ID' ) );
		}
		$this->assertNotContains( $this->post_id, $listed );
		$this->assertContains( $this->post_id, $this->trashed_ids() );
	}

	public function test_a_restored_template_keeps_its_old_status() {
		wp_trash_post( $this->post_id );
		wp_untrash_post( $this->post_id );
		$this->assertSame( 'publish', get_post_status( $this->post_id ) );
		$this->assertNotContains( $this->post_id, $this->trashed_ids() );
	}

	public function test_the_notice_offers_undo_after_trashing() {
		wp_trash_post( $this->post_id );
		$_GET['trashed'] = '1';
		$_GET['ids']     = (string) $this->post_id;
		$notice          = $this->context()->trash_notice();
		$this->assertNotNull( $notice );
		$this->assertStringContainsString( 'action=untrash', html_entity_decode( $notice['undo'] ) );
		unset( $_GET['trashed'], $_GET['ids'] );
		$this->assertNull( $this->context()->trash_notice() );
	}
}
