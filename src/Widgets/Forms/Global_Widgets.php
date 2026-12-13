<?php
/**
 * Global widgets feature.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\TemplateLibrary\Source_Local;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `widget` document type and the `global` widget, and keeps
 * the template meta and page CSS in sync like before.
 */
class Global_Widgets {

	const TEMPLATE_TYPE           = 'widget';
	const WIDGET_TYPE_META_KEY    = '_elementor_template_widget_type';
	const INCLUDED_POSTS_META_KEY = '_elementor_global_widget_included_posts';

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/documents/register', array( $this, 'register_document' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/template-library/after_save_template', array( $this, 'save_widget_type' ), 10, 2 );
		add_action( 'elementor/template-library/after_update_template', array( $this, 'on_template_update' ), 10, 2 );
		add_action( 'elementor/editor/after_save', array( $this, 'remember_including_posts' ), 10, 2 );
		add_filter( 'elementor/template-library/get_template', array( $this, 'add_widget_type' ) );
		add_filter( 'elementor/element/get_child_type', array( $this, 'skip_missing_templates' ), 10, 2 );
		add_filter( 'elementor/utils/is_post_support', array( $this, 'hide_from_library_screens' ), 10, 3 );
		add_filter( 'elementor/template_library/is_template_supports_export', array( $this, 'no_export' ), 10, 2 );
		add_filter( 'elementor/document/save/data', array( $this, 'mark_global_elements' ), 10, 2 );
	}

	/**
	 * Registers the document type.
	 *
	 * @param \Elementor\Core\Documents_Manager $documents Documents manager.
	 */
	public function register_document( $documents ) {
		$documents->register_document_type( self::TEMPLATE_TYPE, Widget_Document::class );
	}

	/**
	 * Registers the widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	public function register_widget( $widgets ) {
		$widgets->register( new Global_Widget() );
	}

	/**
	 * Whether a template is a global widget.
	 *
	 * @param int $template_id Template.
	 * @return bool
	 */
	public static function is_widget_template( $template_id ) {
		return self::TEMPLATE_TYPE === Source_Local::get_template_type( $template_id );
	}

	/**
	 * Stores the widget type of a new global widget.
	 *
	 * @param int   $post_id Template.
	 * @param array $data    Template data.
	 */
	public function save_widget_type( $post_id, $data ) {
		if ( self::TEMPLATE_TYPE === $data['type'] && ! empty( $data['content'][0]['widgetType'] ) ) {
			update_post_meta( $post_id, self::WIDGET_TYPE_META_KEY, $data['content'][0]['widgetType'] );
		}
	}

	/**
	 * Clears the CSS of pages that use an updated global widget.
	 *
	 * @param int   $template_id Template.
	 * @param array $data        Template data.
	 */
	public function on_template_update( $template_id, $data ) {
		if ( self::TEMPLATE_TYPE !== $data['type'] ) {
			return;
		}
		$posts = get_post_meta( $template_id, self::INCLUDED_POSTS_META_KEY, true );
		foreach ( array_keys( (array) $posts ) as $post_id ) {
			delete_post_meta( $post_id, '_elementor_css' );
		}
	}

	/**
	 * Adds the widget type to library items.
	 *
	 * @param array $data Template data.
	 * @return array
	 */
	public function add_widget_type( $data ) {
		if ( isset( $data['type'] ) && self::TEMPLATE_TYPE === $data['type'] ) {
			$data['widgetType'] = get_post_meta( $data['template_id'], self::WIDGET_TYPE_META_KEY, true );
		}
		return $data;
	}

	/**
	 * Drops global elements whose template is gone or trashed.
	 *
	 * @param mixed $child_type Child type.
	 * @param array $data       Element data.
	 * @return mixed
	 */
	public function skip_missing_templates( $child_type, $data ) {
		if ( isset( $data['templateID'] ) ) {
			$post = get_post( $data['templateID'] );
			if ( ! $post || 'trash' === $post->post_status ) {
				return false;
			}
		}
		return $child_type;
	}

	/**
	 * Global widget templates are edited through pages, not on their own.
	 *
	 * @param bool   $supported Supported.
	 * @param int    $post_id   Post.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public function hide_from_library_screens( $supported, $post_id, $post_type ) {
		if ( ! $supported || Source_Local::CPT !== $post_type || ! self::is_widget_template( $post_id ) ) {
			return $supported;
		}
		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( ! empty( $screen->id ) && in_array( $screen->id, array( 'elementor_library', 'edit-elementor_library' ), true ) ) {
				return false;
			}
		}
		return $supported;
	}

	/**
	 * Global widget templates are not exported on their own.
	 *
	 * @param bool $supports    Supports export.
	 * @param int  $template_id Template.
	 * @return bool
	 */
	public function no_export( $supports, $template_id ) {
		return $supports && ! self::is_widget_template( $template_id );
	}

	/**
	 * Remembers which posts use each global widget (for CSS refresh).
	 *
	 * @param int   $post_id Post.
	 * @param array $data    Elements.
	 */
	public function remember_including_posts( $post_id, $data ) {
		$ids = array();
		\Elementor\Plugin::$instance->db->iterate_data(
			$data,
			function ( $element ) use ( &$ids ) {
				if ( isset( $element['templateID'] ) ) {
					$ids[] = $element['templateID'];
				}
				return $element;
			}
		);
		foreach ( array_unique( $ids ) as $id ) {
			$posts             = get_post_meta( $id, self::INCLUDED_POSTS_META_KEY, true );
			$posts             = is_array( $posts ) ? $posts : array();
			$posts[ $post_id ] = true;
			update_post_meta( $id, self::INCLUDED_POSTS_META_KEY, $posts );
		}
	}

	/**
	 * Saves global elements as `global` with their original type.
	 *
	 * @param array                         $data     Document data.
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array
	 */
	public function mark_global_elements( $data, $document ) {
		if ( $document instanceof Widget_Document || empty( $data['elements'] ) ) {
			return $data;
		}
		$data['elements'] = \Elementor\Plugin::$instance->db->iterate_data(
			$data['elements'],
			function ( $element ) {
				if ( ! empty( $element['templateID'] ) && isset( $element['widgetType'] ) ) {
					$element['originalWidgetType'] = $element['widgetType'];
					$element['widgetType']         = 'global';
				}
				return $element;
			}
		);
		return $data;
	}
}
