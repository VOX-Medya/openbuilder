<?php
/**
 * Content-only editing using Elementor's role manager.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Roles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content-only editing for the roles chosen in Elementor's role manager.
 */
class Module {
	// Elementor's ROLE_MANAGER_ADVANCED, shared with its advanced role controls.
	const OPTION = 'elementor_role-manager';

	/**
	 * Registers the hooks.
	 */
	public function register() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}
		add_action( 'elementor/role/restrictions/controls', array( $this, 'render_control' ) );
		add_action( 'admin_init', array( $this, 'remove_promotion' ), 100 );
		add_filter( 'sanitize_option_' . self::OPTION, array( $this, 'sanitize_option' ) );
		add_filter( 'elementor/editor/localize_settings', array( $this, 'editor_config' ), 100 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor' ) );
		// Validate before Elementor's Content_Only_Save_Guard restores design values.
		add_filter( 'elementor/document/save/data', array( $this, 'validate_save' ), 98, 2 );
		add_action( 'elementor/document/before_save', array( $this, 'before_save' ), PHP_INT_MAX, 2 );
	}

	/**
	 * Removes the upgrade link from the role restrictions screen.
	 */
	public function remove_promotion() {
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			remove_action( 'elementor/role/restrictions/controls', array( \Elementor\Plugin::$instance->role_manager, 'get_go_pro_link_html' ) );
		}
	}

	/**
	 * Prints the content-only checkbox for a role.
	 *
	 * @param mixed $role Role.
	 */
	public function render_control( $role ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = get_option( self::OPTION, array() );
		$id      = 'openbuilder-role-design-' . $role;
		printf(
			'<div class="elementor-role-control"><label for="%1$s"><input type="hidden" name="%2$s[%3$s][]" value=""><input type="checkbox" id="%1$s" name="%2$s[%3$s][]" value="design" %4$s> %5$s</label></div>',
			esc_attr( $id ),
			esc_attr( self::OPTION ),
			esc_attr( $role ),
			checked( in_array( 'design', (array) ( $options[ $role ] ?? array() ), true ), true, false ),
			esc_html__( 'Access to edit content only', 'openbuilder' )
		);
		// The surrounding Elementor options.php form supplies the Settings API nonce.
	}

	/**
	 * Sanitizes the saved role restrictions.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public function sanitize_option( $value ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return $value;
		}
		$clean = array();
		foreach ( (array) $value as $role => $restrictions ) {
			if ( 'administrator' !== $role && get_role( $role ) && is_array( $restrictions ) ) {
				$clean[ $role ] = array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( $restrictions, 'is_string' ) ) ) ) );
			}
		}
		return $clean;
	}

	/**
	 * Whether the current user is limited to editing content only.
	 *
	 * @return bool
	 */
	public function is_restricted() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return false;
		}
		$options = get_option( self::OPTION, array() );
		foreach ( wp_get_current_user()->roles as $role ) {
			if ( in_array( 'design', (array) ( $options[ $role ] ?? array() ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Adds the content-only restriction to the editor configuration.
	 *
	 * @param mixed $config Configuration.
	 * @return mixed
	 */
	public function editor_config( $config ) {
		if ( $this->is_restricted() ) {
			$config['user']['restrictions'] = array_values( array_unique( array_merge( $config['user']['restrictions'] ?? array(), array( 'design' ) ) ) );
		}
		return $config;
	}

	/**
	 * Loads the content-only editor script for restricted users.
	 */
	public function enqueue_editor() {
		if ( $this->is_restricted() ) {
			wp_enqueue_script( 'openbuilder-roles-content', \OpenBuilder\Support\Assets::src( 'assets/js/editor/roles-content.js' ), array( 'elementor-editor' ), OPENBUILDER_VERSION, true );
		}
	}

	/**
	 * Validates a document save before it is stored.
	 *
	 * @param mixed $document Document.
	 * @param mixed $data     Data.
	 */
	public function before_save( $document, $data ) {
		$this->validate_save( $data, $document );
	}

	/**
	 * Rejects a save that changes anything but content for a restricted user.
	 *
	 * @param mixed $data     Data.
	 * @param mixed $document Document.
	 * @return mixed
	 */
	public function validate_save( $data, $document ) {
		if ( ! $this->is_restricted() ) {
			return $data;
		}
		if ( ! current_user_can( 'edit_post', $document->get_main_id() ) || ! $document->is_editable_by_current_user() ) {
			$this->reject();
		}
		// Transport nonces are verified by Elementor AJAX / WordPress REST before
		// this hook. Also guard direct document saves, imports and autosaves here.
		if ( array_key_exists( 'elements', $data ) ) {
			$this->validate_tree( $data['elements'], $document->get_elements_data() );
		}
		if ( isset( $data['settings'] ) ) {
			$this->validate_settings( $data['settings'], $document->get_settings(), $document->get_controls() );
		}
		foreach ( $data as $key => $value ) {
			if ( ! in_array( $key, array( 'elements', 'settings' ), true ) && ! empty( $value ) ) {
				$this->reject();
			}
		}
		return $data;
	}

	/**
	 * Checks that the element tree keeps its structure and only content changes.
	 *
	 * @param mixed $incoming Incoming.
	 * @param mixed $saved    Saved.
	 */
	private function validate_tree( $incoming, $saved ) {
		if ( ! is_array( $incoming ) || ! is_array( $saved ) || array_keys( $incoming ) !== array_keys( $saved ) ) {
			$this->reject();
		}
		foreach ( $saved as $index => $old ) {
			$new = $incoming[ $index ];
			if ( ! is_array( $new ) || ! is_array( $old ) ) {
				$this->reject();
			}
			$old_shape = $old;
			$new_shape = $new;
			unset( $old_shape['settings'], $old_shape['elements'], $new_shape['settings'], $new_shape['elements'] );
			if ( $new_shape != $old_shape ) {
				$this->reject();
			}
			$this->validate_tree( $new['elements'] ?? array(), $old['elements'] ?? array() );
			$element  = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $old );
			$controls = $element && 'widget' === ( $old['elType'] ?? '' ) ? $element->get_controls() : array();
			$this->validate_settings( $new['settings'] ?? array(), $old['settings'] ?? array(), $controls, false );
		}
	}

	/**
	 * Checks that only content controls changed in a settings array.
	 *
	 * @param mixed $incoming Incoming.
	 * @param mixed $saved    Saved.
	 * @param mixed $controls Controls.
	 * @param bool  $partial  Partial.
	 */
	private function validate_settings( $incoming, $saved, $controls, $partial = true ) {
		if ( ! is_array( $incoming ) && ! is_object( $incoming ) ) {
			$this->reject();
		}
		$incoming = (array) $incoming;
		$saved    = (array) $saved;
		// Element settings are complete snapshots; document settings are patches.
		$keys = $partial ? array_keys( $incoming ) : array_unique( array_merge( array_keys( $incoming ), array_keys( $saved ) ) );
		foreach ( $keys as $key ) {
			$value = $incoming[ $key ] ?? null;
			$old   = $saved[ $key ] ?? null;
			if ( $value === $old ) {
				continue;
			}
			if ( '__dynamic__' === $key ) {
				$this->validate_settings( $value ?? array(), $old ?? array(), $controls, false );
				continue;
			}
			$control = $controls[ $key ] ?? array();
			if ( ! self::is_content_control( $control ) ) {
				$this->reject();
			}
			if ( 'repeater' === ( $control['type'] ?? '' ) ) {
				$this->validate_repeater( $value, $old, $control['fields'] ?? array() );
			}
		}
	}

	/**
	 * Whether a control belongs to the content tab and has no styling output.
	 *
	 * @param mixed $control Control.
	 * @return mixed
	 */
	public static function is_content_control( $control ) {
		return 'content' === ( $control['tab'] ?? '' )
			&& empty( $control['selectors'] ) && empty( $control['selectors_dictionary'] )
			&& empty( $control['prefix_class'] ) && empty( $control['hide_in_content_only'] )
			&& ! in_array( $control['type'] ?? '', array( 'section', 'tabs', 'tab', 'heading', 'raw_html' ), true );
	}

	/**
	 * Checks that repeater rows keep their IDs and only content fields change.
	 *
	 * @param mixed $incoming Incoming.
	 * @param mixed $saved    Saved.
	 * @param mixed $fields   Fields.
	 */
	private function validate_repeater( $incoming, $saved, $fields ) {
		$incoming = (array) $incoming;
		$saved    = (array) $saved;
		if ( array_keys( $incoming ) !== array_keys( $saved ) ) {
			$this->reject();
		}
		$controls = array();
		foreach ( $fields as $field ) {
			$controls[ $field['name'] ] = $field + array( 'tab' => 'content' );
		}
		foreach ( $incoming as $index => $row ) {
			if ( ! is_array( $row ) || ( $row['_id'] ?? null ) !== ( $saved[ $index ]['_id'] ?? null ) ) {
				$this->reject();
			}
			$this->validate_settings( $row, $saved[ $index ], $controls, false );
		}
	}

	/**
	 * Stops the save with a 403 error.
	 *
	 * @throws \Exception Always.
	 */
	private function reject() {
		throw new \Exception( esc_html__( 'Content-only access does not allow changes to the design or structure.', 'openbuilder' ), 403 );
	}
}
