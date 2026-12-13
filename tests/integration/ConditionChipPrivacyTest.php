<?php
/**
 * Condition chips never reveal the title of a post the viewer may not read.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\ViewContext;
use PHPUnit\Framework\TestCase;

/**
 * Runs in separate processes because the test switches users.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ConditionChipPrivacyTest extends TestCase {

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Users to delete.
	 *
	 * @var int[]
	 */
	private $users = array();

	protected function setUp(): void {
		if ( ! class_exists( \OpenBuilder\ThemeBuilder\Module::class ) || ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Theme builder is not running.' );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		wp_set_current_user( 0 );
	}

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-chip-' . $role . '-' . wp_generate_password( 6, false, false ),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	private function page( $status, $title ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => $status,
				'post_title'  => $title,
				'post_author' => 1,
			)
		);
		$this->assertIsInt( $id );
		$this->posts[] = $id;
		return $id;
	}

	public function test_titles_of_unreadable_posts_are_not_shown_in_chips() {
		$private = $this->page( 'private', 'OBSECRET private page' );
		$draft   = $this->page( 'draft', 'OBSECRET draft page' );
		$public  = $this->page( 'publish', 'OBPUBLIC open page' );
		$list    = array(
			'include/singular/page/' . $private,
			'include/singular/page/' . $draft,
			'include/singular/page/' . $public,
		);

		wp_set_current_user( $this->user( 'author' ) );
		$labels = wp_json_encode( ViewContext::chips_from_strings( $list ) );
		$this->assertStringNotContainsString( 'OBSECRET', $labels, 'An author cannot read these pages.' );
		$this->assertStringContainsString( 'OBPUBLIC open page', $labels, 'A published page keeps its title.' );
		$this->assertStringContainsString( '#' . $private, $labels, 'The neutral label is used.' );

		wp_set_current_user( $this->user( 'editor' ) );
		$labels = wp_json_encode( ViewContext::chips_from_strings( $list ) );
		$this->assertStringContainsString( 'OBSECRET private page', $labels );
		$this->assertStringContainsString( 'OBSECRET draft page', $labels );
	}
}
