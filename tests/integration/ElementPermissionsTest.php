<?php
/**
 * Element Manager per-widget role permissions.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Roles\Element_Permissions;
use PHPUnit\Framework\TestCase;

/**
 * Saving (capability, nonce, sanitising), the Element Manager data and the editor panel filtering.
 */
class ElementPermissionsTest extends TestCase {

	/**
	 * @var mixed
	 */
	private $previous;

	/**
	 * @var int[]
	 */
	private $users = array();

	protected function setUp(): void {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'Elementor Pro owns the role permissions.' );
		}
		$this->previous = get_option( Element_Permissions::OPTION, null );
		delete_option( Element_Permissions::OPTION );
	}

	protected function tearDown(): void {
		unset( $_POST['nonce'], $_POST['elements_restriction'] );
		if ( null === $this->previous ) {
			delete_option( Element_Permissions::OPTION );
		} else {
			update_option( Element_Permissions::OPTION, $this->previous );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->users = array();
		wp_set_current_user( 0 );
	}

	private function user( $roles ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-ep-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => array_shift( $roles ),
			)
		);
		$this->assertIsInt( $id );
		foreach ( $roles as $role ) {
			get_userdata( $id )->add_role( $role );
		}
		$this->users[] = $id;
		return $id;
	}

	private function admin() {
		$id = $this->user( array( 'administrator' ) );
		wp_set_current_user( $id );
		return $id;
	}

	private function post( $restrictions, $nonce = true ) {
		$_POST['elements_restriction'] = wp_slash( wp_json_encode( $restrictions ) );
		if ( $nonce ) {
			$_POST['nonce'] = wp_create_nonce( 'e-element-manager-app' );
		} else {
			unset( $_POST['nonce'] );
		}
		do_action( 'elementor/element_manager/save_disabled_elements' );
	}

	private function panel_hidden() {
		$config = apply_filters( 'elementor/document/config', array(), 1 );
		return array_keys( array_filter( $config['widgets'] ?? array(), fn( $widget ) => false === ( $widget['show_in_panel'] ?? true ) ) );
	}

	public function test_admin_with_the_nonce_saves_clean_restrictions() {
		$this->admin();
		$this->post(
			array(
				'heading'  => array( 'editor', 'administrator', 'no_such_role', 'editor' ),
				'button'   => array(),
				'bad name' => array( 'author' ),
				'image'    => 'editor',
			)
		);
		$this->assertSame(
			array(
				'heading' => array( 'editor' ),
				'badname' => array( 'author' ),
			),
			get_option( Element_Permissions::OPTION )
		);
	}

	public function test_a_user_without_manage_options_cannot_save() {
		wp_set_current_user( $this->user( array( 'editor' ) ) );
		$this->post( array( 'heading' => array( 'editor' ) ) );
		$this->assertFalse( get_option( Element_Permissions::OPTION, false ) );
	}

	public function test_a_missing_or_wrong_nonce_cannot_save() {
		$this->admin();
		$this->post( array( 'heading' => array( 'editor' ) ), false );
		$this->assertFalse( get_option( Element_Permissions::OPTION, false ) );
		$_POST['nonce'] = 'bogus';
		$_POST['elements_restriction'] = wp_json_encode( array( 'heading' => array( 'editor' ) ) );
		do_action( 'elementor/element_manager/save_disabled_elements' );
		$this->assertFalse( get_option( Element_Permissions::OPTION, false ) );
	}

	public function test_malformed_payload_keeps_the_stored_value() {
		$this->admin();
		update_option( Element_Permissions::OPTION, array( 'heading' => array( 'editor' ) ) );
		$_POST['nonce']                = wp_create_nonce( 'e-element-manager-app' );
		$_POST['elements_restriction'] = '{not json';
		do_action( 'elementor/element_manager/save_disabled_elements' );
		$this->assertSame( array( 'heading' => array( 'editor' ) ), get_option( Element_Permissions::OPTION ) );
	}

	public function test_removing_every_restriction_clears_the_option() {
		$this->admin();
		update_option( Element_Permissions::OPTION, array( 'heading' => array( 'editor' ) ) );
		$this->post( array( 'heading' => array() ) );
		$this->assertSame( array(), get_option( Element_Permissions::OPTION ) );
	}

	public function test_admin_app_data_lists_roles_without_administrator() {
		update_option( Element_Permissions::OPTION, array( 'heading' => array( 'editor' ) ) );
		$data = apply_filters( 'elementor/element_manager/admin_app_data/additional_data', array() );
		$ids  = wp_list_pluck( $data['roles'], 'id' );
		$this->assertContains( 'editor', $ids );
		$this->assertNotContains( 'administrator', $ids );
		$this->assertSame( array( 'heading' => array( 'editor' ) ), $data['role_restrictions'] );
	}

	public function test_restricted_role_does_not_see_the_widget_in_the_panel() {
		update_option( Element_Permissions::OPTION, array( 'heading' => array( 'editor' ) ) );
		wp_set_current_user( $this->user( array( 'editor' ) ) );
		$this->assertSame( array( 'heading' ), $this->panel_hidden() );
		wp_set_current_user( $this->user( array( 'author' ) ) );
		$this->assertSame( array(), $this->panel_hidden() );
	}

	public function test_a_user_with_several_roles_loses_the_widgets_of_any_role() {
		update_option(
			Element_Permissions::OPTION,
			array(
				'heading' => array( 'editor' ),
				'button'  => array( 'author' ),
				'image'   => array( 'subscriber' ),
			)
		);
		wp_set_current_user( $this->user( array( 'editor', 'author' ) ) );
		$hidden = $this->panel_hidden();
		sort( $hidden );
		$this->assertSame( array( 'button', 'heading' ), $hidden );
	}

	public function test_administrator_is_never_restricted() {
		update_option( Element_Permissions::OPTION, array( 'heading' => array( 'administrator', 'editor' ) ) );
		$this->admin();
		$this->assertSame( array(), $this->panel_hidden() );
	}

	public function test_unknown_widgets_do_not_add_config_entries() {
		update_option( Element_Permissions::OPTION, array( 'no-such-widget' => array( 'editor' ) ) );
		wp_set_current_user( $this->user( array( 'editor' ) ) );
		$this->assertSame( array(), $this->panel_hidden() );
	}

	public function test_existing_widgets_still_render() {
		update_option( Element_Permissions::OPTION, array( 'heading' => array( 'editor' ) ) );
		wp_set_current_user( $this->user( array( 'editor' ) ) );
		$element = \Elementor\Plugin::$instance->elements_manager->create_element_instance(
			array(
				'id'         => 'abc1234',
				'elType'     => 'widget',
				'widgetType' => 'heading',
				'settings'   => array( 'title' => 'Still here' ),
			)
		);
		ob_start();
		$element->print_element();
		$this->assertStringContainsString( 'Still here', ob_get_clean() );
	}
}
