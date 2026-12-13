<?php
/**
 * Kit export of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\App\Modules\ImportExportCustomization\Runners\Export\Export_Runner_Base;
use Elementor\Core\Base\Document;
use Elementor\Plugin;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes published theme templates to `templates/<id>` and lists them in the
 * manifest the way the premium add-on does, with the full condition list added.
 */
class Export_Runner extends Export_Runner_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_name(): string {
		return Module::RUNNER_NAME;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Export settings.
	 */
	public function should_export( array $data ) {
		return Module::wants_templates( $data );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Export settings.
	 */
	public function export( array $data ) {
		unset( $data );
		return $this->export_templates( $this->find_template_ids() );
	}

	/**
	 * IDs of the published theme templates on this site.
	 *
	 * @return int[]
	 */
	public function find_template_ids() {
		$types = Module::document_types();
		if ( ! $types ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'      => Source_Local::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => Document::TYPE_META_KEY,
						'value' => $types,
					),
				),
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * Files and manifest for the given templates; IDs that are not theme templates are skipped.
	 *
	 * @param int[] $post_ids Template IDs.
	 * @return array{files:array,manifest:array}
	 */
	public function export_templates( array $post_ids ) {
		$manifest = array();
		$files    = array();
		$refs     = new Condition_Refs( ThemeBuilder::instance()->get_conditions_manager() );

		foreach ( $post_ids as $post_id ) {
			$document = Plugin::$instance->documents->get( $post_id );
			if ( ! $document instanceof Theme_Document ) {
				continue;
			}
			$manifest[ $post_id ] = $this->summarize( $document, $refs );
			$files[]              = array(
				'path' => 'templates/' . $post_id,
				'data' => $document->get_export_data(),
			);
		}

		return array(
			'files'    => $files,
			'manifest' => array( array( 'templates' => $manifest ) ),
		);
	}

	/**
	 * Manifest entry of one template.
	 *
	 * @param Theme_Document $document Template.
	 * @param Condition_Refs $refs     Condition helper.
	 * @return array
	 */
	private function summarize( Theme_Document $document, Condition_Refs $refs ) {
		$saved   = $document->get_main_meta( '_elementor_conditions' );
		$entries = $refs->describe_all( is_array( $saved ) ? $saved : array() );

		$summary                  = $document->get_export_summary();
		$summary['location']      = $document->get_location();
		$summary['conditions']    = $refs->pro_summary( $entries );
		$summary['ob_conditions'] = $entries;
		return $summary;
	}
}
