<?php
/**
 * Kit revert of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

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
		return Module::RUNNER_NAME;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Import session.
	 */
	public function should_revert( array $data ): bool {
		return isset( $data['runners'] ) && is_array( $data['runners'] ) && array_key_exists( static::get_name(), $data['runners'] );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Import session.
	 */
	public function revert( array $data ) {
		$conditions = ThemeBuilder::instance()->get_conditions_manager();
		$metadata   = isset( $data['runners'][ static::get_name() ] ) && is_array( $data['runners'][ static::get_name() ] ) ? $data['runners'][ static::get_name() ] : array();

		// Only what the import recorded as created, and only while it still carries this session's marker:
		// a later duplicate inherits the marker but was never created by the import.
		$created = isset( $metadata['created'] ) && is_array( $metadata['created'] ) ? array_map( 'intval', $metadata['created'] ) : array();
		foreach ( $created as $post_id ) {
			$post = get_post( $post_id );
			if ( $post && Source_Local::CPT === $post->post_type
				&& (string) get_post_meta( $post_id, static::META_KEY_ELEMENTOR_IMPORT_SESSION_ID, true ) === (string) $data['session_id'] ) {
				wp_delete_post( $post_id, true );
			}
		}

		// Give back only the condition strings the import took away; edits made since stay.
		$removed = isset( $metadata['removed_conditions'] ) && is_array( $metadata['removed_conditions'] ) ? $metadata['removed_conditions'] : array();
		foreach ( $removed as $template_id => $strings ) {
			if ( ! get_post( (int) $template_id ) ) {
				continue;
			}
			$current = get_post_meta( (int) $template_id, '_elementor_conditions', true );
			$current = is_array( $current ) ? $current : array();
			$merged  = array_values( array_unique( array_merge( $current, (array) $strings ) ) );
			if ( $merged !== $current ) {
				$conditions->save_conditions( (int) $template_id, $merged );
			}
		}

		$conditions->get_cache()->regenerate();
		$conditions->clear_location_cache();
	}
}
