<?php
/**
 * Kit component: ordinary saved templates of the local library.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components\SiteTemplates;

use Elementor\Core\Base\Document;
use Elementor\Modules\Library\Documents\Library_Document;
use Elementor\Plugin;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\ThemeBuilder\Kit\Components\Abstract_Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Safe_Input;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\ThemeBuilder\Kit\Module as Kit_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pro's `siteTemplates` part of a kit: the pages, containers and other templates saved in the local
 * library that are not theme templates.
 *
 * Elementor's own runners (`templates`) do this only next to Pro; this component does the same without it. It
 * mirrors them: one `templates/<id>` file and one `templates` manifest entry (`title`, `doc_type`, `thumbnail`)
 * per published template, the same document types (editable, shown in the library, export group
 * `site-templates`), a new document per template on import and never a change to an existing one.
 *
 * Theme templates (header, footer, popup, section, ...) stay with the theme template runner, which also
 * maps their conditions. Global widgets belong to their own component. A kit made by Pro or by Elementor's
 * own runner is read as well, because both use the same `templates` manifest key.
 *
 * What differs from the stock runner is hardening: the kit is untrusted, so only plain post meta is
 * applied (never `_elementor_*` keys, the session marker or a template type), each template succeeds or fails
 * alone, and the posts and attachments the import creates are recorded in the session so that a revert
 * removes those and nothing else.
 */
class Component extends Abstract_Component {

	/**
	 * Document types that never travel here, whatever their properties say.
	 */
	const NEVER_TYPES = array( 'widget', 'not-supported', 'kit' );

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'site-templates';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Site templates', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description(): string {
		return __( 'Pages, containers and other saved templates from the template library, apart from theme templates.', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group(): string {
		return 'templates';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Pro's spelling (`customization.templates.siteTemplates`).
	 */
	public function get_flag(): string {
		return 'siteTemplates';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Ordinary templates share the `templates` manifest key with theme templates, as in Pro and core kits.
	 */
	public function get_manifest_keys(): array {
		return array( 'templates' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available(): bool {
		return class_exists( Plugin::class )
			&& isset( Plugin::$instance->documents )
			&& class_exists( Library_Document::class )
			&& class_exists( Source_Local::class )
			&& (bool) self::document_types();
	}

	/**
	 * Document types this component carries: the types Pro's runner selects, without theme templates.
	 *
	 * @return string[]
	 */
	public static function document_types(): array {
		if ( ! class_exists( Plugin::class ) || ! isset( Plugin::$instance->documents ) || ! class_exists( Library_Document::class ) ) {
			return array();
		}

		$types = array_keys(
			Plugin::$instance->documents->get_document_types(
				array(
					'is_editable'     => true,
					'show_in_library' => true,
					'export_group'    => Library_Document::EXPORT_GROUP,
				)
			)
		);

		$types = array_diff( $types, self::NEVER_TYPES, Kit_Module::document_types() );
		$keep  = array();
		foreach ( $types as $type ) {
			$class = Plugin::$instance->documents->get_document_type( $type, false );
			if ( ! $class || ! is_subclass_of( $class, Library_Document::class ) || is_subclass_of( $class, Theme_Document::class ) ) {
				continue;
			}
			$cpt = (array) $class::get_property( 'cpt' );
			if ( $cpt && ! in_array( Source_Local::CPT, $cpt, true ) ) {
				continue;
			}
			$keep[] = (string) $type;
		}
		return $keep;
	}

	/**
	 * IDs of the published local templates of the carried types, oldest first.
	 *
	 * @return int[]
	 */
	public function find_template_ids(): array {
		$types = self::document_types();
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
				'no_found_rows'  => true,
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
	 * {@inheritdoc}
	 */
	public function export( array $data ): array {
		$types = self::document_types();
		$ids   = $this->find_template_ids();

		/**
		 * Lets a site leave single templates out of a kit (or add none: IDs not found by the query are ignored).
		 *
		 * @param int[] $ids  Template IDs about to be exported.
		 * @param array $data Runner data.
		 */
		$ids = apply_filters( 'openbuilder/kit/site_templates/export_ids', $ids, $data );
		$ids = array_values( array_intersect( array_map( 'intval', (array) $ids ), $this->find_template_ids() ) );

		$manifest = array();
		$files    = array();
		foreach ( $ids as $id ) {
			$document = Plugin::$instance->documents->get( $id );
			if ( ! $document instanceof Library_Document || $document instanceof Theme_Document || ! in_array( $document->get_name(), $types, true ) ) {
				continue;
			}
			$manifest[ $id ] = $document->get_export_summary();
			$files[]         = array(
				'path' => 'templates/' . $id,
				'data' => $document->get_export_data(),
			);
		}

		return array(
			'files'    => $files,
			'manifest' => $manifest ? array( array( 'templates' => $manifest ) ) : array(),
		);
	}

	/**
	 * The manifest entries this component imports: carried types only, with a valid ID.
	 *
	 * @param array $data Runner data.
	 * @return array<string,array> Kit ID => entry.
	 */
	private function entries( array $data ): array {
		$types   = self::document_types();
		$entries = isset( $data['manifest']['templates'] ) && is_array( $data['manifest']['templates'] ) ? $data['manifest']['templates'] : array();

		$wanted = array();
		foreach ( $entries as $id => $entry ) {
			if ( is_array( $entry ) && isset( $entry['doc_type'] ) && is_string( $entry['doc_type'] ) && in_array( $entry['doc_type'], $types, true ) ) {
				$wanted[] = (string) $id;
			}
		}
		/**
		 * Lets a site import only some of the templates a kit carries.
		 *
		 * @param string[] $ids  Kit IDs of the templates of a carried type.
		 * @param array    $data Runner data.
		 */
		$wanted = array_map( 'strval', (array) apply_filters( 'openbuilder/kit/site_templates/import_ids', $wanted, $data ) );

		$found = array();
		foreach ( $entries as $id => $entry ) {
			if ( in_array( (string) $id, $wanted, true ) && is_array( $entry ) && isset( $entry['doc_type'] ) && in_array( $entry['doc_type'], $types, true ) ) {
				$found[ (string) $id ] = $entry;
			}
		}
		return $found;
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_import( array $data, Session $session ): array {
		unset( $session );
		if ( isset( $data['manifest']['templates'] ) && ! is_array( $data['manifest']['templates'] ) ) {
			return array( __( 'The template list of the kit is not valid.', 'openbuilder' ) );
		}
		return array();
	}

	/**
	 * {@inheritdoc}
	 *
	 * @throws \UnexpectedValueException Caught per template and reported under `failed`.
	 */
	public function import( array $data, array $imported_data, Session $session ): array {
		unset( $imported_data );

		$succeed = array();
		$failed  = array();
		$summary = array();

		foreach ( $this->entries( $data ) as $id => $entry ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $id ) ) {
				$failed[ $id ] = __( 'The template ID in the manifest is not valid.', 'openbuilder' );
				continue;
			}

			try {
				$content = Safe_Input::read_json( $data, 'templates/' . $id . '.json' );
				if ( ! isset( $content['content'] ) || ! is_array( $content['content'] ) ) {
					throw new \UnexpectedValueException( 'The template file has no content.' );
				}
				$succeed[ $id ] = $this->import_template( $id, $entry, $content, $session );

				$type             = (string) $entry['doc_type'];
				$summary[ $type ] = ( isset( $summary[ $type ] ) ? $summary[ $type ] : 0 ) + 1;
			} catch ( \Throwable $error ) {
				$failed[ $id ] = $error->getMessage();
			}
		}

		return array(
			'succeed' => $succeed,
			'failed'  => $failed,
			'summary' => $summary,
		);
	}

	/**
	 * Creates one template. Everything it created is taken away again when it fails.
	 *
	 * @param string  $id      Kit ID.
	 * @param array   $entry   Manifest entry.
	 * @param array   $content Template file.
	 * @param Session $session Session.
	 * @return int New post ID.
	 * @throws \Exception When the template cannot be created.
	 * @throws \Throwable Whatever Elementor throws while it saves the template.
	 */
	private function import_template( $id, array $entry, array $content, Session $session ): int {
		$new_id      = 0;
		$attachments = array();

		$capture = static function ( $post_id, $post ) use ( &$new_id, $session ) {
			if ( ! $new_id && Source_Local::CPT === $post->post_type ) {
				$new_id = (int) $post_id;
				// Listed the moment WordPress inserts it, before any Elementor callback can throw.
				$session->track_post( $new_id );
			}
		};
		$collect = static function ( $attachment_id ) use ( &$attachments, $session ) {
			// Only attachments the import made: a reused image never reaches this filter.
			if ( $session->track_post( $attachment_id ) ) {
				$attachments[] = (int) $attachment_id;
			}
			return $attachment_id;
		};

		add_action( 'wp_insert_post', $capture, 10, 2 );
		add_filter( 'elementor/template_library/import_images/new_attachment', $collect );
		try {
			$document = Plugin::$instance->documents->create(
				(string) $entry['doc_type'],
				array(
					'post_title'  => isset( $entry['title'] ) ? Safe_Input::text( $entry['title'], 200 ) : '',
					'post_type'   => Source_Local::CPT,
					'post_status' => 'publish',
				)
			);
			if ( is_wp_error( $document ) ) {
				throw new \Exception( esc_html( $document->get_error_message() ) );
			}
			$new_id = (int) $document->get_main_id();

			if ( ! $document->is_editable_by_current_user() ) {
				throw new \Exception( 'The current user may not edit templates.' );
			}

			$thumbnail = isset( $entry['thumbnail'] ) && is_string( $entry['thumbnail'] ) ? esc_url_raw( $entry['thumbnail'], array( 'http', 'https' ) ) : '';

			$document->import( $this->clean_template_data( $id, $content ) );

			if ( '' !== $thumbnail ) {
				$image = Plugin::$instance->templates_manager->get_import_images_instance()->import( array( 'url' => $thumbnail ) );
				if ( is_array( $image ) && ! empty( $image['id'] ) ) {
					set_post_thumbnail( $new_id, (int) $image['id'] );
				}
			}

			// The session marker is what a revert looks for; nothing in the kit may have removed it.
			if ( ! $session->owns_post( $new_id ) ) {
				throw new \Exception( 'The template lost its import marker.' );
			}
		} catch ( \Throwable $error ) {
			if ( $new_id ) {
				wp_delete_post( $new_id, true );
			}
			foreach ( $attachments as $attachment_id ) {
				wp_delete_attachment( $attachment_id, true );
			}
			throw $error;
		} finally {
			remove_action( 'wp_insert_post', $capture, 10 );
			remove_filter( 'elementor/template_library/import_images/new_attachment', $collect );
		}

		return $new_id;
	}

	/**
	 * Template data as Document::import() takes it, with everything the kit could abuse removed.
	 *
	 * @param string $id      Kit ID.
	 * @param array  $content Template file.
	 * @return array
	 */
	private function clean_template_data( $id, array $content ): array {
		$clean = array(
			'id'              => $id,
			'content'         => $content['content'],
			'settings'        => isset( $content['settings'] ) && is_array( $content['settings'] ) ? $content['settings'] : array(),
			// The thumbnail is fetched by this component, not by Elementor.
			'import_settings' => array( 'thumbnail' => false ),
			'metadata'        => array(),
		);

		// Plain post meta only. Protected keys (`_elementor_data`, `_elementor_template_type`, the import marker,
		// `_wp_page_template`, conditions) are what a template export never carries, so a kit that does is forged.
		if ( isset( $content['metadata'] ) && is_array( $content['metadata'] ) ) {
			foreach ( $content['metadata'] as $key => $value ) {
				if ( ! is_string( $key ) || '' === $key || strlen( $key ) > 191 || is_protected_meta( $key, 'post' ) || ! is_scalar( $value ) ) {
					continue;
				}
				$clean['metadata'][ $key ] = (string) $value;
			}
		}
		return $clean;
	}
}
