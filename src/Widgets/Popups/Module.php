<?php
/**
 * Popups feature: document type, location, tag, form action and assets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups;

use Elementor\Core\Files\CSS\Post as Post_CSS;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires popups into Elementor and the theme builder.
 *
 * Popups are theme templates of the location `popup`. Those whose display
 * conditions match are printed hidden in the footer; links (the popup tag)
 * and forms (the popup action) add the popup they open to the same location.
 * The front end script turns the printed markup into a modal.
 */
class Module {

	const LOCATION = 'popup';

	const SCRIPT = 'ob-popups';

	/**
	 * Popup IDs found in each rendered post (links and forms that open one).
	 *
	 * @var array<int, int[]>
	 */
	private $referenced = array();

	/**
	 * Posts already scanned in this request.
	 *
	 * @var array<int, bool>
	 */
	private $rendered = array();

	/**
	 * Hooks in. Popups need the theme builder (conditions and locations).
	 */
	public function register() {
		if ( ! ( new \OpenBuilder\Modules() )->is_active( 'theme-builder' ) ) {
			return;
		}

		add_action( 'elementor/documents/register', array( $this, 'register_document' ) );
		// Registered once Elementor starts, after the theme added its own locations,
		// so the popup location (and its styles) come after header and footer.
		add_action(
			'elementor/init',
			function () {
				add_action( 'elementor/theme/register_locations', array( $this, 'register_location' ) );
			}
		);
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tag' ), 20 );
		add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_actions' ) );
		add_action( 'wp_footer', array( $this, 'print_popups' ) );
		add_action( 'elementor/theme/before_do_popup', array( $this, 'enqueue_script' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_preview_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_script' ) );
		add_filter( 'openbuilder/frontend/settings', array( $this, 'frontend_settings' ) );

		// Forms.
		add_action( 'openbuilder/forms/actions/register', array( $this, 'register_form_action' ) );
		add_action( 'openbuilder/forms/pre_render', array( Form_Action::class, 'print_popup_for_form' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'print_popup_for_atomic_form' ) );

		// Styles of popups that only links or forms open.
		add_action( 'elementor/post/render', array( $this, 'on_post_render' ) );
		add_filter( 'elementor/document/related_posts', array( $this, 'related_posts' ), 10, 2 );

		// The editor's publish dialog for popups (Conditions, Triggers, Advanced Rules).
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_publish_dialog' ), 20 );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 21 );
			add_filter( 'get_post_metadata', array( $this, 'editor_page_settings' ), 10, 4 );
		}

		// Elementor's sidebar: our list instead of the free plugin's upgrade page.
		add_action( 'elementor/editor-one/menu/register', array( $this, 'register_editor_one_menu' ), 20 );

		add_filter( 'elementor/finder/categories', array( $this, 'finder_items' ) );
	}

	/**
	 * Editor: the publish dialog of a popup. It builds on the display conditions dialog of the Theme Builder, which
	 * hands popups over to it, and stays out of the way when Elementor Pro runs its own publish screen.
	 */
	public function enqueue_publish_dialog() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! current_user_can( 'publish_posts' ) || ! wp_script_is( 'openbuilder-template-conditions', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( 'openbuilder-popup-publish', \OpenBuilder\Support\Assets::src( 'assets/js/editor/popup-publish.js' ), array( 'openbuilder-template-conditions', 'wp-i18n', 'elementor-editor' ), OPENBUILDER_VERSION, true );
	}

	/**
	 * Adds a popup to the footer location for this request.
	 *
	 * @param int|string $popup_id Popup ID.
	 */
	public static function add_popup_to_location( $popup_id ) {
		ThemeBuilder::instance()->get_locations_manager()->add_doc_to_location( self::LOCATION, $popup_id );
	}

	/**
	 * Control type used to pick a popup (the query autocomplete when available).
	 *
	 * @return string
	 */
	public static function query_control_type() {
		$controls = \Elementor\Plugin::$instance->controls_manager;
		return $controls->get_control( 'query' ) ? 'query' : \Elementor\Controls_Manager::NUMBER;
	}

	/**
	 * Autocomplete arguments that list popup templates.
	 *
	 * @param string[]|null $statuses Post statuses to search.
	 * @return array
	 */
	public static function popup_autocomplete( $statuses = null ) {
		$query = array(
			'posts_per_page' => 20,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_query
				array(
					'key'   => '_elementor_template_type',
					'value' => 'popup',
				),
			),
		);
		if ( $statuses ) {
			$query['post_status'] = $statuses;
		}
		return array(
			'object' => 'library_template',
			'query'  => $query,
		);
	}

	/**
	 * Registers the `popup` document type.
	 *
	 * @param \Elementor\Core\Documents_Manager $documents Documents manager.
	 */
	public function register_document( $documents ) {
		$documents->register_document_type( Document::get_type(), Document::class );
	}

	/**
	 * Registers the `popup` location (many popups may print at once).
	 *
	 * @param \OpenBuilder\ThemeBuilder\LocationsManager $manager Locations manager.
	 */
	public function register_location( $manager ) {
		$manager->register_location(
			self::LOCATION,
			array(
				'label'           => __( 'Popup', 'openbuilder' ),
				'multiple'        => true,
				'public'          => false,
				'edit_in_content' => false,
			)
		);
	}

	/**
	 * Prints the popups for this page in the footer.
	 */
	public function print_popups() {
		elementor_theme_do_location( self::LOCATION );
	}

	/**
	 * Loads the popup script.
	 */
	public function enqueue_script() {
		wp_enqueue_script( self::SCRIPT );
	}

	/**
	 * Strings for the popup script.
	 *
	 * @param array $settings Front end settings.
	 * @return array
	 */
	public function frontend_settings( $settings ) {
		$settings['i18n']['popupClose'] = __( 'Close', 'openbuilder' );
		return $settings;
	}

	/**
	 * Popup styles in the editor preview.
	 */
	public function enqueue_preview_assets() {
		wp_enqueue_style( 'e-popup' );
	}

	/**
	 * Registers the popup tag.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public function register_tag( $manager ) {
		if ( ! ( new \OpenBuilder\Modules() )->is_active( 'dynamic-tags' ) ) {
			// The dynamic tags module registers this group when it runs.
			$manager->register_group( 'action', array( 'title' => __( 'Actions', 'openbuilder' ) ) );
		}
		if ( ! $manager->get_tag_info( 'popup' ) ) {
			$manager->register( new Tag() );
		}
	}

	/**
	 * Saves triggers and timing rules for custom code that sends the premium
	 * add-on's editor request. Our own editor saves them with the document.
	 *
	 * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax AJAX module.
	 */
	public function register_ajax_actions( $ajax ) {
		if ( \OpenBuilder\Compat\ProHooks::is_active() ) {
			$ajax->register_ajax_action( 'pro_popup_save_display_settings', array( $this, 'save_display_settings' ) );
		}
	}

	/**
	 * Saves display settings sent by the editor.
	 *
	 * @param array $data Request data.
	 * @throws \Exception When the user may not edit the popup.
	 */
	public function save_display_settings( $data ) {
		$post_id = isset( $data['editor_post_id'] ) ? absint( $data['editor_post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			throw new \Exception( 'Access denied.' );
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document instanceof Document ) {
			throw new \Exception( 'Not a popup.' );
		}

		$settings = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		$document->save_display_settings_data( self::sanitize_display_settings( $settings ) );
	}

	/**
	 * Keeps the `triggers` and `timing` lists with scalar or list values.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	public static function sanitize_display_settings( array $settings ) {
		$clean = array();
		foreach ( array( 'triggers', 'timing' ) as $group ) {
			$clean[ $group ] = array();
			if ( empty( $settings[ $group ] ) || ! is_array( $settings[ $group ] ) ) {
				continue;
			}
			foreach ( $settings[ $group ] as $key => $value ) {
				$key = sanitize_key( $key );
				if ( is_array( $value ) ) {
					$clean[ $group ][ $key ] = array_values( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) );
				} elseif ( is_scalar( $value ) ) {
					$clean[ $group ][ $key ] = is_string( $value ) ? sanitize_text_field( $value ) : $value;
				}
			}
		}
		return $clean;
	}

	/**
	 * Adds the "Popup" form action.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Actions\Registry $registry Actions.
	 */
	public function register_form_action( $registry ) {
		$registry->register( new Form_Action() );
	}

	/**
	 * Atomic forms that open a popup put it on the page.
	 *
	 * @param \Elementor\Element_Base $element Element about to render.
	 */
	public function print_popup_for_atomic_form( $element ) {
		if ( 'e-form' !== $element->get_name() ) {
			return;
		}

		$settings = $element->get_data( 'settings' );
		if ( ! is_array( $settings ) ) {
			return;
		}

		$actions = self::unwrap( isset( $settings['actions-after-submit'] ) ? $settings['actions-after-submit'] : array() );
		if ( ! is_array( $actions ) || ! in_array( 'popup', $actions, true ) ) {
			return;
		}
		if ( 'open' !== self::unwrap( isset( $settings['popup-action'] ) ? $settings['popup-action'] : null ) ) {
			return;
		}

		$popup    = self::unwrap( isset( $settings['popup-id'] ) ? $settings['popup-id'] : null );
		$popup_id = absint( is_array( $popup ) ? ( isset( $popup['id'] ) ? $popup['id'] : 0 ) : $popup );
		if ( $popup_id && 'publish' === get_post_status( $popup_id ) && 'popup' === get_post_meta( $popup_id, '_elementor_template_type', true ) ) {
			self::add_popup_to_location( $popup_id );
		}
	}

	/**
	 * Strips atomic `{ $$type, value }` wrappers.
	 *
	 * @param mixed $value Prop value.
	 * @return mixed
	 */
	private static function unwrap( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( array_key_exists( '$$type', $value ) && array_key_exists( 'value', $value ) ) {
			return self::unwrap( $value['value'] );
		}
		return array_map( array( __CLASS__, 'unwrap' ), $value );
	}

	/**
	 * When a post renders, queues the popups its links and forms open and
	 * loads their CSS early, in the page head.
	 *
	 * @param int $post_id Post ID.
	 */
	public function on_post_render( $post_id ) {
		$post_id = (int) $post_id;
		if ( isset( $this->rendered[ $post_id ] ) ) {
			return;
		}
		$this->rendered[ $post_id ] = true;

		foreach ( $this->popups_in_post( $post_id ) as $popup_id ) {
			do_action( 'elementor/post/render', $popup_id );
			( new Post_CSS( $popup_id ) )->enqueue();
			self::add_popup_to_location( $popup_id );
		}
	}

	/**
	 * Tells Elementor which popups a post opens, so their styles count as related.
	 *
	 * @param array $related Related IDs.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	public function related_posts( $related, $post_id ) {
		$popups = $this->popups_in_post( (int) $post_id );
		if ( ! $popups ) {
			return $related;
		}
		return array_values( array_unique( array_merge( (array) $related, $popups ) ) );
	}

	/**
	 * Popup IDs referenced by a post's elements.
	 *
	 * @param int $post_id Post ID.
	 * @return int[]
	 */
	private function popups_in_post( $post_id ) {
		if ( isset( $this->referenced[ $post_id ] ) ) {
			return $this->referenced[ $post_id ];
		}

		$this->referenced[ $post_id ] = array();
		$data                         = $this->elements_data( $post_id );
		if ( ! $data ) {
			return array();
		}

		$ids = array();
		$this->collect_from_elements( $data, $ids );
		$ids = array_values(
			array_unique(
				array_filter(
					array_map( 'intval', $ids ),
					function ( $id ) {
						return $id > 0;
					}
				)
			)
		);

		$this->referenced[ $post_id ] = $ids;
		return $ids;
	}

	/**
	 * Whether the editor preview or a WordPress post preview is showing.
	 * Elementor added is_editor_or_preview() in 4.1.0; older versions get the
	 * same check from the two calls it combines.
	 *
	 * @param \Elementor\Preview $preview Elementor's preview object.
	 * @return bool
	 */
	private function is_editor_or_preview( $preview ) {
		if ( method_exists( $preview, 'is_editor_or_preview' ) ) {
			return (bool) $preview->is_editor_or_preview();
		}
		return is_preview() || $preview->is_preview_mode();
	}

	/**
	 * Saved elements of a post. Reads the stored data directly on the front end:
	 * creating the document object this early would freeze its settings before
	 * Elementor builds the page CSS.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function elements_data( $post_id ) {
		if ( $post_id <= 0 ) {
			return array();
		}

		$plugin = \Elementor\Plugin::$instance;
		if ( $this->is_editor_or_preview( $plugin->preview ) ) {
			$document = $plugin->documents->get_doc_or_auto_save( $post_id, get_current_user_id() );
			$data     = $document ? $document->get_elements_data() : array();
			return is_array( $data ) ? $data : array();
		}

		if ( 'builder' !== get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return array();
		}

		$data = get_post_meta( $post_id, '_elementor_data', true );
		if ( is_string( $data ) && '' !== $data ) {
			$data = json_decode( $data, true );
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Walks elements and collects popup IDs.
	 *
	 * @param array $elements Elements data.
	 * @param array $ids      Collected IDs.
	 */
	private function collect_from_elements( array $elements, array &$ids ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['settings'] ) && is_array( $element['settings'] ) ) {
				$this->collect_from_settings( $element['settings'], $ids );
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$this->collect_from_elements( $element['elements'], $ids );
			}
		}
	}

	/**
	 * Finds popup IDs in settings: the form action, atomic `popup` tags and
	 * `[elementor-tag name="popup"]` strings.
	 *
	 * @param array $settings Settings (or a nested part of them).
	 * @param array $ids      Collected IDs.
	 */
	private function collect_from_settings( array $settings, array &$ids ) {
		if ( ! empty( $settings['submit_actions'] ) && is_array( $settings['submit_actions'] ) && in_array( 'popup', $settings['submit_actions'], true )
			&& isset( $settings['popup_action'] ) && 'open' === $settings['popup_action'] && ! empty( $settings['popup_action_popup_id'] ) ) {
			$ids[] = $settings['popup_action_popup_id'];
		}

		if ( isset( $settings['$$type'], $settings['value'] ) && 'dynamic' === $settings['$$type'] && is_array( $settings['value'] ) ) {
			$tag = $settings['value'];
			if ( isset( $tag['name'], $tag['settings'] ) && 'popup' === $tag['name'] && is_array( $tag['settings'] ) ) {
				$action = self::unwrap( isset( $tag['settings']['action'] ) ? $tag['settings']['action'] : null );
				$popup  = self::unwrap( isset( $tag['settings']['popup'] ) ? $tag['settings']['popup'] : null );
				if ( 'close' !== $action && is_array( $popup ) && ! empty( $popup['id'] ) ) {
					$ids[] = $popup['id'];
				}
			}
		}

		foreach ( $settings as $value ) {
			if ( is_array( $value ) ) {
				$this->collect_from_settings( $value, $ids );
				continue;
			}
			if ( ! is_string( $value ) || false === strpos( $value, '[elementor-tag' ) ) {
				continue;
			}
			if ( preg_match_all( '/\[elementor-tag.+?(?=\])\]/', $value, $matches ) ) {
				foreach ( $matches[0] as $tag_text ) {
					$tag = \Elementor\Plugin::$instance->dynamic_tags->tag_text_to_tag_data( $tag_text );
					if ( $tag && 'popup' === $tag['name'] && ! empty( $tag['settings']['popup'] ) ) {
						$ids[] = $tag['settings']['popup'];
					}
				}
			}
		}
	}

	/**
	 * In the editor, adds a popup's conditions, triggers and timing to the page
	 * settings it loads, so the panels show the saved values.
	 *
	 * @param mixed  $value     Short-circuit value.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Single value requested.
	 * @return mixed
	 */
	public function editor_page_settings( $value, $object_id, $meta_key, $single ) {
		static $busy = false;

		if ( '_elementor_page_settings' !== $meta_key || $busy || null !== $value ) {
			return $value;
		}

		// phpcs:ignore WordPress.Security.NonceVerification -- Read only: which screen is loading.
		if ( ! isset( $_GET['action'] ) || 'elementor' !== $_GET['action'] ) {
			return $value;
		}

		$busy    = true;
		$main_id = wp_is_post_autosave( $object_id );
		$main_id = $main_id ? $main_id : (int) $object_id;

		if ( 'popup' !== get_post_meta( $main_id, '_elementor_template_type', true ) || ! current_user_can( 'edit_post', $main_id ) ) {
			$busy = false;
			return $value;
		}

		$settings = get_post_meta( $object_id, '_elementor_page_settings', true );
		$settings = array_merge( is_array( $settings ) ? $settings : array(), Editor_Settings::stored_values( $main_id ) );
		$busy     = false;

		return $single ? array( $settings ) : array( $settings );
	}

	/**
	 * Adds "Popups" to the editor's finder.
	 *
	 * @param array $categories Finder categories.
	 * @return array
	 */
	public function finder_items( $categories ) {
		$categories['general']['items']['popups'] = array(
			'title'    => __( 'Popups', 'openbuilder' ),
			'icon'     => 'library-save',
			'url'      => self::admin_url(),
			'keywords' => array( 'template', 'popup', 'library' ),
		);
		return $categories;
	}

	/**
	 * Adds "Popups" (the template list filtered to popups) under the Elementor menu.
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'openbuilder',
			__( 'Popups', 'openbuilder' ),
			__( 'Popups', 'openbuilder' ),
			'publish_posts',
			self::admin_url( true )
		);
	}

	/**
	 * Registers the sidebar item and hides the "Popups" upgrade item.
	 *
	 * @param object $menu Elementor's menu data provider.
	 */
	public function register_editor_one_menu( $menu ) {
		if ( ! class_exists( Menu_Item::class ) || ! is_object( $menu ) || ! method_exists( $menu, 'register_menu' ) ) {
			return;
		}
		$menu->register_menu( new Menu_Item() );
		$menu->register_menu( new Menu_Item( 'popup_templates' ) );
	}

	/**
	 * Template list filtered to popups.
	 *
	 * @param bool $relative Relative to wp-admin.
	 * @return string
	 */
	public static function admin_url( $relative = false ) {
		$base = 'edit.php?post_type=elementor_library';
		return add_query_arg(
			array(
				'tabs_group'             => 'popup',
				'elementor_library_type' => 'popup',
			),
			$relative ? $base : admin_url( $base )
		);
	}
}
