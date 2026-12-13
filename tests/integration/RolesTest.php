<?php
/** Role restrictions and real document-save validation. @package OpenBuilder */
use PHPUnit\Framework\TestCase;
use OpenBuilder\Widgets\Roles\Module;

class RolesTest extends TestCase {
	private $previous;
	private $user;
	private $post;
	private $document;
	private $elements;

	protected function setUp(): void {
		$this->previous = get_option( Module::OPTION, null );
		$this->user = wp_insert_user( array( 'user_login' => 'ob-role-' . wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'editor' ) );
		$this->assertIsInt( $this->user );
		$this->post = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Role guard fixture', 'post_author' => $this->user ) );
		$this->elements = array( array(
			'id' => 'abc1234', 'elType' => 'container', 'widgetType' => '', 'settings' => array(),
			'elements' => array(
				array( 'id' => 'def1234', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Before', 'title_color' => '#123456' ), 'elements' => array() ),
				array( 'id' => 'fed1234', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Second' ), 'elements' => array() ),
			),
		) );
		update_post_meta( $this->post, '_elementor_edit_mode', 'builder' );
		update_post_meta( $this->post, '_elementor_data', wp_slash( wp_json_encode( $this->elements ) ) );
		update_option( Module::OPTION, array( 'editor' => array( 'design' ) ) );
		wp_set_current_user( $this->user );
		$this->document = \Elementor\Plugin::$instance->documents->get( $this->post );
	}

	protected function tearDown(): void {
		wp_set_current_user( 1 );
		wp_delete_post( $this->post, true );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->user );
		if ( null === $this->previous ) {
			delete_option( Module::OPTION );
		} else {
			update_option( Module::OPTION, $this->previous );
		}
		wp_set_current_user( 0 );
	}

	public function test_option_is_shared_with_elementor_and_config_contains_design() {
		$this->assertSame( 'elementor_role-manager', Module::OPTION );
		$this->assertContains( 'design', \Elementor\Plugin::$instance->role_manager->get_role_manager_advanced_options()['editor'] );
		$this->assertTrue( ( new Module() )->is_restricted() );
		$this->assertContains( 'design', apply_filters( 'elementor/editor/localize_settings', array( 'user' => array( 'restrictions' => array() ) ) )['user']['restrictions'] );
	}

	public function test_content_change_is_saved() {
		$data = $this->elements;
		$data[0]['elements'][0]['settings']['title'] = 'After';
		$this->assertTrue( $this->document->save( array( 'elements' => $data ) ) );
		$stored = json_decode( get_post_meta( $this->post, '_elementor_data', true ), true );
		$this->assertSame( 'After', $stored[0]['elements'][0]['settings']['title'] );
		$this->assertSame( '#123456', $stored[0]['elements'][0]['settings']['title_color'] );
	}

	/** @dataProvider forbidden_changes */
	public function test_document_save_rejects_changes_without_writing( $change ) {
		$data = $this->elements;
		switch ( $change ) {
			case 'add': $data[0]['elements'][] = array( 'id' => 'new1234', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'New' ), 'elements' => array() ); break;
			case 'delete': array_pop( $data[0]['elements'] ); break;
			case 'empty': $data = array(); break;
			case 'move': $data[0]['elements'] = array_reverse( $data[0]['elements'] ); break;
			case 'type': $data[0]['elements'][0]['widgetType'] = 'text-editor'; break;
			case 'style': $data[0]['elements'][0]['settings']['title_color'] = '#abcdef'; break;
			case 'remove-style': unset( $data[0]['elements'][0]['settings']['title_color'] ); break;
			case 'unknown': $data[0]['elements'][0]['settings']['unregistered'] = 'value'; break;
			case 'container': $data[0]['settings']['content_width'] = 'full'; break;
			case 'atomic-style': $data[0]['elements'][0]['styles'] = array( 'color' => 'red' ); break;
			case 'global': $data[0]['elements'][0]['settings']['__globals__'] = array( 'title_color' => 'globals/colors?id=primary' ); break;
		}
		$before = get_post_meta( $this->post, '_elementor_data', true );
		try {
			$this->document->save( array( 'elements' => $data ) );
			$this->fail( 'Restricted document save should throw.' );
		} catch ( \Exception $error ) {
			$this->assertSame( 403, $error->getCode(), $error->getMessage() );
		}
		$this->assertSame( $before, get_post_meta( $this->post, '_elementor_data', true ) );
	}

	public static function forbidden_changes() {
		return array_map( function ( $value ) { return array( $value ); }, array( 'add', 'delete', 'empty', 'move', 'type', 'style', 'remove-style', 'unknown', 'container', 'atomic-style', 'global' ) );
	}

	public function test_unrestricted_role_can_change_design() {
		update_option( Module::OPTION, array() );
		$data = array( 'elements' => array() );
		$this->assertSame( $data, apply_filters( 'elementor/document/save/data', $data, $this->document ) );
	}

	public function test_sanitizer_preserves_other_elementor_advanced_controls() {
		$sanitized = ( new Module() )->sanitize_option( array( 'editor' => array( '', 'design', 'custom-html', 'json-upload', 'design' ), 'administrator' => array( 'design' ), 'missing-role' => array( 'design' ) ) );
		$this->assertSame( array( 'editor' => array( 'design', 'custom-html', 'json-upload' ) ), $sanitized );
	}

	public function test_document_style_settings_are_rejected() {
		$this->expectException( \Exception::class );
		$this->expectExceptionCode( 403 );
		$this->document->save( array( 'settings' => array( 'background_color' => '#abcdef' ) ) );
	}

	public function test_final_guard_rejects_design_added_by_a_later_filter() {
		$inject = function ( $data ) {
			$data['elements'][0]['elements'][0]['settings']['title_color'] = '#abcdef';
			return $data;
		};
		add_filter( 'elementor/document/save/data', $inject, 100 );
		try {
			$this->expectException( \Exception::class );
			$this->expectExceptionCode( 403 );
			$this->document->save( array( 'elements' => $this->elements ) );
		} finally {
			remove_filter( 'elementor/document/save/data', $inject, 100 );
		}
	}

	public function test_restriction_from_any_assigned_role_applies() {
		$user = new WP_User( $this->user );
		$user->add_role( 'author' );
		update_option( Module::OPTION, array( 'author' => array( 'design' ) ) );
		wp_set_current_user( 0 );
		wp_set_current_user( $this->user );
		$this->assertTrue( ( new Module() )->is_restricted() );
	}
}
