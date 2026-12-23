<?php
/**
 * What the OpenBuilder admin screens show to users with fewer capabilities.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Admin;
use OpenBuilder\Admin\ViewContext;
use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * Theme Builder listing and dashboard actions per role.
 */
class AdminPermissionsTest extends TestCase {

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
		unset( $_GET['page'] );
	}

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-perm-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	private function template( $status, $type, $title, $author = 1 ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => $status,
				'post_title'  => $title,
				'post_author' => $author,
			)
		);
		update_post_meta( $id, '_elementor_template_type', $type );
		$this->posts[] = $id;
		return $id;
	}

	private function context() {
		return new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
	}

	private function titles( $groups ) {
		$titles = array();
		foreach ( $groups as $posts ) {
			foreach ( $posts as $post ) {
				$titles[] = $post->post_title;
			}
		}
		return $titles;
	}

	public function test_authors_see_only_published_templates_and_matching_counts() {
		$this->template( 'publish', 'header', 'OBPERM published header' );
		$this->template( 'draft', 'header', 'OBPERM SECRET draft header' );
		$this->template( 'private', 'header', 'OBPERM SECRET private header' );
		$this->template( 'draft', 'popup', 'OBPERM SECRET draft popup' );

		$author = $this->user( 'author' );
		wp_set_current_user( $author );
		$groups = $this->context()->templates_by_type();
		$titles = array_filter(
			$this->titles( $groups ),
			function ( $t ) {
				return 0 === strpos( $t, 'OBPERM' );
			}
		);
		$this->assertSame( array( 'OBPERM published header' ), array_values( $titles ) );
		$this->assertCount( 1, array_filter( isset( $groups['header'] ) ? $groups['header'] : array(), function ( $p ) { return 0 === strpos( $p->post_title, 'OBPERM' ); } ) );
	}

	public function test_authors_still_see_their_own_drafts() {
		$author = $this->user( 'author' );
		$this->template( 'draft', 'header', 'OBPERM own draft', $author );
		$this->template( 'draft', 'header', 'OBPERM other draft' );

		wp_set_current_user( $author );
		$titles = $this->titles( $this->context()->templates_by_type() );
		$this->assertContains( 'OBPERM own draft', $titles );
		$this->assertNotContains( 'OBPERM other draft', $titles );
	}

	public function test_editors_and_admins_see_every_template() {
		$this->template( 'publish', 'footer', 'OBPERM published footer' );
		$this->template( 'draft', 'footer', 'OBPERM draft footer' );
		$this->template( 'private', 'footer', 'OBPERM private footer' );

		foreach ( array( $this->user( 'editor' ), 1 ) as $user ) {
			wp_set_current_user( $user );
			$titles = $this->titles( $this->context()->templates_by_type() );
			foreach ( array( 'published', 'draft', 'private' ) as $status ) {
				$this->assertContains( 'OBPERM ' . $status . ' footer', $titles );
			}
		}
	}

	private function header_actions( $user ) {
		wp_set_current_user( $user );
		$_GET['page'] = 'openbuilder';
		$modules      = new Modules();
		$admin        = new Admin( $modules );
		$hook         = new ReflectionProperty( Admin::class, 'hooks' );
		$hook->setAccessible( true );
		$hook->setValue( $admin, array( 'toplevel_page_openbuilder' ) );
		$method = new ReflectionMethod( Admin::class, 'header_args' );
		$method->setAccessible( true );
		$args = $method->invoke( $admin, (object) array( 'id' => 'toplevel_page_openbuilder', 'base' => 'toplevel_page_openbuilder', 'post_type' => '', 'taxonomy' => '' ) );
		return wp_list_pluck( $args['actions'], 'label' );
	}

	public function test_dashboard_header_offers_the_theme_builder_only_to_those_who_can_open_it() {
		$this->assertNotContains( 'Open the Theme Builder', $this->header_actions( $this->user( 'contributor' ) ) );
		$this->assertContains( 'Open the Theme Builder', $this->header_actions( $this->user( 'author' ) ) );
		$this->assertContains( 'Open the Theme Builder', $this->header_actions( 1 ) );
	}

	public function test_feature_cards_link_only_to_screens_the_user_can_open() {
		$ctx = new ViewContext( new Modules(), 'openbuilder', array() );

		wp_set_current_user( $this->user( 'contributor' ) );
		foreach ( $ctx->feature_cards() as $card ) {
			if ( in_array( $card['id'], array( 'theme-builder', 'forms', 'custom-code' ), true ) ) {
				$this->assertSame( '', $card['url'], $card['id'] );
			}
		}

		wp_set_current_user( $this->user( 'author' ) );
		$urls = wp_list_pluck( $ctx->feature_cards(), 'url', 'id' );
		$this->assertNotSame( '', $urls['theme-builder'] );
		if ( \OpenBuilder\Modules::has_custom_code() ) {
			$this->assertSame( '', $urls['custom-code'] );
		}

		wp_set_current_user( 1 );
		foreach ( $ctx->feature_cards() as $card ) {
			if ( '' !== $card['download'] ) {
				continue; // External download card, no screen to open.
			}
			$this->assertNotSame( '', $card['url'], $card['id'] );
		}
	}

	public function test_openimage_download_card_until_openimage_is_active() {
		$ctx = new ViewContext( new Modules(), 'openbuilder', array() );
		wp_set_current_user( 1 );
		$cards = wp_list_pluck( $ctx->feature_cards(), 'download', 'id' );
		if ( defined( 'OPENIMAGE_VERSION' ) ) {
			$this->assertTrue( empty( $cards['openimage'] ), 'OpenImage adds its own card once active.' );
		} else {
			$this->assertSame( ViewContext::OPENIMAGE_URL, $cards['openimage'] );
		}

		wp_set_current_user( $this->user( 'author' ) );
		$this->assertArrayNotHasKey( 'openimage', wp_list_pluck( $ctx->feature_cards(), 'download', 'id' ) );
	}

	public function test_feature_cards_filter_adds_cards_and_ignores_bad_values() {
		$ctx = new ViewContext( new Modules(), 'openbuilder', array() );
		wp_set_current_user( 1 );
		$count = count( $ctx->feature_cards() );

		$add = static function ( $cards ) {
			$cards[] = array(
				'id'    => 'companion',
				'title' => 'Companion',
				'url'   => admin_url( 'admin.php?page=companion' ),
				'extra' => 'dropped',
			);
			$cards[] = 'not a card';
			return $cards;
		};
		add_filter( 'openbuilder_feature_cards', $add );
		$cards = $ctx->feature_cards();
		remove_filter( 'openbuilder_feature_cards', $add );

		$this->assertCount( $count + 1, $cards );
		$last = end( $cards );
		$this->assertSame( 'companion', $last['id'] );
		$this->assertSame( 'widget', $last['icon'] );
		$this->assertSame( '', $last['download'] );
		$this->assertArrayNotHasKey( 'extra', $last );

		$bad = static function () {
			return 'broken';
		};
		add_filter( 'openbuilder_feature_cards', $bad );
		$this->assertCount( $count, $ctx->feature_cards() );
		remove_filter( 'openbuilder_feature_cards', $bad );
	}
}
