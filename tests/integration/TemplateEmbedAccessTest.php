<?php
/**
 * A template embedded by ID only shows to viewers who may see that template.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Library\Access;
use OpenBuilder\Library\Module;
use PHPUnit\Framework\TestCase;

/**
 * Shortcode and Access rule for published, private, draft, trashed and protected templates.
 */
class TemplateEmbedAccessTest extends TestCase {

	/**
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * @var int[]
	 */
	private $users = array();

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->posts = array();
		$this->users = array();
		wp_set_current_user( 0 );
		unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );
	}

	private function template( $status, $password = '', $author = 1 ) {
		$id = wp_insert_post(
			array(
				'post_type'     => 'elementor_library',
				'post_status'   => $status,
				'post_title'    => 'OBEMBED ' . $status,
				'post_author'   => $author,
				'post_password' => $password,
			)
		);
		update_post_meta( $id, '_elementor_template_type', 'section' );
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
									'id'         => 'hd12345',
									'elType'     => 'widget',
									'widgetType' => 'heading',
									'settings'   => array( 'title' => 'SECRET-' . $status ),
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

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-embed-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	private function embed( $id ) {
		// Called directly: PHPUnit loads WordPress inside a function, so the shortcode table is not the global one.
		ob_start(); // Elementor prints the template's inline CSS as a side effect.
		$html = ( new Module() )->shortcode( array( 'id' => $id ) );
		ob_end_clean();
		return $html;
	}

	public function test_published_template_renders_for_everyone() {
		$id = $this->template( 'publish' );

		wp_set_current_user( 0 );
		$this->assertStringContainsString( 'SECRET-publish', $this->embed( $id ) );

		wp_set_current_user( $this->user( 'author' ) );
		$this->assertStringContainsString( 'SECRET-publish', $this->embed( $id ) );
	}

	public function test_anonymous_never_sees_unpublished_templates() {
		wp_set_current_user( 0 );
		foreach ( array( 'private', 'draft', 'pending', 'future', 'trash' ) as $status ) {
			$id = $this->template( 'future' === $status ? 'publish' : $status );
			if ( 'future' === $status ) {
				wp_update_post(
					array(
						'ID'            => $id,
						'post_status'   => 'future',
						'post_date'     => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
						'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
					)
				);
			}
			$this->assertSame( '', trim( $this->embed( $id ) ), $status );
			$this->assertFalse( Access::can_render( $id ), $status );
		}
	}

	public function test_author_cannot_see_someone_elses_private_or_draft_template() {
		$private = $this->template( 'private' );
		$draft   = $this->template( 'draft' );

		wp_set_current_user( $this->user( 'author' ) );
		$this->assertSame( '', trim( $this->embed( $private ) ) );
		$this->assertSame( '', trim( $this->embed( $draft ) ) );
	}

	public function test_editor_and_admin_see_private_and_draft_templates() {
		$private = $this->template( 'private' );
		$draft   = $this->template( 'draft' );

		foreach ( array( $this->user( 'editor' ), 1 ) as $user ) {
			wp_set_current_user( $user );
			$this->assertStringContainsString( 'SECRET-private', $this->embed( $private ) );
			$this->assertStringContainsString( 'SECRET-draft', $this->embed( $draft ) );
		}
	}

	public function test_password_protected_template_needs_the_password() {
		$id = $this->template( 'publish', 'open-sesame' );

		wp_set_current_user( 0 );
		$this->assertSame( '', trim( $this->embed( $id ) ) );

		require_once ABSPATH . WPINC . '/class-phpass.php';
		$hasher                                      = new PasswordHash( 8, true );
		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = $hasher->HashPassword( 'open-sesame' );
		$this->assertTrue( Access::can_render( $id ) );
	}

	public function test_missing_ids_render_nothing() {
		$this->assertFalse( Access::can_render( 0 ) );
		$this->assertFalse( Access::can_render( 999999999 ) );
		$this->assertSame( '', $this->embed( 999999999 ) );
	}

	public function test_widgets_show_published_templates_only_even_to_editors() {
		$published = $this->template( 'publish' );
		$draft     = $this->template( 'draft' );
		$private   = $this->template( 'private' );
		$locked    = $this->template( 'publish', 'open-sesame' );

		wp_set_current_user( 1 );
		$this->assertTrue( Access::is_public( $published ) );
		$this->assertFalse( Access::is_public( $draft ) );
		$this->assertFalse( Access::is_public( $private ) );
		$this->assertFalse( Access::is_public( $locked ) );
		$this->assertFalse( Access::is_public( 0 ) );
	}
}
