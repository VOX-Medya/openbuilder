<?php
/**
 * Base class of kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults for Component_Interface: a selected-by-default part of the `settings` group, no extra capability.
 */
abstract class Abstract_Component implements Component_Interface {

	/**
	 * {@inheritdoc}
	 */
	public function get_group(): string {
		return 'settings';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Camel-cased name: `custom-code` gives `customCode`.
	 */
	public function get_flag(): string {
		return lcfirst( str_replace( ' ', '', ucwords( str_replace( '-', ' ', $this->get_name() ) ) ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description(): string {
		return '';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available(): bool {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function default_selected( string $context ): bool {
		return ! $this->requires_explicit_selection( $context );
	}

	/**
	 * {@inheritdoc}
	 */
	public function requires_explicit_selection( string $context ): bool {
		unset( $context );
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_capability(): string {
		return 'manage_options';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_manifest_keys(): array {
		return array( $this->get_name() );
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_import( array $data, Session $session ): array {
		unset( $data, $session );
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function revert( Session $session ): void {
		unset( $session );
	}
}
