<?php
/**
 * A form only takes submissions while its page is open to the visitor.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Atomic\Submit_Handler;
use PHPUnit\Framework\TestCase;

/**
 * Published, unpublished, trashed, private and password protected pages.
 */
class FormsAccessTest extends TestCase {

	/**
	 * Posts created by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->posts = array();
		wp_set_current_user( 0 );
		unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );
	}

	private function page( $status, $widget = 'form', $password = '' ) {
		$id = wp_insert_post(
			array(
				'post_type'     => 'page',
				'post_status'   => $status,
				'post_title'    => 'OBACCESS ' . $status,
				'post_author'   => 1,
				'post_password' => $password,
			)
		);
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta(
			$id,
			'_elementor_data',
			wp_slash(
				wp_json_encode(
					array(
						array(
							'id'       => 'sec1',
							'elType'   => 'container',
							'settings' => array(),
							'elements' => array(
								array(
									'id'         => 'frm1234',
									'elType'     => 'widget',
									'widgetType' => $widget,
									'settings'   => array(),
									'elements'   => array(),
								),
							),
						),
					)
				)
			)
		);
		$this->posts[] = $id;
		return $id;
	}

	private function classic( $post_id ) {
		$method = new ReflectionMethod( Ajax_Handler::class, 'load_form' );
		$method->setAccessible( true );
		return null !== $method->invoke( new Ajax_Handler(), $post_id, 'frm1234' );
	}

	private function atomic( $post_id ) {
		$method = new ReflectionMethod( Submit_Handler::class, 'find_form' );
		$method->setAccessible( true );
		return ! is_wp_error( $method->invoke( new Submit_Handler(), $post_id, 'frm1234' ) );
	}

	private function visitor() {
		wp_set_current_user( 0 );
	}

	public function test_published_page_takes_submissions_from_a_visitor() {
		$this->visitor();
		$this->assertTrue( $this->classic( $this->page( 'publish' ) ) );
		$this->assertTrue( $this->atomic( $this->page( 'publish', 'e-form' ) ) );
	}

	public function test_unpublished_trashed_and_future_pages_refuse_a_visitor() {
		$this->visitor();
		foreach ( array( 'draft', 'pending' ) as $status ) {
			$this->assertFalse( $this->classic( $this->page( $status ) ), $status );
			$this->assertFalse( $this->atomic( $this->page( $status, 'e-form' ) ), $status );
		}
		$page = $this->page( 'publish' );
		wp_trash_post( $page );
		$this->assertFalse( $this->classic( $page ), 'trash' );
	}

	public function test_private_page_refuses_a_visitor_but_not_its_editor() {
		$page = $this->page( 'private' );
		$atom = $this->page( 'private', 'e-form' );
		$this->visitor();
		$this->assertFalse( $this->classic( $page ) );
		$this->assertFalse( $this->atomic( $atom ) );

		wp_set_current_user( 1 );
		$this->assertTrue( $this->classic( $page ) );
		$this->assertTrue( $this->atomic( $atom ) );
	}

	public function test_editors_can_still_try_a_draft_in_the_preview() {
		$page = $this->page( 'draft' );
		wp_set_current_user( 1 );
		$this->assertTrue( $this->classic( $page ) );
	}

	public function test_password_protected_page_needs_the_password() {
		$page = $this->page( 'publish', 'form', 'secret' );
		$this->visitor();
		$this->assertFalse( $this->classic( $page ) );

		require_once ABSPATH . WPINC . '/class-phpass.php';
		$hasher                                 = new PasswordHash( 8, true );
		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = $hasher->HashPassword( 'secret' );
		$this->assertTrue( $this->classic( $page ), 'A visitor who entered the password is let through.' );
	}
}
