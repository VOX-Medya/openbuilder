<?php
/**
 * Theme Builder language filter with WPML: driven through WPML's public filters.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\ViewContext;
use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * Template languages.
 */
class TemplateLanguagesTest extends TestCase {

	/**
	 * Test administrator.
	 *
	 * @var int
	 */
	private $user_id = 0;

	/**
	 * Template ID => language code.
	 *
	 * @var array<int,string>
	 */
	private $posts = array();

	/**
	 * Admin language the fake WPML reports.
	 *
	 * @var string
	 */
	private $current = 'tr';

	protected function setUp(): void {
		$this->user_id = wp_insert_user(
			array(
				'user_login' => 'ob_lang_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => 'administrator',
			)
		);
		wp_set_current_user( $this->user_id );
		foreach ( array( 'tr', 'en-us' ) as $code ) {
			$id                 = wp_insert_post(
				array(
					'post_type'   => 'elementor_library',
					'post_status' => 'publish',
					'post_title'  => 'OB lang header ' . $code,
					'meta_input'  => array( '_elementor_template_type' => 'header' ),
				)
			);
			$this->posts[ $id ] = $code;
		}
		add_filter( 'wpml_active_languages', array( $this, 'fake_languages' ) );
		add_filter( 'wpml_current_language', array( $this, 'fake_current' ) );
		add_filter( 'wpml_post_language_details', array( $this, 'fake_details' ), 10, 2 );
		add_filter( 'wpml_element_trid', array( $this, 'fake_trid' ), 10, 2 );
		add_filter( 'wpml_get_element_translations', array( $this, 'fake_translations' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'wpml_active_languages', array( $this, 'fake_languages' ) );
		remove_filter( 'wpml_current_language', array( $this, 'fake_current' ) );
		remove_filter( 'wpml_post_language_details', array( $this, 'fake_details' ), 10 );
		remove_filter( 'wpml_element_trid', array( $this, 'fake_trid' ), 10 );
		remove_filter( 'wpml_get_element_translations', array( $this, 'fake_translations' ) );
		foreach ( array_keys( $this->posts ) as $id ) {
			wp_delete_post( $id, true );
		}
		wp_set_current_user( 0 );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->user_id );
	}

	public function fake_languages() {
		return array(
			'tr'    => array( 'translated_name' => 'Türkçe' ),
			'en-us' => array( 'translated_name' => 'English' ),
		);
	}

	public function fake_current() {
		return $this->current;
	}

	public function fake_details( $details, $post_id ) {
		return isset( $this->posts[ $post_id ] ) ? array( 'language_code' => $this->posts[ $post_id ] ) : $details;
	}

	public function fake_trid( $trid, $post_id ) {
		return isset( $this->posts[ $post_id ] ) ? 4242 : $trid;
	}

	public function fake_translations() {
		$out = array();
		foreach ( $this->posts as $id => $code ) {
			$out[ $code ] = (object) array( 'element_id' => $id );
		}
		return $out;
	}

	private function listed_ids() {
		$ctx   = new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
		$posts = $ctx->templates_by_type();
		return isset( $posts['header'] ) ? wp_list_pluck( $posts['header'], 'ID' ) : array();
	}

	private function id_of( $code ) {
		return (int) array_search( $code, $this->posts, true );
	}

	public function test_languages_get_short_labels() {
		$ctx = new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
		$this->assertSame( 'EN', $ctx->languages()['en-us']['label'] );
		$this->assertSame( 'Türkçe', $ctx->languages()['tr']['name'] );
	}

	public function test_the_list_follows_the_admin_language() {
		$ids = $this->listed_ids();
		$this->assertContains( $this->id_of( 'tr' ), $ids );
		$this->assertNotContains( $this->id_of( 'en-us' ), $ids );

		$this->current = 'en-us';
		$ids           = $this->listed_ids();
		$this->assertContains( $this->id_of( 'en-us' ), $ids );
		$this->assertNotContains( $this->id_of( 'tr' ), $ids );
	}

	public function test_all_languages_lists_everything() {
		$this->current = 'all';
		$ids           = $this->listed_ids();
		$this->assertContains( $this->id_of( 'tr' ), $ids );
		$this->assertContains( $this->id_of( 'en-us' ), $ids );
	}

	public function test_translations_and_counts() {
		$ctx = new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
		$this->assertSame( array( 'en-us' => $this->id_of( 'en-us' ) ), $ctx->translations( $this->id_of( 'tr' ) ) );
		$counts = $ctx->language_counts();
		$this->assertGreaterThanOrEqual( 1, $counts['tr'] );
		$this->assertGreaterThanOrEqual( 1, $counts['en-us'] );
		$this->assertStringContainsString( 'lang=en-us', $ctx->language_url( 'en-us' ) );
	}

	public function test_one_language_sites_show_no_filter() {
		remove_filter( 'wpml_active_languages', array( $this, 'fake_languages' ) );
		$ctx = new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
		$this->assertSame( array(), $ctx->languages() );
		$this->assertSame( '', $ctx->current_language() );
		$this->assertSame( '', $ctx->post_language( $this->id_of( 'tr' ) ) );
	}
}
