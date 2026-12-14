<?php
/**
 * Kit revert of the components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared logic of the revert runners (current and legacy kit modules).
 */
trait Revert_Logic {

	/**
	 * {@inheritdoc}
	 */
	public static function get_name(): string {
		return Manager::RUNNER_NAME;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Import session.
	 */
	public function should_revert( array $data ): bool {
		return Manager::should_revert( $data );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Import session.
	 */
	public function revert( array $data ) {
		Manager::revert( $data );
	}
}
