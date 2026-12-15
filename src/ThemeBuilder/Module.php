<?php
/**
 * Theme builder module.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder;

use Elementor\Core\Base\Document;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Conditions\ConditionsManager;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers theme template types, theme widgets, conditions and locations.
 */
class Module {

	const ADMIN_LIBRARY_TAB_GROUP = 'theme';

	/**
	 * Document type name => class.
	 */
	const DOCUMENT_TYPES = array(
		'section'        => Documents\Section::class,
		'header'         => Documents\Header::class,
		'footer'         => Documents\Footer::class,
		'single'         => Documents\Single::class,
		'single-post'    => Documents\Single_Post::class,
		'single-page'    => Documents\Single_Page::class,
		'archive'        => Documents\Archive::class,
		'search-results' => Documents\Search_Results::class,
		'error-404'      => Documents\Error_404::class,
	);

	/**
	 * Widget classes registered by this module.
	 */
	const WIDGETS = array(
		Widgets\Site_Logo::class,
		Widgets\Site_Title::class,
		Widgets\Page_Title::class,
		Widgets\Post_Title::class,
		Widgets\Post_Excerpt::class,
		Widgets\Post_Content::class,
		Widgets\Post_Featured_Image::class,
		Widgets\Archive_Title::class,
	);

	/**
	 * Instance.
	 *
	 * @var Module|null
	 */
	private static $instance = null;

	/**
	 * Conditions manager.
	 *
	 * @var ConditionsManager
	 */
	private $conditions;

	/**
	 * Locations manager.
	 *
	 * @var LocationsManager
	 */
	private $locations;

	/**
	 * Preview helper.
	 *
	 * @var Preview
	 */
	private $preview;

	/**
	 * Theme support.
	 *
	 * @var ThemeSupport
	 */
	private $theme_support;

	/**
	 * Returns the instance.
	 *
	 * @return Module
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Whether the request is an editor or WordPress preview.
	 *
	 * @return bool
	 */
	public static function is_preview() {
		return \Elementor\Plugin::$instance->preview->is_preview_mode() || is_preview();
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		require_once __DIR__ . '/functions.php';

		$this->preview       = new Preview();
		$this->conditions    = new ConditionsManager( $this );
		$this->locations     = new LocationsManager( $this );
		$this->theme_support = new ThemeSupport( $this );

		( new Kit\Module() )->register();
		( new Document_Handles() )->register();

		add_action( 'elementor/documents/register', array( $this, 'register_documents' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_document_attributes' ), 10, 2 );

		add_action( 'manage_' . Source_Local::CPT . '_posts_columns', array( $this, 'admin_columns_headers' ) );
		add_action( 'manage_' . Source_Local::CPT . '_posts_custom_column', array( $this, 'admin_columns_content' ), 10, 2 );

		add_filter( 'elementor/document/config', array( $this, 'add_document_config' ), 10, 2 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_conditions' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_conditions_style' ) );
	}

	/**
	 * Editor: the dialog that edits a template's display conditions (opened from the template's settings).
	 */
	public function enqueue_editor_conditions() {
		if ( ! current_user_can( 'publish_posts' ) ) {
			return;
		}
		wp_register_script( 'openbuilder-conditions-picker', \OpenBuilder\Support\Assets::src( 'assets/js/conditions-picker.js' ), array( 'wp-i18n' ), OPENBUILDER_VERSION, true );
		wp_enqueue_script( 'openbuilder-template-conditions', \OpenBuilder\Support\Assets::src( 'assets/js/editor/template-conditions.js' ), array( 'elementor-editor', 'wp-api-fetch', 'wp-i18n', 'openbuilder-conditions-picker' ), OPENBUILDER_VERSION, true );
		wp_enqueue_script( 'openbuilder-preview-settings', \OpenBuilder\Support\Assets::src( 'assets/js/editor/preview-settings.js' ), array( 'elementor-editor' ), OPENBUILDER_VERSION, true );
		wp_add_inline_script(
			'openbuilder-template-conditions',
			'window.openBuilderTemplateConditions = ' . wp_json_encode(
				array(
					'restNamespace' => 'openbuilder/v1',
					'conditions'    => $this->conditions->get_conditions_config(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Editor: tells the editor where a theme template prints and how many conditions it has, so the Publish menu
	 * can offer Display Conditions and the first publish can ask for them (Pro keeps the same in `theme_builder`).
	 *
	 * @param array $config  Additional document configuration.
	 * @param int   $post_id Post ID of the document.
	 * @return array
	 */
	public function add_document_config( $config, $post_id ) {
		$document = $this->get_document( $post_id );
		if ( ! $document ) {
			return $config;
		}
		$location = $document->get_location();
		if ( ! $location ) {
			return $config;
		}
		$config['ob_theme_builder'] = array(
			'location'   => $location,
			'conditions' => count( array_filter( (array) $document->get_main_meta( '_elementor_conditions' ) ) ),
		);
		return $config;
	}

	/**
	 * Editor: styles of that dialog.
	 */
	public function enqueue_editor_conditions_style() {
		wp_enqueue_style( 'openbuilder-template-conditions', \OpenBuilder\Support\Assets::src( 'assets/css/editor-template-conditions.css' ), array(), OPENBUILDER_VERSION );
	}

	/**
	 * Conditions manager.
	 *
	 * @return ConditionsManager
	 */
	public function get_conditions_manager() {
		return $this->conditions;
	}

	/**
	 * Locations manager.
	 *
	 * @return LocationsManager
	 */
	public function get_locations_manager() {
		return $this->locations;
	}

	/**
	 * Preview helper.
	 *
	 * @return Preview
	 */
	public function get_preview() {
		return $this->preview;
	}

	/**
	 * Theme template document for a post, or null.
	 *
	 * @param int $post_id Post ID.
	 * @return Theme_Document|null
	 */
	public function get_document( $post_id ) {
		$document = null;
		try {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		} catch ( \Exception $e ) {
			$document = null;
		}
		return $document instanceof Theme_Document ? $document : null;
	}

	/**
	 * Registers the theme template document types.
	 *
	 * @param \Elementor\Core\Documents_Manager $documents_manager Documents manager.
	 */
	public function register_documents( $documents_manager ) {
		foreach ( self::DOCUMENT_TYPES as $type => $class ) {
			$documents_manager->register_document_type( $type, $class );
		}
	}

	/**
	 * Registers the theme widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_widgets( $widgets_manager ) {
		foreach ( self::WIDGETS as $class ) {
			$widgets_manager->register( new $class() );
		}
	}

	/**
	 * Adds the post type to every document wrapper, as existing markup has it.
	 *
	 * @param array    $attributes Wrapper attributes.
	 * @param Document $document   Document.
	 * @return array
	 */
	public function add_document_attributes( $attributes, $document ) {
		$post = $document->get_post();
		if ( $post ) {
			$attributes['data-elementor-post-type'] = $post->post_type;
		}
		return $attributes;
	}

	/**
	 * Adds an "Instances" column to the template list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function admin_columns_headers( $columns ) {
		$offset = 3;
		return array_slice( $columns, 0, $offset, true )
			+ array( 'instances' => __( 'Instances', 'openbuilder' ) )
			+ array_slice( $columns, $offset, null, true );
	}

	/**
	 * Prints the "Instances" column and the location label.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Template ID.
	 */
	public function admin_columns_content( $column, $post_id ) {
		if ( 'instances' === $column ) {
			if ( apply_filters( 'openbuilder/admin/is_screen', false ) ) {
				$saved = array_filter( (array) get_post_meta( $post_id, '_elementor_conditions', true ), 'strlen' );
				if ( ! $saved ) {
					echo '<span class="ob-chip ob-chip--hidden">' . esc_html__( 'None', 'openbuilder' ) . '</span>';
					return;
				}
				echo '<ul class="ob-chips ob-chips--cell">';
				foreach ( \OpenBuilder\Admin\ViewContext::chips_from_strings( $saved ) as $chip ) {
					$label = 'exclude' === $chip['type'] ? sprintf( /* translators: %s: condition label, such as "Page: Sample". */ __( 'Exclude: %s', 'openbuilder' ), $chip['label'] ) : $chip['label'];
					echo '<li class="ob-chip ob-chip--' . esc_attr( $chip['type'] ) . '">' . esc_html( $label ) . '</li>';
				}
				echo '</ul>';
				return;
			}
			$instances = $this->conditions->get_document_instances( $post_id );
			echo $instances ? wp_kses_post( implode( '<br />', array_map( 'esc_html', $instances ) ) ) : esc_html__( 'None', 'openbuilder' );
			return;
		}

		if ( 'elementor_library_type' === $column ) {
			$document = $this->get_document( $post_id );
			if ( $document ) {
				$label = $document->get_location_label();
				if ( $label ) {
					echo ' - ' . esc_html( $label );
				}
			}
		}
	}
}
