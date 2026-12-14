<?php
/**
 * Kit export of the components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared logic of the export runners (current and legacy kit modules).
 */
trait Export_Logic {

	/**
	 * {@inheritdoc}
	 */
	public static function get_name(): string {
		return Manager::RUNNER_NAME;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Export settings.
	 */
	public function should_export( array $data ) {
		unset( $data );
		return Manager::should_export();
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Export settings.
	 */
	public function export( array $data ) {
		return Manager::export( $data, $this instanceof Legacy_Export_Runner );
	}
}
