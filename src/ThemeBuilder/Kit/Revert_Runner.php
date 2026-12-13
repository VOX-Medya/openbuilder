<?php
/**
 * Kit revert of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\App\Modules\ImportExportCustomization\Runners\Revert\Revert_Runner_Base;
use Elementor\Core\Base\Document;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the theme templates an import created and gives back the
 * conditions the import took over from other templates.
 */
class Revert_Runner extends Revert_Runner_Base {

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

		$query = new \WP_Query(
			array(
				'post_type'      => Source_Local::CPT,
				'post_status'    => array( 'any', 'trash' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => Document::TYPE_META_KEY,
						'value' => Module::document_types(),
					),
					array(
						'key'   => static::META_KEY_ELEMENTOR_IMPORT_SESSION_ID,
						'value' => $data['session_id'],
					),
				),
			)
		);

		foreach ( $query->posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		$previous = isset( $metadata['previous_conditions'] ) && is_array( $metadata['previous_conditions'] ) ? $metadata['previous_conditions'] : array();
		foreach ( $previous as $template_id => $saved ) {
			if ( get_post( (int) $template_id ) ) {
				$conditions->save_conditions( (int) $template_id, (array) $saved );
			}
		}

		$conditions->get_cache()->regenerate();
		$conditions->clear_location_cache();
	}
}
