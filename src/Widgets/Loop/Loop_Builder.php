<?php
/**
 * Loop builder: the loop item template type and its CSS handling.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Core\Base\Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `loop-item` template type, the template picker control and
 * keeps loop item CSS out of the page head: the loop widgets print it next
 * to the items.
 */
class Loop_Builder {

	const TEMPLATE_TYPE = 'loop-item';

	/**
	 * Term ids already shown by taxonomy loops on this page.
	 *
	 * @var int[]
	 */
	private static $shown_terms = array();

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'elementor/documents/register', array( $this, 'register_document' ), 11 );
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
		add_action( 'elementor/editor/footer', array( $this, 'print_editor_templates' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_editor_style' ) );
		add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_actions' ) );
		add_filter( 'elementor/frontend/builder_content_data', array( $this, 'mark_empty_template' ), 11, 2 ); // After Elementor's interactions collector, which expects element arrays only.
		add_filter( 'elementor/css-file/dynamic/should_enqueue', array( $this, 'skip_dynamic_css' ), 10, 2 );
		add_action( 'elementor/css-file/post/enqueue', array( $this, 'dequeue_post_css' ) );
		add_action( 'elementor/dynamic_tags/register', array( Loop_Archive_Description::class, 'replace' ), 20 );
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tags' ), 20 );

		if ( $this->is_editing_loop_item() ) {
			add_filter( 'template_include', array( $this, 'canvas_template' ), 999 );
			add_filter( 'body_class', array( $this, 'body_class' ) );
			add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'enqueue_canvas_style' ) );
		}
	}

	/**
	 * Registers the document type.
	 *
	 * @param \Elementor\Core\Documents_Manager $documents Documents manager.
	 */
	public function register_document( $documents ) {
		$documents->register_document_type( self::TEMPLATE_TYPE, Loop_Document::class );
	}

	/**
	 * Registers the template picker control unless something else did.
	 *
	 * @param \Elementor\Controls_Manager $manager Controls manager.
	 */
	public function register_controls( $manager ) {
		if ( ! $manager->get_control( Template_Query_Control::TYPE ) ) {
			$manager->register( new Template_Query_Control() );
		}
		if ( ! $manager->get_control( Dropdown_Animation_Control::TYPE ) ) {
			$manager->register( new Dropdown_Animation_Control() );
		}
		if ( ! $manager->get_control_groups( Taxonomy\Group_Control_Taxonomy::get_type() ) ) {
			$manager->add_group_control( Taxonomy\Group_Control_Taxonomy::get_type(), new Taxonomy\Group_Control_Taxonomy() );
		}
	}

	/**
	 * Registers the off-canvas link tag unless something else did.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public function register_tags( $manager ) {
		$manager->register_group( 'ob-loop', array( 'title' => __( 'Loop', 'openbuilder' ) ) );
		$tags = $manager->get_tags();
		foreach ( array(
			'ob-loop-index'  => Loop_Index_Tag::class,
			'ob-loop-total'  => Loop_Total_Tag::class,
			'ob-loop-parity' => Loop_Parity_Tag::class,
		) as $name => $class ) {
			if ( ! isset( $tags[ $name ] ) ) {
				$manager->register( new $class() );
			}
		}
		if ( isset( $tags['off-canvas'] ) ) {
			return;
		}
		$groups = $manager->get_config()['groups'];
		if ( empty( $groups['action'] ) ) {
			$manager->register_group( 'action', array( 'title' => __( 'Actions', 'openbuilder' ) ) );
		}
		$manager->register( new Off_Canvas_Tag() );
	}

	/**
	 * Editor script of the template picker.
	 */
	public function enqueue_editor_script() {
		// Registers mega menu, nested carousel and off-canvas as nested element types.
		wp_enqueue_script(
			'ob-nested-elements-editor',
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/nested-elements-editor.js' ),
			array( 'elementor-editor', 'wp-i18n' ),
			OPENBUILDER_VERSION,
			true
		);
		wp_enqueue_script(
			'ob-loop-editor',
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/loop-editor.js' ),
			array( 'elementor-editor', 'ob-site-query-control' ),
			OPENBUILDER_VERSION,
			true
		);
		wp_localize_script(
			'ob-loop-editor',
			'OpenBuilderLoopEditor',
			array(
				'saveTitle'  => __( 'Save Changes', 'openbuilder' ),
				'savePrompt' => __( "Would you like to save the changes you've made?", 'openbuilder' ),
				'save'       => __( 'Save', 'openbuilder' ),
				'discard'    => __( 'Discard', 'openbuilder' ),
				'back'       => __( 'Back', 'openbuilder' ),
				'loop'       => __( 'Loop', 'openbuilder' ),
				'error'      => __( 'Unable to open the loop template. Please try again.', 'openbuilder' ),
			)
		);
	}

	/**
	 * Templates used only by the editor canvas.
	 */
	public function print_editor_templates() {
		include OPENBUILDER_PATH . 'views/editor/loop-cta.php';
	}

	/**
	 * Empty state and document handles belong only to the editor preview.
	 */
	public function enqueue_editor_style() {
		wp_enqueue_style( 'ob-loop-editor', \OpenBuilder\Support\Assets::src( 'assets/css/loop-editor.css' ), array(), OPENBUILDER_VERSION );
	}

	/**
	 * Preview of a loop item: centers it at the preview width.
	 */
	public function enqueue_canvas_style() {
		wp_enqueue_style( 'widget-loop-canvas' );
	}

	/**
	 * Editor AJAX actions (Elementor checks its own nonce first).
	 *
	 * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax Ajax module.
	 */
	public function register_ajax_actions( $ajax ) {
		$ajax->register_ajax_action( 'openbuilder_loop_taxonomies', array( $this, 'ajax_taxonomies' ) );
	}

	/**
	 * Taxonomies a taxonomy filter can use for a post type: name => label.
	 *
	 * @param array $data Request data: `post_type`.
	 * @return array
	 * @throws \Exception When the user cannot edit posts.
	 */
	public function ajax_taxonomies( $data ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			throw new \Exception( 'Access denied.' );
		}

		$post_type = isset( $data['post_type'] ) ? sanitize_key( $data['post_type'] ) : 'post';
		$objects   = 'any' === $post_type || '' === $post_type
			? get_taxonomies( array( 'show_in_nav_menus' => true ), 'objects' )
			: get_object_taxonomies( $post_type, 'objects' );
		$options   = array();

		foreach ( $objects as $taxonomy ) {
			if ( empty( $taxonomy->public ) || 'post_format' === $taxonomy->name ) {
				continue;
			}
			$options[ $taxonomy->name ] = $taxonomy->label;
		}

		return $options;
	}

	/**
	 * Whether a post is a loop item template.
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public static function is_loop_item( $post_id ) {
		return self::TEMPLATE_TYPE === get_post_meta( (int) $post_id, Document::TYPE_META_KEY, true );
	}

	/**
	 * Source type of a loop item (`post`, `post_taxonomy`...).
	 *
	 * @param int $post_id Template id.
	 * @return string
	 */
	public static function source_type( $post_id ) {
		$source = get_post_meta( (int) $post_id, '_elementor_source', true );
		return empty( $source ) ? 'post' : $source;
	}

	/**
	 * Keeps an empty loop item editable in the editor (AJAX render).
	 *
	 * @param array $data    Elements.
	 * @param int   $post_id Post id.
	 * @return array
	 */
	public function mark_empty_template( $data, $post_id ) {
		if ( empty( $data ) && wp_doing_ajax() && self::is_loop_item( $post_id ) ) {
			$data['empty_loop_template']    = true;
			$data['empty_loop_template_id'] = $post_id;
		}
		return $data;
	}

	/**
	 * Loop items print their dynamic CSS per item.
	 *
	 * @param bool $enqueue Whether to enqueue.
	 * @param int  $post_id Post id.
	 * @return bool
	 */
	public function skip_dynamic_css( $enqueue, $post_id ) {
		return self::is_loop_item( $post_id ) ? false : $enqueue;
	}

	/**
	 * Loop items print their CSS inline next to the items.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $css_file CSS file.
	 */
	public function dequeue_post_css( $css_file ) {
		$post_id = $css_file->get_post_id();
		$handle  = 'elementor-post-' . $post_id;
		if ( self::is_loop_item( $post_id ) && wp_style_is( $handle, 'enqueued' ) ) {
			wp_dequeue_style( $handle );
		}
	}

	/**
	 * Whether this request edits or previews a loop item.
	 *
	 * @return bool
	 */
	private function is_editing_loop_item() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read only checks.
		$library = isset( $_GET['elementor_library'] ) ? sanitize_text_field( wp_unslash( $_GET['elementor_library'] ) ) : '';
		$preview = isset( $_GET['elementor-preview'] ) ? absint( $_GET['elementor-preview'] ) : 0;
		if ( '' !== $library && $preview && self::is_loop_item( $preview ) ) {
			return true;
		}
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
		$p         = isset( $_GET['p'] ) ? absint( $_GET['p'] ) : 0;
		// phpcs:enable
		return 'elementor_library' === $post_type && $p && self::is_loop_item( $p );
	}

	/**
	 * Loop items preview on the canvas template.
	 *
	 * @return string
	 */
	public function canvas_template() {
		return ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
	}

	/**
	 * Body class of the loop item preview.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		$classes[] = 'e-loop-template-canvas';
		return $classes;
	}

	/**
	 * Remembers terms shown by taxonomy loops.
	 *
	 * @param int[] $ids Term ids.
	 */
	public static function remember_terms( $ids ) {
		self::$shown_terms = array_values( array_unique( array_merge( self::$shown_terms, array_map( 'intval', (array) $ids ) ) ) );
	}

	/**
	 * Terms shown by taxonomy loops so far.
	 *
	 * @return int[]
	 */
	public static function shown_terms() {
		return self::$shown_terms;
	}
}
