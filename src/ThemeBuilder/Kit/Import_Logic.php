<?php
/**
 * Kit import of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\Plugin;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared logic of the import runners (current and legacy kit modules).
 */
trait Import_Logic {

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
	 * Kit template IDs whose conditions override their owners; used when the kit module passes no customization (legacy).
	 *
	 * @var array
	 */
	private $override_ids = array();

	/**
	 * Sets the override list.
	 *
	 * @param array $ids Kit template IDs.
	 * @return $this
	 */
	public function with_override_ids( array $ids ) {
		$this->override_ids = array_map( 'strval', $ids );
		return $this;
	}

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
			&& ! empty( $data['manifest']['templates'] )
			&& is_array( $data['manifest']['templates'] );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data          Import data.
	 * @param array $imported_data What earlier runners imported.
	 * @throws \Exception When a template file is missing or invalid.
	 */
	public function import( array $data, array $imported_data ) {
		$this->import_session_id = (string) $data['session_id'];

		$types   = Module::document_types();
		$path    = $data['extracted_directory_path'] . 'templates/';
		$utils   = self::kit_utils_class();
		$result  = array(
			'templates' => array(
				'succeed'         => array(),
				'failed'          => array(),
				'succeed_summary' => array(),
			),
		);
		$created = array();

		$templates = isset( $data['manifest']['templates'] ) && is_array( $data['manifest']['templates'] ) ? $data['manifest']['templates'] : array();
		foreach ( $templates as $id => $settings ) {
			if ( ! is_array( $settings ) || empty( $settings['doc_type'] ) || ! in_array( $settings['doc_type'], $types, true ) ) {
				continue;
			}

			// Elementor writes post IDs; anything else could point outside templates/.
			if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', (string) $id ) ) {
				$result['templates']['failed'][ $id ] = 'The template ID in the manifest is not valid.';
				continue;
			}

			try {
				$template_data = $utils::read_json_file( $path . $id );
				if ( ! is_array( $template_data ) || ! isset( $template_data['content'] ) || ! is_array( $template_data['content'] ) ) {
					throw new \Exception( 'The template file is missing or is not valid JSON.' );
				}
				$new_id = $this->import_template( $id, $settings, $template_data );
				$type   = $settings['doc_type'];

				$result['templates']['succeed'][ $id ] = $new_id;
				$summary                               = $result['templates']['succeed_summary'];
				$result['templates']['succeed_summary'][ $type ] = ( isset( $summary[ $type ] ) ? $summary[ $type ] : 0 ) + 1;
				$created[ $id ]                                  = $new_id;
			} catch ( \Throwable $error ) {
				$result['templates']['failed'][ $id ] = $error->getMessage();
			}
		}

		// Kept even when the conditions step fails, so a revert still finds what was created.
		$this->import_session_metadata = array(
			'created'            => array_values( $created ),
			'removed_conditions' => array(),
			'unresolved'         => array(),
			'skipped'            => array(),
		);

		try {
			$report = $this->apply_conditions( $data, $imported_data, $created );
		} catch ( \Throwable $error ) {
			$report = array(
				'removed'    => array(),
				'unresolved' => array(),
				'skipped'    => array(),
				'failed'     => array(
					array(
						'template' => 0,
						'error'    => $error->getMessage(),
					),
				),
			);
		}

		foreach ( $report['failed'] as $failure ) {
			$old = array_search( $failure['template'], $created, true );
			$result['templates']['failed'][ false === $old ? 'conditions' : $old ] = $failure['error'];
		}

		$this->import_session_metadata = array(
			'created'            => array_values( $created ),
			'removed_conditions' => $report['removed'],
			'unresolved'         => $report['unresolved'],
			'skipped'            => $report['skipped'],
		);

		ThemeBuilder::instance()->get_conditions_manager()->get_cache()->regenerate();

		// Shown in the REST response of the import: what was dropped or left without conditions.
		$result[ Module::RUNNER_NAME ] = array(
			'created'    => array_values( $created ),
			'unresolved' => $report['unresolved'],
			'skipped'    => $report['skipped'],
			'failed'     => $report['failed'],
		);

		return $result;
	}

	/**
	 * Elementor's kit Utils class: the customization module's, or the legacy module's on older Elementor.
	 *
	 * Both have the same `read_json_file`, `map_old_new_post_ids` and `map_old_new_term_ids`.
	 *
	 * @return string Class name.
	 */
	private static function kit_utils_class() {
		$customization = '\\Elementor\\App\\Modules\\ImportExportCustomization\\Utils';
		return class_exists( $customization ) ? $customization : '\\Elementor\\App\\Modules\\ImportExport\\Utils';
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
	 * @throws \Throwable Rethrown after the partly imported post is removed.
	 */
	private function import_template( $id, array $settings, array $template_data ) {
		// The post is tagged the moment WordPress inserts it, before any Elementor callback can throw.
		$new_id  = 0;
		$capture = function ( $post_id, $post ) use ( &$new_id ) {
			if ( ! $new_id && Source_Local::CPT === $post->post_type ) {
				$new_id = (int) $post_id;
				$this->set_session_post_meta( $new_id, $this->import_session_id );
			}
		};
		add_action( 'wp_insert_post', $capture, 10, 2 );
		try {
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
		} catch ( \Throwable $error ) {
			if ( $new_id ) {
				wp_delete_post( $new_id, true );
			}
			throw $error;
		} finally {
			remove_action( 'wp_insert_post', $capture, 10 );
		}

		$new_id = $document->get_main_id();
		$this->set_session_post_meta( $new_id, $this->import_session_id );

		$settings['thumbnail']            = isset( $settings['thumbnail'] ) ? $settings['thumbnail'] : false;
		$template_data['import_settings'] = $settings;
		$template_data['id']              = $id;

		// Conditions and location only ever come from the validated logic below, never from kit meta.
		if ( isset( $template_data['metadata'] ) && is_array( $template_data['metadata'] ) ) {
			unset( $template_data['metadata']['_elementor_conditions'], $template_data['metadata'][ Theme_Document::LOCATION_META_KEY ] );
		} else {
			unset( $template_data['metadata'] );
		}

		$tag_attachment = function ( $attachment_id ) {
			$this->set_session_post_meta( $attachment_id, $this->import_session_id );
			return $attachment_id;
		};

		add_filter( 'elementor/template_library/import_images/new_attachment', $tag_attachment );
		try {
			$document->import( $template_data );
			$this->restore_location( $document, $settings );
		} catch ( \Throwable $error ) {
			wp_delete_post( $new_id, true );
			throw $error;
		} finally {
			remove_filter( 'elementor/template_library/import_images/new_attachment', $tag_attachment );
		}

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
	 * @return array{removed:array,unresolved:array,skipped:array,failed:array}
	 */
	private function apply_conditions( array $data, array $imported_data, array $created ) {
		$manager  = ThemeBuilder::instance()->get_conditions_manager();
		$refs     = new Condition_Refs( $manager );
		$override = $this->override_ids;
		if ( isset( $data['customization']['templates']['themeBuilder']['overrideConditions'] ) ) {
			$override = array_map( 'strval', (array) $data['customization']['templates']['themeBuilder']['overrideConditions'] );
		}

		$utils    = self::kit_utils_class();
		$post_map = $created + $utils::map_old_new_post_ids( $imported_data );
		$term_map = $utils::map_old_new_term_ids( $imported_data );

		$report = array(
			'removed'    => array(),
			'unresolved' => array(),
			'skipped'    => array(),
			'failed'     => array(),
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

			$done   = array();
			$failed = false;
			foreach ( $taken as $owner_id => $moved ) {
				$owner_saved = get_post_meta( $owner_id, '_elementor_conditions', true );
				$owner_saved = is_array( $owner_saved ) ? $owner_saved : array();
				if ( ! $manager->save_conditions( $owner_id, array_values( array_diff( $owner_saved, $moved ) ) ) ) {
					$failed = true;
					break;
				}
				$done[ $owner_id ] = array(
					'saved'   => $owner_saved,
					'removed' => array_values( array_intersect( $owner_saved, $moved ) ),
				);
			}

			if ( ! $failed && ! $manager->save_conditions( $new_id, $resolved['conditions'] ) ) {
				$failed = true;
			}

			if ( $failed ) {
				foreach ( $done as $owner_id => $step ) {
					$manager->save_conditions( $owner_id, $step['saved'] );
				}
				$report['failed'][] = array(
					'template'   => $new_id,
					'conditions' => $resolved['conditions'],
					'error'      => 'The conditions could not be saved; the previous owners were left as they were.',
				);
				continue;
			}

			foreach ( $done as $owner_id => $step ) {
				$before                         = isset( $report['removed'][ $owner_id ] ) ? $report['removed'][ $owner_id ] : array();
				$report['removed'][ $owner_id ] = array_values( array_unique( array_merge( $before, $step['removed'] ) ) );
			}
		}

		return $report;
	}
}
