<?php
/**
 * Kit import of the components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared logic of the import runners (current and legacy kit modules).
 */
trait Import_Logic {

	/**
	 * Notes saved with the import session.
	 *
	 * @var array
	 */
	private $import_session_metadata = array();

	/**
	 * {@inheritdoc}
	 */
	public static function get_name(): string {
		return Manager::RUNNER_NAME;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Import data.
	 */
	public function should_import( array $data ) {
		return ! empty( $data['extracted_directory_path'] ) && (bool) Manager::import_candidates( $data );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data          Import data.
	 * @param array $imported_data What earlier runners imported.
	 */
	public function import( array $data, array $imported_data ) {
		$done                          = Manager::import( $data, $imported_data );
		$this->import_session_metadata = $done['metadata'];
		return $done['result'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_import_session_metadata(): array {
		return $this->import_session_metadata;
	}
}
