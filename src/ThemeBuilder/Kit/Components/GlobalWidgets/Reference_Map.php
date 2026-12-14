<?php
/**
 * Points the pages of an imported kit at the global widgets the import created.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components\GlobalWidgets;

use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\Widgets\Forms\Global_Widgets;
use OpenBuilder\Widgets\Forms\Widget_Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page that uses a global widget stores the ID of the widget template. After an import that ID means
 * nothing (or, worse, names another widget of the destination), so every document of the import session is
 * rewritten when it is saved:
 *
 * - an ID the import created a widget for becomes the new ID, so all pages of the kit share one imported widget;
 * - any other ID becomes an ordinary widget again (the settings stored in the page), because the destination's
 *   widget with that ID is none of the kit's business.
 *
 * Documents are recognised by the session marker the import puts on every post it creates. The map is kept in
 * an option because Elementor can split an import into several requests, and its final save of all imported
 * documents may run in another one than the widget import.
 */
final class Reference_Map {

	/**
	 * Option holding the maps of the sessions in progress.
	 */
	const OPTION = 'openbuilder_kit_global_widget_maps';

	/**
	 * Meta key marking a document whose references were remapped (value: the session ID).
	 */
	const DONE_META = '_openbuilder_kit_widgets_mapped';

	/**
	 * Seconds a map is kept.
	 */
	const TTL = 604800;

	/**
	 * Whether the hooks are installed.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Whether documents exported now keep the link of their global widgets.
	 *
	 * @var bool
	 */
	private static $keep_references = false;

	/**
	 * Installs the save filter once.
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		// Before Elementor's import process (10) copies the elements aside for its final save.
		add_filter( 'elementor/document/save/data', array( __CLASS__, 'filter_save_data' ), 6, 2 );
		add_filter( 'openbuilder/global_widget/export_reference', array( __CLASS__, 'filter_export_reference' ), 10, 2 );
		add_action( 'shutdown', array( __CLASS__, 'stop_keeping_references' ) );
	}

	/**
	 * Switches the export of links on or off. On while a kit that carries global widgets is exported: the pages
	 * of the kit then name the widget they use, and the import points them at the imported one.
	 *
	 * @param bool $keep Whether to keep the links.
	 */
	public static function keep_references( $keep = true ) {
		self::$keep_references = (bool) $keep;
	}

	/**
	 * Ends the export mode (the export is one request, so this is the end of it).
	 */
	public static function stop_keeping_references() {
		self::$keep_references = false;
	}

	/**
	 * `openbuilder/global_widget/export_reference`.
	 *
	 * @param bool $keep      Current answer.
	 * @param int  $widget_id Widget template the instance points at.
	 * @return bool
	 */
	public static function filter_export_reference( $keep, $widget_id ) {
		unset( $widget_id );
		return $keep || self::$keep_references;
	}

	/**
	 * Keeps the map of a session.
	 *
	 * @param string            $session_id Import session.
	 * @param array<string,int> $map      Kit widget ID => new widget ID.
	 */
	public static function store( $session_id, array $map ) {
		if ( ! Session::is_valid_id( $session_id ) ) {
			return;
		}
		$maps = self::all();
		$now  = time();
		foreach ( $maps as $key => $record ) {
			if ( ! isset( $record['time'] ) || $now - (int) $record['time'] > self::TTL ) {
				unset( $maps[ $key ] );
			}
		}
		$clean = array();
		foreach ( $map as $old => $new ) {
			if ( is_scalar( $old ) && (int) $new > 0 ) {
				$clean[ (string) $old ] = (int) $new;
			}
		}
		$maps[ $session_id ] = array(
			'time' => $now,
			'map'  => $clean,
		);
		update_option( self::OPTION, $maps, false );
	}

	/**
	 * Drops the map of a session.
	 *
	 * @param string $session_id Import session.
	 */
	public static function forget( $session_id ) {
		$maps = self::all();
		if ( isset( $maps[ $session_id ] ) ) {
			unset( $maps[ $session_id ] );
			$maps ? update_option( self::OPTION, $maps, false ) : delete_option( self::OPTION );
		}
	}

	/**
	 * Stored maps.
	 *
	 * @return array
	 */
	private static function all(): array {
		$maps = get_option( self::OPTION, array() );
		return is_array( $maps ) ? $maps : array();
	}

	/**
	 * Map of a session, or null when the session has none.
	 *
	 * @param string $session_id Import session.
	 * @return array<string,int>|null
	 */
	private static function map_of( $session_id ) {
		$maps = self::all();
		return isset( $maps[ $session_id ]['map'] ) && is_array( $maps[ $session_id ]['map'] ) ? $maps[ $session_id ]['map'] : null;
	}

	/**
	 * `elementor/document/save/data`: remaps the references of a document that belongs to an import session.
	 *
	 * @param array                         $data     Document data.
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array
	 */
	public static function filter_save_data( $data, $document ) {
		if ( ! is_array( $data ) || empty( $data['elements'] ) || ! is_array( $data['elements'] ) || $document instanceof Widget_Document || ! is_object( $document ) ) {
			return $data;
		}
		$post_id = (int) $document->get_main_id();
		$session = (string) get_post_meta( $post_id, Session::MARKER_META, true );
		if ( ! Session::is_valid_id( $session ) ) {
			return $data;
		}
		$map  = self::map_of( $session );
		$done = (string) get_post_meta( $post_id, self::DONE_META, true );
		if ( null === $map || $done === $session ) {
			return $data;
		}

		$used     = array();
		$elements = self::rewrite( $data['elements'], $map, $used );
		if ( $used ) {
			// Once only: a second pass would map a new ID that equals another kit ID.
			update_post_meta( $post_id, self::DONE_META, $session );
			self::remember( $post_id, $elements );
			$data['elements'] = $elements;
		}
		return $data;
	}

	/**
	 * Rewrites the references in a list of elements.
	 *
	 * @param array             $elements Elements.
	 * @param array<string,int> $map      Kit widget ID => new widget ID.
	 * @param int[]             $used     Collects the new IDs that are referenced.
	 * @return array
	 */
	public static function rewrite( array $elements, array $map, array &$used ): array {
		$out = array();
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['globalWidgetRef'] ) ) {
				// The kit's page names the widget it used: a plain widget again unless the kit carried that widget.
				$old = (string) $element['globalWidgetRef'];
				unset( $element['globalWidgetRef'], $element['templateID'], $element['originalWidgetType'] );
				if ( isset( $map[ $old ] ) && ! empty( $element['widgetType'] ) && is_string( $element['widgetType'] ) && 'global' !== $element['widgetType'] ) {
					$element['originalWidgetType'] = $element['widgetType'];
					$element['widgetType']         = 'global';
					$element['templateID']         = $map[ $old ];
					$used[]                        = $map[ $old ];
				} else {
					$used[] = 0;
				}
			} elseif ( isset( $element['templateID'] ) ) {
				$old = (string) $element['templateID'];
				if ( isset( $map[ $old ] ) ) {
					$element['templateID'] = $map[ $old ];
					$used[]                = $map[ $old ];
				} else {
					$type = ! empty( $element['originalWidgetType'] ) ? $element['originalWidgetType'] : ( isset( $element['widgetType'] ) ? $element['widgetType'] : '' );
					if ( ! is_string( $type ) || '' === $type || 'global' === $type ) {
						// Nothing to fall back to: the widget cannot be shown without its template.
						continue;
					}
					$element['widgetType'] = $type;
					unset( $element['templateID'], $element['originalWidgetType'] );
					// Marks that the page had references, so the document is not rewritten again.
					$used[] = 0;
				}
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$element['elements'] = self::rewrite( $element['elements'], $map, $used );
			}
			$out[] = $element;
		}
		return $out;
	}

	/**
	 * Records that a page uses the imported widgets (the list a shared edit clears the cache of).
	 *
	 * @param int   $post_id  Page.
	 * @param array $elements Elements, remapped.
	 */
	private static function remember( $post_id, array $elements ) {
		$ids = array();
		self::collect( $elements, $ids );
		foreach ( array_unique( $ids ) as $widget_id ) {
			if ( ! Global_Widgets::is_widget_template( $widget_id ) ) {
				continue;
			}
			$posts             = get_post_meta( $widget_id, Global_Widgets::INCLUDED_POSTS_META_KEY, true );
			$posts             = is_array( $posts ) ? $posts : array();
			$posts[ $post_id ] = true;
			update_post_meta( $widget_id, Global_Widgets::INCLUDED_POSTS_META_KEY, $posts );
		}
	}

	/**
	 * Collects the template IDs of a list of elements.
	 *
	 * @param array $elements Elements.
	 * @param int[] $ids      Collected IDs.
	 */
	private static function collect( array $elements, array &$ids ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['templateID'] ) ) {
				$ids[] = (int) $element['templateID'];
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::collect( $element['elements'], $ids );
			}
		}
	}
}
