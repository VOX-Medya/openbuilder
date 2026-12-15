<?php
/**
 * Creating the language version of a template from the Theme Builder.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Template_Translation;
use PHPUnit\Framework\TestCase;

/**
 * Template translation.
 */
class TemplateTranslationTest extends TestCase {

	/**
	 * Test administrator.
	 *
	 * @var int
	 */
	private $user_id = 0;

	/**
	 * Posts made for the test.
	 *
	 * @var int[]
	 */
	private $ids = array();

	protected function setUp(): void {
		$this->user_id = wp_insert_user(
			array(
				'user_login' => 'ob_tr_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => 'administrator',
			)
		);
		wp_set_current_user( $this->user_id );
	}

	protected function tearDown(): void {
		foreach ( $this->ids as $id ) {
			wp_delete_post( $id, true );
		}
		wp_set_current_user( 0 );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->user_id );
	}

	public function test_the_copy_keeps_the_design_and_leaves_conditions_on_the_original() {
		$data = wp_json_encode( array( array( 'id' => 'a1', 'settings' => array( 'title' => 'Say "hi" \\ there' ) ) ) );
		$id   = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'OB translate source',
			)
		);
		update_post_meta( $id, '_elementor_template_type', 'header' );
		update_post_meta( $id, '_elementor_data', wp_slash( $data ) );
		update_post_meta( $id, '_elementor_conditions', array( 'include/general' ) );
		wp_set_object_terms( $id, 'header', 'elementor_library_type' );
		$this->ids[] = $id;

		$copy        = Template_Translation::copy( get_post( $id ), 'EN' );
		$this->ids[] = $copy;

		$this->assertGreaterThan( 0, $copy );
		$this->assertSame( 'draft', get_post_status( $copy ) );
		$this->assertSame( 'OB translate source (EN)', get_the_title( $copy ) );
		$this->assertSame( 'header', get_post_meta( $copy, '_elementor_template_type', true ) );
		$this->assertSame( $data, get_post_meta( $copy, '_elementor_data', true ) );
		$this->assertSame( '', get_post_meta( $copy, '_elementor_conditions', true ) );
		$this->assertSame( array( 'header' ), wp_get_object_terms( $copy, 'elementor_library_type', array( 'fields' => 'slugs' ) ) );
	}

	public function test_the_link_carries_a_nonce_and_no_lang_argument() {
		$query = array();
		wp_parse_str( (string) wp_parse_url( html_entity_decode( Template_Translation::url( 12, 'en-us' ) ), PHP_URL_QUERY ), $query );
		$this->assertSame( Template_Translation::ACTION, $query['action'] );
		$this->assertSame( 'en-us', $query['to'] );
		$this->assertArrayNotHasKey( 'lang', $query );
		$this->assertNotEmpty( $query['_wpnonce'] );
	}

	public function test_only_editors_may_translate() {
		$id          = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'OB translate perms',
			)
		);
		$this->ids[] = $id;
		$this->assertTrue( Template_Translation::can( $id ) );
		wp_set_current_user( 0 );
		$this->assertFalse( Template_Translation::can( $id ) );
	}
}
