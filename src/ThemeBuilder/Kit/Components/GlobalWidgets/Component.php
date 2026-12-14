<?php
/**
 * Kit component: global widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components\GlobalWidgets;

use Elementor\Plugin;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Kit\Components\Abstract_Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Safe_Input;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\Widgets\Forms\Global_Widgets;
use OpenBuilder\Widgets\Forms\Widget_Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pro's `globalWidgets` part of a kit: the published global widget templates, one `templates/<id>` file and
 * one `templates` manifest entry (`title`, `doc_type` = widget, `thumbnail`) each, like Pro's own runner.
 *
 * Every imported widget is a NEW template: a widget already on the destination is never changed, and a revert
 * removes only the widgets this import created. The pages of a kit (site templates, theme templates, posts)
 * point at their widgets by ID, and those IDs differ on the destination, so Reference_Map remaps them to the
 * imported widgets (one shared widget per source widget: two pages that used one widget still share one) and
 * records which pages use each widget, so that edits reach them all.
 *
 * The kit is untrusted: a widget must be a single, registered, non-global widget element; everything else
 * the template file carries (metadata, nested elements, links to other widgets) is dropped.
 */
class Component extends Abstract_Component {

	/**
	 * Largest number of widgets one kit may bring.
	 */
	const MAX_WIDGETS = 200;

	/**
	 * Constructor: makes sure the page references are remapped whenever a page of an import session is saved.
	 */
	public function __construct() {
		Reference_Map::boot();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'global-widgets';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Global widgets', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description(): string {
		return __( 'Widgets you saved as global, so that pages in the kit keep sharing them.', 'openbuilder' );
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
	 * Pro's spelling (`globalWidgets`).
	 */
	public function get_flag(): string {
		return 'globalWidgets';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Global widgets share the `templates` manifest key with the other templates, as in Pro's kits.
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
			&& class_exists( Widget_Document::class )
			&& class_exists( Source_Local::class )
			&& (bool) Plugin::$instance->documents->get_document_type( Global_Widgets::TEMPLATE_TYPE, false );
	}

	/**
	 * IDs of the published global widget templates, oldest first.
	 *
	 * @return int[]
	 */
	public function find_widget_ids(): array {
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
						'key'   => \Elementor\Core\Base\Document::TYPE_META_KEY,
						'value' => Global_Widgets::TEMPLATE_TYPE,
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
		$ids = $this->find_widget_ids();

		// From here on the pages of the kit name the widget they use; see Reference_Map.
		Reference_Map::keep_references( true );

		/**
		 * Lets a site leave single global widgets out of a kit (IDs that are not published widgets are ignored).
		 *
		 * @param int[] $ids  Widget template IDs about to be exported.
		 * @param array $data Runner data.
		 */
		$ids = apply_filters( 'openbuilder/kit/global_widgets/export_ids', $ids, $data );
		$ids = array_values( array_intersect( array_map( 'intval', (array) $ids ), $this->find_widget_ids() ) );

		$manifest = array();
		$files    = array();
		foreach ( $ids as $id ) {
			$document = Plugin::$instance->documents->get( $id );
			if ( ! $document instanceof Widget_Document ) {
				continue;
			}
			$export = $document->get_export_data();
			if ( empty( $export['content'][0]['widgetType'] ) || 'global' === $export['content'][0]['widgetType'] ) {
				continue;
			}
			$manifest[ $id ] = $document->get_export_summary();
			$files[]         = array(
				'path' => 'templates/' . $id,
				'data' => $export,
			);
		}

		return array(
			'files'    => $files,
			'manifest' => $manifest ? array( array( 'templates' => $manifest ) ) : array(),
		);
	}

	/**
	 * The manifest entries of global widgets.
	 *
	 * @param array $data Runner data.
	 * @return array<string,array> Kit ID => entry.
	 */
	private function entries( array $data ): array {
		$entries = isset( $data['manifest']['templates'] ) && is_array( $data['manifest']['templates'] ) ? $data['manifest']['templates'] : array();

		$found = array();
		foreach ( $entries as $id => $entry ) {
			if ( is_array( $entry ) && isset( $entry['doc_type'] ) && Global_Widgets::TEMPLATE_TYPE === $entry['doc_type'] ) {
				$found[ (string) $id ] = $entry;
			}
		}

		/**
		 * Lets a site import only some of the global widgets a kit carries.
		 *
		 * @param string[] $ids  Kit IDs of the global widgets.
		 * @param array    $data Runner data.
		 */
		$wanted = array_map( 'strval', (array) apply_filters( 'openbuilder/kit/global_widgets/import_ids', array_keys( $found ), $data ) );
		return array_intersect_key( $found, array_flip( $wanted ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_import( array $data, Session $session ): array {
		unset( $session );
		if ( isset( $data['manifest']['templates'] ) && ! is_array( $data['manifest']['templates'] ) ) {
			return array( __( 'The template list of the kit is not valid.', 'openbuilder' ) );
		}
		if ( count( $this->entries( $data ) ) > self::MAX_WIDGETS ) {
			return array( __( 'The kit carries too many global widgets.', 'openbuilder' ) );
		}
		return array();
	}

	/**
	 * {@inheritdoc}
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
				$element = $this->clean_element( $content );
				$new_id  = $this->import_widget( $id, $entry, $content, $element, $session );

				$succeed[ $id ]                           = $new_id;
				$summary[ Global_Widgets::TEMPLATE_TYPE ] = ( isset( $summary[ Global_Widgets::TEMPLATE_TYPE ] ) ? $summary[ Global_Widgets::TEMPLATE_TYPE ] : 0 ) + 1;
			} catch ( \Throwable $error ) {
				$failed[ $id ] = Safe_Input::text( $error->getMessage(), 300 );
			}
		}

		// Every page the import saves from now on (Elementor saves them all once more at the end) takes its widgets from this map.
		Reference_Map::store( $session->get_id(), $succeed );

		return array(
			'succeed' => $succeed,
			'failed'  => $failed,
			'summary' => $summary,
		);
	}

	/**
	 * The one widget element of a template file, checked.
	 *
	 * @param array $content Template file.
	 * @return array Element: `id`, `elType`, `widgetType`, `settings`, `elements`.
	 * @throws \UnexpectedValueException When the file is not a usable global widget.
	 */
	private function clean_element( array $content ): array {
		if ( ! isset( $content['content'] ) || ! is_array( $content['content'] ) || 1 !== count( $content['content'] ) || ! isset( $content['content'][0] ) || ! is_array( $content['content'][0] ) ) {
			throw new \UnexpectedValueException( 'A global widget file holds exactly one widget.' );
		}
		$element = $content['content'][0];
		if ( ! isset( $element['elType'] ) || 'widget' !== $element['elType'] || empty( $element['widgetType'] ) || ! is_string( $element['widgetType'] ) ) {
			throw new \UnexpectedValueException( 'A global widget file holds exactly one widget.' );
		}
		$type = $element['widgetType'];
		if ( 'global' === $type || ! preg_match( '/^[A-Za-z0-9_.-]{1,100}$/', $type ) || ! Plugin::$instance->widgets_manager->get_widget_types( $type ) ) {
			throw new \UnexpectedValueException( 'The widget type of the global widget is not available on this site.' );
		}

		return array(
			'id'         => isset( $element['id'] ) ? Safe_Input::text( $element['id'], 20 ) : '',
			'elType'     => 'widget',
			'widgetType' => $type,
			'settings'   => isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array(),
			'elements'   => array(),
		);
	}

	/**
	 * Creates one global widget template. Everything it created is taken away again when it fails.
	 *
	 * @param string  $id      Kit ID.
	 * @param array   $entry   Manifest entry.
	 * @param array   $content Template file.
	 * @param array   $element Checked widget element.
	 * @param Session $session Session.
	 * @return int New post ID.
	 * @throws \Exception When the widget cannot be created.
	 * @throws \Throwable Whatever Elementor throws while it saves the template.
	 */
	private function import_widget( $id, array $entry, array $content, array $element, Session $session ): int {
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
				Global_Widgets::TEMPLATE_TYPE,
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
				throw new \Exception( 'The current user may not edit global widgets.' );
			}

			// The type first: the save filter of a widget template keeps a widget of this type only.
			update_post_meta( $new_id, Global_Widgets::WIDGET_TYPE_META_KEY, $element['widgetType'] );

			$document->import(
				array(
					'id'              => $id,
					'content'         => array( $element ),
					'settings'        => isset( $content['settings'] ) && is_array( $content['settings'] ) ? $content['settings'] : array(),
					// A global widget has no thumbnail, and nothing in the kit may add post meta to it.
					'import_settings' => array( 'thumbnail' => false ),
					'metadata'        => array(),
				)
			);

			// Elementor's import process saves the elements itself at the end of the run, so they are not read back here.
			if ( ! $session->owns_post( $new_id ) ) {
				throw new \Exception( 'The global widget lost its import marker.' );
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
	 * {@inheritdoc}
	 *
	 * The widgets themselves are removed with the session's tracked posts; here only the ID map goes.
	 */
	public function revert( Session $session ): void {
		Reference_Map::forget( $session->get_id() );
	}
}
