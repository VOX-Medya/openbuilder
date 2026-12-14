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
		if ( did_action( 'elementor/init' ) ) {
			$this->register_data_controller();
		} else {
			add_action( 'elementor/init', array( $this, 'register_data_controller' ) );
		}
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
		add_filter( 'elementor/document/save/data', array( $this, 'clean_widget_template_data' ), 5, 2 );

		// Pro's own module serves the editor side when it is active.
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			add_action( 'elementor/editor/init', array( $this, 'add_panel_templates' ) );
			add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'prepare_catalog' ) );
			add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
			add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_style' ) );
		}
	}

	/**
	 * Global widget catalog of the editor, built before the editor config is read.
	 *
	 * @var array|null
	 */
	private $catalog = null;

	/**
	 * Registers the `global-widget/templates` data controller the editor reads
	 * template elements from. Runs once, before `rest_api_init`.
	 */
	public function register_data_controller() {
		$manager = \Elementor\Data\Manager::instance();
		if ( isset( $manager->get_controllers()['global-widget/templates'] ) ) {
			return;
		}
		$manager->register_controller_instance( new Global_Widget_Controller() );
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
	 * Whether the current user may load a global widget template in the editor.
	 *
	 * Only a published (or otherwise live) `widget` library template qualifies:
	 * trashed, missing, non-library and non-widget posts never do. Then the user
	 * needs `edit_post` on the template, or it must be published and not locked
	 * by a password (published widgets render on the public site anyway).
	 *
	 * @param int|string $template_id Template post ID.
	 * @return bool
	 */
	public static function can_read_in_editor( $template_id ) {
		$template_id = absint( $template_id );
		$post        = $template_id ? get_post( $template_id ) : null;

		if ( ! $post || Source_Local::CPT !== $post->post_type || 'trash' === $post->post_status ) {
			return false;
		}
		if ( ! self::is_widget_template( $post->ID ) ) {
			return false;
		}
		if ( self::current_user_can_edit( $post->ID ) ) {
			return true;
		}

		return 'publish' === $post->post_status && ! post_password_required( $post );
	}

	/**
	 * Whether the current user may edit a global widget template.
	 *
	 * Elementor strips `edit_post` of non-editable documents on `post.php` (the
	 * editor page itself) because they have no screen of their own, and a
	 * global widget is one of them; the plain WordPress meta capability is
	 * asked here instead, so the answer is the same on the editor page, in
	 * REST and in AJAX.
	 *
	 * @param int|string $template_id Template post ID.
	 * @return bool
	 */
	public static function current_user_can_edit( $template_id ) {
		$template_id = absint( $template_id );
		if ( ! $template_id ) {
			return false;
		}

		$documents = \Elementor\Plugin::$instance->documents;
		$priority  = has_filter( 'user_has_cap', array( $documents, 'remove_user_edit_cap' ) );
		if ( false !== $priority ) {
			remove_filter( 'user_has_cap', array( $documents, 'remove_user_edit_cap' ), $priority );
		}
		$can = current_user_can( 'edit_post', $template_id );
		if ( false !== $priority ) {
			add_filter( 'user_has_cap', array( $documents, 'remove_user_edit_cap' ), $priority, 3 );
		}

		return $can;
	}

	/**
	 * Element data (first element of the document) of a global widget template
	 * the current user may read in the editor.
	 *
	 * @param int|string $template_id Template post ID.
	 * @return array|null Null when it is missing, empty or not readable.
	 */
	public static function get_template_element( $template_id ) {
		if ( ! self::can_read_in_editor( $template_id ) ) {
			return null;
		}

		$data = \Elementor\Plugin::$instance->templates_manager->get_template_data(
			array(
				'source'            => 'local',
				'template_id'       => absint( $template_id ),
				'check_permissions' => false, // Checked above, with the stricter rule.
			)
		);

		if ( is_wp_error( $data ) || empty( $data['content'][0] ) || ! is_array( $data['content'][0] ) ) {
			return null;
		}

		return $data['content'][0];
	}

	/**
	 * Stores the widget type of a new global widget and cleans its title: the
	 * title comes from the editor and is printed in the Global tab.
	 *
	 * @param int   $post_id Template.
	 * @param array $data    Template data.
	 */
	public function save_widget_type( $post_id, $data ) {
		if ( self::TEMPLATE_TYPE !== $data['type'] ) {
			return;
		}
		if ( ! empty( $data['content'][0]['widgetType'] ) && is_string( $data['content'][0]['widgetType'] ) ) {
			update_post_meta( $post_id, self::WIDGET_TYPE_META_KEY, sanitize_key( $data['content'][0]['widgetType'] ) );
		}

		$post = get_post( $post_id );
		if ( $post ) {
			$title = self::clean_title( $post->post_title );
			if ( $title !== $post->post_title ) {
				wp_update_post(
					array(
						'ID'         => $post_id,
						'post_title' => $title,
					)
				);
			}
		}
	}

	/**
	 * Plain-text title of a global widget.
	 *
	 * @param string $title Raw title.
	 * @return string
	 */
	public static function clean_title( $title ) {
		return trim( sanitize_text_field( wp_strip_all_tags( (string) $title ) ) );
	}

	/**
	 * Whether the current user may save a widget as a global widget (the same
	 * rule Elementor applies to any new library template).
	 *
	 * @return bool
	 */
	public static function current_user_can_create() {
		$type = get_post_type_object( Source_Local::CPT );
		return $type && current_user_can( $type->cap->edit_posts );
	}

	/**
	 * Global widgets the current user can insert from the editor: published
	 * (or editable) `widget` templates of a registered widget type. The
	 * controls of each used widget type are opened so the editor config holds
	 * them (the editor cannot build a new instance without them).
	 *
	 * @return array Template ID => array( elType, title, widgetType ).
	 */
	public function get_catalog() {
		$plugin  = \Elementor\Plugin::$instance;
		$types   = $plugin->widgets_manager->get_widget_types();
		$catalog = array();
		$source  = $plugin->templates_manager->get_source( 'local' );
		if ( ! $source ) {
			return $catalog;
		}

		$statuses = array( 'publish', 'private', 'draft', 'pending', 'future' );
		foreach ( $source->get_items(
			array(
				'type'        => self::TEMPLATE_TYPE,
				'post_status' => $statuses,
			)
		) as $item ) {
			$id          = absint( $item['template_id'] );
			$widget_type = isset( $item['widgetType'] ) ? $item['widgetType'] : '';
			if ( ! $id || '' === $widget_type || empty( $types[ $widget_type ] ) || ! self::can_read_in_editor( $id ) ) {
				continue;
			}
			$types[ $widget_type ]->get_stack( false );
			$catalog[ $id ] = array(
				'elType'     => 'widget',
				'title'      => esc_html( self::clean_title( $item['title'] ) ),
				'widgetType' => $widget_type,
			);
		}

		return $catalog;
	}

	/**
	 * Builds the catalog before Elementor reads the widget config.
	 */
	public function prepare_catalog() {
		$this->catalog = $this->get_catalog();
	}

	/**
	 * Editor script of the Global tab and of "Save as a global".
	 */
	public function enqueue_editor_script() {
		if ( null === $this->catalog ) {
			$this->catalog = $this->get_catalog();
		}
		wp_enqueue_script( 'openbuilder-global-widgets', \OpenBuilder\Support\Assets::src( 'assets/js/editor/global-widgets.js' ), array( 'elementor-editor', 'wp-i18n' ), OPENBUILDER_VERSION, true );
		wp_set_script_translations( 'openbuilder-global-widgets', 'openbuilder' );
		wp_add_inline_script(
			'openbuilder-global-widgets',
			'window.openBuilderGlobalWidgets = ' . wp_json_encode(
				array(
					'widget_templates' => (object) $this->catalog,
					'editable_ids'     => $this->get_editable_ids( array_keys( $this->catalog ) ),
					'can_create'       => self::current_user_can_create(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Which of the given global widget templates the current user may change
	 * (the editor offers "Edit" on a global widget instance only for these;
	 * the server checks `edit_post` again when the template is saved).
	 *
	 * @param int[] $ids Template IDs.
	 * @return int[]
	 */
	public function get_editable_ids( array $ids ) {
		$editable = array();
		foreach ( $ids as $id ) {
			if ( self::current_user_can_edit( $id ) ) {
				$editable[] = absint( $id );
			}
		}
		return $editable;
	}

	/**
	 * Editor styles of the Global tab.
	 */
	public function enqueue_editor_style() {
		wp_enqueue_style( 'openbuilder-global-widgets', \OpenBuilder\Support\Assets::src( 'assets/css/editor-global-widgets.css' ), array(), OPENBUILDER_VERSION );
	}

	/**
	 * Panel template of the empty Global tab.
	 *
	 * @return string
	 */
	public function get_panel_templates_html() {
		$html  = '<script type="text/template" id="tmpl-elementor-panel-global-widget">';
		$html .= '<div id="elementor-global-widget-locked-header" class="elementor-nerd-box elementor-panel-nerd-box">';
		$html .= '<img class="elementor-nerd-box-icon" src="' . esc_url( ELEMENTOR_ASSETS_URL . 'images/information.svg' ) . '" alt="" loading="lazy" />';
		$html .= '<div class="elementor-nerd-box-title elementor-panel-nerd-box-title">' . esc_html__( 'Your Global Widget is locked', 'openbuilder' ) . '</div>';
		$html .= '<div class="elementor-nerd-box-message elementor-panel-nerd-box-message">' . esc_html__( 'Edit this global widget to simultaneously update every place you used it, or unlink it so it gets back to being regular widget.', 'openbuilder' ) . '</div>';
		$html .= '</div>';
		$html .= '<div id="elementor-global-widget-locked-tools">';
		$html .= '<div id="elementor-global-widget-locked-edit" class="elementor-global-widget-locked-tool">';
		$html .= '<div class="elementor-global-widget-locked-tool-description">' . esc_html__( 'Edit global widget', 'openbuilder' ) . '</div>';
		$html .= '<button type="button" class="elementor-button">' . esc_html__( 'Edit', 'openbuilder' ) . '</button>';
		$html .= '</div>';
		$html .= '<div id="elementor-global-widget-locked-unlink" class="elementor-global-widget-locked-tool">';
		$html .= '<div class="elementor-global-widget-locked-tool-description">' . esc_html__( 'Unlink from global', 'openbuilder' ) . '</div>';
		$html .= '<button type="button" class="elementor-button elementor-button-danger">' . esc_html__( 'Unlink', 'openbuilder' ) . '</button>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '<div id="elementor-global-widget-loading" class="elementor-hidden"><i class="eicon-loading eicon-animation-spin" aria-hidden="true"></i><span class="elementor-screen-only">' . esc_html__( 'Loading', 'openbuilder' ) . '</span></div>';
		$html .= '</script>';
		$html .= '<script type="text/template" id="tmpl-elementor-panel-global-widget-no-templates">';
		$html .= '<img src="' . esc_url( ELEMENTOR_ASSETS_URL . 'images/information.svg' ) . '" alt="" loading="lazy" />';
		$html .= '<div class="elementor-nerd-box-title elementor-panel-nerd-box-title">' . esc_html__( 'Save Your First Global Widget', 'openbuilder' ) . '</div>';
		$html .= '<div class="elementor-nerd-box-message elementor-panel-nerd-box-message">' . esc_html__( 'Save a widget as global, then add it to multiple areas. All areas will be editable from one single place.', 'openbuilder' ) . '</div>';
		$html .= '</script>';
		return $html;
	}

	/**
	 * Hands the empty-tab template to the editor.
	 */
	public function add_panel_templates() {
		\Elementor\Plugin::$instance->common->add_template( $this->get_panel_templates_html(), 'text' );
	}

	/**
	 * Clears the CSS and the rendered-element cache of the pages that use an
	 * updated global widget, so they show the new shared definition at once.
	 *
	 * The `type` of the request is not trusted: the template itself must be a
	 * global widget, otherwise a request could clear the cache of any page.
	 *
	 * @param int   $template_id Template.
	 * @param array $data        Template data.
	 */
	public function on_template_update( $template_id, $data ) {
		unset( $data );
		$template_id = absint( $template_id );
		if ( ! $template_id || ! self::is_widget_template( $template_id ) ) {
			return;
		}
		$posts = get_post_meta( $template_id, self::INCLUDED_POSTS_META_KEY, true );
		foreach ( array_keys( (array) $posts ) as $post_id ) {
			$post_id = absint( $post_id );
			if ( ! $post_id ) {
				continue;
			}
			delete_post_meta( $post_id, '_elementor_css' );
			delete_post_meta( $post_id, \Elementor\Core\Base\Document::CACHE_META_KEY );
		}
	}

	/**
	 * Keeps the shared definition of a global widget valid when it is saved
	 * (the editor saves it from every page that edits one of its instances).
	 *
	 * The document must hold exactly one widget element of the widget type the
	 * template was created for, without nested elements or a `templateID` of
	 * its own: otherwise the update is dropped and the stored definition stays
	 * as it was, so one bad request cannot break every page that uses it.
	 *
	 * @param array                         $data     Document data.
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return array
	 */
	public function clean_widget_template_data( $data, $document ) {
		if ( ! $document instanceof Widget_Document || ! is_array( $data ) || ! isset( $data['elements'] ) ) {
			return $data;
		}

		$element = is_array( $data['elements'] ) && isset( $data['elements'][0] ) && is_array( $data['elements'][0] ) ? $data['elements'][0] : null;
		$type    = (string) get_post_meta( $document->get_main_id(), self::WIDGET_TYPE_META_KEY, true );

		$valid = $element
			&& isset( $element['elType'] ) && 'widget' === $element['elType']
			&& ! empty( $element['widgetType'] ) && is_string( $element['widgetType'] )
			&& ( '' === $type || $type === $element['widgetType'] );
		if ( ! $valid ) {
			unset( $data['elements'] );
			return $data;
		}

		unset( $element['templateID'], $element['originalWidgetType'] );
		$element['elements'] = array();
		$element['settings'] = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
		$data['elements']    = array( $element );
		return $data;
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
