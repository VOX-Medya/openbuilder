<?php
/**
 * Kit import of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\App\Modules\ImportExportCustomization\Runners\Import\Import_Runner_Base;
use Elementor\App\Modules\ImportExportCustomization\Utils as ImportExportUtils;
use Elementor\Plugin;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the kit's theme templates and gives them their display conditions.
 *
 * A template never takes a place another template already holds. When the kit
 * asks to override (customization `templates.themeBuilder.overrideConditions`
 * lists the kit's template IDs), the condition is moved over instead, and the
 * previous owner's conditions are kept in the import session so a revert can
 * give them back.
 *
 * What other runners already imported (pages, posts, terms) is looked up by
 * its old ID; what is not in the kit is looked up by slug.
 *
 * Template IDs inside the content (popup and loop item controls) follow
 * through the `templates` result below: Elementor swaps old IDs for new ones
 * once every runner is done.
 */
class Import_Runner extends Import_Runner_Base {

	/**
	 * Import session ID.
	 *
	 * @var string
	 */
	private $import_session_id = '';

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
		return Module::RUNNER_NAME;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Import data.
	 */
	public function should_import( array $data ) {
		return Module::wants_templates( $data )
			&& ! empty( $data['extracted_directory_path'] )
			&& ! empty( $data['manifest']['templates'] );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data          Import data.
	 * @param array $imported_data What earlier runners imported.
	 */
	public function import( array $data, array $imported_data ) {
		$this->import_session_id = (string) $data['session_id'];

		$types   = Module::document_types();
		$path    = $data['extracted_directory_path'] . 'templates/';
		$result  = array(
			'templates' => array(
				'succeed'         => array(),
				'failed'          => array(),
				'succeed_summary' => array(),
			),
		);
		$created = array();

		foreach ( $data['manifest']['templates'] as $id => $settings ) {
			if ( empty( $settings['doc_type'] ) || ! in_array( $settings['doc_type'], $types, true ) ) {
				continue;
			}

			try {
				$template_data = ImportExportUtils::read_json_file( $path . $id );
				$new_id        = $this->import_template( $id, $settings, $template_data );
				$type          = $settings['doc_type'];

				$result['templates']['succeed'][ $id ] = $new_id;
				$summary                               = $result['templates']['succeed_summary'];
				$result['templates']['succeed_summary'][ $type ] = ( isset( $summary[ $type ] ) ? $summary[ $type ] : 0 ) + 1;
				$created[ $id ]                                  = $new_id;
			} catch ( \Exception $error ) {
				$result['templates']['failed'][ $id ] = $error->getMessage();
			}
		}

		$report = $this->apply_conditions( $data, $imported_data, $created );

		$this->import_session_metadata = array(
			'created'             => array_values( $created ),
			'previous_conditions' => $report['previous'],
			'unresolved'          => $report['unresolved'],
			'skipped'             => $report['skipped'],
		);

		ThemeBuilder::instance()->get_conditions_manager()->get_cache()->regenerate();

		return $result;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_import_session_metadata(): array {
		return $this->import_session_metadata;
	}

	/**
	 * Creates one template.
	 *
	 * @param int|string $id            ID in the kit.
	 * @param array      $settings      Manifest entry.
	 * @param array      $template_data Contents of `templates/<id>`.
	 * @return int New template ID.
	 * @throws \Exception When the template cannot be created.
	 */
	private function import_template( $id, array $settings, array $template_data ) {
		$document = Plugin::$instance->documents->create(
			$settings['doc_type'],
			array(
				'post_title'  => isset( $settings['title'] ) ? $settings['title'] : '',
				'post_type'   => Source_Local::CPT,
				'post_status' => 'publish',
			)
		);

		if ( is_wp_error( $document ) ) {
			throw new \Exception( esc_html( $document->get_error_message() ) );
		}

		$settings['thumbnail']            = isset( $settings['thumbnail'] ) ? $settings['thumbnail'] : false;
		$template_data['import_settings'] = $settings;
		$template_data['id']              = $id;

		$tag_attachment = function ( $attachment_id ) {
			$this->set_session_post_meta( $attachment_id, $this->import_session_id );
		};

		add_filter( 'elementor/template_library/import_images/new_attachment', $tag_attachment );
		$document->import( $template_data );
		remove_filter( 'elementor/template_library/import_images/new_attachment', $tag_attachment );

		$new_id = $document->get_main_id();
		$this->set_session_post_meta( $new_id, $this->import_session_id );
		$this->restore_location( $document, $settings );

		return $new_id;
	}

	/**
	 * Gives a template back the location the kit names.
	 *
	 * Most types fix their location. A section keeps its own in a protected meta key that a kit does
	 * not carry, so it is written again from the manifest, when this site knows that location.
	 *
	 * @param Theme_Document $document Imported template.
	 * @param array          $settings Manifest entry.
	 */
	private function restore_location( $document, array $settings ) {
		if ( empty( $settings['location'] ) || ! $document instanceof Theme_Document || $document::get_property( 'location' ) ) {
			return;
		}
		$location = sanitize_key( $settings['location'] );
		if ( ThemeBuilder::instance()->get_locations_manager()->get_location( $location ) ) {
			$document->update_main_meta( Theme_Document::LOCATION_META_KEY, $location );
		}
	}

	/**
	 * Saves the conditions of the new templates.
	 *
	 * @param array $data          Import data.
	 * @param array $imported_data What earlier runners imported.
	 * @param array $created       Old template ID => new template ID.
	 * @return array{previous:array,unresolved:array,skipped:array}
	 */
	private function apply_conditions( array $data, array $imported_data, array $created ) {
		$manager  = ThemeBuilder::instance()->get_conditions_manager();
		$refs     = new Condition_Refs( $manager );
		$override = array();
		if ( isset( $data['customization']['templates']['themeBuilder']['overrideConditions'] ) ) {
			$override = array_map( 'strval', (array) $data['customization']['templates']['themeBuilder']['overrideConditions'] );
		}

		$post_map = $created + ImportExportUtils::map_old_new_post_ids( $imported_data );
		$term_map = ImportExportUtils::map_old_new_term_ids( $imported_data );

		$report = array(
			'previous'   => array(),
			'unresolved' => array(),
			'skipped'    => array(),
		);

		foreach ( $created as $old_id => $new_id ) {
			$entries = $refs->entries_from_manifest( $data['manifest']['templates'][ $old_id ] );
			if ( ! $entries ) {
				continue;
			}

			$resolved = $refs->resolve_all( $entries, $post_map, $term_map );
			foreach ( $resolved['unresolved'] as $lost ) {
				$report['unresolved'][] = array( 'template' => $new_id ) + $lost;
			}
			if ( ! $resolved['conditions'] ) {
				continue;
			}

			$document = ThemeBuilder::instance()->get_document( $new_id );
			$location = $document ? $document->get_location() : '';
			$taken    = array();
			if ( $location ) {
				foreach ( $resolved['conditions'] as $condition ) {
					if ( 0 !== strpos( $condition, 'include/' ) ) {
						continue;
					}
					foreach ( $manager->get_conditions_conflicts_by_location( $condition, $location, $new_id ) as $conflict ) {
						$taken[ $conflict['template_id'] ][] = $condition;
					}
				}
			}

			if ( $taken && ! in_array( (string) $old_id, $override, true ) ) {
				$report['skipped'][] = array(
					'template'   => $new_id,
					'conditions' => $resolved['conditions'],
					'held_by'    => array_keys( $taken ),
				);
				continue;
			}

			foreach ( $taken as $owner_id => $moved ) {
				$owner_saved = get_post_meta( $owner_id, '_elementor_conditions', true );
				$owner_saved = is_array( $owner_saved ) ? $owner_saved : array();
				if ( ! isset( $report['previous'][ $owner_id ] ) ) {
					$report['previous'][ $owner_id ] = $owner_saved;
				}
				$manager->save_conditions( $owner_id, array_values( array_diff( $owner_saved, $moved ) ) );
			}

			$manager->save_conditions( $new_id, $resolved['conditions'] );
		}

		return $report;
	}
}
