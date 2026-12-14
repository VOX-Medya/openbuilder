<?php
/**
 * Per-widget role permissions for Elementor's Element Manager.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Roles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feeds the role data to Elementor's Element Manager admin page and hides the widgets a role may not use.
 *
 * The option and the data shape are the ones Elementor Pro uses (widget name => role slugs that are
 * restricted), so the stored value works when Pro is installed. Like Pro, this only removes the widget
 * from the editor panel (`show_in_panel`); it does not block saving or pasting existing widgets.
 */
class Element_Permissions {
	const OPTION = 'elementor_pro_element_manager_role_permission';
	const NONCE  = 'e-element-manager-app'; // The nonce action Elementor's Element Manager AJAX endpoints verify.

	/**
	 * Registers the hooks.
	 */
	public function register() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}
		add_filter( 'elementor/document/config', array( $this, 'hide_restricted_widgets' ), 100, 2 );
		add_action( 'elementor/element_manager/save_disabled_elements', array( $this, 'save' ) );
		add_filter( 'elementor/element_manager/admin_app_data/additional_data', array( $this, 'admin_app_data' ) );
	}

	/**
	 * Reads the stored restrictions: widget name => role slugs. The administrator role is never restricted.
	 *
	 * @return array
	 */
	public static function get_role_restrictions() {
		$clean = array();
		foreach ( (array) get_option( self::OPTION, array() ) as $widget => $roles ) {
			if ( ! is_string( $widget ) || ! is_array( $roles ) ) {
				continue;
			}
			$roles = array_values( array_diff( array_unique( array_filter( $roles, 'is_string' ) ), array( 'administrator' ) ) );
			if ( $roles ) {
				$clean[ $widget ] = $roles;
			}
		}
		return $clean;
	}

	/**
	 * Cleans restrictions coming from the admin page.
	 *
	 * @param mixed $restrictions Widget name => role slugs.
	 * @return array
	 */
	public static function sanitize( $restrictions ) {
		$clean = array();
		foreach ( (array) $restrictions as $widget => $roles ) {
			$widget = preg_replace( '/[^A-Za-z0-9_.:\-]/', '', (string) $widget );
			if ( '' === $widget || ! is_array( $roles ) ) {
				continue;
			}
			$valid = array();
			foreach ( $roles as $role ) {
				if ( is_string( $role ) && 'administrator' !== $role && get_role( $role ) ) {
					$valid[ $role ] = $role;
				}
			}
			if ( $valid ) {
				$clean[ $widget ] = array_values( $valid );
			}
		}
		return $clean;
	}

	/**
	 * Marks the widgets restricted for the current user as hidden in the editor panel.
	 *
	 * @param mixed $config  Additional document configuration.
	 * @param mixed $main_id Document ID.
	 * @return mixed
	 */
	public function hide_restricted_widgets( $config, $main_id = 0 ) {
		unset( $main_id );
		$roles = (array) wp_get_current_user()->roles;
		if ( ! $roles || ! is_array( $config ) ) {
			return $config;
		}
		foreach ( self::get_role_restrictions() as $widget => $restricted ) {
			if ( array_intersect( $roles, $restricted ) && \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $widget ) ) {
				$config['widgets'][ $widget ]['show_in_panel'] = false;
			}
		}
		return $config;
	}

	/**
	 * Stores the restrictions the Element Manager page sent together with the disabled widgets.
	 *
	 * Elementor's AJAX action has already checked `manage_options` and its nonce; both are checked again here.
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return;
		}
		$raw = isset( $_POST['elements_restriction'] ) ? wp_unslash( $_POST['elements_restriction'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every value is validated in sanitize().
		if ( ! is_string( $raw ) || '' === $raw ) {
			return;
		}
		$decoded = json_decode( $raw, true );
		if ( is_array( $decoded ) ) {
			update_option( self::OPTION, self::sanitize( $decoded ) );
		}
	}

	/**
	 * Adds the roles and saved restrictions that switch on the permission column of the Element Manager page.
	 *
	 * @param mixed $data Additional data.
	 * @return mixed
	 */
	public function admin_app_data( $data ) {
		$roles = array();
		foreach ( get_editable_roles() as $role => $details ) {
			if ( 'administrator' !== $role ) {
				$roles[] = array(
					'id'   => $role,
					'name' => translate_user_role( $details['name'] ),
				);
			}
		}
		$data                      = is_array( $data ) ? $data : array();
		$data['roles']             = $roles;
		$data['role_restrictions'] = self::get_role_restrictions();
		return $data;
	}
}
