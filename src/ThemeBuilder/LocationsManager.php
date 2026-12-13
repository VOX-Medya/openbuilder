<?php
/**
 * Theme locations: where templates print.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder;

use Elementor\Core\Files\CSS\Post as Post_CSS;
use Elementor\Modules\PageTemplates\Module as PageTemplatesModule;
use OpenBuilder\ThemeBuilder\Conditions\ConditionsManager;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\Support\Pagination;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers locations, swaps theme templates and prints documents in them.
 *
 * Themes talk to this class through the `elementor/theme/register_locations`
 * action and the `elementor_theme_do_location()` function, so the public method
 * names below match what those themes already call.
 */
class LocationsManager {

	/**
	 * Built-in locations.
	 *
	 * @var array
	 */
	protected $core_locations = array();

	/**
	 * Registered locations.
	 *
	 * @var array
	 */
	protected $locations = array();

	/**
	 * Locations printed in this request.
	 *
	 * @var string[]
	 */
	protected $did_locations = array();

	/**
	 * Location being printed.
	 *
	 * @var string|null
	 */
	protected $current_location = null;

	/**
	 * WordPress page template chosen on the current page.
	 *
	 * @var string
	 */
	protected $current_page_template = '';

	/**
	 * Queue of documents per location.
	 *
	 * @var array
	 */
	protected $locations_queue = array();

	/**
	 * Printed documents per location.
	 *
	 * @var array
	 */
	protected $locations_printed = array();

	/**
	 * Skipped documents per location.
	 *
	 * @var array
	 */
	protected $locations_skipped = array();

	/**
	 * Related document IDs per post (for asset loading).
	 *
	 * @var array
	 */
	private $related_cache = array();

	/**
	 * Theme builder module.
	 *
	 * @var Module
	 */
	private $module;

	/**
	 * Constructor.
	 *
	 * @param Module $module Theme builder module.
	 */
	public function __construct( Module $module ) {
		$this->module = $module;
		$this->set_core_locations();

		add_filter( 'the_content', array( $this, 'builder_wrapper' ), 9999999 );
		add_filter( 'template_include', array( $this, 'template_include' ), 11 ); // After WooCommerce.
		add_action( 'template_redirect', array( $this, 'register_locations' ) );
		add_filter( 'elementor/admin/create_new_post/meta', array( $this, 'filter_add_location_meta_on_create_new_post' ) );

		if ( ! Module::is_preview() ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		}

		// Keep /page/N/ URLs valid when a listing widget in a template paginates.
		add_filter( 'pre_handle_404', array( $this, 'allow_single_template_pagination' ), 10, 2 );
		add_filter( 'pre_handle_404', array( $this, 'allow_archive_template_pagination' ), 11, 2 );
		add_filter( 'elementor/document/related_posts', array( $this, 'get_location_doc_ids_for_post' ), 10, 2 );
	}

	/**
	 * `pre_handle_404`: paged single views served by a single template.
	 *
	 * @param bool      $handled  Whether the 404 is handled already.
	 * @param \WP_Query $wp_query Main query.
	 * @return bool
	 */
	public function allow_single_template_pagination( $handled, $wp_query ) {
		if ( $handled || empty( $wp_query->query_vars['page'] ) || empty( $wp_query->post ) ) {
			return $handled;
		}

		return $this->templates_allow_page( 'single', get_the_ID(), (int) $wp_query->query_vars['page'] ) ? true : $handled;
	}

	/**
	 * `pre_handle_404`: paged archives served by an archive template.
	 *
	 * @param bool      $handled  Whether the 404 is handled already.
	 * @param \WP_Query $wp_query Main query.
	 * @return bool
	 */
	public function allow_archive_template_pagination( $handled, $wp_query ) {
		if ( $handled || ! ( is_archive() || is_home() || is_search() ) ) {
			return $handled;
		}

		$current_id = isset( $wp_query->query['page_id'] ) ? $wp_query->query['page_id'] : ( isset( $wp_query->queried_object->ID ) ? $wp_query->queried_object->ID : null );
		$page       = max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) );

		return $this->templates_allow_page( 'archive', $current_id, $page ) ? true : $handled;
	}

	/**
	 * Whether a template in the location paginates up to the page.
	 *
	 * @param string   $location   Location.
	 * @param int|null $current_id Queried post, skipped (its own content is checked elsewhere).
	 * @param int      $page       Requested page.
	 * @return bool
	 */
	private function templates_allow_page( $location, $current_id, $page ) {
		$allowed = false;
		foreach ( $this->conditions()->get_documents_for_location( $location ) as $document ) {
			$post_id = $document->get_post()->ID;
			if ( $current_id === $post_id ) {
				continue;
			}
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );
			if ( $document && Pagination::allows_page( $document->get_elements_data(), $page ) ) {
				$allowed = true;
			}
		}
		return $allowed;
	}

	/**
	 * Conditions manager shortcut.
	 *
	 * @return ConditionsManager
	 */
	private function conditions() {
		return $this->module->get_conditions_manager();
	}

	/**
	 * Built-in location settings.
	 */
	private function set_core_locations() {
		$this->core_locations = array(
			'header'  => array(
				'is_core'         => true,
				'public'          => false,
				'label'           => __( 'Header', 'openbuilder' ),
				'edit_in_content' => false,
			),
			'footer'  => array(
				'is_core'         => true,
				'public'          => false,
				'label'           => __( 'Footer', 'openbuilder' ),
				'edit_in_content' => false,
			),
			'archive' => array(
				'is_core'         => true,
				'public'          => false,
				'overwrite'       => true,
				'label'           => __( 'Archive', 'openbuilder' ),
				'edit_in_content' => true,
			),
			'single'  => array(
				'is_core'         => true,
				'public'          => false,
				'label'           => __( 'Single', 'openbuilder' ),
				'edit_in_content' => true,
			),
		);
	}

	/**
	 * Lets the theme and plugins register locations (once per request).
	 */
	public function register_locations() {
		if ( ! did_action( 'elementor/theme/register_locations' ) ) {
			/**
			 * Themes register their locations here, for example
			 * `$manager->register_all_core_location()`.
			 *
			 * @param LocationsManager $manager This manager.
			 */
			do_action( 'elementor/theme/register_locations', $this );
		}
	}

	/**
	 * Enqueues the CSS of every template printed on this page.
	 */
	public function enqueue_styles() {
		if ( $this->module->is_preview() ) {
			return;
		}

		$locations = $this->get_locations();
		if ( empty( $locations ) ) {
			return;
		}

		if ( ! empty( $this->current_page_template ) ) {
			$locations = $this->filter_page_template_locations( $locations );
		}

		$current_post_id = get_the_ID();
		$css_files       = array();

		foreach ( array_keys( $locations ) as $location ) {
			foreach ( $this->conditions()->get_documents_for_location( $location ) as $document ) {
				$post_id = $document->get_post()->ID;
				if ( $current_post_id === $post_id ) {
					continue;
				}

				do_action( 'elementor/post/render', $post_id );
				$css_files[] = new Post_CSS( $post_id );
				$this->handle_page_assets( $post_id, $document );
			}
		}

		if ( ! empty( $css_files ) ) {
			\Elementor\Plugin::$instance->frontend->enqueue_styles();
			foreach ( $css_files as $css_file ) {
				$css_file->enqueue();
			}
		}
	}

	/**
	 * Lets Elementor load the widget assets a template needs.
	 *
	 * @param int            $post_id  Template ID.
	 * @param Theme_Document $document Template.
	 */
	private function handle_page_assets( $post_id, $document ) {
		$assets_meta_key = '_elementor_page_assets';
		if ( class_exists( '\Elementor\Core\Base\Elements_Iteration_Actions\Assets' ) ) {
			$assets_meta_key = \Elementor\Core\Base\Elements_Iteration_Actions\Assets::ASSETS_META_KEY;
		}

		$page_assets = get_post_meta( $post_id, $assets_meta_key, true );
		if ( ! empty( $page_assets ) && isset( \Elementor\Plugin::$instance->assets_loader ) ) {
			\Elementor\Plugin::$instance->assets_loader->enable_assets( $page_assets );
			return;
		}

		if ( method_exists( $document, 'update_runtime_elements' ) ) {
			$document->update_runtime_elements();
		}
	}

	/**
	 * Swaps the theme template when a single or archive template applies.
	 *
	 * @param string $template Template path chosen by WordPress.
	 * @return string
	 */
	public function template_include( $template ) {
		$location          = '';
		$location_settings = array();
		$page_template     = '';
		$document          = false;

		if ( is_singular() ) {
			$document = \Elementor\Plugin::$instance->documents->get_doc_for_frontend( get_the_ID() );
			if ( $document && $document::get_property( 'support_wp_page_templates' ) ) {
				$wp_page_template = $document->get_meta( '_wp_page_template' );
				if ( $wp_page_template && 'default' !== $wp_page_template ) {
					$this->current_page_template = $wp_page_template;
					return $template;
				}
			}
		}

		if ( $document && $document instanceof Theme_Document ) {
			$location = $document->get_location();
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$location = 'archive';
		} elseif ( is_404() || ConditionsManager::is_missing_term_or_author_archive() ) {
			$location = 'single';
		} elseif ( is_archive() || is_tax() || is_home() || is_search() ) {
			$location = 'archive';
		} elseif ( is_singular() ) {
			$location = 'single';
		}

		if ( $location ) {
			$location_settings = $this->get_location( $location );
			$documents         = $this->conditions()->get_documents_for_location( $location );

			if ( empty( $documents ) ) {
				return $template;
			}

			if ( 'single' === $location || 'archive' === $location ) {
				$theme_document = reset( $documents );
				if ( $this->module->is_preview() && $theme_document->get_autosave_id() ) {
					$theme_document = $theme_document->get_autosave();
				}
				$document_page_template = $theme_document->get_settings( 'page_template' );
				if ( $document_page_template ) {
					$page_template = $document_page_template;
				}
			}
		}

		$page_templates_module = \Elementor\Plugin::$instance->modules_manager->get_modules( 'page-templates' );
		$location_exists       = ! empty( $location_settings );
		$is_header_footer      = 'header' === $location || 'footer' === $location;
		$need_override         = ! empty( $location_settings['overwrite'] ) && ! $is_header_footer;

		/** Lets themes decide whether a location replaces the theme template. */
		$need_override = apply_filters( 'elementor/theme/need_override_location', $need_override, $location, $this );

		if ( $location && empty( $page_template ) && ( ! $location_exists || $need_override ) ) {
			$page_template = PageTemplatesModule::TEMPLATE_HEADER_FOOTER;
		}

		if ( ! empty( $page_template ) && $page_templates_module ) {
			$template_path = $page_templates_module->get_template_path( $page_template );
			if ( $template_path ) {
				$manager = $this;
				$page_templates_module->set_print_callback(
					function () use ( $location, $manager ) {
						$manager->do_location( $location );
					}
				);
				$template = $template_path;
			}
		}

		return $template;
	}

	/**
	 * Queues a document for a location.
	 *
	 * @param string $location    Location.
	 * @param int    $document_id Template ID.
	 */
	public function add_doc_to_location( $location, $document_id ) {
		if ( isset( $this->locations_skipped[ $location ][ $document_id ] ) ) {
			return;
		}
		if ( ! isset( $this->locations_queue[ $location ] ) ) {
			$this->locations_queue[ $location ] = array();
		}
		$this->locations_queue[ $location ][ $document_id ] = $document_id;
	}

	/**
	 * Removes a document from a location queue.
	 *
	 * @param string $location    Location.
	 * @param int    $document_id Template ID.
	 */
	public function remove_doc_from_location( $location, $document_id ) {
		unset( $this->locations_queue[ $location ][ $document_id ] );
	}

	/**
	 * Skips a document for the rest of the request.
	 *
	 * @param string $location    Location.
	 * @param int    $document_id Template ID.
	 */
	public function skip_doc_in_location( $location, $document_id ) {
		$this->remove_doc_from_location( $location, $document_id );
		if ( ! isset( $this->locations_skipped[ $location ] ) ) {
			$this->locations_skipped[ $location ] = array();
		}
		$this->locations_skipped[ $location ][ $document_id ] = $document_id;
	}

	/**
	 * Whether a document already printed in a location.
	 *
	 * @param string $location    Location.
	 * @param int    $document_id Template ID.
	 * @return bool
	 */
	public function is_printed( $location, $document_id ) {
		return isset( $this->locations_printed[ $location ][ $document_id ] );
	}

	/**
	 * Marks a document as printed.
	 *
	 * @param string $location    Location.
	 * @param int    $document_id Template ID.
	 */
	public function set_is_printed( $location, $document_id ) {
		if ( ! isset( $this->locations_printed[ $location ] ) ) {
			$this->locations_printed[ $location ] = array();
		}
		$this->locations_printed[ $location ][ $document_id ] = $document_id;
		$this->remove_doc_from_location( $location, $document_id );
	}

	/**
	 * Prints every document assigned to a location.
	 *
	 * @param string $location Location.
	 * @return bool Whether anything was printed.
	 */
	public function do_location( $location ) {
		$by_conditions = $this->conditions()->get_documents_for_location( $location );

		foreach ( array_keys( $by_conditions ) as $document_id ) {
			$this->add_doc_to_location( $location, $document_id );
		}

		if ( empty( $this->locations_queue[ $location ] ) ) {
			return false;
		}

		if ( is_singular() ) {
			$this->set_global_authordata();
		}

		do_action( "elementor/theme/before_do_{$location}", $this );

		while ( ! empty( $this->locations_queue[ $location ] ) ) {
			$document_id = key( $this->locations_queue[ $location ] );
			$document    = $this->module->get_document( $document_id );

			if ( ! $document || $this->is_printed( $location, $document_id ) ) {
				$this->skip_doc_in_location( $location, $document_id );
				continue;
			}

			if ( empty( $by_conditions[ $document_id ] ) && 'publish' !== get_post_status( $document_id ) ) {
				$this->skip_doc_in_location( $location, $document_id );
				continue;
			}

			$this->current_location = $location;
			$document->print_content();
			$this->did_locations[]  = $this->current_location;
			$this->current_location = null;

			$this->set_is_printed( $location, $document_id );
		}

		do_action( "elementor/theme/after_do_{$location}", $this );

		return true;
	}

	/**
	 * Sets `$authordata` so author template tags work in the header.
	 */
	private function set_global_authordata() {
		global $authordata;
		if ( ! isset( $authordata->ID ) ) {
			$post       = get_post();
			$authordata = get_userdata( $post->post_author ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	/**
	 * Whether a location printed in this request.
	 *
	 * @param string $location Location.
	 * @return bool
	 */
	public function did_location( $location ) {
		return in_array( $location, $this->did_locations, true );
	}

	/**
	 * Location being printed right now.
	 *
	 * @return string|null
	 */
	public function get_current_location() {
		return $this->current_location;
	}

	/**
	 * Shows a placeholder when editing a header/footer as a page.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function builder_wrapper( $content ) {
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return $content;
		}

		$document = $this->module->get_document( $post_id );
		if ( ! $document ) {
			return $content;
		}

		$settings = $this->get_location( $document->get_location() );
		if ( $settings && empty( $settings['edit_in_content'] ) ) {
			$content = '<div class="elementor-theme-builder-content-area">' . esc_html__( 'Content Area', 'openbuilder' ) . '</div>';
		}

		return $content;
	}

	/**
	 * Registered locations, optionally filtered by settings.
	 *
	 * @param array $filter_args Filters for wp_list_filter().
	 * @return array
	 */
	public function get_locations( $filter_args = array() ) {
		$this->register_locations();
		if ( is_string( $filter_args ) ) {
			return $this->get_location( $filter_args );
		}
		return wp_list_filter( $this->locations, $filter_args );
	}

	/**
	 * Settings of one location, or an empty array.
	 *
	 * @param string $location Location.
	 * @return array
	 */
	public function get_location( $location ) {
		$locations = $this->get_locations();
		return isset( $locations[ $location ] ) ? $locations[ $location ] : array();
	}

	/**
	 * Built-in locations.
	 *
	 * @return array
	 */
	public function get_core_locations() {
		return $this->core_locations;
	}

	/**
	 * Registers header, footer, single and archive (themes call this).
	 */
	public function register_all_core_location() {
		foreach ( $this->core_locations as $location => $settings ) {
			$this->register_location( $location, $settings );
		}
	}

	/**
	 * Registers a location.
	 *
	 * @param string $location Location name.
	 * @param array  $args     Settings.
	 */
	public function register_location( $location, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'label'           => $location,
				'multiple'        => false,
				'public'          => true,
				'edit_in_content' => true,
				'hook'            => 'elementor/theme/' . $location,
			)
		);

		$this->locations[ $location ] = $args;

		$manager = $this;
		add_action(
			$args['hook'],
			function () use ( $location, $args, $manager ) {
				$did = $manager->do_location( $location );
				if ( $did && ! empty( $args['remove_hooks'] ) ) {
					foreach ( (array) $args['remove_hooks'] as $item ) {
						remove_action( $args['hook'], $item );
					}
				}
			},
			5
		);
	}

	/**
	 * Registers a built-in location with custom settings.
	 *
	 * @param string $location Location name.
	 * @param array  $args     Settings to merge.
	 */
	public function register_core_location( $location, $args = array() ) {
		if ( ! isset( $this->core_locations[ $location ] ) ) {
			return;
		}
		$this->register_location( $location, array_replace_recursive( $this->core_locations[ $location ], $args ) );
	}

	/**
	 * Whether a location is registered (and optionally has a matching template).
	 *
	 * The misspelt name is kept because themes call it.
	 *
	 * @param string $location    Location.
	 * @param bool   $check_match Also require a template.
	 * @return bool
	 */
	public function location_exits( $location = '', $check_match = false ) {
		$exists = (bool) $this->get_location( $location );
		if ( $exists && $check_match ) {
			$exists = (bool) $this->conditions()->get_documents_for_location( $location );
		}
		return $exists;
	}

	/**
	 * Saves the chosen location when a template is created from the dialog.
	 *
	 * @param array $meta Post meta for the new template.
	 * @return array
	 */
	public function filter_add_location_meta_on_create_new_post( $meta ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Elementor verifies its own create request.
		if ( ! empty( $_GET['meta_location'] ) ) {
			$meta[ Theme_Document::LOCATION_META_KEY ] = sanitize_key( wp_unslash( $_GET['meta_location'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return $meta;
	}

	/**
	 * Tells Elementor which templates print around a post, so it loads their styles.
	 *
	 * @param array $related Related IDs.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	public function get_location_doc_ids_for_post( $related, $post_id ) {
		$related         = (array) $related;
		$queried_post_id = (int) get_the_ID();

		if ( ! $queried_post_id || (int) $post_id !== $queried_post_id ) {
			return $related;
		}

		if ( ! isset( $this->related_cache[ $queried_post_id ] ) ) {
			$this->related_cache[ $queried_post_id ] = array();
			$locations                               = $this->get_locations();
			if ( ! empty( $this->current_page_template ) ) {
				$locations = $this->filter_page_template_locations( $locations );
			}
			foreach ( array_keys( $locations ) as $location ) {
				foreach ( $this->conditions()->get_documents_for_location( $location ) as $document ) {
					$doc_id = (int) $document->get_post()->ID;
					if ( $doc_id !== $queried_post_id ) {
						$this->related_cache[ $queried_post_id ][ $location ][] = $doc_id;
					}
				}
			}
		}

		foreach ( $this->related_cache[ $queried_post_id ] as $location => $ids ) {
			$related[ $location ] = $ids;
		}

		return $related;
	}

	/**
	 * Canvas and full-width pages keep only the locations that make sense there.
	 *
	 * @param array $locations Locations.
	 * @return array
	 */
	private function filter_page_template_locations( array $locations ) {
		$templates = array( PageTemplatesModule::TEMPLATE_CANVAS, PageTemplatesModule::TEMPLATE_HEADER_FOOTER );
		if ( ! in_array( $this->current_page_template, $templates, true ) ) {
			return $locations;
		}

		$allowed_core = PageTemplatesModule::TEMPLATE_CANVAS === $this->current_page_template ? array() : array( 'header', 'footer' );

		foreach ( $locations as $location => $settings ) {
			if ( ! empty( $settings['is_core'] ) && ! in_array( $location, $allowed_core, true ) ) {
				unset( $locations[ $location ] );
			}
		}

		return $locations;
	}
}
